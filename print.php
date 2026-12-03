<?php
/**
 * Printable documents for VirtualClaim Web (/vclaim/print.php).
 * Matches BPJS VClaim User Manual 2025 formats:
 * - type=sep (SEP Elektronik + QR Code)
 * - type=rujukan (Surat Rujukan)
 * - type=skdp (Surat Rencana Kontrol / SPRI)
 * - type=prb (Surat Rujuk Balik PRB)
 */
declare(strict_types=1);

session_name('VCLAIM_SIM_SESSION');
session_start();
if (empty($_SESSION['vclaim_user'])) {
    http_response_code(403);
    echo 'Silakan login ke VirtualClaim terlebih dahulu.';
    exit;
}

require_once __DIR__ . '/lib/store.php';
$store = vclaim_load_store();
$branding = $store['branding'] ?? [];
$rsName = (string)($branding['rs_name'] ?? vclaim_rs_name());
$hasLogo = !empty($branding['logo_file']) && is_file(vclaim_store_dir() . '/' . basename((string)$branding['logo_file']));
$logoUrl = $hasLogo ? ('api.php?action=logo_file&v=' . (int)($branding['logo_v'] ?? 1)) : '';
$type = $_GET['type'] ?? 'sep';
$id   = trim((string)($_GET['id'] ?? ''));

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$docTitle = 'Cetak Dokumen VirtualClaim';
$item = null;
if ($type === 'sep') {
    $item = $store['seps'][$id] ?? null;
    $docTitle = 'SURAT ELEGIBILITAS PESERTA - ' . $id;
} elseif ($type === 'rujukan') {
    $item = $store['rujukans'][$id] ?? null;
    $docTitle = 'SURAT RUJUKAN - ' . $id;
} elseif ($type === 'skdp') {
    $item = $store['skdps'][$id] ?? null;
    $docTitle = 'SURAT RENCANA KONTROL / SPRI - ' . $id;
} elseif ($type === 'prb') {
    $item = $store['prbs'][$id] ?? null;
    $docTitle = 'SURAT RUJUK BALIK (PRB) - ' . $id;
}

if (!$item) {
    http_response_code(404);
    echo 'Dokumen tidak ditemukan.';
    exit;
}
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title><?= h($docTitle) ?></title>
<style>
  * { box-sizing: border-box; }
  body { font-family: Arial, Helvetica, sans-serif; color: #111; margin: 0; padding: 24px; background: #f3f4f6; }
  .sheet { max-width: 820px; margin: 0 auto; background: #fff; padding: 24px 28px; border: 1px solid #d1d5db; position: relative; overflow: hidden; }
  .sheet::before {
    content: 'PASIEN DUMMY';
    position: absolute; top: 50%; left: 50%;
    transform: translate(-50%, -50%) rotate(-24deg);
    font-size: 56px; font-weight: 800; letter-spacing: 8px;
    color: rgba(220, 38, 38, 0.11); white-space: nowrap;
    pointer-events: none; z-index: 5;
  }
  .header { display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #0b5394; padding-bottom: 10px; margin-bottom: 14px; }
  .brand { display: flex; align-items: center; gap: 12px; }
  .bpjs-mark { width: 42px; height: 42px; border-radius: 50%; background: linear-gradient(135deg, #008a4b 50%, #0b5394 50%); display:flex; align-items:center; justify-content:center; color:#fff; font-weight:700; font-size:13px; }
  .brand-text .b1 { font-size: 16px; font-weight: 700; color: #008a4b; }
  .brand-text .b1 span { color: #0b5394; }
  .brand-text .b2 { font-size: 10px; color: #444; }
  .doc-title { text-align: center; flex: 1; }
  .doc-title .t1 { font-size: 15px; font-weight: 700; letter-spacing: .3px; }
  .doc-title .t2 { font-size: 13px; font-weight: 600; margin-top: 2px; }
  .badge-box { border: 1.5px solid #c0392b; color: #c0392b; padding: 5px 10px; font-size: 11px; font-weight: 700; text-align: center; }
  .grid2 { display: grid; grid-template-columns: 1.25fr 1fr; gap: 14px; font-size: 12px; }
  table.kv { width: 100%; border-collapse: collapse; font-size: 12px; }
  table.kv td { padding: 3px 4px; vertical-align: top; }
  table.kv td.k { width: 125px; color: #333; }
  table.kv td.c { width: 10px; }
  table.kv td.v { font-weight: 600; }
  .footer-sep { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 16px; gap: 16px; }
  .notice { font-size: 9.5px; color: #333; line-height: 1.45; max-width: 560px; }
  .notice-box { border: 1px solid #d97706; background: #fffbeb; padding: 5px 8px; margin-top: 5px; font-size: 9px; }
  .qr-wrap { text-align: center; font-size: 10.5px; min-width: 150px; }
  .qr-wrap canvas { display: block; margin: 6px auto 4px; border: 1px solid #e5e7eb; padding: 3px; }
  .meta-print { font-size: 9px; color: #666; margin-top: 10px; border-top: 1px dashed #ccc; padding-top: 6px; display:flex; justify-content:space-between; }
  .toolbar { max-width: 820px; margin: 0 auto 12px; display: flex; justify-content: flex-end; gap: 8px; }
  .btn { padding: 7px 14px; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600; }
  .btn-print { background: #00a65a; color: #fff; }
  .btn-close { background: #6b7280; color: #fff; }
  @media print {
    body { background: #fff; padding: 0; }
    .toolbar { display: none; }
    .sheet { border: none; padding: 8px; }
  }
</style>
</head>
<body>
<div class="toolbar">
  <button class="btn btn-print" onclick="window.print()">Cetak Dokumen</button>
  <button class="btn btn-close" onclick="window.close()">Tutup</button>
</div>
<div class="sheet">
  <div class="header">
    <div class="brand">
      <?php if ($hasLogo): ?>
        <img src="<?= h($logoUrl) ?>" alt="Logo" style="height:44px;max-width:120px;object-fit:contain;">
      <?php else: ?>
        <div class="bpjs-mark">BPJS</div>
      <?php endif; ?>
      <div class="brand-text">
        <div class="b1"><span>BPJS</span> Kesehatan</div>
        <div class="b2">Simulasi Lab RMIK — VirtualClaim</div>
      </div>
    </div>
    <div class="doc-title">
      <?php if ($type === 'sep'): ?>
        <div class="t1">SURAT ELEGIBILITAS PESERTA</div>
        <div class="t2"><?= h($rsName) ?></div>
      <?php elseif ($type === 'rujukan'): ?>
        <div class="t1">SURAT RUJUKAN</div>
        <div class="t2"><?= h($rsName) ?></div>
      <?php elseif ($type === 'skdp'): ?>
        <div class="t1"><?= ($item['jnsKontrol'] ?? '2') === '1' ? 'SURAT PERINTAH RAWAT INAP (SPRI)' : 'SURAT RENCANA KONTROL' ?></div>
        <div class="t2"><?= h($rsName) ?></div>
      <?php elseif ($type === 'prb'): ?>
        <div class="t1">SURAT RUJUK BALIK (PRB)</div>
        <div class="t2"><?= h($rsName) ?></div>
      <?php endif; ?>
    </div>
    <?php if ($type === 'rujukan'): ?>
      <div class="badge-box">== Rujukan <?= h($item['tipeRujukan']) ?> ==<br><?= h($item['jnsPelayanan']) ?></div>
    <?php elseif ($type === 'skdp'): ?>
      <div style="text-align:right;font-size:11px;"><b>No. <?= h($item['noSuratKontrol']) ?></b><br>Tgl. <?= h($item['tglTerbitKontrol'] ?? date('Y-m-d')) ?></div>
    <?php elseif ($type === 'prb'): ?>
      <div style="text-align:right;font-size:11px;"><b>No. SRB: <?= h($item['noSrb']) ?></b><br>Tgl. <?= h($item['tglRujukBalik']) ?></div>
    <?php endif; ?>
  </div>

<?php if ($type === 'sep'): $p = $item['peserta'] ?? []; ?>
  <div class="grid2">
    <table class="kv">
      <tr><td class="k">No. SEP</td><td class="c">:</td><td class="v"><?= h($item['noSep']) ?></td></tr>
      <tr><td class="k">Tgl. SEP</td><td class="c">:</td><td class="v"><?= h($item['tglSep']) ?></td></tr>
      <tr><td class="k">No. Kartu</td><td class="c">:</td><td class="v"><?= h($p['noKartu'] ?? '') ?> ( MR. <?= h($p['noMr'] ?? '-') ?> )</td></tr>
      <tr><td class="k">Nama Peserta</td><td class="c">:</td><td class="v"><?= h($p['nama'] ?? '') ?></td></tr>
      <tr><td class="k">Tgl. Lahir</td><td class="c">:</td><td class="v"><?= h($p['tglLahir'] ?? '') ?> &nbsp; Kelamin: <?= h($p['kelamin'] ?? '') ?></td></tr>
      <tr><td class="k">No. Telepon</td><td class="c">:</td><td class="v"><?= h($p['noTelepon'] ?? '-') ?></td></tr>
      <tr><td class="k">Sub/Spesialis</td><td class="c">:</td><td class="v"><?= h($item['poli'] ?? '-') ?></td></tr>
      <tr><td class="k">Dokter</td><td class="c">:</td><td class="v"><?= h($item['dpjp'] ?? '-') ?></td></tr>
      <tr><td class="k">Faskes Perujuk</td><td class="c">:</td><td class="v"><?= h($item['ppkPerujuk'] ?? '-') ?></td></tr>
      <tr><td class="k">Diagnosa Awal</td><td class="c">:</td><td class="v"><?= h($item['diagnosa'] ?? '-') ?></td></tr>
      <tr><td class="k">Catatan</td><td class="c">:</td><td class="v"><?= h($item['catatan'] ?? '-') ?></td></tr>
    </table>
    <table class="kv">
      <tr><td class="k">Peserta</td><td class="c">:</td><td class="v"><?= h($p['jnsPeserta'] ?? '-') ?></td></tr>
      <tr><td class="k">Jns. Rawat</td><td class="c">:</td><td class="v"><?= h($item['jnsPelayanan'] ?? 'Rawat Jalan') ?></td></tr>
      <tr><td class="k">Jns. Kunjungan</td><td class="c">:</td><td class="v"><?= h($item['jnsKunjungan'] ?? 'Konsultasi dokter (pertama)') ?></td></tr>
      <tr><td class="k">Poli Perujuk</td><td class="c">:</td><td class="v">-</td></tr>
      <tr><td class="k">Kls. Hak</td><td class="c">:</td><td class="v"><?= h($p['hakKelas'] ?? '-') ?></td></tr>
      <tr><td class="k">Kls. Rawat</td><td class="c">:</td><td class="v"><?= h($item['kelasRawat'] ?? '-') ?></td></tr>
      <tr><td class="k">Penjamin</td><td class="c">:</td><td class="v"><?= h($item['penjamin'] ?? '-') ?></td></tr>
    </table>
  </div>
  <div class="footer-sep">
    <div class="notice">
      *Saya menyetujui BPJS Kesehatan menggunakan informasi medis pasien jika diperlukan.<br>
      *SEP Bukan sebagai bukti penjaminan peserta.
      <div class="notice-box">
        ** Dengan tampilnya luaran SEP elektronik ini merupakan hasil validasi terhadap eligibilitas Pasien secara elektronik (validasi finger print atau biometrik / sistem validasi lain) dan selanjutnya Pasien dapat mengakses pelayanan kesehatan rujukan sesuai ketentuan berlaku. Kebenaran dan keaslian atas informasi data Pasien menjadi tanggung jawab penuh FKRTL.
      </div>
    </div>
    <div class="qr-wrap">
      <div>Pasien/Keluarga Pasien</div>
      <canvas id="qrCanvas" width="84" height="84" data-qr="<?= h($p['noKartu'] ?? $item['noSep']) ?>"></canvas>
      <div style="font-weight:700;"><?= h($p['nama'] ?? '') ?></div>
    </div>
  </div>
<?php elseif ($type === 'rujukan'): $p = $item['peserta'] ?? []; ?>
  <table class="kv">
    <tr><td class="k">No. Rujukan</td><td class="c">:</td><td class="v"><?= h($item['noRujukan']) ?></td></tr>
    <tr><td class="k">Tgl. Rujukan</td><td class="c">:</td><td class="v"><?= h($item['tglRujukan']) ?> (Berlaku s.d. <?= h($item['tglBerlaku']) ?>)</td></tr>
    <tr><td class="k">Kepada Yth</td><td class="c">:</td><td class="v"><?= h($item['poliRujukan']) ?> — <?= h($item['ppkDirujuk']) ?></td></tr>
    <tr><td class="k">No. Kartu</td><td class="c">:</td><td class="v"><?= h($p['noKartu'] ?? '') ?></td></tr>
    <tr><td class="k">Nama Peserta</td><td class="c">:</td><td class="v"><?= h($p['nama'] ?? '') ?> (<?= h($p['kelamin'] ?? '') ?>)</td></tr>
    <tr><td class="k">Tgl. Lahir</td><td class="c">:</td><td class="v"><?= h($p['tglLahir'] ?? '') ?></td></tr>
    <tr><td class="k">Diagnosa</td><td class="c">:</td><td class="v"><?= h($item['diagnosa']) ?></td></tr>
    <tr><td class="k">Keterangan</td><td class="c">:</td><td class="v"><?= h($item['catatan'] ?: '-') ?></td></tr>
  </table>
  <p style="font-size:12px;margin-top:14px;">Demikian atas bantuannya, diucapkan banyak terima kasih.</p>
  <div style="text-align:right;margin-top:26px;font-size:12px;">Mengetahui,<br><br><br><b><?= h(VCLAIM_RS_NAME) ?></b></div>
<?php elseif ($type === 'skdp'): ?>
  <table class="kv">
    <tr><td class="k">Kepada Yth</td><td class="c">:</td><td class="v"><?= h($item['namaDokter']) ?> (<?= h($item['namaPoliTujuan'] ?? $item['poliTujuan']) ?>)</td></tr>
    <tr><td class="k">No. Kartu</td><td class="c">:</td><td class="v"><?= h($item['noKartu']) ?></td></tr>
    <tr><td class="k">Nama Peserta</td><td class="c">:</td><td class="v"><?= h($item['nama']) ?></td></tr>
    <tr><td class="k">No. SEP Asal</td><td class="c">:</td><td class="v"><?= h($item['noSepAsalKontrol'] ?: '-') ?></td></tr>
    <tr><td class="k">Diagnosa</td><td class="c">:</td><td class="v"><?= h($item['diagnosa'] ?? '-') ?></td></tr>
    <tr><td class="k">Rencana Kontrol/Inap</td><td class="c">:</td><td class="v"><?= h($item['tglRencanaKontrol']) ?> (<?= h($item['jnsPelayanan']) ?>)</td></tr>
  </table>
  <p style="font-size:12px;margin-top:14px;">Demikian atas bantuannya, diucapkan banyak terima kasih.</p>
  <div style="text-align:right;margin-top:26px;font-size:12px;">Mengetahui DPJP,<br><br><br><b><?= h($item['namaDokter']) ?></b></div>
<?php elseif ($type === 'prb'): $p = $item['peserta'] ?? []; ?>
  <div class="grid2">
    <table class="kv">
      <tr><td class="k">Kepada Yth</td><td class="c">:</td><td class="v">FKTP Asal Peserta</td></tr>
      <tr><td class="k">No. Kartu</td><td class="c">:</td><td class="v"><?= h($p['noKartu'] ?? '') ?></td></tr>
      <tr><td class="k">Nama Peserta</td><td class="c">:</td><td class="v"><?= h($p['nama'] ?? '') ?></td></tr>
      <tr><td class="k">Tgl. Lahir</td><td class="c">:</td><td class="v"><?= h($p['tglLahir'] ?? '') ?></td></tr>
      <tr><td class="k">Diagnosa</td><td class="c">:</td><td class="v"><?= h($item['diagnosa']) ?></td></tr>
      <tr><td class="k">Program PRB</td><td class="c">:</td><td class="v"><?= h($item['programPrb']) ?></td></tr>
      <tr><td class="k">Keterangan</td><td class="c">:</td><td class="v"><?= h($item['keterangan']) ?></td></tr>
      <tr><td class="k">Saran FKTP</td><td class="c">:</td><td class="v"><?= h($item['saran']) ?></td></tr>
    </table>
    <div style="font-size:12px;">
      <b>R/ Obat Generik PRB:</b>
      <ol style="padding-left:18px;margin-top:6px;">
        <?php foreach (($item['obat'] ?? []) as $ob): ?>
          <li><?= h($ob['nama'] ?? '') ?> — Signa <?= h($ob['s1'] ?? '1') ?>x<?= h($ob['s2'] ?? '1') ?> (Jml: <?= h($ob['jumlah'] ?? '10') ?>)</li>
        <?php endforeach; ?>
        <?php if (empty($item['obat'])): ?><li><i>(Belum ada daftar obat)</i></li><?php endif; ?>
      </ol>
    </div>
  </div>
  <div style="text-align:right;margin-top:26px;font-size:12px;">Mengetahui DPJP,<br><br><br><b><?= h($item['dpjp']) ?></b></div>
<?php endif; ?>
  <div class="meta-print">
    <span>Cetakan Simulasi Lab RMIK • <?= date('d-m-Y H:i:s') ?> WIB</span>
    <span>DOKUMEN SIMULASI PRAKTIKUM (BUKAN DOKUMEN RESMI BPJS)</span>
  </div>
</div>
<script>
// Deterministic compact matrix visual QR code (offline, no CDN)
(function(){
  const c = document.getElementById('qrCanvas');
  if (!c) return;
  const txt = c.dataset.qr || '0001234567890';
  const ctx = c.getContext('2d');
  const n = 21, s = Math.floor(c.width / n);
  ctx.fillStyle = '#fff'; ctx.fillRect(0,0,c.width,c.height);
  ctx.fillStyle = '#000';
  function finder(ox, oy){
    for(let y=0;y<7;y++) for(let x=0;x<7;x++){
      if(x===0||x===6||y===0||y===6||(x>=2&&x<=4&&y>=2&&y<=4)) ctx.fillRect((ox+x)*s,(oy+y)*s,s,s);
    }
  }
  finder(0,0); finder(n-7,0); finder(0,n-7);
  let h = 2166136261;
  for(let i=0;i<txt.length;i++) h = Math.imul(h ^ txt.charCodeAt(i), 16777619);
  for(let y=0;y<n;y++) for(let x=0;x<n;x++){
    const inFinder = (x<8&&y<8)||(x>=n-8&&y<8)||(x<8&&y>=n-8);
    if(inFinder) continue;
    h = Math.imul(h ^ (x*31 + y*17), 16777619);
    if((h >>> 0) % 2 === 0) ctx.fillRect(x*s,y*s,s,s);
  }
})();
</script>
</body>
</html>
