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

$spyCtx   = $config['spy']['context']   ?? 'app-chanspy-custom';
$spyExten = $config['spy']['exten']     ?? '779';
$spyPrio  = (int)($config['spy']['priority'] ?? 1);
$cid      = $config['spy']['callerid']  ?? 'Espia <777>';
$varName  = $config['spy']['var_name']  ?? 'SPYCHAN';
$dialTech = $config['spy']['dial_tech'] ?? 'SIP';

$channel = trim($_POST['channel'] ?? '');
$spyTo   = trim($_POST['spy_call_channel'] ?? '');

if ($channel === '' || $spyTo === '') {
    http_response_code(400); exit('Faltan parámetros.');
}
if (!matches_channel($channel, $config)) {
    http_response_code(400); exit('Canal no permitido por filtros.');
}

// Permite que el usuario ponga sólo la extensión: "1000" -> "SIP/1000"
if (strpos($spyTo, '/') === false) {
    $spyTo = $dialTech . '/' . sanitize_digits($spyTo);
}

try {
    $sock = ami_connect($host, $port, $user, $secret);
    ami_send_action($sock, [
        'Action'   => 'Originate',
        'Channel'  => $spyTo,
        'Context'  => $spyCtx,
        'Exten'    => $spyExten,
        'Priority' => (string)$spyPrio,
        'CallerID' => $cid,
        'Async'    => 'true',
        'Variable' => $varName . '=' . $channel,
    ]);
    ami_logout($sock);
    echo "OK";
} catch (Throwable $e) {
    http_response_code(500); echo 'Error AMI: ' . $e->getMessage();
}

