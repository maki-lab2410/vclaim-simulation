<?php
/**
 * Environment & Configuration Loader for VClaim Simulation.
 * Reads optional .env file in project root; falls back to sensible zero-config defaults.
 */
declare(strict_types=1);

function vclaim_load_env(string $envFile): array {
    $env = [];
    if (!is_file($envFile) || !is_readable($envFile)) {
        return $env;
    }
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        $pos = strpos($line, '=');
        if ($pos === false) continue;
        $k = trim(substr($line, 0, $pos));
        $v = trim(substr($line, $pos + 1));
        if ((str_starts_with($v, '"') && str_ends_with($v, '"')) || (str_starts_with($v, "'") && str_ends_with($v, "'"))) {
            $v = substr($v, 1, -1);
        }
        $env[$k] = $v;
    }
    return $env;
}

function vclaim_cfg(?string $key = null, $default = null) {
    static $cfg = null;
    if ($cfg === null) {
        $root = dirname(__DIR__);
        $env = vclaim_load_env($root . '/.env');
        $get = static function (string $k, $def = '') use ($env) {
            if (array_key_exists($k, $env)) return $env[$k];
            $gv = getenv($k);
            return ($gv !== false && $gv !== '') ? $gv : $def;
        };

        $defaultStoreDir = is_dir('/var/lib/bpjs-mock') && is_writable('/var/lib/bpjs-mock')
            ? '/var/lib/bpjs-mock'
            : $root . '/data';

        $cfg = [
            'APP_RS_NAME'       => $get('APP_RS_NAME', 'RS SIMULASI PRAKTIKUM'),
            'APP_SUBTITLE'      => $get('APP_SUBTITLE', 'Simulasi BPJS VClaim • Lab Rekam Medis'),
            'APP_KODERS'        => $get('APP_KODERS', '1801R001'),
            'STORE_DIR'         => rtrim($get('STORE_DIR', $defaultStoreDir), '/'),
            'VCLAIM_CONS_ID'    => $get('VCLAIM_CONS_ID', '12345'),
            'VCLAIM_SECRET'     => $get('VCLAIM_SECRET', 'secret-vclaim-simulasi'),
            'VCLAIM_USER_KEY'   => $get('VCLAIM_USER_KEY', 'userkey-vclaim-simulasi'),
            'VCLAIM_STRICT_KEY' => strtolower($get('VCLAIM_STRICT_KEY', 'false')) === 'true',
            'DEMO_USER'         => $get('DEMO_USER', 'vclaim'),
            'DEMO_PASS'         => $get('DEMO_PASS', 'vclaim123'),
            'ADMIN_USER'        => $get('ADMIN_USER', 'admin'),
            'ADMIN_PASS'        => $get('ADMIN_PASS', 'admin123'),
            // Patient lookup adapter: none | simgos | khanza | mlite
            'PATIENT_SOURCE'    => strtolower($get('PATIENT_SOURCE', 'none')),
            'DB_HOST'           => $get('DB_HOST', '127.0.0.1'),
            'DB_PORT'           => $get('DB_PORT', '3306'),
            'DB_NAME'           => $get('DB_NAME', ''),
            'DB_USER'           => $get('DB_USER', ''),
            'DB_PASS'           => $get('DB_PASS', ''),
            // Optional SOPAN SSO config file path (leave empty to hide SOPAN button)
            'SOPAN_SSO_CONF'    => $get('SOPAN_SSO_CONF', is_readable('/etc/simgos/sopan-sso.conf') ? '/etc/simgos/sopan-sso.conf' : ''),
            'SIMGOS_LOCAL_PHP'  => $get('SIMGOS_LOCAL_PHP', '/var/www/html/production/webapps/webservice/config/autoload/local.php'),
        ];
    }
    if ($key === null) return $cfg;
    return $cfg[$key] ?? $default;
}
