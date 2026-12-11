<?php
declare(strict_types=1);

final class Moderation
{
    private const BAD_WORDS = [
        'merde','putain','connard','salope','encule','fdp','ntm','batard','fuck','shit','bitch','asshole','spam','viagra','casino','crypto','free money',
        'zebi','nayek','kahba','mnayek','kalb','7ayawan','tahan'
    ];

    public static function verifierTexte(string $texte): ?string
    {
        $clean = mb_strtolower(trim($texte));
        if ($clean === '') return null;

        // Détecte répétitions abusives / spam (ex: aaaaaaaa ou !!!!!!!)
        if (preg_match('/(.)\1{7,}/u', $clean)) {
            return 'Contenu bloqué par la modération anti-spam (caractères répétitifs détectés).';
        }
        // Détecte URLs promotionnelles suspectes dans un message SOS
        if (preg_match('/https?:\/\/|www\.|bit\.ly|t\.me\//i', $clean)) {
            return 'Les liens externes ne sont pas autorisés dans les messages d’urgence SOS.';
        }
        foreach (self::BAD_WORDS as $word) {
            if (preg_match('/\b' . preg_quote($word, '/') . '\b/u', $clean)) {
                return 'Contenu inapproprié détecté par la modération automatique. Veuillez reformuler votre message.';
            }
        }
        return null;
    }
}
