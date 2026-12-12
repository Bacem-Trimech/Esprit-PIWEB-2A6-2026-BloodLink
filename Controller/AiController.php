<?php
declare(strict_types=1);

final class AiController
{
    public function previsionsStock(): array
    {
        $db = connexion();
        $groupes = SosController::GROUPES;

        $donsParGroupe = array_fill_keys($groupes, 0);
        $donsRecents = array_fill_keys($groupes, 0);
        $sosParGroupe = array_fill_keys($groupes, 0);
        $retoursProches = array_fill_keys($groupes, 0);

        try {
            $rows = $db->query(
                "SELECT COALESCE(r.groupe_confirme, u.groupe_sanguin) AS grp,
                        SUM(d.volume_ml) AS total_ml,
                        SUM(CASE WHEN d.effectue_le >= DATE_SUB(NOW(), INTERVAL 14 DAY) THEN d.volume_ml ELSE 0 END) AS recent_ml
                 FROM dons_sang d
                 JOIN participations p ON p.id = d.participation_id
                 JOIN utilisateurs u ON u.id = p.donneur_id
                 LEFT JOIN resultats_laboratoire r ON r.participation_id = p.id
                 WHERE (r.statut IS NULL OR r.statut <> 'CONTACT_CENTRE')
                 GROUP BY grp"
            )->fetchAll();
            foreach ($rows as $row) {
                $g = (string)($row['grp'] ?? '');
                if (isset($donsParGroupe[$g])) {
                    $donsParGroupe[$g] = (int)$row['total_ml'];
                    $donsRecents[$g] = (int)$row['recent_ml'];
                }
            }
        } catch (PDOException) {
        }

        try {
            $sosRows = $db->query(
                "SELECT groupe_receveur, COUNT(*) AS nb
                 FROM alertes_sos
                 WHERE cree_le >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND supprime_le IS NULL
                 GROUP BY groupe_receveur"
            )->fetchAll();
            foreach ($sosRows as $sr) {
                $g = (string)($sr['groupe_receveur'] ?? '');
                if (isset($sosParGroupe[$g])) {
                    $sosParGroupe[$g] = (int)$sr['nb'];
                }
            }
        } catch (PDOException) {
        }

        try {
            $eligRows = $db->query(
                "SELECT u.groupe_sanguin AS grp, COUNT(DISTINCT u.id) AS nb
                 FROM utilisateurs u
                 JOIN participations p ON p.donneur_id = u.id
                 JOIN dons_sang d ON d.participation_id = p.id
                 WHERE u.groupe_sanguin IS NOT NULL
                   AND d.effectue_le BETWEEN DATE_SUB(NOW(), INTERVAL 84 DAY) AND DATE_SUB(NOW(), INTERVAL 70 DAY)
                 GROUP BY u.groupe_sanguin"
            )->fetchAll();
            foreach ($eligRows as $er) {
                $g = (string)($er['grp'] ?? '');
                if (isset($retoursProches[$g])) {
                    $retoursProches[$g] = (int)$er['nb'];
                }
            }
        } catch (PDOException) {
        }

        $rarete = ['O-' => 1.45, 'AB-' => 1.35, 'B-' => 1.25, 'A-' => 1.20, 'O+' => 1.15, 'A+' => 1.0, 'B+' => 1.05, 'AB+' => 0.90];
        $items = [];
        foreach ($groupes as $g) {
            $stockMl = $donsParGroupe[$g];
            $recentMl = $donsRecents[$g];
            $demandeSos = $sosParGroupe[$g];
            $retours = $retoursProches[$g];

            $consoEstimee = (int)round((450 + ($demandeSos * 650)) * ($rarete[$g] ?? 1.0));
            $apportEstime = (int)round(($recentMl * 0.65) + ($retours * 450));
            $proj14j = max(0, $stockMl + $apportEstime - $consoEstimee);

            $risk = 100 - (int)min(100, round(($proj14j / max(1, $consoEstimee * 1.6)) * 100));
            if ($demandeSos > 0) $risk = min(100, $risk + $demandeSos * 12);
            if ($stockMl === 0) $risk = max($risk, (int)round(72 * ($rarete[$g] ?? 1.0)));
            $risk = max(8, min(98, $risk));

            $niveau = $risk >= 70 ? 'CRITIQUE' : ($risk >= 40 ? 'MODERE' : 'STABLE');
            $conseil = match ($niveau) {
                'CRITIQUE' => "Planifier une collecte ciblée {$g} sous 7 jours et alerter les donneurs compatibles.",
                'MODERE' => "Surveiller le stock {$g} et relancer les donneurs arrivant en fin de délai (12 sem.).",
                default => "Niveau {$g} satisfaisant sur les 14 prochains jours.",
            };

            $items[] = [
                'groupe' => $g,
                'stock_ml' => $stockMl,
                'projection_14j_ml' => $proj14j,
                'sos_30j' => $demandeSos,
                'retours_eligibles' => $retours,
                'risque' => $risk,
                'niveau' => $niveau,
                'conseil' => $conseil,
            ];
        }

        usort($items, static fn(array $a, array $b): int => $b['risque'] <=> $a['risque']);
        return [
            'genere_le' => date('d/m/Y H:i'),
            'horizon' => '14 jours',
            'groupes' => $items,
            'alerte_principale' => $items[0] ?? null,
        ];
    }

    public function rechercheRapide(string $query): array
    {
        $q = trim($query);
        if (mb_strlen($q) < 2) {
            return ['ok' => true, 'results' => []];
        }
        $db = connexion();
        $like = '%' . $q . '%';
        $results = [];

        $st = $db->prepare("SELECT id, titre, ville, debut FROM collectes WHERE statut='PUBLIEE' AND fin >= NOW() AND (titre LIKE ? OR ville LIKE ? OR adresse LIKE ?) ORDER BY debut ASC LIMIT 3");
        $st->execute([$like, $like, $like]);
        foreach ($st->fetchAll() as $r) {
            $results[] = [
                'cat' => 'Collecte',
                'title' => (string)$r['titre'],
                'sub' => $r['ville'] . ' · ' . date('d/m/Y', strtotime((string)$r['debut'])),
                'url' => 'index.php?page=collecte&id=' . (int)$r['id'],
            ];
        }

        $st = $db->prepare("SELECT id, lieu, ville, groupe_receveur FROM alertes_sos WHERE supprime_le IS NULL AND expire_le > NOW() AND (lieu LIKE ? OR ville LIKE ? OR groupe_receveur LIKE ?) LIMIT 3");
        $st->execute([$like, $like, $like]);
        foreach ($st->fetchAll() as $r) {
            $results[] = [
                'cat' => 'Urgence SOS',
                'title' => 'Groupe ' . $r['groupe_receveur'] . ' — ' . $r['lieu'],
                'sub' => (string)$r['ville'],
                'url' => 'index.php?page=sos',
            ];
        }

        $st = $db->prepare("SELECT id, nom, type, ville FROM etablissements_sante WHERE nom LIKE ? OR ville LIKE ? OR type LIKE ? LIMIT 4");
        $st->execute([$like, $like, $like]);
        foreach ($st->fetchAll() as $r) {
            $type = strtolower((string)$r['type']);
            $url = $type === 'pharmacie' ? 'index.php?page=pharmacies&q=' . rawurlencode($q) : ($type === 'laboratoire' ? 'index.php?page=laboratoires&q=' . rawurlencode($q) : 'index.php?page=annuaire-detail&id=' . (int)$r['id']);
            $results[] = [
                'cat' => ucfirst($type),
                'title' => (string)$r['nom'],
                'sub' => (string)$r['ville'],
                'url' => $url,
            ];
        }

        $st = $db->prepare("SELECT prenom, nom, specialite FROM praticiens WHERE nom LIKE ? OR prenom LIKE ? OR specialite LIKE ? LIMIT 3");
        $st->execute([$like, $like, $like]);
        foreach ($st->fetchAll() as $r) {
            $results[] = [
                'cat' => 'Praticien',
                'title' => 'Dr ' . $r['prenom'] . ' ' . $r['nom'],
                'sub' => (string)$r['specialite'],
                'url' => 'index.php?page=rendez-vous',
            ];
        }

        $st = $db->prepare("SELECT nom, prix, type_echantillon FROM analyse_medicale WHERE nom LIKE ? OR description LIKE ? OR type_echantillon LIKE ? LIMIT 3");
        $st->execute([$like, $like, $like]);
        foreach ($st->fetchAll() as $r) {
            $results[] = [
                'cat' => 'Analyse',
                'title' => (string)$r['nom'],
                'sub' => $r['prix'] . ' DT · ' . $r['type_echantillon'],
                'url' => 'index.php?page=laboratoires&q=' . rawurlencode((string)$r['nom']),
            ];
        }

        return ['ok' => true, 'results' => array_slice($results, 0, 8)];
    }

    public function repondre(string $question, ?array $user = null): array
    {
        $q = trim($question);
        if ($q === '') {
            return [
                'ok' => true,
                'answer' => 'Posez-moi une question en français ou en anglais : collectes ouvertes, délai après un don, alertes SOS, pharmacies de garde, rendez-vous ou laboratoires.',
                'steps' => [],
                'actions' => [
                    ['label' => 'Collectes ouvertes', 'url' => 'index.php?page=collectes'],
                    ['label' => 'Carte & Itinéraires', 'url' => 'index.php?page=carte'],
                    ['label' => 'Test éligibilité', 'url' => 'index.php?page=eligibilite'],
                ],
                'source' => 'mysql-local',
            ];
        }

        $low = mb_strtolower($q);
        $isEn = (bool)preg_match('/\b(where|when|how|what|which|can i|find|my|after|donation|blood|open|drives|elapsed|elpased|time|cooldown|password|doctor|pharmacy|lab)\b/i', $low)
            && !preg_match('/\b(où|quelles|quels|comment|puis-je|collecte|sang|pharmacie|médecin)\b/u', $low);

        $db = connexion();
        $actions = [];
        $steps = [];
        $answer = '';

        $detectedBlood = null;
        if (preg_match('/\b(AB|A|B|O)\s*([+-])\b/i', $q, $m)) {
            $detectedBlood = strtoupper($m[1]) . $m[2];
        }

        // 1. Intent: Time elapsed after donation / 12-week recovery / cooldown / next donation date (FR + EN)
        if (preg_match('/(elapsed|elpased|after my donation|time since|cooldown|recovery|next donation|12 weeks|how long.*donat|temps [ée]coul[ée]|apr[èe]s mon don|d[ée]lai|12 semaines|prochain don|combien de temps|quand.*redonner)/u', $low)) {
            if ($user && ($user['role'] ?? '') === 'DONNEUR') {
                $stLast = $db->prepare(
                    "SELECT MAX(d.effectue_le) FROM dons_sang d
                     JOIN participations p ON p.id = d.participation_id
                     WHERE p.donneur_id = ?"
                );
                $stLast->execute([(int)$user['id']]);
                $lastDon = $stLast->fetchColumn();
                if ($lastDon) {
                    $lastTs = strtotime((string)$lastDon);
                    $elapsedDays = max(0, (int)floor((time() - $lastTs) / 86400));
                    $nextTs = strtotime('+12 weeks', $lastTs);
                    $remDays = max(0, (int)ceil(($nextTs - time()) / 86400));
                    $lastFmt = date('d/m/Y', $lastTs);
                    $nextFmt = date('d/m/Y', $nextTs);
                    if ($isEn) {
                        $answer = $remDays > 0
                            ? "Your last recorded donation was on {$lastFmt} ({$elapsedDays} day(s) elapsed). You have {$remDays} day(s) left in the mandatory 12-week recovery period (next eligible date: {$nextFmt}). You can view your live countdown in My Donations."
                            : "Your last donation was on {$lastFmt} ({$elapsedDays} days elapsed). Your 12-week recovery period is complete — you can donate again now!";
                    } else {
                        $answer = $remDays > 0
                            ? "Votre dernier don date du {$lastFmt} ({$elapsedDays} jour(s) écoulé(s)). Il reste {$remDays} jour(s) sur le délai légal de 12 semaines (prochain don dès le {$nextFmt}). Le compte à rebours en direct s’affiche dans « Mes dons »."
                            : "Votre dernier don date du {$lastFmt} ({$elapsedDays} jours écoulés). Votre délai de 12 semaines est terminé : vous pouvez réserver un nouveau don !";
                    }
                } else {
                    $answer = $isEn
                        ? 'No past blood donation is recorded on your account yet. Once a donation is confirmed, your live 12-week elapsed & remaining timer appears on the "Mes dons" (My Participations) and "Mes examens" pages.'
                        : 'Aucun prélèvement antérieur n’est enregistré sur votre compte. Dès qu’un don est validé, le temps écoulé et le compte à rebours de 12 semaines s’affichent dans « Mes dons » et « Mes examens ».';
                }
                $actions[] = ['label' => $isEn ? 'My Donations & Timer' : 'Mes dons & compte à rebours', 'url' => 'index.php?page=mes-participations'];
                $actions[] = ['label' => $isEn ? 'My Medical Results' : 'Mes examens & parcours', 'url' => 'index.php?page=mes-examens'];
            } else {
                if ($isEn) {
                    $answer = 'You can see the exact time elapsed since your last donation and your live 12-week recovery countdown on the "Mes dons" (My Participations) page and "Mes examens" page after signing in.';
                    $steps = [
                        'Sign in to your donor account.',
                        'Click "Mes dons" in the top navigation bar.',
                        'Your live recovery countdown (days, hours, minutes remaining out of 12 weeks) is shown at the top of the page.',
                    ];
                    $actions[] = ['label' => 'Sign in to view my timer', 'url' => 'index.php?page=connexion'];
                    $actions[] = ['label' => '30s Eligibility Check', 'url' => 'index.php?page=eligibilite'];
                } else {
                    $answer = 'Le temps écoulé depuis votre dernier don et le compte à rebours en direct des 12 semaines s’affichent dans « Mes dons » (Mes participations) et dans « Mes examens » une fois connecté.';
                    $steps = [
                        'Connectez-vous à votre compte donneur.',
                        'Ouvrez « Mes dons » dans la barre de navigation.',
                        'Le chronomètre de récupération (12 semaines) et la date exacte de votre prochain don s’affichent automatiquement.',
                    ];
                    $actions[] = ['label' => 'Se connecter', 'url' => 'index.php?page=connexion'];
                    $actions[] = ['label' => 'Test d’éligibilité (30s)', 'url' => 'index.php?page=eligibilite'];
                }
            }
        }
        // 2. Intent: Open blood drives / Collectes ouvertes (FR + EN)
        elseif (preg_match('/(collecte|blood drive|open drive|donate blood|donner mon sang|où donner|ou donner|quelles collectes)/u', $low)) {
            $cols = $db->query("SELECT id, titre, ville, adresse, debut, fin FROM collectes WHERE statut='PUBLIEE' AND fin >= NOW() ORDER BY debut ASC LIMIT 6")->fetchAll();
            if ($cols) {
                $lines = [];
                foreach ($cols as $c) {
                    $dStart = date('d/m/Y', strtotime((string)$c['debut']));
                    $dEnd = date('d/m/Y', strtotime((string)$c['fin']));
                    $when = ($dStart === $dEnd) ? "le {$dStart}" : "du {$dStart} au {$dEnd}";
                    $lines[] = "{$c['titre']} ({$c['ville']}, {$when})";
                    $actions[] = [
                        'label' => ($isEn ? 'Book · ' : 'Réserver · ') . $c['titre'],
                        'url' => 'index.php?page=collecte&id=' . (int)$c['id'],
                    ];
                }
                $answer = $isEn
                    ? count($cols) . ' open blood drive(s) right now: ' . implode(' ; ', $lines) . '.'
                    : count($cols) . ' collecte(s) de sang ouverte(s) actuellement : ' . implode(' ; ', $lines) . '.';
            } else {
                $answer = $isEn
                    ? 'There are currently no active published blood drives.'
                    : 'Aucune collecte de sang publiée n’est ouverte en ce moment.';
            }
            $actions[] = ['label' => $isEn ? 'All blood drives' : 'Toutes les collectes', 'url' => 'index.php?page=collectes'];
            $actions[] = ['label' => $isEn ? 'Open Map' : 'Voir sur la Carte', 'url' => 'index.php?page=carte'];
        }
        // 3. Intent: Biometrics / Face ID / Touch ID / 2FA / Password / Security (FR + EN)
        elseif (preg_match('/(face\s*id|biometr|camera|visage|empreinte|fingerprint|touch\s*id|windows hello|passkey|2fa|authenticator|mot de passe|password|security|s[ée]curit[ée])/u', $low)) {
            if (preg_match('/(mot de passe|password|oubli|forgot|reset|sms)/u', $low)) {
                $answer = $isEn
                    ? 'You can reset a forgotten password by Email link (SHA-256, 30 min) or by 6-digit SMS OTP code on the Password Recovery page.'
                    : 'Vous pouvez réinitialiser votre mot de passe par lien e-mail sécurisé ou par code SMS à 6 chiffres.';
                $actions[] = ['label' => $isEn ? 'Reset password' : 'Mot de passe oublié', 'url' => 'index.php?page=mot-de-passe-oublie'];
            } else {
                $answer = $isEn
                    ? 'BloodLink supports both Live Camera Face ID (works on any PC webcam or phone camera) and built-in Touch ID / Fingerprint / Windows Hello, plus 2FA Authenticator in your Profile.'
                    : 'BloodLink propose deux options dans votre Profil : Face ID par caméra (fonctionne directement avec la webcam du PC ou du téléphone) et le capteur intégré (Touch ID / Empreinte / Windows Hello), ainsi que la 2FA.';
                $steps = $isEn
                    ? ['Sign in and open your Profile.', 'Click "Enregistrer mon visage (Face ID Caméra)" or activate your device sensor.', 'Next time on the Login page, click "Face ID (Caméra)" to sign in hands-free.']
                    : ['Connectez-vous puis ouvrez votre Profil.', 'Cliquez sur « Enregistrer mon visage (Face ID Caméra) » ou activez le capteur de l’appareil.', 'Sur la page Connexion, cliquez ensuite sur « Face ID (Caméra) » pour vous connecter instantanément.'];
                $actions[] = ['label' => $isEn ? 'Open Profile Security' : 'Configurer dans mon Profil', 'url' => 'index.php?page=profil'];
                $actions[] = ['label' => $isEn ? 'Login Page' : 'Page Connexion', 'url' => 'index.php?page=connexion'];
            }
        }
        // 4. Intent: QR Code / Donor Card / PDF / Certificate
        elseif (preg_match('/(\bqr\b|carte donneur|donor card|attestation|certificate|pdf)/u', $low)) {
            $answer = $isEn
                ? 'Your Donor QR Card and downloadable official PDF card are available on the "Mon QR" page (and remain accessible offline once visited). Donation certificates can be printed from "Mes examens".'
                : 'Votre Carte QR donneur et sa version PDF imprimable sont disponibles dans « Mon QR » (accessible même hors-ligne). Vos attestations de don sont téléchargeables dans « Mes examens ».';
            $actions[] = ['label' => $isEn ? 'My QR Card' : 'Ma carte QR', 'url' => 'index.php?page=mon-qr'];
            $actions[] = ['label' => $isEn ? 'My Certificates' : 'Mes examens & attestations', 'url' => 'index.php?page=mes-examens'];
        }
        // 5. Intent: Eligibility check / RapidPass
        elseif (preg_match('/(eligib|éligib|am i eligible|can i give|apte|rapidpass|quiz|poids|weight|age)/u', $low)) {
            $answer = $isEn
                ? 'To donate blood: age 18–65, weight 50 kg+, good health today, and 12 weeks since your last donation. Take the 30-second RapidPass check to verify before arriving.'
                : 'Conditions principales : avoir 18 à 65 ans, peser au moins 50 kg, être en bonne santé et respecter 12 semaines entre deux dons. Faites le pré-contrôle RapidPass en 30 secondes.';
            $actions[] = ['label' => 'RapidPass (30s)', 'url' => 'index.php?page=eligibilite'];
            $actions[] = ['label' => $isEn ? 'Open Blood Drives' : 'Collectes ouvertes', 'url' => 'index.php?page=collectes'];
        }
        // 6. Intent: SOS Alerts & Blood Compatibility
        elseif (preg_match('/(sos|urgence|urgent|emergency|compatib|receveur|penurie|pénurie)/u', $low) || $detectedBlood !== null) {
            $sosRows = $db->query("SELECT id, lieu, ville, groupe_receveur FROM alertes_sos WHERE supprime_le IS NULL AND expire_le > NOW() ORDER BY cree_le DESC LIMIT 5")->fetchAll();
            if ($detectedBlood) {
                $canSave = [];
                foreach (SosController::GROUPES as $rec) {
                    if (in_array($detectedBlood, SosController::compatibles($rec), true)) $canSave[] = $rec;
                }
                $answer = $isEn
                    ? "Donors with blood type {$detectedBlood} can donate red blood cells to: " . implode(', ', $canSave) . '. '
                    : "Un donneur {$detectedBlood} peut donner ses globules rouges aux receveurs : " . implode(', ', $canSave) . '. ';
            }
            if ($sosRows) {
                $lines = [];
                foreach ($sosRows as $a) {
                    $lines[] = "{$a['groupe_receveur']} — {$a['lieu']} ({$a['ville']})";
                    $actions[] = ['label' => "Itinéraire · {$a['lieu']}", 'url' => 'index.php?page=carte&focus=sos-' . (int)$a['id']];
                }
                $answer .= ($isEn ? count($sosRows) . ' active SOS alert(s): ' : count($sosRows) . ' alerte(s) SOS active(s) : ') . implode(' ; ', $lines) . '.';
            } else {
                $answer .= $isEn ? 'No emergency SOS alert is active right now.' : 'Aucune alerte SOS urgente n’est active en ce moment.';
            }
            $actions[] = ['label' => $isEn ? 'SOS Alerts' : 'Alertes SOS', 'url' => 'index.php?page=sos'];
            $actions[] = ['label' => $isEn ? 'Publish SOS' : 'Publier un SOS', 'url' => 'index.php?page=sos-nouveau'];
        }
        // 7. Intent: Pharmacies & Medications
        elseif (preg_match('/(pharmacie|pharmacy|medicament|médicament|medicine|drug|garde|duty|ordonnance)/u', $low)) {
            $pharms = $db->query(
                "SELECT e.nom, e.ville,
                        (SELECT COUNT(*) FROM gardes_pharmacie g WHERE g.etablissement_id = e.id AND g.end_date >= CURDATE()) AS garde
                 FROM etablissements_sante e WHERE e.type = 'pharmacie' ORDER BY garde DESC, e.nom ASC LIMIT 4"
            )->fetchAll();
            $list = array_map(static fn(array $p): string => $p['nom'] . ' (' . $p['ville'] . ((int)$p['garde'] > 0 ? ($isEn ? ' · on duty' : ' · de garde') : '') . ')', $pharms);
            $answer = $pharms
                ? ($isEn ? 'Registered pharmacies: ' : 'Pharmacies disponibles : ') . implode(', ', $list) . '.'
                : ($isEn ? 'Browse on-duty pharmacies and medicine availability.' : 'Consultez les pharmacies de garde et la disponibilité des médicaments.');
            $actions[] = ['label' => $isEn ? 'Pharmacies & Duty' : 'Pharmacies & Gardes', 'url' => 'index.php?page=pharmacies'];
            $actions[] = ['label' => $isEn ? 'View on Map' : 'Carte GPS', 'url' => 'index.php?page=carte'];
        }
        // 8. Intent: Laboratories & Lab Tests
        elseif (preg_match('/(labo|laboratory|analyse|test|bilan|compte rendu|glyc|nfs|blood test)/u', $low)) {
            $an = $db->query("SELECT nom, prix, delai_heures FROM analyse_medicale ORDER BY nom ASC LIMIT 4")->fetchAll();
            $list = array_map(static fn(array $a): string => "{$a['nom']} ({$a['prix']} DT, {$a['delai_heures']}h)", $an);
            $answer = $an
                ? ($isEn ? 'Available lab analyses: ' : 'Analyses médicales au catalogue : ') . implode(' ; ', $list) . '.'
                : ($isEn ? 'Browse the lab test catalog and request home or lab sampling.' : 'Parcourez le catalogue des analyses et réservez un prélèvement.');
            $actions[] = ['label' => $isEn ? 'Lab Catalog' : 'Laboratoires & Analyses', 'url' => 'index.php?page=laboratoires'];
        }
        // 9. Intent: Doctors & Appointments
        elseif (preg_match('/(rendez|rdv|appointment|doctor|medecin|médecin|docteur|praticien|specialiste|spécialiste|book.*visit)/u', $low)) {
            $prats = $db->query("SELECT prenom, nom, specialite FROM praticiens ORDER BY nom ASC LIMIT 4")->fetchAll();
            $list = array_map(static fn(array $p): string => "Dr {$p['prenom']} {$p['nom']} ({$p['specialite']})", $prats);
            $answer = $prats
                ? ($isEn ? 'Available practitioners: ' : 'Praticiens disponibles : ') . implode(', ', $list) . '.'
                : ($isEn ? 'Book an appointment online with a practitioner.' : 'Prenez rendez-vous en ligne avec un praticien.');
            $actions[] = ['label' => $isEn ? 'Book Appointment' : 'Prendre rendez-vous', 'url' => 'index.php?page=rendez-vous'];
        }
        // 10. Intent: Map / GPS / Compass / Hospitals / Directory
        elseif (preg_match('/(carte|map|gps|boussole|compass|direction|itineraire|itinéraire|route|hopital|hôpital|hospital|clinique|clinic|annuaire|directory)/u', $low)) {
            $answer = $isEn
                ? 'The Interactive Map displays blood drives, SOS alerts, hospitals, pharmacies, and labs with OSRM turn-by-turn directions and a live phone compass arrow.'
                : 'La Carte interactive regroupe collectes, SOS, hôpitaux, pharmacies et laboratoires avec itinéraire OSRM et guidage boussole sur téléphone.';
            $actions[] = ['label' => $isEn ? 'Open GPS Map' : 'Ouvrir la Carte', 'url' => 'index.php?page=carte'];
            $actions[] = ['label' => $isEn ? 'Medical Directory' : 'Annuaire médical', 'url' => 'index.php?page=annuaire'];
        }
        // 11. Intent: Leaderboard / Teams / Badges / Impact
        elseif (preg_match('/(classement|leaderboard|equipe|équipe|team|badge|vies|lives saved|impact)/u', $low)) {
            $totalDons = (int)$db->query('SELECT COUNT(*) FROM dons_sang')->fetchColumn();
            $vies = $totalDons * 3;
            $answer = $isEn
                ? "BloodLink donors have completed {$totalDons} validated donation(s) (up to {$vies} lives saved). Join a campus/company team and view badges on the Leaderboard."
                : "{$totalDons} don(s) validé(s) sur BloodLink (jusqu’à {$vies} vies sauvées). Rejoignez une équipe et découvrez vos badges sur le Classement.";
            $actions[] = ['label' => $isEn ? 'Leaderboard & Teams' : 'Classement & Équipes', 'url' => 'index.php?page=classement'];
        }
        // 12. Smart Cross-Module Search Fallback (instead of blindly dumping collectes!)
        else {
            $quick = $this->rechercheRapide($q);
            if (!empty($quick['results'])) {
                $lines = [];
                foreach (array_slice($quick['results'], 0, 4) as $hit) {
                    $lines[] = "{$hit['cat']} : {$hit['title']} ({$hit['sub']})";
                    $actions[] = ['label' => $hit['title'], 'url' => $hit['url']];
                }
                $answer = ($isEn ? 'Here is what I found in BloodLink: ' : 'Voici ce que j’ai trouvé dans BloodLink : ') . implode(' ; ', $lines) . '.';
            } else {
                $answer = $isEn
                    ? 'I can help you navigate any part of BloodLink: open blood drives, your 12-week donation recovery timer, SOS emergencies, GPS map & compass, doctor appointments, on-duty pharmacies, or lab tests.'
                    : 'Je peux vous orienter vers chaque service BloodLink : collectes ouvertes, délai de 12 semaines après un don, alertes SOS, carte GPS, rendez-vous médicaux, pharmacies de garde ou analyses labo.';
                $actions[] = ['label' => $isEn ? 'Open Blood Drives' : 'Collectes ouvertes', 'url' => 'index.php?page=collectes'];
                $actions[] = ['label' => $isEn ? 'GPS Map' : 'Carte GPS', 'url' => 'index.php?page=carte'];
                $actions[] = ['label' => $isEn ? 'Doctors & Appointments' : 'Rendez-vous', 'url' => 'index.php?page=rendez-vous'];
                $actions[] = ['label' => $isEn ? 'Pharmacies' : 'Pharmacies', 'url' => 'index.php?page=pharmacies'];
            }
        }

        $source = 'mysql-local';
        $cfgFile = __DIR__ . '/../config/config.local.json';
        if (is_file($cfgFile)) {
            $cfg = json_decode((string)file_get_contents($cfgFile), true);
            $geminiKey = trim((string)($cfg['gemini_api_key'] ?? ''));
            if ($geminiKey !== '' && function_exists('curl_init')) {
                $llmText = $this->callGemini($geminiKey, $q, $answer, $isEn);
                if ($llmText !== null) {
                    $answer = $llmText;
                    $source = 'gemini-2.5-flash';
                }
            }
        }

        return [
            'ok' => true,
            'answer' => $answer,
            'steps' => $steps,
            'actions' => array_slice($actions, 0, 4),
            'source' => $source,
        ];
    }

    private function callGemini(string $apiKey, string $question, string $dbContext, bool $isEn): ?string
    {
        $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . urlencode($apiKey));
        if (!$ch) return null;
        $langRule = $isEn ? 'Reply concisely in English.' : 'Réponds de façon concise en français.';
        $prompt = "You are the BloodLink Tunisia healthcare assistant (blood drives, SOS alerts, medical directory, appointments, pharmacies, labs). {$langRule} Ground your answer strictly in this live MySQL context: {$dbContext}\nUser question: {$question}";
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode(['contents' => [['parts' => [['text' => $prompt]]]]]),
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code !== 200 || !is_string($raw)) return null;
        $json = json_decode($raw, true);
        $text = trim((string)($json['candidates'][0]['content']['parts'][0]['text'] ?? ''));
        return $text !== '' ? $text : null;
    }
}
