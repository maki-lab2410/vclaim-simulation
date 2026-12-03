<?php
/**
 * SOPAN SSO handler for VirtualClaim Web (/vclaim/sso.php).
 * Reuses /etc/simgos/sopan-sso.conf (same host/client allowlist as SIMGOS).
 */
declare(strict_types=1);

session_name('VCLAIM_SIM_SESSION');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/vclaim/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require_once __DIR__ . '/lib/config.php';

$confPath = (string)vclaim_cfg('SOPAN_SSO_CONF', '');
$cfg = ($confPath !== '' && is_readable($confPath)) ? parse_ini_file($confPath) : false;
if (!$cfg) {
    http_response_code(500);
    echo 'Konfigurasi SSO SOPAN tidak ditemukan.';
    exit;
}

$scheme = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
    || (!empty($_SERVER['HTTP_HOST']) && !filter_var(explode(':', $_SERVER['HTTP_HOST'])[0], FILTER_VALIDATE_IP))
    ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
$callbackUrl = $scheme . '://' . $host . '/vclaim/sso.php';

// Step 0: auto-login directly from an active SIMGOS session (same origin)
if (isset($_GET['action']) && $_GET['action'] === 'from_simgos') {
    $cookieHeader = $_SERVER['HTTP_COOKIE'] ?? '';
    if ($cookieHeader !== '') {
        $ch = curl_init('http://127.0.0.1/webservice/authentication/isAuthenticate');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Cookie: ' . $cookieHeader],
            CURLOPT_TIMEOUT => 5,
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $info = $resp ? json_decode($resp, true) : null;
        if ($code === 200 && !empty($info['success']) && !empty($info['data'])) {
            $u = $info['data'];
            $login = (string)($u['LOGIN'] ?? $u['ID'] ?? 'simgos');
            $inferredRole = ($login === 'admin') ? 'admin' : (preg_match('/^D\d{2}\./i', $login) ? 'mahasiswa' : 'dosen');
            $_SESSION['vclaim_user'] = [
                'username' => $login,
                'nama' => $u['NAME'] ?? $u['NAMA'] ?? $login,
                'role' => $inferredRole,
                'via' => 'simgos',
            ];
            $_SESSION['disclaimer_ok'] = true;
            header('Location: /vclaim/');
            exit;
        }
    }
    header('Location: /vclaim/');
    exit;
}

// Step 1: initiate login redirect to SOPAN
if (isset($_GET['action']) && $_GET['action'] === 'login') {
    $state = bin2hex(random_bytes(16));
    $_SESSION['sso_state'] = $state;
    $params = http_build_query([
        'client_id' => $cfg['client_id'],
        'redirect_uri' => $callbackUrl,
        'state' => $state,
        'prompt' => 'login',
    ]);
    header('Location: ' . $cfg['authorize_url'] . '?' . $params);
    exit;
}

// Step 2: callback from SOPAN with ?code=...
$code  = $_GET['code']  ?? '';
$state = $_GET['state'] ?? '';
if ($code === '') {
    header('Location: /vclaim/?err=sso_missing_code');
    exit;
}
if (!empty($_SESSION['sso_state']) && $state !== '' && !hash_equals($_SESSION['sso_state'], $state)) {
    header('Location: /vclaim/?err=sso_state_mismatch');
    exit;
}
unset($_SESSION['sso_state']);

$payload = json_encode([
    'code' => $code,
    'client_id' => $cfg['client_id'],
    'client_secret' => $cfg['client_secret'],
    'redirect_uri' => $callbackUrl,
]);

$ch = curl_init($cfg['verify_url']);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => (int)($cfg['timeout'] ?? 10),
]);
$resp = curl_exec($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$data = $resp ? json_decode($resp, true) : null;
$user = $data['user'] ?? $data['data'] ?? null;
$isOk = is_array($data) && (($data['status'] ?? '') === 'success' || !empty($data['valid']) || !empty($data['success']));
if ($httpCode !== 200 || !$isOk || !is_array($user)) {
    header('Location: /vclaim/?err=sso_verify_failed');
    exit;
}

$_SESSION['vclaim_user'] = [
    'username' => $user['username'] ?? $user['nim'] ?? 'user',
    'nama' => $user['nama'] ?? $user['name'] ?? ($user['username'] ?? 'User SOPAN'),
    'role' => $user['role'] ?? 'mahasiswa',
    'via' => 'sopan',
];
$_SESSION['disclaimer_ok'] = false;

header('Location: /vclaim/');
exit;
