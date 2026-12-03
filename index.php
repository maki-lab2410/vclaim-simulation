<?php
declare(strict_types=1);
?><!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>VirtualClaim — Simulasi VClaim BPJS</title>
  <link id="appFavicon" rel="icon" href="data:,">
  <link rel="stylesheet" href="assets/app.css?v=7">
</head>
<body>

<div id="toastWrap" class="toast-wrap"></div>

<!-- 1. LOGIN SCREEN -->
<div id="loginView" class="login-page hidden">
  <div class="login-card">
    <div class="login-brand">
      <div class="brand-emblem" id="loginBrandLogo">
        <svg class="ico ico-lg" viewBox="0 0 24 24"><path d="M12 2L3 7v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V7l-9-5z"/><path d="M9 12l2 2 4-4"/></svg>
      </div>
      <div>
        <div class="title">Virtual<span>Claim</span></div>
        <div class="sub" id="loginBrandSub">Simulasi BPJS VClaim • Lab Rekam Medis</div>
      </div>
    </div>

    <div id="sopanLoginWrap">
      <a href="sso.php?action=login" class="btn-sopan">
        <svg class="ico" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        <span>Login with SOPAN</span>
      </a>

      <div style="text-align:center;margin-top:14px;">
        <button type="button" class="btn btn-ghost btn-sm" id="btnToggleDemo" style="width:100%;justify-content:center;color:#64748b;">
          Akses Demo / Login Manual ▾
        </button>
      </div>
    </div>

    <form id="demoLoginForm" class="hidden" style="margin-top:14px;padding-top:14px;border-top:1px solid var(--border);">
      <div class="form-row">
        <label>Username</label>
        <input type="text" id="loginUser" placeholder="Demo: vclaim" autocomplete="username" required>
      </div>
      <div class="form-row">
        <label>Password</label>
        <input type="password" id="loginPass" placeholder="Demo: vclaim123" autocomplete="current-password" required>
      </div>
      <div class="captcha-row">
        <div id="captchaText" class="captcha-box">-----</div>
        <button type="button" class="btn btn-ghost" id="btnRefreshCaptcha" title="Muat ulang captcha" style="padding:11px 12px;">
          <svg class="ico" viewBox="0 0 24 24"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
        </button>
      </div>
      <div class="form-row">
        <input type="text" id="loginCaptcha" placeholder="Ketik 5 karakter captcha di atas" required>
      </div>
      <button type="submit" class="btn btn-success" style="width:100%;padding:10px;margin-top:6px;">Sign In</button>
    </form>

    <div class="login-footer">
      <span>VClaim Simulasi v6.7</span>
      <span>© 2026 <strong>@maki</strong></span>
    </div>
  </div>
</div>

<!-- 2. DISCLAIMER MODAL -->
<div id="disclaimerModal" class="modal-backdrop hidden">
  <div class="modal-box">
    <div class="modal-head">
      <h3>
        <svg class="ico ico-lg" style="color:#dc2626;" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        DISCLAIMER!
      </h3>
    </div>
    <div class="modal-body">
      <ol class="disclaimer-box">
        <li>Data berikut yang akan Anda unduh bersifat rahasia dan hanya ditujukan untuk penggunaan individu atau entitas yang dituju/disetujui/berhak.</li>
        <li>Apabila data yang Anda terima terdapat kesalahan isi/konten, harap segera memberitahukan kepada BPJS Kesehatan atau pengelola praktikum.</li>
        <li>Anda tidak diperkenankan menyebarkan, mendistribusikan, atau menyalin data ini di luar kepentingan praktikum.</li>
        <li>Segala tindakan penyalahgunaan terhadap data ini bukan menjadi tanggung jawab BPJS Kesehatan.</li>
      </ol>
      <label class="check-agree">
        <input type="checkbox" id="chkDisclaimer">
        <span>Saya telah membaca dan menyetujui ketentuan di atas</span>
      </label>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn btn-ghost" id="btnDisclaimerCancel">Batal</button>
      <button type="button" class="btn btn-success" id="btnDisclaimerOk">Setuju &amp; Masuk</button>
    </div>
  </div>
</div>

<!-- 3. MAIN APPLICATION SHELL -->
<div id="appView" class="app-shell hidden">
  <aside class="sidebar">
    <div class="sidebar-brand">
      <div class="sb-mark" id="sbBrandLogo">VC</div>
      <div class="sb-title">Virtual<span>Claim</span></div>
    </div>
    <div class="user-panel">
      <div class="user-avatar" id="sbAvatar">U</div>
      <div class="user-meta">
        <div class="uname" id="sbUserName">User</div>
        <div class="urs" id="sbRsName">RS SIMULASI PRAKTIKUM</div>
      </div>
    </div>

    <div class="nav-section">Menu Utama</div>
    <ul class="nav-list" id="sidebarNav">
      <li class="nav-item active" data-page="dashboard">
        <a><span class="nav-lbl"><svg class="ico" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>Dashboard</span></a>
      </li>

      <li class="nav-item open" data-group="sep">
        <a class="group-toggle">
          <span class="nav-lbl"><svg class="ico" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>SEP</span>
          <svg class="ico chev" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
        </a>
        <ul class="nav-sub">
          <li><a data-page="sep_buat">Pembuatan SEP</a></li>
          <li><a data-page="sep_persetujuan">Persetujuan SEP</a></li>
          <li><a data-page="sep_pulang">Update Pulang SEP</a></li>
        </ul>
      </li>

      <li class="nav-item" data-group="rujukan">
        <a class="group-toggle">
          <span class="nav-lbl"><svg class="ico" viewBox="0 0 24 24"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>Rujukan</span>
          <svg class="ico chev" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
        </a>
        <ul class="nav-sub">
          <li><a data-page="rujukan_form">Form Rujukan</a></li>
          <li><a data-page="rujukan_khusus">Rujukan Khusus</a></li>
        </ul>
      </li>

      <li class="nav-item" data-page="prb">
        <a><span class="nav-lbl"><svg class="ico" viewBox="0 0 24 24"><polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 0 0-4-4H4"/></svg>Rujuk Balik (PRB)</span></a>
      </li>

      <li class="nav-item" data-page="skdp">
        <a>
          <span class="nav-lbl"><svg class="ico" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>Kontrol / Inap</span>
          <span class="badge-new">NEW</span>
        </a>
      </li>

      <li class="nav-item" data-group="diva">
        <a class="group-toggle">
          <span class="nav-lbl"><svg class="ico" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>Digital Validation</span>
          <span class="badge-new">NEW</span>
        </a>
        <ul class="nav-sub">
          <li><a data-page="diva_form">Form Diva</a></li>
          <li><a data-page="diva_monitoring">Monitoring Klaim Diva</a></li>
        </ul>
      </li>

      <li class="nav-item" data-page="kirim_file">
        <a><span class="nav-lbl"><svg class="ico" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>Kirim File</span></a>
      </li>

      <li class="nav-item" data-group="ref">
        <a class="group-toggle">
          <span class="nav-lbl"><svg class="ico" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>Referensi</span>
          <svg class="ico chev" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
        </a>
        <ul class="nav-sub">
          <li><a data-page="ref_ruang">Ruang Rawat</a></li>
          <li><a data-page="ref_dokter">Dokter</a></li>
          <li><a data-page="ref_logo">Pengaturan Logo</a></li>
          <li><a data-page="ref_integrasi">Integrasi SIMRS</a></li>
        </ul>
      </li>

      <li class="nav-item" data-page="laporan">
        <a><span class="nav-lbl"><svg class="ico" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>Laporan</span></a>
      </li>
    </ul>
  </aside>

  <div class="main-col">
    <header class="topbar">
      <div class="topbar-clock">
        <svg class="ico" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        <span id="liveClock">Memuat waktu...</span>
      </div>
      <div class="topbar-right">
        <span class="sync-pill"><span class="sync-dot"></span>Sinkron SIMGOS</span>
        <span class="user-chip" id="topUserName">User</span>
        <button type="button" class="btn btn-ghost btn-sm" id="btnLogout">
          <svg class="ico" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          Keluar
        </button>
      </div>
    </header>

    <main class="content-wrap" id="pageContent"></main>

    <footer class="footer-bar">
      <span>VirtualClaim Simulasi Praktikum RMIK — Data tersinkron lokal dengan SIMGOS</span>
      <span>© 2026 <strong>@maki</strong></span>
    </footer>
  </div>
</div>

<!-- MODAL EDIT SEP (replaces ugly browser prompt) -->
<div id="editSepModal" class="modal-backdrop hidden">
  <div class="modal-box" style="width:520px;">
    <div class="modal-head"><h3>Edit Data SEP</h3></div>
    <div class="modal-body">
      <input type="hidden" id="editSepNo">
      <div class="form-row"><label>No. SEP</label><input type="text" id="editSepNoDisp" disabled class="mono"></div>
      <div class="form-row"><label>Diagnosa Awal</label><input type="text" id="editSepDiag"></div>
      <div class="form-row"><label>No. Telepon</label><input type="text" id="editSepTelp"></div>
      <div class="form-row"><label>Catatan</label><textarea id="editSepCat" rows="2"></textarea></div>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn btn-ghost" onclick="closeEditSepModal()">Batal</button>
      <button type="button" class="btn btn-success" id="btnSaveEditSep">Simpan Perubahan</button>
    </div>
  </div>
</div>

<!-- MODAL DOWNLOAD PASSWORD LAPORAN -->
<div id="pwdModal" class="modal-backdrop hidden">
  <div class="modal-box" style="width:460px;">
    <div class="modal-head"><h3>Proteksi Password File Laporan</h3></div>
    <div class="modal-body">
      <div class="disclaimer-box" style="font-size:12px;">
        File akan terproteksi dengan Password (simulasi masking data).<br>
        • Wajib huruf besar, huruf kecil, angka, dan simbol (!,@,#,$,%,&amp;,_ atau ?)<br>
        • Panjang 8–16 karakter
      </div>
      <div class="form-row">
        <label>Buat Password File</label>
        <input type="password" id="lapPwdInput" placeholder="Contoh: Simulasi@2026">
      </div>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn btn-ghost" onclick="closePwdModal()">Batal</button>
      <button type="button" class="btn btn-success" id="btnPwdConfirm">OK &amp; Download</button>
    </div>
  </div>
</div>

<script src="assets/app.js?v=7"></script>
</body>
</html>
