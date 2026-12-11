<?php
declare(strict_types=1);

final class CarteController
{
    private const COORDS_TUNISIE = [
        'charles nicolle' => [36.8017, 10.1605],
        'la rabta' => [36.8034, 10.1563],
        'habib thameur' => [36.7918, 10.1753],
        'aziza othmana' => [36.7975, 10.1678],
        'mongi slim' => [36.8855, 10.3195],
        'institut pasteur' => [36.8195, 10.1790],
        'esprit' => [36.8992, 10.1897],
        'el ghazala' => [36.8950, 10.1870],
        'ghazala' => [36.8950, 10.1870],
        'ariana soghra' => [36.8975, 10.1865],
        'habib bourguiba' => [36.7992, 10.1802],
        'centre de transfusion' => [36.8028, 10.1609],
        'cnst' => [36.8028, 10.1609],
        'sahloul' => [35.8367, 10.5931],
        'farhat hached' => [35.8294, 10.6297],
        'la marsa' => [36.8782, 10.3247],
        'carthage' => [36.8528, 10.3233],
        'manouba' => [36.8080, 10.0972],
        'ben arous' => [36.7531, 10.2189],
        'ariana' => [36.8625, 10.1956],
        'tunis' => [36.8065, 10.1815],
        'sousse' => [35.8256, 10.6369],
        'sfax' => [34.7406, 10.7603],
        'monastir' => [35.7643, 10.8113],
        'bizerte' => [37.2744, 9.8739],
        'nabeul' => [36.4561, 10.7376],
        'hammamet' => [36.4000, 10.6167],
        'gabes' => [33.8815, 10.0982],
        'gabès' => [33.8815, 10.0982],
        'kairouan' => [35.6781, 10.0963],
        'gafsa' => [34.4250, 8.7842],
        'medenine' => [33.3549, 10.5055],
        'médenine' => [33.3549, 10.5055],
        'mahdia' => [35.5047, 11.0622],
        'beja' => [36.7256, 9.1817],
        'béja' => [36.7256, 9.1817],
        'jendouba' => [36.5011, 8.7802],
        'kef' => [36.1742, 8.7049],
        'zaghouan' => [36.4029, 10.1429],
        'siliana' => [36.0849, 9.3708],
        'kasserine' => [35.1676, 8.8365],
        'sidi bouzid' => [35.0382, 9.4849],
        'tozeur' => [33.9197, 8.1335],
        'kebili' => [33.7044, 8.9690],
        'tataouine' => [32.9297, 10.4518],
    ];

    public static function resolveCoords(string $text, string $ville, int $seed): array
    {
        $haystack = mb_strtolower($text . ' ' . $ville);
        $base = [36.8065, 10.1815]; // Tunis par défaut
        foreach (self::COORDS_TUNISIE as $needle => $coords) {
            if (str_contains($haystack, $needle)) {
                $base = $coords;
                break;
            }
        }
        // Micro-décalage déterministe (~100-400m) pour éviter que deux marqueurs d'une même ville se superposent
        $angle = (($seed * 137.508) % 360) * M_PI / 180.0;
        $radius = 0.0018 + (($seed % 5) * 0.0009);
        return [
            round($base[0] + sin($angle) * $radius, 5),
            round($base[1] + cos($angle) * $radius, 5),
        ];
    }

    public function points(): array
    {
        $db = connexion();
        $points = [];

        // 1. Collectes de sang actives (BloodLink)
        try {
            $cols = $db->query(
                "SELECT id, titre, ville, adresse, debut, fin
                 FROM collectes
                 WHERE statut = 'PUBLIEE' AND fin >= NOW()
                 ORDER BY debut ASC"
            )->fetchAll();
            foreach ($cols as $c) {
                [$lat, $lng] = self::resolveCoords((string)$c['titre'] . ' ' . (string)$c['adresse'], (string)$c['ville'], 100 + (int)$c['id']);
                $points[] = [
                    'key' => 'collecte-' . (int)$c['id'],
                    'type' => 'collecte',
                    'badge' => 'Collecte de sang',
                    'titre' => (string)$c['titre'],
                    'ville' => (string)$c['ville'],
                    'adresse' => (string)$c['adresse'],
                    'meta' => 'Du ' . date('d/m/Y H:i', strtotime((string)$c['debut'])) . ' au ' . date('d/m/Y H:i', strtotime((string)$c['fin'])),
                    'lat' => $lat,
                    'lng' => $lng,
                    'url' => 'index.php?page=collecte&id=' . (int)$c['id'],
                    'url_label' => 'Réserver un créneau',
                    'urgent' => false,
                ];
            }
        } catch (PDOException) {
        }

        // 2. Alertes SOS actives (BloodLink)
        try {
            $sosRows = $db->query(
                "SELECT id, lieu, ville, groupe_receveur, telephone, message, expire_le
                 FROM alertes_sos
                 WHERE supprime_le IS NULL AND expire_le > NOW()
                 ORDER BY cree_le DESC"
            )->fetchAll();
            foreach ($sosRows as $a) {
                [$lat, $lng] = self::resolveCoords((string)$a['lieu'], (string)$a['ville'], 200 + (int)$a['id']);
                $points[] = [
                    'key' => 'sos-' . (int)$a['id'],
                    'type' => 'sos',
                    'badge' => 'SOS · Groupe ' . (string)$a['groupe_receveur'],
                    'titre' => (string)$a['lieu'] . ' (' . (string)$a['groupe_receveur'] . ')',
                    'ville' => (string)$a['ville'],
                    'adresse' => (string)($a['message'] ?: 'Urgence don de sang — Tél. ' . $a['telephone']),
                    'meta' => 'Tél. ' . (string)$a['telephone'] . ' · Expire ' . date('d/m H:i', strtotime((string)$a['expire_le'])),
                    'groupe' => (string)$a['groupe_receveur'],
                    'telephone' => (string)$a['telephone'],
                    'lat' => $lat,
                    'lng' => $lng,
                    'url' => 'index.php?page=sos',
                    'url_label' => 'Voir les alertes SOS',
                    'urgent' => true,
                ];
            }
        } catch (PDOException) {
        }

        // 3. Établissements de santé (Annuaire, Pharmacies, Laboratoires)
        try {
            $etabs = $db->query(
                "SELECT e.id, e.nom, e.type, e.ville, e.adresse, e.telephone,
                        (SELECT COUNT(*) FROM gardes_pharmacie g WHERE g.etablissement_id = e.id AND g.end_date >= CURDATE()) AS est_garde
                 FROM etablissements_sante e
                 ORDER BY e.nom ASC"
            )->fetchAll();
            foreach ($etabs as $e) {
                $rawType = strtolower((string)$e['type']);
                $cat = match ($rawType) {
                    'pharmacie' => 'pharmacie',
                    'laboratoire' => 'laboratoire',
                    default => 'hopital',
                };
                $badge = match ($cat) {
                    'pharmacie' => ((int)$e['est_garde'] > 0 ? 'Pharmacie de garde' : 'Pharmacie'),
                    'laboratoire' => 'Laboratoire d’analyses',
                    default => ucfirst($rawType ?: 'Établissement'),
                };
                $url = match ($cat) {
                    'pharmacie' => 'index.php?page=pharmacies',
                    'laboratoire' => 'index.php?page=laboratoires',
                    default => 'index.php?page=annuaire-detail&id=' . (int)$e['id'],
                };
                [$lat, $lng] = self::resolveCoords((string)$e['nom'] . ' ' . (string)$e['adresse'], (string)$e['ville'], 300 + (int)$e['id']);
                $points[] = [
                    'key' => 'etab-' . (int)$e['id'],
                    'type' => $cat,
                    'badge' => $badge,
                    'titre' => (string)$e['nom'],
                    'ville' => (string)$e['ville'],
                    'adresse' => (string)$e['adresse'],
                    'meta' => !empty($e['telephone']) ? 'Tél. ' . (string)$e['telephone'] : $badge,
                    'telephone' => (string)($e['telephone'] ?? ''),
                    'lat' => $lat,
                    'lng' => $lng,
                    'url' => $url,
                    'url_label' => 'Ouvrir la fiche',
                    'urgent' => false,
                ];
            }
        } catch (PDOException) {
        }

        return $points;
    }
}
