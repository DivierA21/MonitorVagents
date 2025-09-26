<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); exit('Método no permitido');
}

$config = require __DIR__ . '/../config.php';
require __DIR__ . '/../lib/ami.php';
require __DIR__ . '/../lib/util.php';

$host   = $config['ami']['host'];
$port   = $config['ami']['port'];
$user   = $config['ami']['user'];
$secret = $config['ami']['secret'];

$context  = $config['transfer']['context']  ?? 'from-internal';
$priority = (int)($config['transfer']['priority'] ?? 1);

$channel = trim($_POST['channel'] ?? '');
$dest    = sanitize_digits(trim($_POST['transfer_exten'] ?? ''));

if ($channel === '' || $dest === '') {
    http_response_code(400); exit('Faltan parámetros.');
}
if (!matches_channel($channel, $config)) {
    http_response_code(400); exit('Canal no permitido por filtros.');
}

try {
    $sock = ami_connect($host, $port, $user, $secret);
    ami_send_action($sock, [
        'Action'   => 'Redirect',
        'Channel'  => $channel,
        'Context'  => $context,
        'Exten'    => $dest,
        'Priority' => (string)$priority,
    ]);
    ami_logout($sock);
    echo "OK";
} catch (Throwable $e) {
    http_response_code(500); echo 'Error AMI: ' . $e->getMessage();
}

