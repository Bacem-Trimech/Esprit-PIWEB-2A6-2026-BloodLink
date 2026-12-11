<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/Service/Securite.php';
require_once __DIR__ . '/Service/TempsReel.php';

demarrerSession();
$currentUser = utilisateur();
$role = $currentUser['role'] ?? null;

// Libère immédiatement le verrou de session PHP pour ne jamais bloquer la navigation
session_write_close();

header('Content-Type: text/event-stream; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');

if (function_exists('apache_setenv')) {
    @apache_setenv('no-gzip', '1');
}
@ini_set('zlib.output_compression', '0');
while (ob_get_level() > 0) {
    ob_end_flush();
}
@set_time_limit(22);

$lastId = isset($_SERVER['HTTP_LAST_EVENT_ID']) && ctype_digit((string)$_SERVER['HTTP_LAST_EVENT_ID'])
    ? (int)$_SERVER['HTTP_LAST_EVENT_ID']
    : (isset($_GET['last_id']) && ctype_digit((string)$_GET['last_id']) ? (int)$_GET['last_id'] : -1);

if ($lastId < 0) {
    $lastId = TempsReel::dernierId();
    echo "retry: 3000\n";
    echo "event: ready\n";
    echo 'data: ' . json_encode(['last_id' => $lastId], JSON_UNESCAPED_UNICODE) . "\n\n";
    flush();
} else {
    echo "retry: 3000\n";
    flush();
}

$deadline = microtime(true) + 14.0;
while (microtime(true) < $deadline) {
    if (connection_aborted()) {
        break;
    }
    try {
        $events = TempsReel::depuis($lastId, $role);
        foreach ($events as $ev) {
            $lastId = (int)$ev['id'];
            echo "id: {$lastId}\n";
            echo "event: bloodlink\n";
            echo 'data: ' . json_encode($ev, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
            flush();
        }
    } catch (Throwable) {
        break;
    }
    usleep(1000000); // 1s
}

echo ": keepalive\n\n";
flush();
