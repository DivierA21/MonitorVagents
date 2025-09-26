<?php
// ini_set('display_errors','1'); error_reporting(E_ALL);

/* 1) Adoptar la sesión del panel Issabel */
$hasIssabelSession = false;
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
foreach (array_keys($_COOKIE) as $ckname) {
  if (stripos($ckname,'issabel')!==false || stripos($ckname,'elastix')!==false || $ckname==='PHPSESSID') {
    if (!empty($_COOKIE[$ckname])) {
      session_name($ckname);
      @session_id($_COOKIE[$ckname]);
      @session_start();
      if (!empty($_SESSION['issabel_user'])) { $hasIssabelSession = true; break; }
      if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    }
  }
}
if (!$hasIssabelSession) { @session_start(); $hasIssabelSession = !empty($_SESSION['issabel_user']); }

/* 2) Exigir sesión Issabel (sin login al panel ⇒ 403) */
if (!$hasIssabelSession) {
  http_response_code(403);
  header('Content-Type: text/plain; charset=utf-8');
  exit('Acceso Denegado');
}

/* 3) Exigir que venga embebida en el panel (iframe del mismo host) */
$requireIframe = true;
if ($requireIframe) {
  $isIframe = false;
  if (!empty($_SERVER['HTTP_SEC_FETCH_DEST']) && strtolower($_SERVER['HTTP_SEC_FETCH_DEST']) === 'iframe') $isIframe = true;
  if (!$isIframe && !empty($_SERVER['HTTP_REFERER'])) {
    $ref  = parse_url($_SERVER['HTTP_REFERER']);
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if (!empty($ref['host']) && strcasecmp($ref['host'], $host) === 0) $isIframe = true;
  }
  if (!$isIframe) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Acceso Denegado');
  }
}

/* 4) Permitir embeber dentro del panel */
header('X-Frame-Options: SAMEORIGIN');
header("Content-Security-Policy: frame-ancestors 'self'");

