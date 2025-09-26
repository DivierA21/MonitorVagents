<?php
function ami_connect($host, $port, $user, $secret) {
    $sock = fsockopen($host, $port, $errno, $errstr, 5);
    if (!$sock) throw new Exception("No se pudo conectar a AMI: $errstr ($errno)");
    stream_set_timeout($sock, 2);

    $msg = "Action: Login\r\nUsername: $user\r\nSecret: $secret\r\nEvents: on\r\n\r\n";
    fwrite($sock, $msg);

    $resp = '';
    while (!feof($sock)) {
        $line = fgets($sock, 4096);
        if ($line === false) break;
        $resp .= $line;
        if (rtrim($line) === '') break;
        if (stripos($resp, "Message: Authentication accepted") !== false) break;
        if (stripos($resp, "Message: Authentication failed") !== false) {
            fclose($sock);
            throw new Exception("AMI autenticación falló");
        }
    }
    return $sock;
}

function ami_send_action($sock, array $fields) {
    $msg = '';
    foreach ($fields as $k => $v) $msg .= $k . ": " . $v . "\r\n";
    $msg .= "\r\n";
    fwrite($sock, $msg);
}

function ami_read_until_event($sock, $endEventName) {
    $events  = [];
    $current = [];
    while (!feof($sock)) {
        $line = fgets($sock, 4096);
        if ($line === false) break;
        $line = rtrim($line, "\r\n");
        if ($line === '') {
            if (!empty($current)) {
                $events[] = $current;
                if (isset($current['Event']) && $current['Event'] === $endEventName) break;
                $current = [];
            }
            continue;
        }
        $pos = strpos($line, ':');
        if ($pos !== false) {
            $key = trim(substr($line, 0, $pos));
            $val = trim(substr($line, $pos + 1));
            $current[$key] = $val;
        }
    }
    return $events;
}

function ami_logout($sock) {
    if (is_resource($sock)) {
        fwrite($sock, "Action: Logoff\r\n\r\n");
        fclose($sock);
    }
}

