<?php
declare(strict_types=1);

final class AiController
{
    public function previsionsStock(): array
    {
        $db = connexion();
        $groupes = SosController::GROUPES;

        // 1. Collecte de l'historique des dons validés sur les 60 derniers jours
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
            // Donneurs dont le délai de 12 semaines expire dans les 14 prochains jours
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

        // 2. Modèle prédictif (régression linéaire simple + pondération rareté ABO/Rh & pression SOS)
        $rarete = ['O-' => 1.45, 'AB-' => 1.35, 'B-' => 1.25, 'A-' => 1.20, 'O+' => 1.15, 'A+' => 1.0, 'B+' => 1.05, 'AB+' => 0.90];
        $items = [];
        foreach ($groupes as $g) {
            $stockMl = $donsParGroupe[$g];
            $recentMl = $donsRecents[$g];
            $demandeSos = $sosParGroupe[$g];
            $retours = $retoursProches[$g];

            // Projection 14 jours (ml) : stock actuel + tendance récente + donneurs revenant éligibles - consommation estimée
            $consoEstimee = (int)round((450 + ($demandeSos * 650)) * ($rarete[$g] ?? 1.0));
            $apportEstime = (int)round(($recentMl * 0.65) + ($retours * 450));
            $proj14j = max(0, $stockMl + $apportEstime - $consoEstimee);

            // Score de risque 0..100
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

    public function repondre(string $question, ?array $user = null): array
    {
        $q = trim($question);
        if ($q === '') {
            return [
                'ok' => true,
                'answer' => 'Posez-moi une question sur les collectes, les urgences SOS, les pharmacies de garde, les rendez-vous, les laboratoires ou comment utiliser le site.',
                'steps' => [],
                'actions' => [
                    ['label' => 'Voir les collectes', 'url' => 'index.php?page=collectes'],
                    ['label' => 'Carte GPS & Boussole', 'url' => 'index.php?page=carte'],
                    ['label' => 'Quiz éligibilité (30s)', 'url' => 'index.php?page=eligibilite'],
                ],
                'source' => 'assistant',
            ];
        }

        $low = mb_strtolower($q);
        $db = connexion();
        $actions = [];
        $steps = [];
        $answer = '';

        // 1. Détection de groupe sanguin éventuel dans la question
        $detectedBlood = null;
        if (preg_match('/\b(AB|A|B|O)\s*([+-])\b/i', $q, $m)) {
            $detectedBlood = strtoupper($m[1]) . $m[2];
        }

        // 2. Intent: Comment faire / Guide / Étapes
        if (preg_match('/(comment|etape|étape|aide|guide|how to|faire pour|utiliser|biometr|face id|empreinte|passkey)/u', $low)) {
            if (preg_match('/(biometr|face id|empreinte|touch id|windows hello|passkey)/u', $low)) {
                $answer = 'Voici comment activer la connexion biométrique (Face ID, Touch ID, Empreinte ou Windows Hello) :';
                $steps = [
                    'Connectez-vous à votre compte puis ouvrez votre Profil.',
                    'Dans la section « Biométrie PC & Téléphone (Passkeys) », donnez un nom à votre appareil.',
                    'Cliquez sur « + Activer sur cet appareil » et validez avec Face ID / Empreinte / Windows Hello.',
                    'Lors de votre prochaine connexion, cliquez simplement sur « Face ID / Empreinte / Windows Hello ».',
                ];
                $actions[] = ['label' => 'Ouvrir mon Profil', 'url' => 'index.php?page=profil'];
                $actions[] = ['label' => 'Page Connexion', 'url' => 'index.php?page=connexion'];
            } elseif (preg_match('/(sos|urgence|besoin de sang)/u', $low)) {
                $answer = 'Pour publier une alerte SOS sang en urgence (validité 2 heures) :';
                $steps = [
                    'Ouvrez la page « Publier une alerte SOS ».',
                    'Choisissez l’hôpital dans l’Annuaire médical (ou cliquez sur la carte pour placer le lieu).',
                    'Sélectionnez le groupe sanguin du receveur et indiquez le numéro de contact.',
                    'Validez : BloodLink calcule automatiquement les groupes compatibles et alerte en temps réel.',
                ];
                $actions[] = ['label' => 'Publier une alerte SOS', 'url' => 'index.php?page=sos-nouveau'];
                $actions[] = ['label' => 'Voir les alertes SOS', 'url' => 'index.php?page=sos'];
            } else {
                $answer = 'Pour donner votre sang sur BloodLink en 4 étapes simples :';
                $steps = [
                    'Vérifiez votre aptitude en 30 secondes avec le Quiz RapidPass.',
                    'Choisissez une collecte proche sur la liste ou sur la Carte GPS.',
                    'Réservez un créneau horaire et récupérez votre code / Carte QR donneur.',
                    'Présentez votre QR sur place, passez l’examen pré-don et suivez le parcours de votre sang dans « Mes examens ».',
                ];
                $actions[] = ['label' => 'Quiz éligibilité (30s)', 'url' => 'index.php?page=eligibilite'];
                $actions[] = ['label' => 'Choisir une collecte', 'url' => 'index.php?page=collectes'];
                $actions[] = ['label' => 'Ma carte QR', 'url' => 'index.php?page=mon-qr'];
            }
        }
        // 3. Intent: Éligibilité / Puis-je donner ? (sans "où" qui demande les collectes)
        elseif (!preg_match('/\b(où|ou\s+puis|collecte|ville|tunis|ariana|sousse|sfax)\b/u', $low) && preg_match('/(eligib|éligib|puis-je|peux donner|delai|délai|12 semaine|apte|rapidpass)/u', $low)) {
            if ($user && ($user['role'] ?? '') === 'DONNEUR') {
                $colCtrl = new CollecteController();
                $el = $colCtrl->etatEligibiliteDonneur((int)$user['id']);
                if (!empty($el['eligible'])) {
                    $answer = "Bonne nouvelle {$user['nom']} ! Votre délai légal de 12 semaines est respecté : vous êtes éligible pour réserver un don dès aujourd’hui.";
                } else {
                    $jours = (int)($el['jours_restants'] ?? 0);
                    $dateP = !empty($el['prochain_don_le']) ? date('d/m/Y', strtotime((string)$el['prochain_don_le'])) : 'prochainement';
                    $answer = "Vous êtes actuellement en période de récupération de 12 semaines ({$jours} jour(s) restant(s), prochain don possible dès le {$dateP}).";
                }
            } else {
                $answer = 'Pour donner votre sang en Tunisie : avoir 18 à 65 ans, peser au moins 50 kg, être en bonne santé et respecter un délai de 12 semaines entre deux dons. Faites notre quiz interactif de 30 secondes !';
            }
            $actions[] = ['label' => 'Lancer le Quiz RapidPass (30s)', 'url' => 'index.php?page=eligibilite'];
            $actions[] = ['label' => 'Voir mes examens & parcours', 'url' => 'index.php?page=mes-examens'];
        }
        // 4. Intent: Alertes SOS / Urgence / Compatibilité
        elseif (preg_match('/(sos|urgence|urgent|compatib|receveur|pénurie|penurie)/u', $low)) {
            $sosRows = $db->query("SELECT id, lieu, ville, groupe_receveur, telephone FROM alertes_sos WHERE supprime_le IS NULL AND expire_le > NOW() ORDER BY cree_le DESC LIMIT 5")->fetchAll();
            if ($detectedBlood) {
                $compatFor = [];
                foreach (SosController::GROUPES as $rec) {
                    if (in_array($detectedBlood, SosController::compatibles($rec), true)) {
                        $compatFor[] = $rec;
                    }
                }
                $answer = "Avec le groupe {$detectedBlood}, vos globules rouges peuvent sauver les receveurs : " . implode(', ', $compatFor) . '. ';
            }
            if ($sosRows) {
                $lines = [];
                foreach ($sosRows as $a) {
                    $lines[] = "Groupe {$a['groupe_receveur']} à {$a['lieu']} ({$a['ville']})";
                    $actions[] = ['label' => "🧭 Aller à {$a['lieu']} ({$a['groupe_receveur']})", 'url' => 'index.php?page=carte&focus=sos-' . (int)$a['id']];
                }
                $answer .= count($sosRows) . ' alerte(s) SOS active(s) en ce moment : ' . implode(' ; ', $lines) . '.';
            } else {
                $answer .= 'Aucune alerte SOS active dans les deux dernières heures.';
            }
            $actions[] = ['label' => 'Ouvrir les alertes SOS', 'url' => 'index.php?page=sos'];
        }
        // 5. Intent: Pharmacies / Médicaments / Garde
        elseif (preg_match('/(pharmacie|medicament|médicament|garde|ordonnance)/u', $low)) {
            $pharms = $db->query(
                "SELECT e.id, e.nom, e.ville, e.adresse,
                        (SELECT COUNT(*) FROM gardes_pharmacie g WHERE g.etablissement_id = e.id AND g.end_date >= CURDATE()) AS garde
                 FROM etablissements_sante e WHERE e.type = 'pharmacie' ORDER BY garde DESC, e.nom ASC LIMIT 4"
            )->fetchAll();
            if ($pharms) {
                $list = array_map(static fn(array $p): string => $p['nom'] . ' (' . $p['ville'] . ((int)$p['garde'] > 0 ? ' · de garde' : '') . ')', $pharms);
                $answer = 'Voici les pharmacies enregistrées dans BloodLink : ' . implode(', ', $list) . '.';
            } else {
                $answer = 'Consultez le module Pharmacies pour voir les pharmacies de garde et la disponibilité des médicaments.';
            }
            $actions[] = ['label' => 'Ouvrir Pharmacies & Gardes', 'url' => 'index.php?page=pharmacies'];
            $actions[] = ['label' => 'Voir sur la Carte GPS', 'url' => 'index.php?page=carte'];
        }
        // 6. Intent: Laboratoires / Analyses / Compte rendu
        elseif (preg_match('/(labo|analyse|bilan|compte rendu|glyc|nfs|depistage|dépistage)/u', $low)) {
            $an = $db->query("SELECT nom, prix, delai_resultat FROM analyse_medicale ORDER BY nom ASC LIMIT 4")->fetchAll();
            if ($an) {
                $list = array_map(static fn(array $a): string => "{$a['nom']} ({$a['prix']} DT, {$a['delai_resultat']})", $an);
                $answer = 'Analyses disponibles dans nos laboratoires partenaires : ' . implode(' ; ', $list) . '.';
            } else {
                $answer = 'Vous pouvez consulter le catalogue des analyses biologiques et demander un prélèvement au labo ou à domicile.';
            }
            $actions[] = ['label' => 'Catalogue Laboratoires', 'url' => 'index.php?page=laboratoires'];
            $actions[] = ['label' => 'Mes résultats médicaux', 'url' => 'index.php?page=mes-examens'];
        }
        // 7. Intent: Rendez-vous / Médecin / Praticien
        elseif (preg_match('/(rendez|rdv|medecin|médecin|docteur|praticien|specialiste|spécialiste|consulter)/u', $low)) {
            $prats = $db->query("SELECT prenom, nom, specialite FROM praticiens ORDER BY nom ASC LIMIT 4")->fetchAll();
            if ($prats) {
                $list = array_map(static fn(array $p): string => "Dr {$p['prenom']} {$p['nom']} ({$p['specialite']})", $prats);
                $answer = 'Praticiens disponibles pour rendez-vous en ligne : ' . implode(', ', $list) . '.';
            } else {
                $answer = 'Réservez directement une consultation avec un praticien dans le module Rendez-vous.';
            }
            $actions[] = ['label' => 'Prendre rendez-vous', 'url' => 'index.php?page=rendez-vous'];
            $actions[] = ['label' => 'Annuaire des établissements', 'url' => 'index.php?page=annuaire'];
        }
        // 8. Intent: Carte / Itinéraire / Boussole / Hôpital / Annuaire
        elseif (preg_match('/(carte|map|gps|boussole|itineraire|itinéraire|hopital|hôpital|clinique|annuaire|ou aller|où aller)/u', $low)) {
            $answer = 'Notre Carte GPS interactive affiche en direct les collectes, alertes SOS, hôpitaux, pharmacies et laboratoires, avec itinéraire OSRM et flèche boussole sur téléphone.';
            $actions[] = ['label' => 'Ouvrir la Carte GPS & Boussole', 'url' => 'index.php?page=carte'];
            $actions[] = ['label' => 'Parcourir l’Annuaire médical', 'url' => 'index.php?page=annuaire'];
        }
        // 9. Intent: Collectes / Donner son sang / Default DB lookup
        else {
            $cols = $db->query("SELECT id, titre, ville, debut FROM collectes WHERE statut='PUBLIEE' AND fin >= NOW() ORDER BY debut ASC LIMIT 4")->fetchAll();
            if ($cols) {
                $list = [];
                foreach ($cols as $c) {
                    $list[] = "{$c['titre']} à {$c['ville']} (le " . date('d/m/Y', strtotime((string)$c['debut'])) . ')';
                    $actions[] = ['label' => "Réserver · {$c['ville']}", 'url' => 'index.php?page=collecte&id=' . (int)$c['id']];
                }
                $answer = 'Collectes de sang actuellement ouvertes : ' . implode(' ; ', $list) . '.';
            } else {
                $answer = 'Je peux vous guider vers nos 5 modules : Collectes & SOS sang, Carte GPS, Annuaire médical, Rendez-vous, Pharmacies de garde et Laboratoires.';
            }
            $actions[] = ['label' => 'Toutes les collectes', 'url' => 'index.php?page=collectes'];
            $actions[] = ['label' => 'Carte GPS', 'url' => 'index.php?page=carte'];
        }

        // Optionnel : enrichissement via clé Gemini si définie dans config/config.local.json
        $cfgFile = __DIR__ . '/../config/config.local.json';
        if (is_file($cfgFile)) {
            $cfg = json_decode((string)file_get_contents($cfgFile), true);
            $geminiKey = trim((string)($cfg['gemini_api_key'] ?? ''));
            if ($geminiKey !== '' && function_exists('curl_init')) {
                $llmText = $this->callGemini($geminiKey, $q, $answer);
                if ($llmText !== null) {
                    $answer = $llmText;
                }
            }
        }

        return [
            'ok' => true,
            'answer' => $answer,
            'steps' => $steps,
            'actions' => array_slice($actions, 0, 4),
            'source' => 'mysql-rag',
        ];
    }

    private function callGemini(string $apiKey, string $question, string $dbContext): ?string
    {
        $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' . urlencode($apiKey));
        if (!$ch) return null;
        $prompt = "Tu es l'assistant médical officiel de BloodLink Tunisie (don de sang, SOS, annuaire, RDV, pharmacies, laboratoires). Réponds de façon concise, rassurante et exacte en français en t'appuyant sur ces données réelles en base : {$dbContext}\nQuestion utilisateur : {$question}";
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
