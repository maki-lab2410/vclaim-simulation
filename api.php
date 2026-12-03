<?php
/**
 * JSON API backend for VirtualClaim Web (/vclaim/api.php).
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

require_once __DIR__ . '/lib/store.php';

$action = $_GET['action'] ?? '';
$raw = file_get_contents('php://input') ?: '';
$body = json_decode($raw, true);
if (!is_array($body)) $body = $_POST;

function json_out(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function require_auth(): array {
    if (empty($_SESSION['vclaim_user'])) {
        json_out(['ok' => false, 'message' => 'Sesi berakhir. Silakan login kembali.'], 401);
    }
    return $_SESSION['vclaim_user'];
}

function is_staff(array $user): bool {
    $role = strtolower((string)($user['role'] ?? ''));
    $uname = strtolower((string)($user['username'] ?? ''));
    return in_array($role, ['admin', 'dosen', 'laboran', 'staff'], true) || $uname === 'admin';
}

function require_staff(array $user): void {
    if (!is_staff($user)) {
        json_out(['ok' => false, 'message' => 'Akses ditolak. Fitur ini khusus Dosen, Laboran, atau Admin.'], 403);
    }
}

function require_owner_or_staff(array $user, ?string $createdBy): void {
    if (is_staff($user)) return;
    if ($createdBy !== null && $createdBy !== '' && strcasecmp($createdBy, (string)$user['username']) !== 0) {
        json_out(['ok' => false, 'message' => 'Anda hanya dapat mengubah/menghapus data yang Anda buat sendiri.'], 403);
    }
}

// --- PUBLIC LOGO SERVE ---
if ($action === 'logo_file') {
    $store = vclaim_load_store();
    $b = $store['branding'] ?? [];
    $fname = basename((string)($b['logo_file'] ?? ''));
    $fpath = vclaim_store_dir() . '/' . $fname;
    if ($fname === '' || !is_file($fpath)) {
        http_response_code(404);
        exit;
    }
    $mime = (string)($b['logo_mime'] ?? 'image/png');
    header('Content-Type: ' . $mime);
    header('Cache-Control: public, max-age=3600');
    readfile($fpath);
    exit;
}

// --- AUTH ENDPOINTS ---
if ($action === 'auth_status') {
    if (empty($_SESSION['vclaim_captcha'])) {
        $_SESSION['vclaim_captcha'] = strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 5));
    }
    $u = $_SESSION['vclaim_user'] ?? null;
    $store = vclaim_load_store();
    $b = $store['branding'] ?? [];
    $hasLogo = !empty($b['logo_file']) && is_file(vclaim_store_dir() . '/' . basename((string)$b['logo_file']));
    $sopanConf = (string)vclaim_cfg('SOPAN_SSO_CONF', '');
    json_out([
        'ok' => true,
        'logged_in' => !empty($u),
        'disclaimer_ok' => !empty($_SESSION['disclaimer_ok']),
        'user' => $u,
        'is_staff' => is_array($u) ? is_staff($u) : false,
        'sopan_enabled' => ($sopanConf !== '' && is_readable($sopanConf)),
        'captcha' => $_SESSION['vclaim_captcha'],
        'rs_name' => (string)($b['rs_name'] ?? vclaim_rs_name()),
        'app_subtitle' => (string)($b['app_subtitle'] ?? vclaim_cfg('APP_SUBTITLE')),
        'has_logo' => $hasLogo,
        'logo_url' => $hasLogo ? ('api.php?action=logo_file&v=' . (int)($b['logo_v'] ?? 1)) : '',
        'koders' => vclaim_koders(),
        'integration' => [
            'cons_id' => (string)vclaim_cfg('VCLAIM_CONS_ID'),
            'secret' => (string)vclaim_cfg('VCLAIM_SECRET'),
            'user_key' => (string)vclaim_cfg('VCLAIM_USER_KEY'),
            'patient_source' => (string)vclaim_cfg('PATIENT_SOURCE'),
        ],
    ]);
}

if ($action === 'refresh_captcha') {
    $_SESSION['vclaim_captcha'] = strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 5));
    json_out(['ok' => true, 'captcha' => $_SESSION['vclaim_captcha']]);
}

if ($action === 'login_demo') {
    $username = trim((string)($body['username'] ?? ''));
    $password = trim((string)($body['password'] ?? ''));
    $captcha  = strtoupper(trim((string)($body['captcha'] ?? '')));
    if ($captcha === '' || $captcha !== ($_SESSION['vclaim_captcha'] ?? '')) {
        $_SESSION['vclaim_captcha'] = strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 5));
        json_out(['ok' => false, 'message' => 'Kode captcha tidak sesuai.', 'captcha' => $_SESSION['vclaim_captcha']], 400);
    }
    if ($username === '' || $password === '') {
        json_out(['ok' => false, 'message' => 'Username dan password wajib diisi.'], 400);
    }
    // Demo lab credentials from .env / defaults
    $demoU = (string)vclaim_cfg('DEMO_USER', 'vclaim');
    $demoP = (string)vclaim_cfg('DEMO_PASS', 'vclaim123');
    $admU  = (string)vclaim_cfg('ADMIN_USER', 'admin');
    $admP  = (string)vclaim_cfg('ADMIN_PASS', 'admin123');
    $validDemo = ($username === $demoU && $password === $demoP)
        || ($username === $admU && $password === $admP)
        || ($username === 'simulasi' && $password === 'simulasi123');
    if (!$validDemo) {
        $_SESSION['vclaim_captcha'] = strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 5));
        json_out(['ok' => false, 'message' => 'User tidak terdaftar. Gunakan Login with SOPAN atau akun demo (vclaim / vclaim123).', 'captcha' => $_SESSION['vclaim_captcha']], 401);
    }
    $_SESSION['vclaim_user'] = [
        'username' => $username,
        'nama' => strtoupper($username) . ' (LAB RMIK)',
        'role' => $username === 'admin' ? 'admin' : 'petugas',
        'via' => 'demo',
    ];
    $_SESSION['disclaimer_ok'] = false;
    json_out(['ok' => true, 'user' => $_SESSION['vclaim_user']]);
}

if ($action === 'accept_disclaimer') {
    require_auth();
    $_SESSION['disclaimer_ok'] = true;
    json_out(['ok' => true]);
}

if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    json_out(['ok' => true]);
}

// --- ALL OTHER ENDPOINTS REQUIRE AUTH ---
$currentUser = require_auth();

// --- DASHBOARD & STATIC REFS ---
if ($action === 'dashboard') {
    $store = vclaim_load_store();
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $riToday = $rjToday = $riYest = $rjYest = 0;
    $poliCounts = [];
    foreach ($store['seps'] as $sep) {
        $tgl = $sep['tglSep'] ?? '';
        $isRi = stripos((string)($sep['jnsPelayanan'] ?? ''), 'Inap') !== false;
        if ($tgl === $today) {
            if ($isRi) $riToday++; else $rjToday++;
        } elseif ($tgl === $yesterday) {
            if ($isRi) $riYest++; else $rjYest++;
        }
        $poli = $sep['poli'] ?? 'LAINNYA';
        $poliCounts[$poli] = ($poliCounts[$poli] ?? 0) + 1;
    }
    json_out([
        'ok' => true,
        'stats' => [
            'ri_today' => $riToday,
            'rj_today' => $rjToday,
            'ri_yesterday' => $riYest,
            'rj_yesterday' => $rjYest,
            'total_sep' => count($store['seps']),
            'total_rujukan' => count($store['rujukans']),
            'total_skdp' => count($store['skdps']),
            'total_prb' => count($store['prbs']),
        ],
        'poli_counts' => $poliCounts,
        'ref_poli' => vclaim_ref_poli(),
        'ref_diagnosa' => vclaim_ref_diagnosa(),
        'ref_dokter' => $store['ref_dokter'],
        'ref_ruang' => $store['ref_ruang'],
    ]);
}

// --- PESERTA & RUJUKAN MASUK ---
if ($action === 'peserta_cari') {
    $nomor = trim((string)($body['nomor'] ?? $_GET['nomor'] ?? ''));
    $jenis = trim((string)($body['jenis'] ?? $_GET['jenis'] ?? 'bpjs'));
    if ($nomor === '') json_out(['ok' => false, 'message' => 'Nomor kartu / NIK wajib diisi.'], 400);
    if ($jenis === 'nik') {
        $card = '000' . substr(preg_replace('/\D/', '', $nomor), -10);
        $p = vclaim_make_peserta($card, $nomor);
    } else {
        $p = vclaim_make_peserta($nomor);
    }
    // Also generate 2 sample FKTP referrals for realism
    $rujukanList = [
        [
            'noRujukan' => '01140001' . date('my') . 'P' . substr($p['noKartu'], -6),
            'tglRujukan' => date('Y-m-d', strtotime('-2 days')),
            'asalRujukan' => 'Faskes Tingkat 1',
            'ppkPerujuk' => $p['nmProvider'],
            'kdPpkPerujuk' => $p['kdProvider'],
            'poliKode' => 'INT',
            'poliNama' => 'PENYAKIT DALAM',
            'diagnosa' => 'J06.9 - Acute upper respiratory infection, unspecified',
        ],
        [
            'noRujukan' => '01140002' . date('my') . 'P' . substr($p['noKartu'], -6),
            'tglRujukan' => date('Y-m-d', strtotime('-5 days')),
            'asalRujukan' => 'Faskes Tingkat 1',
            'ppkPerujuk' => 'KLINIK PRATAMA SIMULASI',
            'kdPpkPerujuk' => '01140002',
            'poliKode' => 'ANA',
            'poliNama' => 'ANAK',
            'diagnosa' => 'A09 - Diarrhoea and gastroenteritis of presumed infectious origin',
        ],
    ];
    json_out(['ok' => true, 'peserta' => $p, 'rujukan_fktp' => $rujukanList]);
}

// --- SEP CRUD ---
if ($action === 'sep_list') {
    $store = vclaim_load_store();
    $q = strtolower(trim((string)($_GET['q'] ?? '')));
    $list = array_values($store['seps']);
    if ($q !== '') {
        $list = array_values(array_filter($list, function ($s) use ($q) {
            $hay = strtolower(($s['noSep'] ?? '') . ' ' . ($s['peserta']['noKartu'] ?? '') . ' ' . ($s['peserta']['nama'] ?? '') . ' ' . ($s['poli'] ?? ''));
            return strpos($hay, $q) !== false;
        }));
    }
    usort($list, fn($a, $b) => strcmp((string)($b['noSep'] ?? ''), (string)($a['noSep'] ?? '')));
    json_out(['ok' => true, 'list' => $list]);
}

if ($action === 'sep_get') {
    $noSep = trim((string)($_GET['noSep'] ?? ''));
    $store = vclaim_load_store();
    if ($noSep === '' || !isset($store['seps'][$noSep])) {
        json_out(['ok' => false, 'message' => 'Nomor SEP tidak ditemukan.'], 404);
    }
    json_out(['ok' => true, 'sep' => $store['seps'][$noSep]]);
}

if ($action === 'sep_create') {
    $store = vclaim_load_store();
    $noKartu = trim((string)($body['noKartu'] ?? ''));
    if ($noKartu === '') json_out(['ok' => false, 'message' => 'No. Kartu BPJS wajib diisi.'], 400);
    $p = vclaim_make_peserta($noKartu, (string)($body['nik'] ?? ''));
    if (!empty($body['namaPeserta'])) $p['nama'] = strtoupper(trim((string)$body['namaPeserta']));
    if (!empty($body['noMr'])) $p['noMr'] = trim((string)$body['noMr']);
    if (!empty($body['noTelepon'])) $p['noTelepon'] = trim((string)$body['noTelepon']);

    $jnsPelayanan = ($body['jnsPelayanan'] ?? 'Rawat Jalan') === 'Rawat Inap' ? 'Rawat Inap' : 'Rawat Jalan';
    $naikKelas = !empty($body['naikKelas']);
    $klsHak = (string)($body['klsRawatHak'] ?? $p['hakKelasKode']);
    if ($naikKelas && $klsHak === '3' && stripos($p['jnsPeserta'], 'PBI') !== false) {
        json_out(['ok' => false, 'message' => 'Sesuai Permenkes 3/2023, peserta PBI Kelas 3 tidak dapat naik kelas rawat.'], 400);
    }

    $store['seq_sep'] = (int)$store['seq_sep'] + 1;
    $tglSep = trim((string)($body['tglSep'] ?? date('Y-m-d')));
    $mmyy = date('my', strtotime($tglSep) ?: time());
    $noSep = vclaim_koders() . $mmyy . 'V' . str_pad((string)$store['seq_sep'], 6, '0', STR_PAD_LEFT);

    $klsRawatNaik = $naikKelas ? (string)($body['klsRawatNaik'] ?? '') : '';
    $sep = [
        'noSep' => $noSep,
        'tglSep' => $tglSep,
        'jnsPelayanan' => $jnsPelayanan,
        'jnsKunjungan' => (string)($body['jnsKunjungan'] ?? 'Konsultasi dokter (pertama)'),
        'asalRujukan' => (string)($body['asalRujukan'] ?? 'Faskes Tingkat 1'),
        'ppkPerujuk' => (string)($body['ppkPerujuk'] ?? $p['nmProvider']),
        'tglRujukan' => (string)($body['tglRujukan'] ?? $tglSep),
        'noRujukan' => (string)($body['noRujukan'] ?? ''),
        'noSkdp' => (string)($body['noSkdp'] ?? ''),
        'dpjp' => (string)($body['dpjp'] ?? 'dr. Ahmad Fauzi, Sp.PD'),
        'poli' => (string)($body['poli'] ?? 'PENYAKIT DALAM'),
        'poliEksekutif' => !empty($body['poliEksekutif']) ? '1' : '0',
        'diagnosa' => (string)($body['diagnosa'] ?? 'J06.9 - Acute upper respiratory infection, unspecified'),
        'catatan' => (string)($body['catatan'] ?? '-'),
        'kelasRawat' => $klsRawatNaik !== '' ? $klsRawatNaik : ('Kelas ' . $klsHak),
        'klsRawat' => [
            'klsRawatHak' => $klsHak,
            'klsRawatNaik' => $klsRawatNaik,
            'pembiayaan' => (string)($body['pembiayaan'] ?? ''),
            'penanggungJawab' => (string)($body['penanggungJawab'] ?? ''),
        ],
        'cob' => !empty($body['cob']) ? '1' : '0',
        'katarak' => !empty($body['katarak']) ? '1' : '0',
        'statusKecelakaan' => (string)($body['statusKecelakaan'] ?? 'Bukan Kecelakaan'),
        'noLp' => (string)($body['noLp'] ?? ''),
        'tglKejadian' => (string)($body['tglKejadian'] ?? ''),
        'penjamin' => match ((string)($body['statusKecelakaan'] ?? '')) {
            'Kecelakaan Lalu Lintas dan Bukan Dugaan Kecelakaan Kerja' => 'Jasa Raharja PT',
            'Kecelakaan Lalu Lintas dan Dugaan Kecelakaan Kerja' => 'Jasa Raharja & BPJS Ketenagakerjaan',
            'Dugaan Kecelakaan Kerja' => 'BPJS Ketenagakerjaan',
            default => '-',
        },
        'tglPulang' => '',
        'statusPulang' => '',
        'noSuratMeninggal' => '',
        'tglMeninggal' => '',
        'peserta' => [
            'noKartu' => $p['noKartu'],
            'nik' => $p['nik'],
            'nama' => $p['nama'],
            'noMr' => $p['noMr'],
            'tglLahir' => $p['tglLahir'],
            'kelamin' => $p['kelamin'],
            'noTelepon' => $p['noTelepon'],
            'jnsPeserta' => $p['jnsPeserta'],
            'hakKelas' => $p['hakKelas'],
            'asuransi' => '-',
        ],
        'created_by' => $currentUser['username'],
        'created_at' => date('Y-m-d H:i:s'),
    ];
    $store['seps'][$noSep] = $sep;
    vclaim_save_store($store);
    json_out(['ok' => true, 'message' => 'SEP berhasil diterbitkan: ' . $noSep, 'sep' => $sep]);
}

if ($action === 'sep_update') {
    $store = vclaim_load_store();
    $noSep = trim((string)($body['noSep'] ?? ''));
    if ($noSep === '' || !isset($store['seps'][$noSep])) {
        json_out(['ok' => false, 'message' => 'Nomor SEP tidak ditemukan.'], 404);
    }
    require_owner_or_staff($currentUser, $store['seps'][$noSep]['created_by'] ?? null);
    foreach (['diagnosa', 'catatan', 'dpjp', 'poli', 'statusKecelakaan'] as $f) {
        if (isset($body[$f])) $store['seps'][$noSep][$f] = (string)$body[$f];
    }
    if (isset($body['noTelepon'])) $store['seps'][$noSep]['peserta']['noTelepon'] = (string)$body['noTelepon'];
    if (isset($body['noMr'])) $store['seps'][$noSep]['peserta']['noMr'] = (string)$body['noMr'];
    vclaim_save_store($store);
    json_out(['ok' => true, 'message' => 'SEP berhasil diperbarui.', 'sep' => $store['seps'][$noSep]]);
}

if ($action === 'sep_delete') {
    $store = vclaim_load_store();
    $noSep = trim((string)($body['noSep'] ?? ''));
    if ($noSep === '' || !isset($store['seps'][$noSep])) {
        json_out(['ok' => false, 'message' => 'Nomor SEP tidak ditemukan.'], 404);
    }
    require_owner_or_staff($currentUser, $store['seps'][$noSep]['created_by'] ?? null);
    unset($store['seps'][$noSep]);
    vclaim_save_store($store);
    json_out(['ok' => true, 'message' => 'No. SEP yang dihapus: ' . $noSep]);
}

// --- PERSETUJUAN SEP ---
if ($action === 'persetujuan_list') {
    $store = vclaim_load_store();
    json_out(['ok' => true, 'list' => array_values($store['persetujuans'])]);
}

if ($action === 'persetujuan_create') {
    $store = vclaim_load_store();
    $noKartu = trim((string)($body['noKartu'] ?? ''));
    if ($noKartu === '') json_out(['ok' => false, 'message' => 'No. Kartu wajib diisi.'], 400);
    $p = vclaim_make_peserta($noKartu);
    $store['seq_persetujuan'] = (int)$store['seq_persetujuan'] + 1;
    $id = 'PJT-' . str_pad((string)$store['seq_persetujuan'], 5, '0', STR_PAD_LEFT);
    $item = [
        'id' => $id,
        'noKartu' => $p['noKartu'],
        'nama' => $p['nama'],
        'tglSep' => (string)($body['tglSep'] ?? date('Y-m-d')),
        'jnsPelayanan' => (string)($body['jnsPelayanan'] ?? 'Rawat Jalan'),
        'jnsPengajuan' => (string)($body['jnsPengajuan'] ?? 'Persetujuan Tanggal SEP Backdate'),
        'keterangan' => (string)($body['keterangan'] ?? ''),
        'status' => 'Pengajuan',
        'created_at' => date('Y-m-d H:i:s'),
    ];
    $store['persetujuans'][$id] = $item;
    vclaim_save_store($store);
    json_out(['ok' => true, 'message' => 'Pengajuan persetujuan SEP disimpan.', 'item' => $item]);
}

if ($action === 'persetujuan_approve') {
    $store = vclaim_load_store();
    $id = trim((string)($body['id'] ?? ''));
    if (!isset($store['persetujuans'][$id])) json_out(['ok' => false, 'message' => 'Data tidak ditemukan.'], 404);
    $store['persetujuans'][$id]['status'] = 'Disetujui';
    vclaim_save_store($store);
    json_out(['ok' => true, 'message' => 'Persetujuan SEP telah disetujui.']);
}

// --- UPDATE PULANG SEP ---
if ($action === 'pulang_update') {
    $store = vclaim_load_store();
    $noSep = trim((string)($body['noSep'] ?? ''));
    if (!isset($store['seps'][$noSep])) json_out(['ok' => false, 'message' => 'SEP tidak ditemukan.'], 404);
    if (($store['seps'][$noSep]['statusPulang'] ?? '') === 'Meninggal') {
        json_out(['ok' => false, 'message' => 'Peserta dengan status pulang Meninggal tidak dapat diubah lagi.'], 400);
    }
    $statusPulang = (string)($body['statusPulang'] ?? 'Atas Persetujuan Dokter');
    $store['seps'][$noSep]['statusPulang'] = $statusPulang;
    $store['seps'][$noSep]['tglPulang'] = (string)($body['tglPulang'] ?? date('Y-m-d'));
    if ($statusPulang === 'Meninggal') {
        $store['seps'][$noSep]['tglMeninggal'] = (string)($body['tglMeninggal'] ?? date('Y-m-d'));
        $store['seps'][$noSep]['noSuratMeninggal'] = (string)($body['noSuratMeninggal'] ?? '');
    }
    vclaim_save_store($store);
    json_out(['ok' => true, 'message' => 'Tanggal pulang SEP berhasil diperbarui.']);
}

// --- RUJUKAN ANTAR FKRTL ---
if ($action === 'rujukan_list') {
    $store = vclaim_load_store();
    json_out(['ok' => true, 'list' => array_values($store['rujukans'])]);
}

if ($action === 'rujukan_create') {
    $store = vclaim_load_store();
    $noSep = trim((string)($body['noSep'] ?? ''));
    if (!isset($store['seps'][$noSep])) json_out(['ok' => false, 'message' => 'No. SEP tidak ditemukan. Buat SEP terlebih dahulu.'], 404);
    $sep = $store['seps'][$noSep];
    $store['seq_rujukan'] = (int)$store['seq_rujukan'] + 1;
    $tgl = (string)($body['tglRujukan'] ?? date('Y-m-d'));
    $noRuj = vclaim_koders() . date('my', strtotime($tgl) ?: time()) . 'B' . str_pad((string)$store['seq_rujukan'], 6, '0', STR_PAD_LEFT);
    $item = [
        'noRujukan' => $noRuj,
        'noSep' => $noSep,
        'tglRujukan' => $tgl,
        'tglBerlaku' => date('Y-m-d', strtotime($tgl . ' +90 days')),
        'jnsPelayanan' => (string)($body['jnsPelayanan'] ?? 'Rawat Jalan'),
        'tipeRujukan' => (string)($body['tipeRujukan'] ?? 'Penuh'),
        'diagnosa' => (string)($body['diagnosa'] ?? $sep['diagnosa']),
        'ppkDirujuk' => (string)($body['ppkDirujuk'] ?? 'RSUP DR. KARIADI SEMARANG'),
        'poliRujukan' => (string)($body['poliRujukan'] ?? $sep['poli']),
        'catatan' => (string)($body['catatan'] ?? ''),
        'peserta' => $sep['peserta'],
        'created_by' => $currentUser['username'],
        'created_at' => date('Y-m-d H:i:s'),
    ];
    $store['rujukans'][$noRuj] = $item;
    vclaim_save_store($store);
    json_out(['ok' => true, 'message' => 'No. Rujukan: ' . $noRuj, 'item' => $item]);
}

if ($action === 'rujukan_delete') {
    $store = vclaim_load_store();
    $noRuj = trim((string)($body['noRujukan'] ?? ''));
    if (isset($store['rujukans'][$noRuj])) {
        require_owner_or_staff($currentUser, $store['rujukans'][$noRuj]['created_by'] ?? null);
        unset($store['rujukans'][$noRuj]);
        vclaim_save_store($store);
    }
    json_out(['ok' => true, 'message' => 'Rujukan berhasil dihapus.']);
}

// --- RUJUKAN KHUSUS ---
if ($action === 'rujukan_khusus_list') {
    $store = vclaim_load_store();
    json_out(['ok' => true, 'list' => array_values($store['rujukan_khusus'])]);
}

if ($action === 'rujukan_khusus_create') {
    $store = vclaim_load_store();
    $store['seq_rujukan_khusus'] = (int)$store['seq_rujukan_khusus'] + 1;
    $id = 'RK-' . str_pad((string)$store['seq_rujukan_khusus'], 5, '0', STR_PAD_LEFT);
    $tglMulai = (string)($body['tglBerlaku'] ?? date('Y-m-d'));
    $item = [
        'id' => $id,
        'noRujukan' => trim((string)($body['noRujukan'] ?? '011400011226P000001')),
        'pelayanan' => (string)($body['pelayanan'] ?? 'Hemodialisa (HDL)'),
        'noKartu' => trim((string)($body['noKartu'] ?? '0001234567890')),
        'nama' => vclaim_make_peserta((string)($body['noKartu'] ?? '0001234567890'))['nama'],
        'diagnosa' => (string)($body['diagnosa'] ?? 'N18.5 - Chronic kidney disease, stage 5'),
        'procedure' => (string)($body['procedure'] ?? '39.95 - Hemodialysis'),
        'tglBerlaku' => $tglMulai,
        'tglBerakhir' => date('Y-m-d', strtotime($tglMulai . ' +90 days')),
        'created_by' => $currentUser['username'],
    ];
    $store['rujukan_khusus'][$id] = $item;
    vclaim_save_store($store);
    json_out(['ok' => true, 'message' => 'Perpanjangan rujukan khusus berhasil disimpan.', 'item' => $item]);
}

if ($action === 'rujukan_khusus_delete') {
    $store = vclaim_load_store();
    $id = (string)($body['id'] ?? '');
    if (isset($store['rujukan_khusus'][$id])) {
        require_owner_or_staff($currentUser, $store['rujukan_khusus'][$id]['created_by'] ?? null);
        unset($store['rujukan_khusus'][$id]);
        vclaim_save_store($store);
    }
    json_out(['ok' => true, 'message' => 'Perpanjangan rujukan dihapus.']);
}

// --- RUJUK BALIK (PRB) ---
if ($action === 'prb_list') {
    $store = vclaim_load_store();
    json_out(['ok' => true, 'list' => array_values($store['prbs'])]);
}

if ($action === 'prb_create') {
    $store = vclaim_load_store();
    $noSep = trim((string)($body['noSep'] ?? ''));
    if (!isset($store['seps'][$noSep])) json_out(['ok' => false, 'message' => 'No. SEP tidak ditemukan.'], 404);
    $sep = $store['seps'][$noSep];
    $store['seq_prb'] = (int)$store['seq_prb'] + 1;
    $noSrb = '2' . date('ym') . str_pad((string)$store['seq_prb'], 5, '0', STR_PAD_LEFT);
    $item = [
        'noSrb' => $noSrb,
        'noSep' => $noSep,
        'tglRujukBalik' => (string)($body['tglRujukBalik'] ?? date('Y-m-d')),
        'programPrb' => (string)($body['programPrb'] ?? 'Diabetes Melitus'),
        'alamat' => (string)($body['alamat'] ?? 'Semarang'),
        'email' => (string)($body['email'] ?? 'peserta@example.com'),
        'dpjp' => (string)($body['dpjp'] ?? $sep['dpjp']),
        'keterangan' => (string)($body['keterangan'] ?? 'Rujuk balik stabil'),
        'saran' => (string)($body['saran'] ?? 'Diperiksa kembali di FKTP'),
        'obat' => is_array($body['obat'] ?? null) ? $body['obat'] : [],
        'peserta' => $sep['peserta'],
        'diagnosa' => $sep['diagnosa'],
        'status' => 'Belum Melakukan Rujuk Balik ke Faskes 1',
        'created_by' => $currentUser['username'],
    ];
    $store['prbs'][$noSrb] = $item;
    vclaim_save_store($store);
    json_out(['ok' => true, 'message' => 'Surat Rujuk Balik diterbitkan: No. SRB ' . $noSrb, 'item' => $item]);
}

if ($action === 'prb_delete') {
    $store = vclaim_load_store();
    $noSrb = (string)($body['noSrb'] ?? '');
    if (isset($store['prbs'][$noSrb])) {
        require_owner_or_staff($currentUser, $store['prbs'][$noSrb]['created_by'] ?? null);
        unset($store['prbs'][$noSrb]);
        vclaim_save_store($store);
    }
    json_out(['ok' => true, 'message' => 'Surat Rujuk Balik dihapus.']);
}

// --- KUNJUNGAN KONTROL / INAP (SKDP & SPRI) ---
if ($action === 'skdp_list') {
    $store = vclaim_load_store();
    json_out(['ok' => true, 'list' => array_values($store['skdps'])]);
}

if ($action === 'skdp_create') {
    $store = vclaim_load_store();
    $jns = (string)($body['jnsKontrol'] ?? '2'); // 1=SPRI, 2=Kontrol
    $store['seq_skdp'] = (int)$store['seq_skdp'] + 1;
    $tgl = (string)($body['tglRencanaKontrol'] ?? date('Y-m-d', strtotime('+7 days')));
    $noSurat = vclaim_koders() . date('my', strtotime($tgl) ?: time()) . ($jns === '1' ? 'K' : 'R') . str_pad((string)$store['seq_skdp'], 6, '0', STR_PAD_LEFT);
    $noSep = trim((string)($body['noSep'] ?? ''));
    $noKartu = trim((string)($body['noKartu'] ?? ''));
    $nama = 'PESERTA SIMULASI BPJS';
    $diagnosa = 'J06.9';
    if ($jns === '2' && $noSep !== '' && isset($store['seps'][$noSep])) {
        $noKartu = $store['seps'][$noSep]['peserta']['noKartu'];
        $nama = $store['seps'][$noSep]['peserta']['nama'];
        $diagnosa = $store['seps'][$noSep]['diagnosa'];
    } elseif ($noKartu !== '') {
        $p = vclaim_make_peserta($noKartu);
        $noKartu = $p['noKartu'];
        $nama = $p['nama'];
    }
    $item = [
        'noSuratKontrol' => $noSurat,
        'jnsKontrol' => $jns,
        'jnsPelayanan' => $jns === '1' ? 'Rawat Inap' : 'Rawat Jalan',
        'tglRencanaKontrol' => $tgl,
        'tglTerbitKontrol' => date('Y-m-d'),
        'noSepAsalKontrol' => $noSep,
        'poliAsal' => (string)($body['poliTujuan'] ?? 'INT'),
        'poliTujuan' => (string)($body['poliTujuan'] ?? 'INT'),
        'namaPoliTujuan' => (string)($body['namaPoliTujuan'] ?? 'PENYAKIT DALAM'),
        'kodeDokter' => (string)($body['kodeDokter'] ?? '10001'),
        'namaDokter' => (string)($body['namaDokter'] ?? 'dr. Ahmad Fauzi, Sp.PD'),
        'noKartu' => $noKartu,
        'nama' => $nama,
        'diagnosa' => $diagnosa,
        'terbitSEP' => 'Belum',
        'created_by' => $currentUser['username'],
    ];
    $store['skdps'][$noSurat] = $item;
    vclaim_save_store($store);
    json_out(['ok' => true, 'message' => 'No. ' . ($jns === '1' ? 'SPRI' : 'Surat Kontrol') . ': ' . $noSurat, 'item' => $item]);
}

if ($action === 'skdp_delete') {
    $store = vclaim_load_store();
    $no = (string)($body['noSuratKontrol'] ?? '');
    if (isset($store['skdps'][$no])) {
        require_owner_or_staff($currentUser, $store['skdps'][$no]['created_by'] ?? null);
        unset($store['skdps'][$no]);
        vclaim_save_store($store);
    }
    json_out(['ok' => true, 'message' => 'Surat kontrol / SPRI dihapus.']);
}

// --- DIGITAL VALIDATION (DIVA) & KIRIM FILE ---
if ($action === 'diva_list') {
    $store = vclaim_load_store();
    json_out(['ok' => true, 'list' => array_values($store['diva_claims'])]);
}

if ($action === 'diva_upload') {
    $store = vclaim_load_store();
    $store['seq_diva'] = (int)$store['seq_diva'] + 1;
    $bulan = (string)($body['bulan'] ?? date('m'));
    $tahun = (string)($body['tahun'] ?? date('Y'));
    $noKlaim = vclaim_koders() . substr($tahun, -2) . str_pad($bulan, 2, '0', STR_PAD_LEFT) . 'DV' . str_pad((string)$store['seq_diva'], 5, '0', STR_PAD_LEFT);
    $kasus = max(1, count($store['seps']) ?: rand(12, 45));
    $item = [
        'noKlaim' => $noKlaim,
        'bulan' => $bulan,
        'tahun' => $tahun,
        'jenisKlaim' => 'Klaim Baru',
        'fileRi' => (string)($body['fileRi'] ?? 'TXT_RI_' . $tahun . $bulan . '.TXT'),
        'fileRj' => (string)($body['fileRj'] ?? 'TXT_RJ_' . $tahun . $bulan . '.TXT'),
        'tglKirim' => date('Y-m-d H:i:s'),
        'tglProses' => '-',
        'kasus' => $kasus,
        'sesuai' => 0,
        'warning' => 0,
        'tidakSesuai' => 0,
        'biayaPengajuan' => $kasus * 1250000,
        'user' => $currentUser['username'],
        'keterangan' => 'Belum Terproses',
        'status' => 'Belum Validasi',
    ];
    $store['diva_claims'][$noKlaim] = $item;
    vclaim_save_store($store);
    json_out(['ok' => true, 'message' => 'File klaim berhasil dikirim ke DIVA: ' . $noKlaim, 'item' => $item]);
}

if ($action === 'diva_validate') {
    $store = vclaim_load_store();
    $no = (string)($body['noKlaim'] ?? '');
    if (!isset($store['diva_claims'][$no])) json_out(['ok' => false, 'message' => 'No. Klaim tidak ditemukan.'], 404);
    $c = &$store['diva_claims'][$no];
    $k = (int)$c['kasus'];
    $tidak = (int)floor($k * 0.05);
    $warn  = (int)floor($k * 0.1);
    $c['sesuai'] = $k - $tidak;
    $c['warning'] = $warn;
    $c['tidakSesuai'] = $tidak;
    $c['tglProses'] = date('Y-m-d H:i:s');
    $c['keterangan'] = 'Purifikasi Awal Selesai';
    $c['status'] = 'Belum Diajukan';
    vclaim_save_store($store);
    json_out(['ok' => true, 'message' => 'Validasi purifikasi DIVA selesai.', 'item' => $c]);
}

if ($action === 'diva_submit') {
    $store = vclaim_load_store();
    $no = (string)($body['noKlaim'] ?? '');
    if (!isset($store['diva_claims'][$no])) json_out(['ok' => false, 'message' => 'No. Klaim tidak ditemukan.'], 404);
    $store['diva_claims'][$no]['status'] = 'Diajukan';
    $store['diva_claims'][$no]['keterangan'] = 'Proses Selesai - BAST-DIVA Terbit';
    vclaim_save_store($store);
    json_out(['ok' => true, 'message' => 'Klaim berhasil diajukan ke BPJS Kesehatan (Simulasi).']);
}

if ($action === 'kirim_list') {
    $store = vclaim_load_store();
    json_out(['ok' => true, 'list' => array_values($store['kirim_files'])]);
}

if ($action === 'kirim_upload') {
    $store = vclaim_load_store();
    $store['seq_kirim'] = (int)$store['seq_kirim'] + 1;
    $item = [
        'id' => $store['seq_kirim'],
        'namaFile' => (string)($body['namaFile'] ?? 'TXT_INACBG_' . date('Ymd_His') . '.TXT'),
        'jenisKlaim' => (string)($body['jenisKlaim'] ?? 'Klaim Baru atau Susulan'),
        'pelayanan' => (string)($body['pelayanan'] ?? 'Rawat Jalan'),
        'bulan' => (string)($body['bulan'] ?? date('m')),
        'tahun' => (string)($body['tahun'] ?? date('Y')),
        'inacbg' => (string)($body['inacbg'] ?? 'Versi 5.9'),
        'tglKirim' => date('Y-m-d H:i:s'),
        'jmlRecord' => max(1, count($store['seps'])),
        'biayaPengajuan' => max(1, count($store['seps'])) * 850000,
        'status' => 'Selesai',
        'keterangan' => 'Purifikasi Awal Selesai',
    ];
    $store['kirim_files'][] = $item;
    vclaim_save_store($store);
    json_out(['ok' => true, 'message' => 'File TXT eKlaim INA-CBG berhasil diunggah (Simulasi).', 'item' => $item]);
}

// --- REFERENSI RUANG RAWAT & DOKTER (KHUSUS DOSEN/LABORAN/ADMIN) ---
if ($action === 'ref_ruang_save') {
    require_staff($currentUser);
    $store = vclaim_load_store();
    $nama = strtoupper(trim((string)($body['nama'] ?? '')));
    if ($nama === '') json_out(['ok' => false, 'message' => 'Nama ruang rawat wajib diisi.'], 400);
    $id = (int)($body['id'] ?? 0);
    if ($id > 0) {
        foreach ($store['ref_ruang'] as &$r) {
            if ((int)$r['id'] === $id) $r['nama'] = $nama;
        }
    } else {
        $nextId = empty($store['ref_ruang']) ? 1 : (max(array_column($store['ref_ruang'], 'id')) + 1);
        $store['ref_ruang'][] = ['id' => $nextId, 'nama' => $nama];
    }
    vclaim_save_store($store);
    json_out(['ok' => true, 'list' => $store['ref_ruang']]);
}

if ($action === 'ref_ruang_delete') {
    require_staff($currentUser);
    $store = vclaim_load_store();
    $id = (int)($body['id'] ?? 0);
    $store['ref_ruang'] = array_values(array_filter($store['ref_ruang'], fn($r) => (int)$r['id'] !== $id));
    vclaim_save_store($store);
    json_out(['ok' => true, 'list' => $store['ref_ruang']]);
}

if ($action === 'ref_dokter_save') {
    require_staff($currentUser);
    $store = vclaim_load_store();
    $nama = trim((string)($body['nama'] ?? ''));
    if ($nama === '') json_out(['ok' => false, 'message' => 'Nama dokter wajib diisi.'], 400);
    $id = (int)($body['id'] ?? 0);
    if ($id > 0) {
        foreach ($store['ref_dokter'] as &$d) {
            if ((int)$d['id'] === $id) $d['nama'] = $nama;
        }
    } else {
        $nextId = empty($store['ref_dokter']) ? 1 : (max(array_column($store['ref_dokter'], 'id')) + 1);
        $store['ref_dokter'][] = [
            'id' => $nextId,
            'kode' => (string)(10000 + $nextId),
            'nama' => $nama,
            'poli' => (string)($body['poli'] ?? 'INT'),
            'aktif' => true,
        ];
    }
    vclaim_save_store($store);
    json_out(['ok' => true, 'list' => $store['ref_dokter']]);
}

if ($action === 'ref_dokter_toggle') {
    require_staff($currentUser);
    $store = vclaim_load_store();
    $id = (int)($body['id'] ?? 0);
    foreach ($store['ref_dokter'] as &$d) {
        if ((int)$d['id'] === $id) $d['aktif'] = !($d['aktif'] ?? true);
    }
    vclaim_save_store($store);
    json_out(['ok' => true, 'list' => $store['ref_dokter']]);
}

if ($action === 'admin_reset_store') {
    require_staff($currentUser);
    $cur = vclaim_load_store();
    $fresh = vclaim_default_store();
    $fresh['ref_ruang'] = $cur['ref_ruang'];
    $fresh['ref_dokter'] = $cur['ref_dokter'];
    $fresh['branding'] = $cur['branding'] ?? $fresh['branding'];
    vclaim_save_store($fresh);
    json_out(['ok' => true, 'message' => 'Seluruh data simulasi (SEP, Rujukan, SKDP, PRB, DIVA) berhasil direset.']);
}

if ($action === 'branding_save') {
    require_staff($currentUser);
    $store = vclaim_load_store();
    $storeDir = vclaim_store_dir();
    if (!is_dir($storeDir)) @mkdir($storeDir, 0750, true);
    $b = $store['branding'] ?? [
        'logo_file' => '', 'logo_mime' => '', 'logo_v' => 0,
        'rs_name' => vclaim_rs_name(), 'app_subtitle' => (string)vclaim_cfg('APP_SUBTITLE'),
    ];
    if (isset($_POST['rs_name']) && trim((string)$_POST['rs_name']) !== '') {
        $b['rs_name'] = trim((string)$_POST['rs_name']);
    }
    if (isset($_POST['app_subtitle']) && trim((string)$_POST['app_subtitle']) !== '') {
        $b['app_subtitle'] = trim((string)$_POST['app_subtitle']);
    }
    if (!empty($_FILES['logo']) && ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
            json_out(['ok' => false, 'message' => 'Upload logo gagal.'], 400);
        }
        if (($_FILES['logo']['size'] ?? 0) > 2 * 1024 * 1024) {
            json_out(['ok' => false, 'message' => 'Ukuran logo maksimal 2 MB.'], 400);
        }
        $tmp = $_FILES['logo']['tmp_name'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $tmp);
        finfo_close($finfo);
        $extMap = [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg',
        ];
        if (!isset($extMap[$mime])) {
            json_out(['ok' => false, 'message' => 'Format logo harus PNG, JPG, WEBP, atau SVG.'], 400);
        }
        if (!empty($b['logo_file'])) {
            @unlink($storeDir . '/' . basename((string)$b['logo_file']));
        }
        $fname = 'vclaim_logo.' . $extMap[$mime];
        if (!move_uploaded_file($tmp, $storeDir . '/' . $fname)) {
            json_out(['ok' => false, 'message' => 'Gagal menyimpan file logo di server.'], 500);
        }
        $b['logo_file'] = $fname;
        $b['logo_mime'] = $mime;
        $b['logo_v'] = time();
    }
    $store['branding'] = $b;
    vclaim_save_store($store);
    $hasLogo = !empty($b['logo_file']) && is_file($storeDir . '/' . basename((string)$b['logo_file']));
    json_out([
        'ok' => true,
        'message' => 'Pengaturan logo & identitas berhasil disimpan.',
        'branding' => [
            'rs_name' => $b['rs_name'],
            'app_subtitle' => $b['app_subtitle'],
            'has_logo' => $hasLogo,
            'logo_url' => $hasLogo ? ('api.php?action=logo_file&v=' . (int)$b['logo_v']) : '',
        ],
    ]);
}

if ($action === 'branding_reset_logo') {
    require_staff($currentUser);
    $store = vclaim_load_store();
    if (!empty($store['branding']['logo_file'])) {
        @unlink(vclaim_store_dir() . '/' . basename((string)$store['branding']['logo_file']));
    }
    $store['branding']['logo_file'] = '';
    $store['branding']['logo_mime'] = '';
    $store['branding']['logo_v'] = 0;
    vclaim_save_store($store);
    json_out(['ok' => true, 'message' => 'Logo dikembalikan ke bawaan.']);
}

// --- LAPORAN DOWNLOAD (CSV masked sesuai manual hal 99-105) ---
if ($action === 'laporan_download') {
    $jenis = (string)($_GET['jenis'] ?? 'kunjungan');
    $store = vclaim_load_store();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="LAPORAN_' . strtoupper($jenis) . '_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    if ($jenis === 'kontrol') {
        fputcsv($out, ['NO', 'NO_SURAT_KONTROL', 'JENIS', 'TGL_RENCANA', 'NO_SEP_ASAL', 'POLI', 'DOKTER', 'NO_KARTU_MASKED', 'NAMA_MASKED']);
        $i = 1;
        foreach ($store['skdps'] as $s) {
            fputcsv($out, [$i++, $s['noSuratKontrol'], $s['jnsPelayanan'], $s['tglRencanaKontrol'], $s['noSepAsalKontrol'], $s['poliTujuan'], $s['namaDokter'], vclaim_mask_card((string)$s['noKartu']), vclaim_mask_name((string)$s['nama'])]);
        }
    } else {
        fputcsv($out, ['NO', 'NO_SEP', 'TGL_SEP', 'TGL_PULANG', 'RI_RJ', 'NO_KARTU_MASKED', 'NO_MR', 'NAMA_MASKED', 'DIAGNOSA', 'POLI', 'STATUS_LAKA']);
        $i = 1;
        foreach ($store['seps'] as $s) {
            if ($jenis === 'eksekutif' && ($s['poliEksekutif'] ?? '0') !== '1') continue;
            if ($jenis === 'jaminan' && ($s['penjamin'] ?? '-') === '-') continue;
            if ($jenis === 'cob' && ($s['cob'] ?? '0') !== '1') continue;
            if ($jenis === 'katarak' && ($s['katarak'] ?? '0') !== '1') continue;
            if ($jenis === 'meninggal' && ($s['statusPulang'] ?? '') !== 'Meninggal') continue;
            fputcsv($out, [
                $i++,
                $s['noSep'],
                $s['tglSep'],
                $s['tglPulang'] ?: '-',
                stripos((string)$s['jnsPelayanan'], 'Inap') !== false ? 'RI' : 'RJ',
                vclaim_mask_card((string)($s['peserta']['noKartu'] ?? '')),
                $s['peserta']['noMr'] ?? '',
                vclaim_mask_name((string)($s['peserta']['nama'] ?? '')),
                $s['diagnosa'] ?? '',
                $s['poli'] ?? '',
                $s['statusKecelakaan'] ?? 'Bukan Kecelakaan',
            ]);
        }
    }
    fclose($out);
    exit;
}

json_out(['ok' => false, 'message' => 'Action tidak dikenal: ' . $action], 404);
