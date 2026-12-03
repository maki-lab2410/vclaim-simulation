<?php
/**
 * Unified Plug-and-Play BPJS VClaim 2.0 Simulator REST API (/api/vclaim/).
 * Compatible with SIMGOS, SIMRS Khanza, mLITE, and any VClaim 2.0 client.
 * Implements VClaim 2.0 AES-256-CBC + LZString wire encryption without Composer.
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__, 2) . '/lib/store.php';
require_once dirname(__DIR__, 2) . '/lib/lzstring.php';

$consId = $_SERVER['HTTP_X_CONS_ID']   ?? (string)vclaim_cfg('VCLAIM_CONS_ID', '12345');
$ts     = $_SERVER['HTTP_X_TIMESTAMP'] ?? (string)time();
$secret = (string)vclaim_cfg('VCLAIM_SECRET', 'secret-vclaim-simulasi');
$koders = vclaim_koders();

// If running on SIMGOS host and VCLAIM_SECRET wasn't overridden in .env, read SIMGOS local.php key automatically
if ($secret === 'secret-vclaim-simulasi') {
    $simgosLocal = (string)vclaim_cfg('SIMGOS_LOCAL_PHP', '');
    if ($simgosLocal !== '' && is_readable($simgosLocal)) {
        $lcfg = require $simgosLocal;
        if (!empty($lcfg['services']['BPJService']['key'])) {
            $secret = (string)$lcfg['services']['BPJService']['key'];
        }
    }
}

function vclaim_api_encrypt($payload, string $consId, string $secret, string $ts): string {
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
    $compressed = VClaimLZString::compressToEncodedURIComponent($json);
    $key = $consId . $secret . $ts;
    $keyHash = hex2bin(hash('sha256', $key));
    $iv = substr($keyHash, 0, 16);
    $enc = openssl_encrypt($compressed, 'AES-256-CBC', $keyHash, OPENSSL_RAW_DATA, $iv);
    return base64_encode($enc);
}

function vclaim_api_respond($payload, int $code = 200, string $message = 'Sukses'): void {
    global $consId, $secret, $ts;
    echo json_encode([
        'metaData' => ['code' => (string)$code, 'message' => $message],
        'response' => ($payload === null) ? null : vclaim_api_encrypt($payload, $consId, $secret, $ts),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function vclaim_api_peserta(string $noKartu, string $nik = '', string $tglSep = ''): array {
    $tglSep = $tglSep ?: date('Y-m-d');
    $p = vclaim_make_peserta($noKartu, $nik);
    $kelasRom = ['1' => 'KELAS I', '2' => 'KELAS II', '3' => 'KELAS III'];
    $kKode = $p['hakKelasKode'] ?? '1';
    $sex = stripos($p['kelamin'], 'Perempuan') !== false ? 'P' : 'L';
    $umurStr = '30 tahun, 0 bulan, 0 hari';
    try {
        $diff = (new DateTime($p['tglLahir']))->diff(new DateTime($tglSep));
        $umurStr = sprintf('%d tahun, %d bulan, %d hari', $diff->y, $diff->m, $diff->d);
    } catch (Throwable $e) {}
    return [
        'noKartu' => $p['noKartu'],
        'nik' => $p['nik'],
        'nama' => $p['nama'],
        'pisa' => '1',
        'sex' => $sex,
        'mr' => ['noMR' => $p['noMr'], 'noTelepon' => $p['noTelepon']],
        'tglLahir' => $p['tglLahir'],
        'tglCetakKartu' => '2020-01-10',
        'tglTAT' => $p['tglTAT'],
        'tglTMT' => $p['tglTMT'],
        'statusPeserta' => ['kode' => '0', 'keterangan' => 'AKTIF'],
        'provUmum' => ['kdProvider' => $p['kdProvider'], 'nmProvider' => $p['nmProvider']],
        'jenisPeserta' => ['kode' => $p['kdJenisPeserta'], 'keterangan' => $p['jnsPeserta']],
        'hakKelas' => ['kode' => $kKode, 'keterangan' => $kelasRom[$kKode] ?? 'KELAS I'],
        'umur' => ['umurSekarang' => $umurStr, 'umurSaatPelayanan' => $umurStr],
        'informasi' => ['dinsos' => null, 'prolanisPRB' => null, 'noSKTM' => null],
        'cob' => ['noAsuransi' => null, 'nmAsuransi' => null, 'tglTMT' => null, 'tglTAT' => null],
    ];
}

function vclaim_api_rujukan(string $noKartu, string $noRujukan = '', string $asal = '1'): array {
    $peserta = vclaim_api_peserta($noKartu);
    $noRuj = $noRujukan ?: ('01140001' . date('my') . 'P' . str_pad(substr($peserta['noKartu'], -6), 6, '0', STR_PAD_LEFT));
    return [
        'asalFaskes' => $asal,
        'rujukan' => [
            'diagnosa' => ['kode' => 'J06.9', 'nama' => 'Acute upper respiratory infection, unspecified'],
            'keluhan' => 'Simulasi rujukan FKTP',
            'noKunjungan' => $noRuj,
            'pelayanan' => ['kode' => '2', 'nama' => 'Rawat Jalan'],
            'peserta' => $peserta,
            'poliRujukan' => ['kode' => 'INT', 'nama' => 'PENYAKIT DALAM'],
            'provPerujuk' => ['kode' => '01140001', 'nama' => 'PUSKESMAS SIMULASI SEMARANG'],
            'tglKunjungan' => date('Y-m-d'),
        ],
    ];
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = preg_replace('#^.*?/api/vclaim/?#i', '', $uriPath);
$path = preg_replace('#^/bpjs-mock/?#i', '', $path);
$path = trim($path, '/');

$rawBody = file_get_contents('php://input') ?: '';
$body = json_decode($rawBody, true);
if (!is_array($body)) $body = [];

// Health check
if ($path === '' || $path === 'health') {
    echo json_encode([
        'status' => 'ok',
        'service' => 'VClaim Simulation 2.0 API',
        'compatible' => ['SIMGOS', 'SIMRS Khanza', 'mLITE'],
        'patient_source' => vclaim_cfg('PATIENT_SOURCE'),
    ]);
    exit;
}

// 1. Peserta by No Kartu / NIK
if (preg_match('#^Peserta/nokartu/([^/]+)/tglSEP/([^/]+)#i', $path, $m)) {
    vclaim_api_respond(['peserta' => vclaim_api_peserta(urldecode($m[1]), '', urldecode($m[2]))]);
}
if (preg_match('#^Peserta/nik/([^/]+)/tglSEP/([^/]+)#i', $path, $m)) {
    $nik = urldecode($m[1]);
    $card = '000' . substr(preg_replace('/\D/', '', $nik), -10);
    vclaim_api_respond(['peserta' => vclaim_api_peserta($card, $nik, urldecode($m[2]))]);
}

// 2. Generate SEP 2.0 / 1.1
if ($method === 'POST' && preg_match('#^SEP/(2\.0|1\.1)/insert#i', $path)) {
    $tsep = $body['request']['t_sep'] ?? [];
    $store = vclaim_load_store();
    $store['seq_sep'] = (int)($store['seq_sep'] ?? 0) + 1;
    $tglSep = $tsep['tglSep'] ?? date('Y-m-d');
    $mmyy = date('my', strtotime($tglSep) ?: time());
    $noSep = $koders . $mmyy . 'V' . str_pad((string)$store['seq_sep'], 6, '0', STR_PAD_LEFT);
    $noKartu = $tsep['noKartu'] ?? '0001234567890';
    $peserta = vclaim_api_peserta($noKartu, '', $tglSep);
    $jns = ($tsep['jnsPelayanan'] ?? '2') === '1' ? 'Rawat Inap' : 'Rawat Jalan';
    $klsHak = $tsep['klsRawat']['klsRawatHak'] ?? $peserta['hakKelas']['kode'];
    $sepObj = [
        'catatan' => $tsep['catatan'] ?? '-',
        'diagnosa' => $tsep['diagAwal'] ?? 'J06.9',
        'informasi' => ['dinsos' => null, 'prolanisPRB' => null, 'noSKTM' => null],
        'jnsPelayanan' => $jns,
        'kelasRawat' => 'Kelas ' . $klsHak,
        'klsRawat' => [
            'klsRawatHak' => (string)$klsHak,
            'klsRawatNaik' => $tsep['klsRawat']['klsRawatNaik'] ?? '',
            'pembiayaan' => $tsep['klsRawat']['pembiayaan'] ?? '',
            'penanggungJawab' => $tsep['klsRawat']['penanggungJawab'] ?? '',
        ],
        'cob' => $tsep['cob']['cob'] ?? '0',
        'katarak' => $tsep['katarak']['katarak'] ?? '0',
        'noRujukan' => $tsep['rujukan']['noRujukan'] ?? '',
        'noSep' => $noSep,
        'penjamin' => '-',
        'peserta' => [
            'asuransi' => '-',
            'hakKelas' => $peserta['hakKelas']['keterangan'],
            'jnsPeserta' => $peserta['jenisPeserta']['keterangan'],
            'kelamin' => $peserta['sex'] === 'L' ? 'Laki-Laki' : 'Perempuan',
            'nama' => $peserta['nama'],
            'noKartu' => $peserta['noKartu'],
            'noMr' => $tsep['noMR'] ?? $peserta['mr']['noMR'],
            'tglLahir' => $peserta['tglLahir'],
        ],
        'poli' => $tsep['poli']['tujuan'] ?? 'INT',
        'poliEksekutif' => ($tsep['poli']['eksekutif'] ?? '0') === '1' ? '1' : '0',
        'tglSep' => $tglSep,
    ];
    $store['seps'][$noSep] = $sepObj;
    vclaim_save_store($store);
    vclaim_api_respond(['sep' => $sepObj]);
}

// 3. Update / Delete / Pulang / Pengajuan / FingerPrint SEP
if ($method === 'PUT' && preg_match('#^SEP/(2\.0|1\.1)/update#i', $path)) {
    vclaim_api_respond($body['request']['t_sep']['noSep'] ?? 'OK');
}
if ($method === 'DELETE' && preg_match('#^SEP/(2\.0|1\.1)/delete#i', $path)) {
    $noSep = $body['request']['t_sep']['noSep'] ?? '';
    $store = vclaim_load_store();
    if ($noSep && isset($store['seps'][$noSep])) {
        unset($store['seps'][$noSep]);
        vclaim_save_store($store);
    }
    vclaim_api_respond($noSep ?: 'OK');
}
if ($method === 'PUT' && preg_match('#^SEP/2\.0/updtglplg#i', $path)) {
    vclaim_api_respond($body['request']['t_sep']['noSep'] ?? 'OK');
}
if ($method === 'POST' && preg_match('#^Sep/(pengajuanSEP|aprovalSEP)#i', $path)) {
    vclaim_api_respond($body['request']['t_sep']['noKartu'] ?? 'OK');
}
if (preg_match('#^SEP/FingerPrint/Peserta/([^/]+)/TglPelayanan/([^/]+)#i', $path)) {
    vclaim_api_respond(['kode' => '1', 'status' => 'Peserta telah melakukan Finger Print (Simulasi)']);
}
if (preg_match('#^SEP/FingerPrint/List/Peserta#i', $path)) {
    vclaim_api_respond(['list' => []]);
}

// 4. Cek SEP
if ($method === 'GET' && preg_match('#^SEP/?$#i', $path)) {
    vclaim_api_respond(null, 201, 'Nomor SEP tidak boleh kosong');
}
if ($method === 'GET' && preg_match('#^SEP/([^/]+)$#i', $path, $m)) {
    $noSep = urldecode($m[1]);
    $store = vclaim_load_store();
    if (isset($store['seps'][$noSep])) {
        vclaim_api_respond($store['seps'][$noSep]);
    }
    $peserta = vclaim_api_peserta('0001234567890');
    vclaim_api_respond([
        'noSep' => $noSep, 'tglSep' => date('Y-m-d'), 'jnsPelayanan' => 'Rawat Jalan',
        'kelasRawat' => 'Kelas 1',
        'klsRawat' => ['klsRawatHak' => '1', 'klsRawatNaik' => '', 'pembiayaan' => '', 'penanggungJawab' => ''],
        'cob' => '0', 'katarak' => '0', 'diagnosa' => 'J06.9', 'noRujukan' => '',
        'poli' => 'PENYAKIT DALAM', 'poliEksekutif' => '0', 'catatan' => 'SEP Simulasi', 'penjamin' => '-',
        'peserta' => [
            'asuransi' => '-', 'hakKelas' => $peserta['hakKelas']['keterangan'],
            'jnsPeserta' => $peserta['jenisPeserta']['keterangan'], 'kelamin' => 'Laki-Laki',
            'nama' => $peserta['nama'], 'noKartu' => $peserta['noKartu'],
            'noMr' => $peserta['mr']['noMR'], 'tglLahir' => $peserta['tglLahir'],
        ],
    ]);
}

// 5. Rujukan
if ($method === 'GET' && preg_match('#^Rujukan/(RS/)?List/Peserta/([^/]+)#i', $path, $m)) {
    $asal = !empty($m[1]) ? '2' : '1';
    $r = vclaim_api_rujukan(urldecode($m[2]), '', $asal);
    vclaim_api_respond(['asalFaskes' => $asal, 'rujukan' => [$r['rujukan']]]);
}
if ($method === 'GET' && preg_match('#^Rujukan/(RS/)?Peserta/([^/]+)#i', $path, $m)) {
    $asal = !empty($m[1]) ? '2' : '1';
    vclaim_api_respond(vclaim_api_rujukan(urldecode($m[2]), '', $asal));
}
if ($method === 'GET' && preg_match('#^Rujukan/(RS/)?([^/]+)$#i', $path, $m)) {
    $asal = !empty($m[1]) ? '2' : '1';
    vclaim_api_respond(vclaim_api_rujukan('0001234567890', urldecode($m[2]), $asal));
}

// 6. Rencana Kontrol / SKDP / SPRI
if ($method === 'GET' && preg_match('#^RencanaKontrol/ListRencanaKontrol/#i', $path)) {
    $store = vclaim_load_store();
    vclaim_api_respond(['list' => array_values($store['skdps'] ?? [])]);
}
if ($method === 'POST' && preg_match('#^RencanaKontrol/(insert|InsertSPRI)#i', $path, $m)) {
    $req = $body['request'] ?? [];
    $store = vclaim_load_store();
    $store['seq_skdp'] = (int)($store['seq_skdp'] ?? 0) + 1;
    $isSpri = stripos($m[1], 'SPRI') !== false;
    $noSurat = $koders . date('my') . ($isSpri ? 'K' : 'R') . str_pad((string)$store['seq_skdp'], 6, '0', STR_PAD_LEFT);
    $tgl = $req['tglRencanaKontrol'] ?? date('Y-m-d');
    $p = vclaim_api_peserta((string)($req['noKartu'] ?? '0001234567890'));
    $item = [
        'noSuratKontrol' => $noSurat, 'jnsKontrol' => $isSpri ? '1' : '2',
        'jnsPelayanan' => $isSpri ? 'Rawat Inap' : 'Rawat Jalan',
        'tglRencanaKontrol' => $tgl, 'tglTerbitKontrol' => date('Y-m-d'),
        'noSepAsalKontrol' => $req['noSEP'] ?? '', 'poliAsal' => $req['poliKontrol'] ?? 'INT',
        'namaPoliAsal' => 'PENYAKIT DALAM', 'poliTujuan' => $req['poliKontrol'] ?? 'INT',
        'namaPoliTujuan' => 'PENYAKIT DALAM', 'tglSEP' => date('Y-m-d'),
        'kodeDokter' => $req['kodeDokter'] ?? '10001', 'namaDokter' => 'dr. Ahmad Fauzi, Sp.PD',
        'noKartu' => $p['noKartu'], 'nama' => $p['nama'], 'terbitSEP' => 'Belum',
    ];
    $store['skdps'][$noSurat] = $item;
    vclaim_save_store($store);
    vclaim_api_respond($isSpri
        ? ['noSPRI' => $noSurat, 'tglRencanaKontrol' => $tgl, 'namaDokter' => $item['namaDokter'], 'noKartu' => $item['noKartu'], 'nama' => $item['nama'], 'kelamin' => 'Laki-laki', 'tglLahir' => $p['tglLahir']]
        : ['noSuratKontrol' => $noSurat, 'tglRencanaKontrol' => $tgl, 'namaDokter' => $item['namaDokter'], 'noKartu' => $item['noKartu'], 'nama' => $item['nama'], 'kelamin' => 'Laki-laki', 'tglLahir' => $p['tglLahir']]);
}
if ($method === 'GET' && preg_match('#^RencanaKontrol/ListSpesialistik/#i', $path)) {
    vclaim_api_respond(['list' => array_map(fn($x) => [
        'kodePoli' => $x['kode'], 'namaPoli' => $x['nama'], 'kapasitas' => '50', 'jmlRencanaKontroldanRujukan' => '3', 'persentase' => '6.00',
    ], vclaim_ref_poli())]);
}
if ($method === 'GET' && preg_match('#^RencanaKontrol/JadwalPraktekDokter/#i', $path)) {
    $store = vclaim_load_store();
    vclaim_api_respond(['list' => array_map(fn($d) => [
        'kodeDokter' => $d['kode'], 'namaDokter' => $d['nama'], 'jadwalPraktek' => '08:00-14:00', 'kapasitas' => '50',
    ], array_values(array_filter($store['ref_dokter'], fn($d) => !empty($d['aktif']))))]);
}

// 7. Referensi
if (preg_match('#^referensi/dokter/#i', $path)) {
    $store = vclaim_load_store();
    vclaim_api_respond(['list' => array_map(fn($d) => ['kode' => $d['kode'], 'nama' => $d['nama']], $store['ref_dokter'])]);
}
if (preg_match('#^referensi/poli/#i', $path)) {
    vclaim_api_respond(['poli' => vclaim_ref_poli()]);
}
if (preg_match('#^referensi/diagnosa/#i', $path)) {
    vclaim_api_respond(['diagnosa' => vclaim_ref_diagnosa()]);
}
if (preg_match('#^referensi/faskes/#i', $path)) {
    vclaim_api_respond(['faskes' => [
        ['kode' => '01140001', 'nama' => 'PUSKESMAS SIMULASI SEMARANG'],
        ['kode' => '01140002', 'nama' => 'KLINIK PRATAMA SIMULASI'],
    ]]);
}
if (preg_match('#^referensi/propinsi#i', $path)) vclaim_api_respond(['list' => [['kode' => '12', 'nama' => 'JAWA TENGAH']]]);
if (preg_match('#^referensi/kabupaten/#i', $path)) vclaim_api_respond(['list' => [['kode' => '0114', 'nama' => 'KOTA SEMARANG']]]);
if (preg_match('#^referensi/kecamatan/#i', $path)) vclaim_api_respond(['list' => [['kode' => '011401', 'nama' => 'SEMARANG TENGAH']]]);
if (preg_match('#^monitoring/HistoriPelayanan/#i', $path)) vclaim_api_respond(['histori' => []]);
if (preg_match('#^sep/(JasaRaharja/Suplesi|KllInduk/List)#i', $path)) vclaim_api_respond(['jaminan' => [], 'list' => []]);

vclaim_api_respond(['list' => []]);
