<?php
/**
 * Shared data store & multi-SIMRS patient lookup adapter (none | simgos | khanza | mlite).
 * Uses configurable STORE_DIR (default: ./data or /var/lib/bpjs-mock).
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function vclaim_store_dir(): string {
    return (string)vclaim_cfg('STORE_DIR');
}

function vclaim_store_file(): string {
    return vclaim_store_dir() . '/store.json';
}

function vclaim_koders(): string {
    return (string)vclaim_cfg('APP_KODERS', '1801R001');
}

function vclaim_rs_name(): string {
    return (string)vclaim_cfg('APP_RS_NAME', 'RS SIMULASI PRAKTIKUM');
}

function vclaim_default_store(): array {
    return [
        'seq_sep' => 0,
        'seq_skdp' => 0,
        'seq_rujukan' => 0,
        'seq_rujukan_khusus' => 0,
        'seq_prb' => 0,
        'seq_persetujuan' => 0,
        'seq_diva' => 0,
        'seq_kirim' => 0,
        'seps' => [],
        'skdps' => [],
        'rujukans' => [],
        'rujukan_khusus' => [],
        'prbs' => [],
        'persetujuans' => [],
        'diva_claims' => [],
        'kirim_files' => [],
        'branding' => [
            'logo_file' => '',
            'logo_mime' => '',
            'logo_v' => 0,
            'rs_name' => vclaim_rs_name(),
            'app_subtitle' => (string)vclaim_cfg('APP_SUBTITLE', 'Simulasi BPJS VClaim • Lab Rekam Medis'),
        ],
        'ref_ruang' => [
            ['id' => 1, 'nama' => 'MAWAR'],
            ['id' => 2, 'nama' => 'MELATI'],
            ['id' => 3, 'nama' => 'ANGGREK'],
            ['id' => 4, 'nama' => 'ICU'],
            ['id' => 5, 'nama' => 'HCU'],
            ['id' => 6, 'nama' => 'EDELWEISS'],
        ],
        'ref_dokter' => [
            ['id' => 1, 'kode' => '10001', 'nama' => 'dr. Ahmad Fauzi, Sp.PD', 'poli' => 'INT', 'aktif' => true],
            ['id' => 2, 'kode' => '10002', 'nama' => 'dr. Siti Rahma, Sp.A', 'poli' => 'ANA', 'aktif' => true],
            ['id' => 3, 'kode' => '10003', 'nama' => 'dr. Budi Santoso, Sp.B', 'poli' => 'BED', 'aktif' => true],
            ['id' => 4, 'kode' => '10004', 'nama' => 'dr. Dewi Lestari, Sp.OG', 'poli' => 'OBG', 'aktif' => true],
            ['id' => 5, 'kode' => '10005', 'nama' => 'dr. Hendra Wijaya, Sp.M', 'poli' => 'MAT', 'aktif' => true],
            ['id' => 6, 'kode' => '10006', 'nama' => 'dr. Rina Kusuma, Sp.N', 'poli' => 'SAR', 'aktif' => true],
        ],
    ];
}

function vclaim_load_store(): array {
    $def = vclaim_default_store();
    $file = vclaim_store_file();
    if (!is_file($file)) {
        return $def;
    }
    $raw = @file_get_contents($file);
    $data = $raw ? json_decode($raw, true) : null;
    if (!is_array($data)) {
        return $def;
    }
    foreach ($def as $k => $v) {
        if (!array_key_exists($k, $data)) {
            $data[$k] = $v;
        }
    }
    return $data;
}

function vclaim_save_store(array $data): bool {
    $file = vclaim_store_file();
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    return @file_put_contents(
        $file,
        json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    ) !== false;
}

function vclaim_ref_poli(): array {
    return [
        ['kode' => 'INT', 'nama' => 'PENYAKIT DALAM'],
        ['kode' => 'ANA', 'nama' => 'ANAK'],
        ['kode' => 'BED', 'nama' => 'BEDAH'],
        ['kode' => 'OBG', 'nama' => 'OBGYN / KEBIDANAN'],
        ['kode' => 'MAT', 'nama' => 'MATA'],
        ['kode' => 'SAR', 'nama' => 'SARAF'],
        ['kode' => 'JAN', 'nama' => 'JANTUNG & PEMBULUH DARAH'],
        ['kode' => 'THT', 'nama' => 'THT-KL'],
        ['kode' => 'KLT', 'nama' => 'KULIT & KELAMIN'],
        ['kode' => 'IGD', 'nama' => 'INSTALASI GAWAT DARURAT'],
        ['kode' => 'HDL', 'nama' => 'HEMODIALISA'],
    ];
}

function vclaim_ref_diagnosa(): array {
    return [
        ['kode' => 'J06.9', 'nama' => 'J06.9 - Acute upper respiratory infection, unspecified'],
        ['kode' => 'I10',   'nama' => 'I10 - Essential (primary) hypertension'],
        ['kode' => 'E11.9', 'nama' => 'E11.9 - Type 2 diabetes mellitus without complications'],
        ['kode' => 'A15.0', 'nama' => 'A15.0 - Tuberculosis of lung, confirmed by sputum microscopy'],
        ['kode' => 'K29.7', 'nama' => 'K29.7 - Gastritis, unspecified'],
        ['kode' => 'N18.5', 'nama' => 'N18.5 - Chronic kidney disease, stage 5'],
        ['kode' => 'H25.9', 'nama' => 'H25.9 - Senile cataract, unspecified'],
        ['kode' => 'D56.1', 'nama' => 'D56.1 - Beta thalassaemia'],
        ['kode' => 'S06.0', 'nama' => 'S06.0 - Concussion (Cedera Kepala Ringan)'],
        ['kode' => 'A09',   'nama' => 'A09 - Diarrhoea and gastroenteritis of presumed infectious origin'],
    ];
}

/**
 * Optional read-only patient lookup from SIMGOS, SIMRS Khanza, or mLITE database.
 * Configured via PATIENT_SOURCE in .env (none | simgos | khanza | mlite).
 */
function vclaim_lookup_patient(string $noKartu, string $nik = ''): ?array {
    static $pdo = null;
    static $pdoFailed = false;
    if ($pdoFailed) return null;

    $source = (string)vclaim_cfg('PATIENT_SOURCE', 'none');
    // Auto-detect SIMGOS when running on a SIMGOS host if PATIENT_SOURCE is not explicitly disabled
    if ($source === 'none') {
        $simgosLocal = (string)vclaim_cfg('SIMGOS_LOCAL_PHP', '');
        if ($simgosLocal !== '' && is_readable($simgosLocal) && vclaim_cfg('DB_NAME', '') === '') {
            $source = 'simgos';
        } else {
            return null;
        }
    }

    try {
        if ($pdo === null) {
            $host = (string)vclaim_cfg('DB_HOST', '127.0.0.1');
            $port = (string)vclaim_cfg('DB_PORT', '3306');
            $db   = (string)vclaim_cfg('DB_NAME', '');
            $user = (string)vclaim_cfg('DB_USER', '');
            $pass = (string)vclaim_cfg('DB_PASS', '');

            if ($source === 'simgos' && ($db === '' || $user === '')) {
                $cfgFile = (string)vclaim_cfg('SIMGOS_LOCAL_PHP', '');
                if ($cfgFile !== '' && is_readable($cfgFile)) {
                    $cfg = require $cfgFile;
                    $ad = $cfg['db']['adapters']['BPJSAdapter'] ?? null;
                    if ($ad) {
                        $host = (string)($ad['hostname'] ?? '127.0.0.1');
                        $db   = 'master';
                        $user = (string)$ad['username'];
                        $pass = (string)$ad['password'];
                    }
                }
            }
            if ($db === '' || $user === '') {
                $pdoFailed = true;
                return null;
            }
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $db);
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        }

        if ($source === 'simgos') {
            $sql = 'SELECT p.NORM, p.NAMA, p.TANGGAL_LAHIR, p.JENIS_KELAMIN,
                           k.NOMOR AS NO_KARTU, ki.NOMOR AS NIK,
                           (SELECT kp.NOMOR FROM master.kontak_pasien kp WHERE kp.NORM = p.NORM LIMIT 1) AS TELP
                    FROM master.pasien p
                    LEFT JOIN master.kartu_asuransi_pasien k ON k.NORM = p.NORM AND k.JENIS = 2
                    LEFT JOIN master.kartu_identitas_pasien ki ON ki.NORM = p.NORM AND ki.JENIS = 1 ';
            if ($nik !== '') {
                $st = $pdo->prepare($sql . 'WHERE ki.NOMOR = ? LIMIT 1');
                $st->execute([$nik]);
                if ($row = $st->fetch()) return $row;
            }
            if ($noKartu !== '') {
                $st = $pdo->prepare($sql . 'WHERE k.NOMOR = ? LIMIT 1');
                $st->execute([$noKartu]);
                if ($row = $st->fetch()) return $row;
                $norm = (int)ltrim(substr($noKartu, 3), '0');
                if ($norm > 0 && str_starts_with($noKartu, '000')) {
                    $st = $pdo->prepare($sql . 'WHERE p.NORM = ? LIMIT 1');
                    $st->execute([$norm]);
                    if ($row = $st->fetch()) return $row;
                }
            }
        } elseif ($source === 'khanza' || $source === 'mlite') {
            // Standard SIMRS Khanza & mLITE `pasien` table schema
            $sql = 'SELECT no_rkm_medis AS NORM, nm_pasien AS NAMA, tgl_lahir AS TANGGAL_LAHIR,
                           CASE WHEN jk = "P" THEN 2 ELSE 1 END AS JENIS_KELAMIN,
                           no_peserta AS NO_KARTU, no_ktp AS NIK, no_tlp AS TELP
                    FROM pasien ';
            if ($nik !== '') {
                $st = $pdo->prepare($sql . 'WHERE no_ktp = ? LIMIT 1');
                $st->execute([$nik]);
                if ($row = $st->fetch()) return $row;
            }
            if ($noKartu !== '') {
                $st = $pdo->prepare($sql . 'WHERE no_peserta = ? LIMIT 1');
                $st->execute([$noKartu]);
                if ($row = $st->fetch()) return $row;
            }
        }
    } catch (Throwable $e) {
        $pdoFailed = true;
        return null;
    }
    return null;
}

function vclaim_make_peserta(string $noKartu, string $nik = ''): array {
    $cleanCard = preg_replace('/\D/', '', $noKartu);
    $cleanNik = preg_replace('/\D/', '', $nik);
    $row = vclaim_lookup_patient($cleanCard, $cleanNik);

    if ($row && !empty($row['NO_KARTU'])) {
        $cleanCard = preg_replace('/\D/', '', (string)$row['NO_KARTU']);
    }
    if ($cleanCard === '') $cleanCard = '0001234567890';
    $cleanCard = str_pad(substr($cleanCard, 0, 13), 13, '0', STR_PAD_LEFT);

    if ($row && !empty($row['NIK'])) {
        $cleanNik = preg_replace('/\D/', '', (string)$row['NIK']);
    }
    if (strlen($cleanNik) !== 16) {
        $cleanNik = '3374' . substr(str_pad($cleanCard, 12, '0', STR_PAD_LEFT), 0, 12);
    }
    $kelasIdx = ((int)substr($cleanCard, -1)) % 3 + 1;
    $kelasMap = [1 => 'Kelas 1', 2 => 'Kelas 2', 3 => 'Kelas 3'];
    $jenisMap = [
        1 => ['kode' => '14', 'keterangan' => 'PEKERJA MANDIRI'],
        2 => ['kode' => '13', 'keterangan' => 'PEGAWAI SWASTA'],
        3 => ['kode' => '21', 'keterangan' => 'PBI (APBN)'],
    ];
    $names = ['BUDI SANTOSO', 'SITI AMINAH', 'ANDI PRATAMA', 'DEWI KARTIKA', 'HENDRO WIJAYA', 'RINA PUSPITA'];
    $name = $row && !empty($row['NAMA']) ? strtoupper(trim((string)$row['NAMA'])) : $names[(int)substr($cleanCard, -2) % count($names)];
    $sex = $row ? (((int)$row['JENIS_KELAMIN'] === 2) ? 'Perempuan' : 'Laki-Laki') : (((int)substr($cleanCard, -1) % 2 === 0) ? 'Laki-Laki' : 'Perempuan');
    $tglLahir = ($row && !empty($row['TANGGAL_LAHIR'])) ? substr((string)$row['TANGGAL_LAHIR'], 0, 10) : '1992-05-15';
    $noMr = $row ? str_pad((string)$row['NORM'], 8, '0', STR_PAD_LEFT) : ('00' . substr($cleanCard, -6));
    $telp = ($row && !empty($row['TELP'])) ? trim((string)$row['TELP']) : '081249201835';
    return [
        'noKartu' => $cleanCard,
        'nik' => $cleanNik,
        'nama' => $name,
        'kelamin' => $sex,
        'tglLahir' => $tglLahir,
        'noMr' => $noMr,
        'noTelepon' => $telp,
        'statusPeserta' => 'AKTIF',
        'kdProvider' => '01140001',
        'nmProvider' => 'PUSKESMAS SIMULASI SEMARANG',
        'jnsPeserta' => $jenisMap[$kelasIdx]['keterangan'],
        'kdJenisPeserta' => $jenisMap[$kelasIdx]['kode'],
        'hakKelasKode' => (string)$kelasIdx,
        'hakKelas' => $kelasMap[$kelasIdx],
        'tglTMT' => '2020-01-01',
        'tglTAT' => '2050-05-15',
    ];
}

function vclaim_mask_card(string $card): string {
    if (strlen($card) < 8) return $card;
    return substr($card, 0, 4) . '*****' . substr($card, -4);
}

function vclaim_mask_name(string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    $out = [];
    foreach ($parts as $p) {
        $out[] = strlen($p) > 2 ? substr($p, 0, 2) . str_repeat('*', min(5, strlen($p) - 2)) : $p;
    }
    return implode(' ', $out);
}
