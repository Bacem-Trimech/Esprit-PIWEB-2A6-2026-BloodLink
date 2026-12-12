<?php
declare(strict_types=1);

final class DocumentsController
{
    public static function ensureExtraSchema(): void
    {
        static $done = false;
        if ($done) return;
        $done = true;
        $db = connexion();
        $db->exec(
            "CREATE TABLE IF NOT EXISTS liste_attente_creneaux (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                creneau_id BIGINT UNSIGNED NOT NULL,
                utilisateur_id BIGINT UNSIGNED NOT NULL,
                statut ENUM('EN_ATTENTE','NOTIFIE','CONVERTI') NOT NULL DEFAULT 'EN_ATTENTE',
                cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_waitlist (creneau_id, utilisateur_id),
                INDEX idx_wl_creneau (creneau_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
        try {
            $cols = $db->query("SHOW COLUMNS FROM utilisateurs LIKE 'equipe'")->fetchAll();
            if (!$cols) {
                $db->exec("ALTER TABLE utilisateurs ADD COLUMN equipe VARCHAR(80) NULL DEFAULT NULL");
            }
        } catch (PDOException) {
        }
    }

    public function rejoindreListeAttente(int $creneauId): array
    {
        self::ensureExtraSchema();
        $user = exigerConnexion();
        verifierCsrf();
        if ($creneauId <= 0) return ['Créneau invalide.'];
        $q = connexion()->prepare('INSERT IGNORE INTO liste_attente_creneaux (creneau_id, utilisateur_id) VALUES (?, ?)');
        $q->execute([$creneauId, (int)$user['id']]);
        if (class_exists('SecuriteCentreController')) {
            SecuriteCentreController::journaliser('WAITLIST_JOIN', 'Créneau #' . $creneauId, 'Inscription sur liste d’attente');
        }
        return [];
    }

    public function creneauxEnAttentePourUtilisateur(int $userId, int $collecteId): array
    {
        self::ensureExtraSchema();
        if ($userId <= 0 || $collecteId <= 0) return [];
        $q = connexion()->prepare(
            'SELECT w.creneau_id, w.statut
             FROM liste_attente_creneaux w
             JOIN creneaux cr ON cr.id = w.creneau_id
             WHERE w.utilisateur_id = ? AND cr.collecte_id = ?'
        );
        $q->execute([$userId, $collecteId]);
        $map = [];
        foreach ($q->fetchAll() as $row) {
            $map[(int)$row['creneau_id']] = (string)$row['statut'];
        }
        return $map;
    }

    public function sauverEquipe(array $post): void
    {
        self::ensureExtraSchema();
        $user = exigerConnexion();
        verifierCsrf();
        $equipe = trim((string)($post['equipe'] ?? ''));
        $equipe = mb_substr($equipe, 0, 80);
        $q = connexion()->prepare('UPDATE utilisateurs SET equipe = ? WHERE id = ?');
        $q->execute([$equipe !== '' ? $equipe : null, (int)$user['id']]);
    }

    public function classementEtGamification(?array $user): array
    {
        self::ensureExtraSchema();
        $db = connexion();

        $topDonneurs = $db->query(
            "SELECT u.id, u.nom, u.ville, u.groupe_sanguin, u.equipe,
                    COUNT(d.id) AS nb_dons, COALESCE(SUM(d.volume_ml), 0) AS total_ml
             FROM utilisateurs u
             JOIN participations p ON p.donneur_id = u.id
             JOIN dons_sang d ON d.participation_id = p.id
             WHERE u.actif = 1
             GROUP BY u.id
             ORDER BY nb_dons DESC, total_ml DESC
             LIMIT 12"
        )->fetchAll();

        $topEquipes = $db->query(
            "SELECT COALESCE(NULLIF(u.equipe,''), CONCAT('Ville · ', COALESCE(NULLIF(u.ville,''), 'Tunisie'))) AS nom_equipe,
                    COUNT(DISTINCT u.id) AS membres,
                    COUNT(d.id) AS nb_dons,
                    COALESCE(SUM(d.volume_ml), 0) AS total_ml
             FROM utilisateurs u
             JOIN participations p ON p.donneur_id = u.id
             JOIN dons_sang d ON d.participation_id = p.id
             WHERE u.actif = 1
             GROUP BY nom_equipe
             ORDER BY nb_dons DESC, total_ml DESC
             LIMIT 8"
        )->fetchAll();

        $monBilan = ['nb_dons' => 0, 'total_ml' => 0, 'vies_sauvees' => 0, 'badges' => [], 'equipe' => ''];
        if ($user) {
            $q = $db->prepare(
                "SELECT u.groupe_sanguin, u.equipe, COUNT(d.id) AS nb_dons, COALESCE(SUM(d.volume_ml),0) AS total_ml
                 FROM utilisateurs u
                 LEFT JOIN participations p ON p.donneur_id = u.id
                 LEFT JOIN dons_sang d ON d.participation_id = p.id
                 WHERE u.id = ?
                 GROUP BY u.id"
            );
            $q->execute([(int)$user['id']]);
            $r = $q->fetch();
            if ($r) {
                $nb = (int)$r['nb_dons'];
                $badges = [];
                if ($nb >= 1) $badges[] = ['icon' => 'drop', 'titre' => 'Premier Don', 'desc' => 'A déjà sauvé jusqu’à 3 vies'];
                if ($nb >= 3) $badges[] = ['icon' => 'medal', 'titre' => 'Donneur Fidèle', 'desc' => '3 dons ou plus réalisés'];
                if ($nb >= 5) $badges[] = ['icon' => 'trophy', 'titre' => 'Héros BloodLink', 'desc' => '5 dons ou plus (15+ vies)'];
                if (($r['groupe_sanguin'] ?? '') === 'O-') $badges[] = ['icon' => 'star', 'titre' => 'Donneur Universel O-', 'desc' => 'Compatible avec tous les receveurs'];
                if (!empty($_SESSION['rapidpass_valide_le'])) $badges[] = ['icon' => 'bolt', 'titre' => 'RapidPass Prêt', 'desc' => 'Pré-contrôle d’éligibilité validé'];
                $monBilan = [
                    'nb_dons' => $nb,
                    'total_ml' => (int)$r['total_ml'],
                    'vies_sauvees' => $nb * 3,
                    'badges' => $badges,
                    'equipe' => (string)($r['equipe'] ?? ''),
                ];
            }
        }

        $totalDonsGlobal = (int)$db->query('SELECT COUNT(*) FROM dons_sang')->fetchColumn();
        return [
            'top_donneurs' => $topDonneurs,
            'top_equipes' => $topEquipes,
            'mon_bilan' => $monBilan,
            'vies_globales' => $totalDonsGlobal * 3,
            'dons_globaux' => $totalDonsGlobal,
        ];
    }

    public function exportIcsCollecte(int $collecteId): never
    {
        $q = connexion()->prepare('SELECT id, titre, adresse, ville, debut, fin FROM collectes WHERE id = ?');
        $q->execute([$collecteId]);
        $c = $q->fetch();
        if (!$c) {
            http_response_code(404);
            exit('Collecte introuvable.');
        }
        $dtStart = gmdate('Ymd\THis\Z', strtotime((string)$c['debut']));
        $dtEnd = gmdate('Ymd\THis\Z', strtotime((string)$c['fin']));
        $now = gmdate('Ymd\THis\Z');
        $uid = 'bloodlink-collecte-' . (int)$c['id'] . '@bloodlink.tn';
        $ics = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//BloodLink Tunisie//FR\r\nBEGIN:VEVENT\r\n"
            . "UID:{$uid}\r\nDTSTAMP:{$now}\r\nDTSTART:{$dtStart}\r\nDTEND:{$dtEnd}\r\n"
            . "SUMMARY:Don de sang - " . str_replace(["\r", "\n"], ' ', (string)$c['titre']) . "\r\n"
            . "LOCATION:" . str_replace(["\r", "\n"], ' ', (string)$c['adresse'] . ', ' . (string)$c['ville']) . "\r\n"
            . "DESCRIPTION:Pensez à bien vous hydrater, ne venez pas à jeun et présentez votre Carte QR BloodLink.\r\n"
            . "END:VEVENT\r\nEND:VCALENDAR\r\n";

        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="bloodlink-collecte-' . (int)$c['id'] . '.ics"');
        echo $ics;
        exit;
    }

    public function exportCsvAdmin(): never
    {
        exigerRole(['ADMIN', 'RESPONSABLE']);
        $rows = connexion()->query(
            "SELECT c.id, c.titre, c.ville, c.debut, c.fin, c.statut,
                    COUNT(DISTINCT p.id) AS participations,
                    COUNT(DISTINCT d.id) AS nb_dons,
                    COALESCE(SUM(d.volume_ml),0) AS volume_ml
             FROM collectes c
             LEFT JOIN participations p ON p.collecte_id = c.id
             LEFT JOIN dons_sang d ON d.participation_id = p.id
             GROUP BY c.id
             ORDER BY c.debut DESC"
        )->fetchAll();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="bloodlink-bilan-' . date('Ymd') . '.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'Collecte', 'Ville', 'Début', 'Fin', 'Statut', 'Participations', 'Dons', 'Volume (ml)'], ';');
        foreach ($rows as $r) {
            fputcsv($out, [$r['id'], $r['titre'], $r['ville'], $r['debut'], $r['fin'], $r['statut'], $r['participations'], $r['nb_dons'], $r['volume_ml']], ';');
        }
        fclose($out);
        exit;
    }

    public function renderDocumentPdf(string $type, int $docId = 0): never
    {
        $user = exigerConnexion();
        $db = connexion();
        $titre = 'Document Officiel · BloodLink';
        $bodyHtml = '';

        if ($type === 'carte') {
            $q = $db->prepare('SELECT id, nom, email, ville, groupe_sanguin, qr_identifiant FROM utilisateurs WHERE id = ?');
            $q->execute([(int)$user['id']]);
            $u = $q->fetch() ?: $user;
            $titre = 'Carte Officielle de Donneur — ' . (string)$u['nom'];
            $qr = (string)($u['qr_identifiant'] ?? '');
            $bodyHtml = '
              <div class="doc-card">
                <div class="doc-band"><strong>CARTE OFFICIELLE DE DONNEUR · BLOODLINK TUNISIE</strong><span>ID #' . (int)$u['id'] . '</span></div>
                <div class="doc-grid">
                  <div>
                    <h2>' . e((string)$u['nom']) . '</h2>
                    <p><strong>Groupe sanguin :</strong> ' . e((string)($u['groupe_sanguin'] ?: 'À confirmer au labo')) . '</p>
                    <p><strong>Ville :</strong> ' . e((string)($u['ville'] ?: 'Tunisie')) . '</p>
                    <p><strong>E-mail :</strong> ' . e((string)$u['email']) . '</p>
                    <p><strong>Émise le :</strong> ' . date('d/m/Y') . '</p>
                  </div>
                  <div class="doc-qr" id="pdf-qr-box" data-code="' . e($qr) . '"></div>
                </div>
              </div>';
        } else {
            $q = $db->prepare(
                "SELECT p.id, p.code_confirmation, c.titre, c.ville, c.adresse, d.volume_ml, d.effectue_le,
                        r.groupe_confirme, r.statut AS res_statut, u.nom
                 FROM participations p
                 JOIN collectes c ON c.id = p.collecte_id
                 JOIN utilisateurs u ON u.id = p.donneur_id
                 LEFT JOIN dons_sang d ON d.participation_id = p.id
                 LEFT JOIN resultats_laboratoire r ON r.participation_id = p.id
                 WHERE p.id = ? AND (p.donneur_id = ? OR ? IN ('ADMIN','RESPONSABLE'))"
            );
            $q->execute([$docId, (int)$user['id'], (string)$user['role']]);
            $row = $q->fetch();
            if (!$row) {
                http_response_code(404);
                exit('Attestation introuvable.');
            }
            $titre = 'Attestation de Don de Sang #' . (int)$row['id'];
            $bodyHtml = '
              <div class="doc-card">
                <div class="doc-band"><strong>ATTESTATION OFFICIELLE DE DON DE SANG</strong><span>Code ' . e((string)$row['code_confirmation']) . '</span></div>
                <h2>Nous certifions que ' . e((string)$row['nom']) . '</h2>
                <p>a participé bénévolement à la collecte <strong>' . e((string)$row['titre']) . '</strong> (' . e((string)$row['adresse']) . ', ' . e((string)$row['ville']) . ').</p>
                <ul>
                  <li><strong>Date du prélèvement :</strong> ' . (!empty($row['effectue_le']) ? e(date('d/m/Y à H:i', strtotime((string)$row['effectue_le']))) : 'En attente') . '</li>
                  <li><strong>Volume prélevé :</strong> ' . (int)($row['volume_ml'] ?? 450) . ' ml</li>
                  <li><strong>Groupe confirmé :</strong> ' . e((string)($row['groupe_confirme'] ?: 'En cours d’analyse')) . '</li>
                  <li><strong>Impact estimé :</strong> Jusqu’à 3 vies sauvées</li>
                </ul>
                <p class="doc-sign">Document généré par BloodLink Tunisie le ' . date('d/m/Y à H:i') . '</p>
              </div>';
        }

        $backUrl = $type === 'carte' ? 'index.php?page=mon-qr' : 'index.php?page=mes-participations';
        echo '<!doctype html><html lang="fr"><head><meta charset="UTF-8"><title>' . e($titre) . '</title>
        <style>
          body{font-family:system-ui,-apple-system,Segoe UI,sans-serif;background:#f8fafc;margin:0;padding:28px;color:#0f172a}
          .toolbar{max-width:740px;margin:0 auto 16px;display:flex;justify-content:space-between;gap:10px}
          .btn{padding:10px 18px;border-radius:10px;border:0;font-weight:700;cursor:pointer;text-decoration:none;font-size:14px}
          .btn-p{background:#be123c;color:#fff}.btn-q{background:#fff;color:#0f172a;border:1px solid #cbd5e1}
          .doc-card{max-width:740px;margin:0 auto;background:#fff;border-radius:16px;overflow:hidden;border:1px solid #cbd5e1;box-shadow:0 12px 32px rgba(15,23,42,.08);padding:0 0 28px}
          .doc-band{background:#be123c;color:#fff;padding:18px 26px;display:flex;justify-content:space-between;align-items:center}
          .doc-card h2,.doc-card p,.doc-card ul{padding:0 26px}
          .doc-grid{display:grid;grid-template-columns:1fr 180px;gap:20px;padding:22px 26px 0;align-items:center}
          .doc-grid h2,.doc-grid p{padding:0}
          .doc-qr svg{width:160px;height:160px}
          .doc-sign{margin-top:26px;color:#475569;font-size:13px;border-top:1px dashed #cbd5e1;padding-top:14px}
          @media print{.toolbar{display:none}body{background:#fff;padding:0}.doc-card{box-shadow:none;border:1px solid #94a3b8}}
        </style>
        <script defer src="View/assets/js/vendor/qrcode.js"></script>
        <script defer src="View/assets/js/pdf-doc.js?v=1"></script>
        </head><body>
        <div class="toolbar"><a class="btn btn-q" id="btn-back-doc" href="' . e($backUrl) . '">← Retour</a><button type="button" class="btn btn-p" id="btn-print-doc">Imprimer / Enregistrer en PDF</button></div>'
        . $bodyHtml .
        '</body></html>';
        exit;
    }

    public function rafraichirDonneesDemo(): void
    {
        exigerRole(['ADMIN']);
        verifierCsrf();
        $db = connexion();
        $debut = date('Y-m-d 09:00:00', strtotime('+1 day'));
        $fin = date('Y-m-d 17:00:00', strtotime('+10 days'));
        $db->prepare("UPDATE collectes SET debut = ?, fin = ?, statut = 'PUBLIEE' WHERE id = 1")->execute([$debut, $fin]);
        if (class_exists('SecuriteCentreController')) {
            SecuriteCentreController::journaliser('DEMO_SEED', 'Collecte #1', 'Dates de démonstration rafraîchies (+10 jours)');
        }
    }
}
