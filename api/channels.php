<?php
header('Content-Type: application/json; charset=utf-8');

$config = require __DIR__ . '/../config.php';
require __DIR__ . '/../lib/ami.php';
require __DIR__ . '/../lib/util.php';

// opcional: corta caché
header('Cache-Control: no-store');

$host   = $config['ami']['host'];
$port   = $config['ami']['port'];
$user   = $config['ami']['user'];
$secret = $config['ami']['secret'];

try {
    $sock = ami_connect($host, $port, $user, $secret);
    ami_send_action($sock, ['Action' => 'CoreShowChannels']);
    $events = ami_read_until_event($sock, 'CoreShowChannelsComplete');
    ami_logout($sock);

    $rows = [];
    foreach ($events as $ev) {
        if (($ev['Event'] ?? '') !== 'CoreShowChannel') continue;
        $channel = $ev['Channel'] ?? '';
        if (!matches_channel($channel, $config)) continue;

        $rows[] = [
            'channel'  => $channel,
            'state'    => $ev['ChannelStateDesc'] ?? '',
            'cid'      => $ev['CallerIDNum'] ?? '',
            'clid'     => $ev['CallerIDName'] ?? '',
            'peer'     => $ev['ConnectedLineNum'] ?? '',
            'app'      => $ev['Application'] ?? '',
            'bridged'  => $ev['BridgedChannel'] ?? '',
            'uid'      => $ev['Uniqueid'] ?? '',
        ];
    }

    echo json_encode(['ok' => true, 'rows' => $rows], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}

