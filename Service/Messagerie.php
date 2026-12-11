<?php
declare(strict_types=1);

final class Messagerie
{
    private static function localConfig(): array
    {
        $f = __DIR__ . '/../config/config.local.json';
        if (!is_file($f)) return [];
        $d = json_decode((string)file_get_contents($f), true);
        return is_array($d) ? $d : [];
    }

    public static function envoyerEmail(string $to, string $subject, string $body): array
    {
        $cfg = self::localConfig();
        $from = (string)($cfg['mail_from'] ?? 'no-reply@bloodlink.tn');
        if (!empty($cfg['smtp_enabled'])) {
            $headers = "From: BloodLink <{$from}>\r\nContent-Type: text/plain; charset=UTF-8\r\n";
            if (@mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers)) {
                return ['sent' => true, 'channel' => 'smtp'];
            }
        }
        return ['sent' => false, 'channel' => 'local_preview', 'preview' => $body];
    }

    public static function envoyerSms(string $to, string $body): array
    {
        $cfg = self::localConfig();
        $sid = trim((string)($cfg['twilio_sid'] ?? ''));
        $token = trim((string)($cfg['twilio_token'] ?? ''));
        $from = trim((string)($cfg['twilio_from'] ?? ''));

        if ($sid !== '' && $token !== '' && $from !== '' && function_exists('curl_init')) {
            $ch = curl_init("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json");
            if ($ch) {
                curl_setopt_array($ch, [
                    CURLOPT_POST => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 8,
                    CURLOPT_USERPWD => "{$sid}:{$token}",
                    CURLOPT_POSTFIELDS => http_build_query(['From' => $from, 'To' => $to, 'Body' => $body]),
                ]);
                curl_exec($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($code >= 200 && $code < 300) {
                    return ['sent' => true, 'channel' => 'twilio'];
                }
            }
        }
        return ['sent' => false, 'channel' => 'local_preview', 'preview' => $body];
    }
}
