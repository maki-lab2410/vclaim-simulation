/* VirtualClaim Simulasi Lab RMIK — Polished UI/UX by @maki */
const state = {
  user: null,
  isStaff: false,
  branding: { has_logo: false, logo_url: '', rs_name: 'RS SIMULASI PRAKTIKUM', app_subtitle: 'Simulasi BPJS VClaim • Lab Rekam Medis' },
  page: 'dashboard',
  dash: null,
  selectedPeserta: null,
  selectedRujukanFktp: [],
  prbObatTemp: [],
  pendingReportJenis: null,
};

function applyBranding(b) {
  state.branding = { ...state.branding, ...b };
  const loginBox = $('loginBrandLogo');
  const sbBox = $('sbBrandLogo');
  const subEl = $('loginBrandSub');
  const fav = $('appFavicon');
  if (subEl && state.branding.app_subtitle) subEl.textContent = state.branding.app_subtitle;
  if (state.branding.has_logo && state.branding.logo_url) {
    const imgHtml = `<img src="${esc(state.branding.logo_url)}" alt="Logo" style="width:100%;height:100%;object-fit:contain;border-radius:6px;background:#fff;padding:2px;">`;
    if (loginBox) { loginBox.style.background = '#fff'; loginBox.innerHTML = imgHtml; }
    if (sbBox) { sbBox.style.background = '#fff'; sbBox.innerHTML = imgHtml; }
    if (fav) fav.href = state.branding.logo_url;
  } else {
    if (loginBox) {
      loginBox.style.background = '';
      loginBox.innerHTML = '<svg class="ico ico-lg" viewBox="0 0 24 24"><path d="M12 2L3 7v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V7l-9-5z"/><path d="M9 12l2 2 4-4"/></svg>';
    }
    if (sbBox) { sbBox.style.background = ''; sbBox.textContent = 'VC'; }
  }
  if (state.user && $('sbRsName')) {
    const roleLabel = (state.user.role || 'mahasiswa').toUpperCase();
    $('sbRsName').textContent = `${state.branding.rs_name} • ${roleLabel}`;
  }
}

function canModify(item) {
  if (state.isStaff) return true;
  if (!item || !item.created_by) return true;
  return String(item.created_by).toLowerCase() === String(state.user?.username || '').toLowerCase();
}

const ICO = {
  print: '<svg class="ico" viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>',
  edit: '<svg class="ico" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>',
  trash: '<svg class="ico" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>',
  search: '<svg class="ico" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>',
  plus: '<svg class="ico" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>',
  save: '<svg class="ico" viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>',
  download: '<svg class="ico" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>',
  upload: '<svg class="ico" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>',
  bed: '<svg class="ico ico-lg" viewBox="0 0 24 24"><path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/></svg>',
  user: '<svg class="ico ico-lg" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
  check: '<svg class="ico" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>',
};

function $(id) { return document.getElementById(id); }
function esc(s) { return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }
function todayStr() { return new Date().toISOString().slice(0, 10); }

function toast(msg, type = 'ok') {
  const wrap = $('toastWrap');
  const el = document.createElement('div');
  el.className = 'toast ' + type;
  const icon = type === 'ok'
    ? '<svg class="ico" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>'
    : '<svg class="ico" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
  el.innerHTML = icon + '<span>' + esc(msg) + '</span>';
  wrap.appendChild(el);
  setTimeout(() => el.remove(), 3800);
}

async function api(action, body = null, method = null) {
  const opts = { method: method || (body ? 'POST' : 'GET'), headers: { 'Accept': 'application/json' } };
  if (body) {
    opts.headers['Content-Type'] = 'application/json';
    opts.body = JSON.stringify(body);
  }
  const res = await fetch('api.php?action=' + encodeURIComponent(action), opts);
  const data = await res.json();
  if (!res.ok || data.ok === false) throw new Error(data.message || 'Permintaan gagal');
  return data;
}

function startClock() {
  const hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
  const bln = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
  function tick() {
    const d = new Date();
    const pad = n => String(n).padStart(2, '0');
    $('liveClock').textContent = `${hari[d.getDay()]}, ${d.getDate()} ${bln[d.getMonth()]} ${d.getFullYear()} • ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())} WIB`;
  }
  tick();
  setInterval(tick, 1000);
}

async function boot() {
  startClock();
  const params = new URLSearchParams(location.search);
  if (params.get('err')) toast('Login SOPAN gagal (' + params.get('err') + ').', 'err');

  const st = await api('auth_status');
  state.integration = st.integration || {};
  $('captchaText').textContent = st.captcha;
  applyBranding({
    has_logo: st.has_logo,
    logo_url: st.logo_url,
    rs_name: st.rs_name,
    app_subtitle: st.app_subtitle,
  });
  if (!st.sopan_enabled) {
    if ($('sopanLoginWrap')) $('sopanLoginWrap').classList.add('hidden');
    if ($('demoLoginForm')) {
      $('demoLoginForm').classList.remove('hidden');
      $('demoLoginForm').style.borderTop = 'none';
      $('demoLoginForm').style.paddingTop = '0';
      $('demoLoginForm').style.marginTop = '0';
    }
  }
  if (!st.logged_in) {
    $('loginView').classList.remove('hidden');
    $('appView').classList.add('hidden');
    return;
  }
  state.user = st.user;
  state.isStaff = !!st.is_staff;
  const roleLabel = (st.user.role || 'mahasiswa').toUpperCase();
  $('sbUserName').textContent = st.user.nama || st.user.username;
  $('topUserName').textContent = `${st.user.nama || st.user.username} (${roleLabel})`;
  $('sbAvatar').textContent = (st.user.nama || 'U').charAt(0).toUpperCase();
  $('sbRsName').textContent = `${st.rs_name} • ${roleLabel}`;

  $('loginView').classList.add('hidden');
  $('appView').classList.remove('hidden');
  if (!st.disclaimer_ok) {
    $('disclaimerModal').classList.remove('hidden');
  } else {
    navigate('dashboard');
  }
}

$('btnRefreshCaptcha').onclick = async () => {
  const r = await api('refresh_captcha');
  $('captchaText').textContent = r.captcha;
};
if ($('btnToggleDemo')) {
  $('btnToggleDemo').onclick = () => $('demoLoginForm').classList.toggle('hidden');
}

$('demoLoginForm').onsubmit = async (e) => {
  e.preventDefault();
  try {
    await api('login_demo', {
      username: $('loginUser').value.trim(),
      password: $('loginPass').value,
      captcha: $('loginCaptcha').value.trim(),
    });
    location.href = '/vclaim/';
  } catch (err) {
    toast(err.message, 'err');
    const r = await api('refresh_captcha');
    $('captchaText').textContent = r.captcha;
    $('loginCaptcha').value = '';
  }
};

$('btnDisclaimerCancel').onclick = async () => { await api('logout', {}); location.href = '/vclaim/'; };
$('btnDisclaimerOk').onclick = async () => {
  if (!$('chkDisclaimer').checked) { toast('Centang persetujuan terlebih dahulu.', 'warn'); return; }
  await api('accept_disclaimer', {});
  $('disclaimerModal').classList.add('hidden');
  navigate('dashboard');
};
$('btnLogout').onclick = async () => { await api('logout', {}); location.href = '/vclaim/'; };

document.querySelectorAll('#sidebarNav .group-toggle').forEach(a => {
  a.onclick = () => a.parentElement.classList.toggle('open');
});
document.querySelectorAll('#sidebarNav [data-page]').forEach(el => {
  el.onclick = () => navigate(el.dataset.page);
});

async function navigate(page) {
  state.page = page;
  document.querySelectorAll('#sidebarNav .active').forEach(el => el.classList.remove('active'));
  const target = document.querySelector(`#sidebarNav [data-page="${page}"]`);
  if (target) {
    target.classList.add('active');
    const parentLi = target.closest('.nav-item[data-group]');
    if (parentLi) parentLi.classList.add('open');
  }
  try {
    state.dash = await api('dashboard');
    if (page === 'dashboard') renderDashboard();
    else if (page === 'sep_buat') await renderSepBuat();
    else if (page === 'sep_persetujuan') await renderSepPersetujuan();
    else if (page === 'sep_pulang') await renderSepPulang();
    else if (page === 'rujukan_form') await renderRujukanForm();
    else if (page === 'rujukan_khusus') await renderRujukanKhusus();
    else if (page === 'prb') await renderPrb();
    else if (page === 'skdp') await renderSkdp();
    else if (page === 'diva_form') await renderDiva(false);
    else if (page === 'diva_monitoring') await renderDiva(true);
    else if (page === 'kirim_file') await renderKirimFile();
    else if (page === 'ref_ruang') renderRefRuang();
    else if (page === 'ref_dokter') renderRefDokter();
    else if (page === 'ref_logo') renderRefLogo();
    else if (page === 'ref_integrasi') renderRefIntegrasi();
    else if (page === 'laporan') renderLaporan();
  } catch (err) {
    toast(err.message, 'err');
  }
}

/* ==================== 1. DASHBOARD ==================== */
function renderDashboard() {
  const s = state.dash.stats;
  const poliRows = Object.entries(state.dash.poli_counts).map(([k, v]) =>
    `<tr><td>${esc(k)}</td><td><span class="tag tag-blue">${v} SEP</span></td></tr>`
  ).join('') || '<tr><td colspan="2" class="empty-state">Belum ada kunjungan SEP. Buat SEP baru atau dari SIMGOS.</td></tr>';

  const ruangRows = state.dash.ref_ruang.map((r, i) =>
    `<tr><td>${i+1}</td><td><b>${esc(r.nama)}</b></td><td><span class="tag tag-green">Tersedia</span></td></tr>`
  ).join('');

  $('pageContent').innerHTML = `
    <div class="page-header">
      <div><h1>Dashboard</h1><div class="subtitle">Ringkasan pelayanan SEP, rujukan, dan klaim simulasi</div></div>
      <div class="breadcrumb">Home / Dashboard</div>
    </div>

    <div class="quick-bar">
      <button class="btn btn-success" onclick="navigate('sep_buat')">${ICO.plus} Buat SEP Baru</button>
      <button class="btn" onclick="navigate('rujukan_form')">${ICO.plus} Buat Rujukan</button>
      <button class="btn btn-info" onclick="navigate('skdp')">${ICO.plus} Surat Kontrol / SPRI</button>
      <button class="btn btn-ghost" onclick="navigate('diva_form')">${ICO.upload} Pengajuan DIVA</button>
      ${state.isStaff ? `<button class="btn btn-danger" style="margin-left:auto;" onclick="resetSimulasi()">${ICO.trash} Reset Data Simulasi</button>` : ''}
    </div>

    <div class="stats-grid">
      <div class="kpi-card kpi-aqua">
        <div class="kpi-top"><div><div class="num">${s.ri_today}</div><div class="lbl">Rawat Inap</div></div><div class="kpi-icon">${ICO.bed}</div></div>
        <div class="foot">Hari ini</div>
      </div>
      <div class="kpi-card kpi-green">
        <div class="kpi-top"><div><div class="num">${s.rj_today}</div><div class="lbl">Rawat Jalan</div></div><div class="kpi-icon">${ICO.user}</div></div>
        <div class="foot">Hari ini</div>
      </div>
      <div class="kpi-card kpi-amber">
        <div class="kpi-top"><div><div class="num">${s.ri_yesterday}</div><div class="lbl">Rawat Inap</div></div><div class="kpi-icon">${ICO.bed}</div></div>
        <div class="foot">Kemarin</div>
      </div>
      <div class="kpi-card kpi-rose">
        <div class="kpi-top"><div><div class="num">${s.rj_yesterday}</div><div class="lbl">Rawat Jalan</div></div><div class="kpi-icon">${ICO.user}</div></div>
        <div class="foot">Kemarin</div>
      </div>
    </div>

    <div class="form-grid">
      <div class="box accent-blue">
        <div class="box-head"><span>Kunjungan Poli</span><span class="tag tag-blue">Total: ${s.total_sep} SEP</span></div>
        <div class="box-body table-wrap">
          <table class="data"><thead><tr><th>Poli / Spesialis</th><th>Jumlah</th></tr></thead><tbody>${poliRows}</tbody></table>
        </div>
      </div>
      <div class="box accent-green">
        <div class="box-head"><span>Ruang Rawat FKRTL</span><span style="font-size:12px;color:#64748b;font-weight:500;">Rujukan: ${s.total_rujukan} • SKDP: ${s.total_skdp} • PRB: ${s.total_prb}</span></div>
        <div class="box-body table-wrap">
          <table class="data"><thead><tr><th>No</th><th>Nama Ruang</th><th>Status</th></tr></thead><tbody>${ruangRows}</tbody></table>
        </div>
      </div>
    </div>`;
}

/* ==================== 2. PEMBUATAN SEP ==================== */
async function renderSepBuat() {
  const listRes = await api('sep_list');
  const poliOpts = state.dash.ref_poli.map(p => `<option value="${esc(p.nama)}">${esc(p.kode)} - ${esc(p.nama)}</option>`).join('');
  const diagOpts = state.dash.ref_diagnosa.map(d => `<option value="${esc(d.nama)}">${esc(d.nama)}</option>`).join('');
  const dokOpts  = state.dash.ref_dokter.filter(d => d.aktif).map(d => `<option value="${esc(d.nama)}">${esc(d.nama)}</option>`).join('');

  const rows = listRes.list.map((s, i) => `
    <tr>
      <td>${i+1}</td>
      <td class="mono"><b>${esc(s.noSep)}</b></td>
      <td class="mono">${esc(s.tglSep)}</td>
      <td><span class="tag ${s.jnsPelayanan==='Rawat Inap'?'tag-amber':'tag-green'}">${esc(s.jnsPelayanan)}</span></td>
      <td><div class="mono" style="font-weight:600;">${esc(s.peserta?.noKartu)}</div><small style="color:#64748b;">${esc(s.peserta?.nama)}</small></td>
      <td>${esc(s.poli)}</td>
      <td style="max-width:220px;">${esc(s.diagnosa)}</td>
      <td style="white-space:nowrap;">
        <a class="btn btn-warning btn-sm" target="_blank" href="print.php?type=sep&id=${encodeURIComponent(s.noSep)}">${ICO.print} Cetak</a>
        ${canModify(s) ? `<button class="btn btn-ghost btn-sm" onclick="openEditSepModal('${esc(s.noSep)}')">${ICO.edit}</button>
        <button class="btn btn-danger btn-sm" onclick="hapusSep('${esc(s.noSep)}')">${ICO.trash}</button>` : ''}
      </td>
    </tr>`).join('') || '<tr><td colspan="8" class="empty-state">Belum ada SEP terbit. Gunakan form di atas atau terbitkan lewat SIMGOS.</td></tr>';

  $('pageContent').innerHTML = `
    <div class="page-header">
      <div><h1>Surat Eligibilitas Peserta (SEP)</h1><div class="subtitle">Cek kepesertaan, pilih rujukan FKTP, dan terbitkan SEP Elektronik</div></div>
      <div class="input-group" style="width:310px;">
        <input type="text" id="cariSepInput" placeholder="Cari cepat No. SEP...">
        <button class="btn btn-success" onclick="cariSepCepat()">${ICO.search} Cari SEP</button>
      </div>
    </div>

    <div class="box accent-blue">
      <div class="box-head"><span>1. Pencarian Peserta &amp; Rujukan FKTP</span></div>
      <div class="box-body">
        <div class="form-grid">
          <div>
            <div class="form-grid" style="margin-bottom:10px;">
              <div class="form-row"><label>Identitas</label>
                <select id="sepJenisId"><option value="bpjs">No. Kartu BPJS</option><option value="nik">NIK (e-KTP)</option></select>
              </div>
              <div class="form-row"><label>Nomor Kartu / NIK <span class="req">*</span></label>
                <div class="input-group">
                  <input type="text" id="sepCariNomor" value="0001234567890" class="mono">
                  <button type="button" class="btn" onclick="cariPesertaSep()">${ICO.search} Cari</button>
                </div>
              </div>
            </div>
            <div id="rujukanFktpBox"></div>
          </div>
          <div id="pesertaInfoBox">
            <div style="border:1.5px dashed var(--border-strong);border-radius:10px;padding:24px;text-align:center;color:var(--text-muted);">
              Masukkan No. Kartu BPJS atau NIK lalu klik <b>Cari</b> untuk memuat kartu eligibilitas peserta.
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="box accent-green">
      <div class="box-head"><span>2. Form Penerbitan SEP (RJTL / RITL / IGD / Naik Kelas / KLL)</span></div>
      <div class="box-body">
        <form id="formCreateSep">
          <div class="form-grid-3">
            <div class="form-row"><label>Pelayanan <span class="req">*</span></label>
              <select id="fJnsPel" onchange="toggleRitlFields()"><option value="Rawat Jalan">Rawat Jalan</option><option value="Rawat Inap">Rawat Inap</option></select>
            </div>
            <div class="form-row"><label>Tgl. SEP <span class="req">*</span></label><input type="date" id="fTglSep" value="${todayStr()}" required></div>
            <div class="form-row"><label>No. Kartu BPJS <span class="req">*</span></label><input type="text" id="fNoKartu" class="mono" required></div>
            <div class="form-row"><label>Nama Peserta</label><input type="text" id="fNamaPeserta" placeholder="Otomatis dari Cari Peserta"></div>
            <div class="form-row"><label>No. MR <span class="req">*</span></label><input type="text" id="fNoMr" value="00000522" class="mono" required></div>
            <div class="form-row"><label>No. Telepon <span class="req">*</span></label><input type="text" id="fTelp" value="081249201835" class="mono" required></div>
            <div class="form-row"><label>Spesialis / SubSpesialis <span class="req">*</span></label><select id="fPoli">${poliOpts}</select></div>
            <div class="form-row"><label>DPJP yang Melayani <span class="req">*</span></label><select id="fDpjp">${dokOpts}</select></div>
            <div class="form-row"><label>Diagnosa Awal (ICD-10) <span class="req">*</span></label><select id="fDiag">${diagOpts}</select></div>
            <div class="form-row"><label>Asal Rujukan</label>
              <select id="fAsalRuj"><option>Faskes Tingkat 1</option><option>Faskes Tingkat 2</option></select>
            </div>
            <div class="form-row"><label>PPK Asal Rujukan</label><input type="text" id="fPpkRuj" value="PUSKESMAS SIMULASI SEMARANG"></div>
            <div class="form-row"><label>No. Rujukan</label><input type="text" id="fNoRuj" class="mono" placeholder="Opsional untuk IGD"></div>
            <div class="form-row"><label>No. Surat Kontrol / SKDP / SPRI</label><input type="text" id="fNoSkdp" class="mono" placeholder="Isi jika kontrol / rawat inap"></div>
            <div class="form-row"><label>Status Kecelakaan <span class="req">*</span></label>
              <select id="fLaka">
                <option value="Bukan Kecelakaan">Bukan Kecelakaan</option>
                <option value="Kecelakaan Lalu Lintas dan Bukan Dugaan Kecelakaan Kerja">Kecelakaan Lalu Lintas &amp; Bukan Dugaan KK</option>
                <option value="Kecelakaan Lalu Lintas dan Dugaan Kecelakaan Kerja">Kecelakaan Lalu Lintas &amp; Dugaan KK</option>
                <option value="Dugaan Kecelakaan Kerja">Dugaan Kecelakaan Kerja</option>
              </select>
            </div>
            <div class="form-row"><label>Catatan</label><input type="text" id="fCatatan" placeholder="Catatan tambahan (opsional)"></div>
          </div>

          <div style="display:flex;gap:18px;flex-wrap:wrap;margin:12px 0 14px;padding:10px 14px;background:#f8fafc;border:1px solid var(--border);border-radius:8px;">
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;"><input type="checkbox" id="fEksekutif"> Poli Eksekutif</label>
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;"><input type="checkbox" id="fCob"> Peserta COB</label>
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;"><input type="checkbox" id="fKatarak"> Operasi Katarak</label>
          </div>

          <div id="ritlExtra" class="hidden" style="background:#fffbeb;border:1px solid #fcd34d;padding:12px 14px;border-radius:8px;margin-bottom:14px;">
            <label style="font-weight:700;display:flex;align-items:center;gap:8px;cursor:pointer;">
              <input type="checkbox" id="fNaikKelas" onchange="$('naikKelasBox').classList.toggle('hidden', !this.checked)"> Naik Kelas Rawat Inap (Permenkes 3/2023)
            </label>
            <div id="naikKelasBox" class="form-grid-3 hidden" style="margin-top:10px;">
              <div class="form-row"><label>Kelas Rawat Naik</label>
                <select id="fKlsNaik"><option value="Kelas 1">Kelas 1</option><option value="Kelas 2">Kelas 2</option><option value="Diatas Kelas 1 (VIP)">Diatas Kelas 1 (VIP)</option></select>
              </div>
              <div class="form-row"><label>Pembiayaan</label>
                <select id="fPembiayaan"><option>Pribadi (Peserta/Pihak Lain)</option><option>Pemberi Kerja</option><option>Asuransi Kesehatan Tambahan</option></select>
              </div>
              <div class="form-row"><label>Nama Penanggung Jawab</label><input type="text" id="fPenanggung" placeholder="Nama penanggung selisih biaya"></div>
            </div>
          </div>

          <div class="form-actions">
            <button type="reset" class="btn btn-ghost">Reset</button>
            <button type="submit" class="btn btn-success">${ICO.save} Simpan &amp; Terbitkan SEP</button>
          </div>
        </form>
      </div>
    </div>

    <div class="box">
      <div class="box-head"><span>Daftar SEP Terbit (Sinkron SIMGOS &amp; VirtualClaim)</span></div>
      <div class="box-body table-wrap">
        <table class="data"><thead><tr><th>No</th><th>No. SEP</th><th>Tgl SEP</th><th>Layanan</th><th>Peserta</th><th>Poli</th><th>Diagnosa</th><th>Aksi</th></tr></thead><tbody>${rows}</tbody></table>
      </div>
    </div>`;

  $('formCreateSep').onsubmit = async (e) => {
    e.preventDefault();
    try {
      const r = await api('sep_create', {
        noKartu: $('fNoKartu').value.trim(), namaPeserta: $('fNamaPeserta').value.trim(),
        noMr: $('fNoMr').value.trim(), noTelepon: $('fTelp').value.trim(),
        jnsPelayanan: $('fJnsPel').value, tglSep: $('fTglSep').value,
        poli: $('fPoli').value, dpjp: $('fDpjp').value, asalRujukan: $('fAsalRuj').value,
        ppkPerujuk: $('fPpkRuj').value.trim(), noRujukan: $('fNoRuj').value.trim(),
        noSkdp: $('fNoSkdp').value.trim(), diagnosa: $('fDiag').value,
        statusKecelakaan: $('fLaka').value, catatan: $('fCatatan').value.trim() || '-',
        poliEksekutif: $('fEksekutif').checked, cob: $('fCob').checked, katarak: $('fKatarak').checked,
        naikKelas: $('fNaikKelas').checked, klsRawatNaik: $('fKlsNaik').value,
        pembiayaan: $('fPembiayaan').value, penanggungJawab: $('fPenanggung').value.trim(),
      });
      toast(r.message, 'ok');
      await renderSepBuat();
    } catch (err) { toast(err.message, 'err'); }
  };
}

function toggleRitlFields() { $('ritlExtra').classList.toggle('hidden', $('fJnsPel').value !== 'Rawat Inap'); }

async function cariPesertaSep() {
  try {
    const r = await api('peserta_cari', { nomor: $('sepCariNomor').value.trim(), jenis: $('sepJenisId').value });
    const p = r.peserta;
    state.selectedPeserta = p;
    state.selectedRujukanFktp = r.rujukan_fktp;
    $('fNoKartu').value = p.noKartu;
    $('fNamaPeserta').value = p.nama;
    $('fNoMr').value = p.noMr;
    $('fTelp').value = p.noTelepon;
    $('fPpkRuj').value = p.nmProvider;

    $('pesertaInfoBox').innerHTML = `
      <div class="kis-card">
        <div class="kis-head">
          <div class="kis-name">${esc(p.nama)}</div>
          <span class="tag tag-green">${esc(p.statusPeserta)}</span>
        </div>
        <div class="kis-body">
          <div class="kis-field"><div class="k">No. Kartu BPJS</div><div class="v mono">${esc(p.noKartu)}</div></div>
          <div class="kis-field"><div class="k">NIK</div><div class="v mono">${esc(p.nik)}</div></div>
          <div class="kis-field"><div class="k">Tgl. Lahir / Kelamin</div><div class="v">${esc(p.tglLahir)} (${esc(p.kelamin)})</div></div>
          <div class="kis-field"><div class="k">Hak Kelas / Segmen</div><div class="v">${esc(p.hakKelas)} • ${esc(p.jnsPeserta)}</div></div>
          <div class="kis-field" style="grid-column:1/-1;"><div class="k">Faskes Tingkat 1</div><div class="v">${esc(p.kdProvider)} — ${esc(p.nmProvider)}</div></div>
        </div>
      </div>`;

    const rujHtml = r.rujukan_fktp.map((rj, idx) => `
      <tr>
        <td class="mono">${esc(rj.noRujukan)}</td><td>${esc(rj.tglRujukan)}</td><td>${esc(rj.poliNama)}</td>
        <td><button type="button" class="btn btn-sm btn-success" onclick="pakaiRujukanFktp(${idx})">Pilih</button></td>
      </tr>`).join('');
    $('rujukanFktpBox').innerHTML = `<div class="table-wrap" style="margin-top:8px;"><table class="data"><thead><tr><th>No. Rujukan FKTP</th><th>Tanggal</th><th>Poli</th><th>Aksi</th></tr></thead><tbody>${rujHtml}</tbody></table></div>`;
    toast('Peserta ditemukan: ' + p.nama, 'ok');
  } catch (err) { toast(err.message, 'err'); }
}

function pakaiRujukanFktp(idx) {
  const rj = state.selectedRujukanFktp[idx];
  if (!rj) return;
  $('fNoRuj').value = rj.noRujukan;
  $('fPpkRuj').value = rj.ppkPerujuk;
  $('fPoli').value = rj.poliNama;
  $('fDiag').value = rj.diagnosa;
  toast('Rujukan ' + rj.noRujukan + ' diterapkan ke form SEP.', 'ok');
}

async function cariSepCepat() {
  const no = $('cariSepInput').value.trim();
  if (!no) return;
  try {
    const r = await api('sep_get&noSep=' + encodeURIComponent(no));
    window.open('print.php?type=sep&id=' + encodeURIComponent(r.sep.noSep), '_blank');
  } catch (err) { toast(err.message, 'err'); }
}

async function openEditSepModal(noSep) {
  try {
    const r = await api('sep_get&noSep=' + encodeURIComponent(noSep));
    $('editSepNo').value = r.sep.noSep;
    $('editSepNoDisp').value = r.sep.noSep;
    $('editSepDiag').value = r.sep.diagnosa || '';
    $('editSepTelp').value = r.sep.peserta?.noTelepon || '';
    $('editSepCat').value = r.sep.catatan || '';
    $('editSepModal').classList.remove('hidden');
  } catch (err) { toast(err.message, 'err'); }
}
function closeEditSepModal() { $('editSepModal').classList.add('hidden'); }
$('btnSaveEditSep').onclick = async () => {
  try {
    const r = await api('sep_update', {
      noSep: $('editSepNo').value,
      diagnosa: $('editSepDiag').value.trim(),
      noTelepon: $('editSepTelp').value.trim(),
      catatan: $('editSepCat').value.trim(),
    });
    closeEditSepModal();
    toast(r.message, 'ok');
    await renderSepBuat();
  } catch (err) { toast(err.message, 'err'); }
};

async function hapusSep(noSep) {
  if (!confirm('Hapus SEP ' + noSep + '?')) return;
  try {
    const r = await api('sep_delete', { noSep });
    toast(r.message, 'ok');
    await renderSepBuat();
  } catch (err) { toast(err.message, 'err'); }
}

/* ==================== 3. PERSETUJUAN SEP ==================== */
async function renderSepPersetujuan() {
  const r = await api('persetujuan_list');
  const rows = r.list.map((x, i) => `
    <tr>
      <td>${i+1}</td><td class="mono">${esc(x.noKartu)}</td><td>${esc(x.nama)}</td><td class="mono">${esc(x.tglSep)}</td>
      <td>${esc(x.jnsPelayanan)}</td><td>${esc(x.jnsPengajuan)}</td>
      <td>${x.status === 'Disetujui'
        ? '<span class="tag tag-green">Disetujui</span>'
        : `<button class="btn btn-sm" onclick="approvePersetujuan('${esc(x.id)}')">${ICO.check} Setujui</button>`}</td>
    </tr>`).join('') || '<tr><td colspan="7" class="empty-state">Belum ada pengajuan persetujuan SEP.</td></tr>';

  $('pageContent').innerHTML = `
    <div class="page-header"><div><h1>Persetujuan SEP</h1><div class="subtitle">Pengajuan SEP Backdate atau tanpa validasi Fingerprint</div></div><div class="breadcrumb">SEP / Persetujuan</div></div>
    <div class="box accent-blue">
      <div class="box-head"><span>Tambah Pengajuan Persetujuan</span></div>
      <div class="box-body">
        <form id="formPersetujuan">
          <div class="form-grid-3">
            <div class="form-row"><label>Tgl. SEP</label><input type="date" id="pTgl" value="${todayStr()}"></div>
            <div class="form-row"><label>No. Kartu BPJS</label><input type="text" id="pKartu" value="0001234567890" class="mono" required></div>
            <div class="form-row"><label>Pelayanan</label><select id="pPel"><option>Rawat Jalan</option><option>Rawat Inap</option></select></div>
            <div class="form-row"><label>Jenis Persetujuan</label>
              <select id="pJns"><option>Persetujuan Tanggal SEP Backdate</option><option>Persetujuan Fingerprint</option></select>
            </div>
            <div class="form-row span-2"><label>Keterangan</label><input type="text" id="pKet" placeholder="Alasan pengajuan persetujuan SEP"></div>
          </div>
          <div class="form-actions">
            <button type="submit" class="btn btn-success">${ICO.save} Simpan Pengajuan</button>
          </div>
        </form>
      </div>
    </div>
    <div class="box"><div class="box-head"><span>List Persetujuan SEP</span></div><div class="box-body table-wrap">
      <table class="data"><thead><tr><th>No</th><th>No. Kartu</th><th>Nama</th><th>Tgl SEP</th><th>Layanan</th><th>Jenis</th><th>Status</th></tr></thead><tbody>${rows}</tbody></table>
    </div></div>`;

  $('formPersetujuan').onsubmit = async (e) => {
    e.preventDefault();
    try {
      const res = await api('persetujuan_create', {
        tglSep: $('pTgl').value, noKartu: $('pKartu').value, jnsPelayanan: $('pPel').value, jnsPengajuan: $('pJns').value, keterangan: $('pKet').value
      });
      toast(res.message, 'ok');
      await renderSepPersetujuan();
    } catch (err) { toast(err.message, 'err'); }
  };
}
async function approvePersetujuan(id) {
  const r = await api('persetujuan_approve', { id });
  toast(r.message, 'ok');
  await renderSepPersetujuan();
}

/* ==================== 4. UPDATE PULANG SEP ==================== */
async function renderSepPulang() {
  const r = await api('sep_list');
  const rows = r.list.map((s, i) => `
    <tr>
      <td>${i+1}</td><td class="mono"><b>${esc(s.noSep)}</b></td><td>${esc(s.jnsPelayanan)}</td><td class="mono">${esc(s.tglSep)}</td>
      <td>${esc(s.peserta?.noKartu)} — ${esc(s.peserta?.nama)}</td>
      <td>${s.tglPulang ? `<span class="tag tag-green">${esc(s.tglPulang)} • ${esc(s.statusPulang)}</span>` : '<span class="tag tag-amber">Belum pulang</span>'}</td>
      <td><button class="btn btn-sm btn-success" onclick="pilihPulang('${esc(s.noSep)}')">Pilih</button></td>
    </tr>`).join('') || '<tr><td colspan="7" class="empty-state">Belum ada data SEP.</td></tr>';

  $('pageContent').innerHTML = `
    <div class="page-header"><div><h1>Update Pulang SEP</h1><div class="subtitle">Pencatatan tanggal pulang &amp; status kepulangan pasien</div></div><div class="breadcrumb">SEP / Update Pulang</div></div>
    <div class="box accent-green">
      <div class="box-head"><span>Form Update Tanggal Pulang</span></div>
      <div class="box-body">
        <form id="formPulang">
          <div class="form-grid-3">
            <div class="form-row"><label>No. SEP <span class="req">*</span></label><input type="text" id="upNoSep" class="mono" placeholder="Klik Pilih pada tabel di bawah" required></div>
            <div class="form-row"><label>Status Pulang</label>
              <select id="upStatus" onchange="$('meninggalBox').classList.toggle('hidden', this.value !== 'Meninggal')">
                <option>Atas Persetujuan Dokter</option><option>Atas Permintaan Sendiri</option><option>Meninggal</option><option>Lain-Lain</option>
              </select>
            </div>
            <div class="form-row"><label>Tgl. Pulang</label><input type="date" id="upTgl" value="${todayStr()}"></div>
            <div id="meninggalBox" class="form-row span-2 hidden"><label>No. Surat Ket. Meninggal</label><input type="text" id="upNoMeninggal" placeholder="Nomor surat kematian"></div>
          </div>
          <div class="form-actions">
            <button type="submit" class="btn btn-success">${ICO.save} Simpan Update Pulang</button>
          </div>
        </form>
      </div>
    </div>
    <div class="box"><div class="box-head"><span>Daftar SEP &amp; Histori Pulang</span></div><div class="box-body table-wrap">
      <table class="data"><thead><tr><th>No</th><th>No. SEP</th><th>Layanan</th><th>Tgl SEP</th><th>Peserta</th><th>Status Pulang</th><th>Aksi</th></tr></thead><tbody>${rows}</tbody></table>
    </div></div>`;

  $('formPulang').onsubmit = async (e) => {
    e.preventDefault();
    try {
      const res = await api('pulang_update', {
        noSep: $('upNoSep').value.trim(), statusPulang: $('upStatus').value, tglPulang: $('upTgl').value,
        tglMeninggal: $('upTgl').value, noSuratMeninggal: $('upNoMeninggal').value.trim()
      });
      toast(res.message, 'ok');
      await renderSepPulang();
    } catch (err) { toast(err.message, 'err'); }
  };
}
function pilihPulang(noSep) { $('upNoSep').value = noSep; $('upNoSep').focus(); }

/* ==================== 5. RUJUKAN ANTAR FKRTL ==================== */
async function renderRujukanForm() {
  const [rujRes, sepRes] = await Promise.all([api('rujukan_list'), api('sep_list')]);
  const sepOpts = sepRes.list.map(s => `<option value="${esc(s.noSep)}">${esc(s.noSep)} — ${esc(s.peserta?.nama)}</option>`).join('');
  const poliOpts = state.dash.ref_poli.map(p => `<option value="${esc(p.nama)}">${esc(p.nama)}</option>`).join('');
  const diagOpts = state.dash.ref_diagnosa.map(d => `<option value="${esc(d.nama)}">${esc(d.nama)}</option>`).join('');

  const rows = rujRes.list.map((x, i) => `
    <tr>
      <td>${i+1}</td><td class="mono"><b>${esc(x.noRujukan)}</b></td><td class="mono">${esc(x.tglRujukan)}</td>
      <td><span class="tag tag-blue">${esc(x.tipeRujukan)}</span> ${esc(x.jnsPelayanan)}</td>
      <td class="mono">${esc(x.noSep)}</td><td>${esc(x.ppkDirujuk)}</td>
      <td style="white-space:nowrap;">
        <a class="btn btn-info btn-sm" target="_blank" href="print.php?type=rujukan&id=${encodeURIComponent(x.noRujukan)}">${ICO.print} Cetak</a>
        <button class="btn btn-danger btn-sm" onclick="hapusRujukan('${esc(x.noRujukan)}')">${ICO.trash}</button>
      </td>
    </tr>`).join('') || '<tr><td colspan="7" class="empty-state">Belum ada rujukan antar FKRTL.</td></tr>';

  $('pageContent').innerHTML = `
    <div class="page-header"><div><h1>Rujukan Antar FKRTL</h1><div class="subtitle">Penerbitan Rujukan Penuh, Partial, dan Rujuk Balik Non-PRB</div></div><div class="breadcrumb">Rujukan / Form</div></div>
    <div class="box accent-blue">
      <div class="box-head"><span>Pembuatan Rujukan</span></div>
      <div class="box-body">
        <form id="formRujukan">
          <div class="form-grid-3">
            <div class="form-row"><label>Pilih No. SEP <span class="req">*</span></label><select id="rNoSep">${sepOpts || '<option value="">(Buat SEP dulu)</option>'}</select></div>
            <div class="form-row"><label>Tgl. Rujukan</label><input type="date" id="rTgl" value="${todayStr()}"></div>
            <div class="form-row"><label>Pelayanan</label><select id="rPel"><option>Rawat Jalan</option><option>Rawat Inap</option></select></div>
            <div class="form-row"><label>Tipe Rujukan</label><select id="rTipe"><option>Penuh</option><option>Partial</option><option>Rujuk Balik (Non PRB)</option></select></div>
            <div class="form-row"><label>Dirujuk Ke (PPK Tujuan)</label><input type="text" id="rPpk" value="RSUP DR. KARIADI SEMARANG"></div>
            <div class="form-row"><label>Spesialis / SubSpesialis</label><select id="rPoli">${poliOpts}</select></div>
            <div class="form-row"><label>Diagnosa Rujukan</label><select id="rDiag">${diagOpts}</select></div>
            <div class="form-row span-2"><label>Catatan</label><input type="text" id="rCat" placeholder="Keterangan rujukan"></div>
          </div>
          <div class="form-actions">
            <button type="submit" class="btn btn-success">${ICO.save} Simpan Rujukan</button>
          </div>
        </form>
      </div>
    </div>
    <div class="box"><div class="box-head"><span>List Rujukan</span></div><div class="box-body table-wrap">
      <table class="data"><thead><tr><th>No</th><th>No. Rujukan</th><th>Tgl</th><th>Tipe</th><th>No. SEP</th><th>PPK Tujuan</th><th>Aksi</th></tr></thead><tbody>${rows}</tbody></table>
    </div></div>`;

  $('formRujukan').onsubmit = async (e) => {
    e.preventDefault();
    try {
      const res = await api('rujukan_create', {
        noSep: $('rNoSep').value, tglRujukan: $('rTgl').value, jnsPelayanan: $('rPel').value,
        tipeRujukan: $('rTipe').value, ppkDirujuk: $('rPpk').value, poliRujukan: $('rPoli').value,
        diagnosa: $('rDiag').value, catatan: $('rCat').value
      });
      toast(res.message, 'ok');
      await renderRujukanForm();
    } catch (err) { toast(err.message, 'err'); }
  };
}
async function hapusRujukan(noRujukan) { if (!confirm('Hapus rujukan?')) return; await api('rujukan_delete', { noRujukan }); toast('Rujukan dihapus.', 'ok'); await renderRujukanForm(); }

/* ==================== 6. RUJUKAN KHUSUS ==================== */
async function renderRujukanKhusus() {
  const r = await api('rujukan_khusus_list');
  const rows = r.list.map((x, i) => `
    <tr>
      <td>${i+1}</td><td class="mono">${esc(x.noRujukan)}</td><td><span class="tag tag-amber">${esc(x.pelayanan)}</span></td>
      <td>${esc(x.noKartu)} — ${esc(x.nama)}</td><td>${esc(x.diagnosa)}</td><td class="mono">${esc(x.tglBerlaku)} s.d. ${esc(x.tglBerakhir)}</td>
      <td><button class="btn btn-danger btn-sm" onclick="hapusRujKhusus('${esc(x.id)}')">${ICO.trash}</button></td>
    </tr>`).join('') || '<tr><td colspan="7" class="empty-state">Belum ada perpanjangan rujukan khusus.</td></tr>';

  $('pageContent').innerHTML = `
    <div class="page-header"><div><h1>Rujukan Khusus</h1><div class="subtitle">Perpanjangan rujukan Hemodialisa, Thalasemia–Hemofilia, CAPD, Kemoterapi–Radioterapi</div></div><div class="breadcrumb">Rujukan / Khusus</div></div>
    <div class="box accent-amber">
      <div class="box-head"><span>Form Perpanjangan Rujukan</span></div>
      <div class="box-body">
        <form id="formRujKhusus">
          <div class="form-grid-3">
            <div class="form-row"><label>Pelayanan</label>
              <select id="rkPel"><option>Hemodialisa (HDL)</option><option>Thalasemia - Hemofilia</option><option>Pelayanan CAPD</option><option>Radioterapi / Kemoterapi</option></select>
            </div>
            <div class="form-row"><label>No. Rujukan FKTP</label><input type="text" id="rkNo" value="011400011226P000001" class="mono" required></div>
            <div class="form-row"><label>No. Kartu Peserta</label><input type="text" id="rkKartu" value="0001234567890" class="mono" required></div>
            <div class="form-row"><label>Diagnosa Utama</label><input type="text" id="rkDiag" value="N18.5 - Chronic kidney disease, stage 5"></div>
            <div class="form-row span-2"><label>Procedure (khusus HD)</label><input type="text" id="rkProc" value="39.95 - Hemodialysis"></div>
          </div>
          <div class="form-actions">
            <button type="submit" class="btn btn-success">${ICO.save} Simpan Perpanjangan</button>
          </div>
        </form>
      </div>
    </div>
    <div class="box"><div class="box-head"><span>List Perpanjangan Rujukan</span></div><div class="box-body table-wrap">
      <table class="data"><thead><tr><th>No</th><th>No. Rujukan</th><th>Pelayanan</th><th>Peserta</th><th>Diagnosa</th><th>Masa Berlaku</th><th>Aksi</th></tr></thead><tbody>${rows}</tbody></table>
    </div></div>`;

  $('formRujKhusus').onsubmit = async (e) => {
    e.preventDefault();
    const res = await api('rujukan_khusus_create', {
      pelayanan: $('rkPel').value, noRujukan: $('rkNo').value, noKartu: $('rkKartu').value, diagnosa: $('rkDiag').value, procedure: $('rkProc').value
    });
    toast(res.message, 'ok');
    await renderRujukanKhusus();
  };
}
async function hapusRujKhusus(id) { await api('rujukan_khusus_delete', { id }); toast('Dihapus.', 'ok'); await renderRujukanKhusus(); }

/* ==================== 7. RUJUK BALIK (PRB) ==================== */
async function renderPrb() {
  state.prbObatTemp = [{ nama: 'Metformin HCl 500 mg tab', s1: '2', s2: '1', jumlah: '60' }];
  const [prbRes, sepRes] = await Promise.all([api('prb_list'), api('sep_list')]);
  const sepOpts = sepRes.list.map(s => `<option value="${esc(s.noSep)}">${esc(s.noSep)} — ${esc(s.peserta?.nama)}</option>`).join('');

  const rows = prbRes.list.map((x, i) => `
    <tr>
      <td>${i+1}</td><td class="mono"><b>${esc(x.noSrb)}</b></td><td>${esc(x.peserta?.noKartu)} — ${esc(x.peserta?.nama)}</td>
      <td><span class="tag tag-green">${esc(x.programPrb)}</span></td><td class="mono">${esc(x.noSep)}</td><td>${esc(x.status)}</td>
      <td style="white-space:nowrap;">
        <a class="btn btn-info btn-sm" target="_blank" href="print.php?type=prb&id=${encodeURIComponent(x.noSrb)}">${ICO.print} Cetak SRB</a>
        <button class="btn btn-danger btn-sm" onclick="hapusPrb('${esc(x.noSrb)}')">${ICO.trash}</button>
      </td>
    </tr>`).join('') || '<tr><td colspan="7" class="empty-state">Belum ada Surat Rujuk Balik.</td></tr>';

  $('pageContent').innerHTML = `
    <div class="page-header"><div><h1>Rujuk Balik (PRB)</h1><div class="subtitle">Penerbitan Surat Rujuk Balik (SRB) dan resep obat generik ke FKTP</div></div><div class="breadcrumb">PRB / Form Entry</div></div>
    <div class="box accent-green">
      <div class="box-head"><span>Pembuatan Surat Rujuk Balik</span></div>
      <div class="box-body">
        <form id="formPrb">
          <div class="form-grid">
            <div class="form-row"><label>No. SEP Terakhir <span class="req">*</span></label><select id="prbSep">${sepOpts || '<option value="">(Buat SEP dulu)</option>'}</select></div>
            <div class="form-row"><label>Program PRB</label>
              <select id="prbProg"><option>Diabetes Melitus</option><option>Hipertensi</option><option>Jantung</option><option>Asma</option><option>PPOK</option><option>Epilepsi</option><option>Stroke</option><option>Skizofrenia</option><option>SLE</option></select>
            </div>
            <div class="form-row"><label>Alamat Peserta</label><input type="text" id="prbAlamat" value="Semarang Tengah"></div>
            <div class="form-row"><label>Saran ke FKTP</label><input type="text" id="prbSaran" value="Diperiksa kembali di FKTP setiap bulan"></div>
          </div>
          <div class="form-row" style="margin-top:8px;">
            <label>Daftar Obat Generik PRB</label>
            <div class="input-group" style="margin-bottom:10px;">
              <input type="text" id="obNama" placeholder="Nama obat (mis. Amlodipin 5 mg tab)">
              <input type="text" id="obS1" value="1" style="width:64px;" title="Signa 1">
              <input type="text" id="obS2" value="1" style="width:64px;" title="Signa 2">
              <input type="number" id="obJml" value="30" style="width:82px;" title="Jumlah">
              <button type="button" class="btn btn-info" onclick="tambahObatPrb()">${ICO.plus} Obat</button>
            </div>
            <div id="prbObatList"></div>
          </div>
          <div class="form-actions">
            <button type="submit" class="btn btn-success">${ICO.save} Simpan &amp; Terbitkan SRB</button>
          </div>
        </form>
      </div>
    </div>
    <div class="box"><div class="box-head"><span>List Rujuk Balik</span></div><div class="box-body table-wrap">
      <table class="data"><thead><tr><th>No</th><th>No. SRB</th><th>Peserta</th><th>Program PRB</th><th>No. SEP</th><th>Status</th><th>Aksi</th></tr></thead><tbody>${rows}</tbody></table>
    </div></div>`;

  renderPrbObatList();
  $('formPrb').onsubmit = async (e) => {
    e.preventDefault();
    try {
      const res = await api('prb_create', {
        noSep: $('prbSep').value, programPrb: $('prbProg').value, alamat: $('prbAlamat').value, saran: $('prbSaran').value, obat: state.prbObatTemp
      });
      toast(res.message, 'ok');
      await renderPrb();
    } catch (err) { toast(err.message, 'err'); }
  };
}
function tambahObatPrb() {
  const nama = $('obNama').value.trim();
  if (!nama) return;
  state.prbObatTemp.push({ nama, s1: $('obS1').value, s2: $('obS2').value, jumlah: $('obJml').value });
  $('obNama').value = '';
  renderPrbObatList();
}
function renderPrbObatList() {
  $('prbObatList').innerHTML = `<table class="data"><thead><tr><th>Nama Obat</th><th>Signa</th><th>Jumlah</th><th>Aksi</th></tr></thead><tbody>${
    state.prbObatTemp.map((o, i) => `<tr><td>${esc(o.nama)}</td><td>${esc(o.s1)}x${esc(o.s2)}</td><td>${esc(o.jumlah)}</td><td><button type="button" class="btn btn-danger btn-sm" onclick="state.prbObatTemp.splice(${i},1);renderPrbObatList();">${ICO.trash}</button></td></tr>`).join('')
  }</tbody></table>`;
}
async function hapusPrb(noSrb) { await api('prb_delete', { noSrb }); toast('SRB dihapus.', 'ok'); await renderPrb(); }

/* ==================== 8. KUNJUNGAN KONTROL / INAP ==================== */
async function renderSkdp() {
  const [skRes, sepRes] = await Promise.all([api('skdp_list'), api('sep_list')]);
  const sepOpts = sepRes.list.map(s => `<option value="${esc(s.noSep)}">${esc(s.noSep)} — ${esc(s.peserta?.nama)}</option>`).join('');
  const poliOpts = state.dash.ref_poli.map(p => `<option value="${esc(p.kode)}" data-nama="${esc(p.nama)}">${esc(p.kode)} - ${esc(p.nama)}</option>`).join('');
  const dokOpts  = state.dash.ref_dokter.filter(d => d.aktif).map(d => `<option value="${esc(d.nama)}" data-kode="${esc(d.kode)}">${esc(d.nama)}</option>`).join('');

  const rows = skRes.list.map((x, i) => `
    <tr>
      <td>${i+1}</td><td class="mono"><b>${esc(x.noSuratKontrol)}</b></td>
      <td>${x.jnsKontrol === '1' ? '<span class="tag tag-amber">SPRI (Inap)</span>' : '<span class="tag tag-blue">Surat Kontrol</span>'}</td>
      <td class="mono">${esc(x.tglRencanaKontrol)}</td><td>${esc(x.noKartu)} — ${esc(x.nama)}</td><td>${esc(x.namaDokter)}</td>
      <td style="white-space:nowrap;">
        <a class="btn btn-info btn-sm" target="_blank" href="print.php?type=skdp&id=${encodeURIComponent(x.noSuratKontrol)}">${ICO.print} Cetak</a>
        <button class="btn btn-danger btn-sm" onclick="hapusSkdp('${esc(x.noSuratKontrol)}')">${ICO.trash}</button>
      </td>
    </tr>`).join('') || '<tr><td colspan="7" class="empty-state">Belum ada Surat Kontrol / SPRI.</td></tr>';

  $('pageContent').innerHTML = `
    <div class="page-header"><div><h1>Kunjungan Kontrol &amp; SPRI</h1><div class="subtitle">Pembuatan Surat Rencana Kontrol (SKDP) dan Surat Perintah Rawat Inap (SPRI)</div></div><div class="breadcrumb">Kontrol / Inap</div></div>
    <div class="box accent-blue">
      <div class="box-head"><span>Form Surat Kontrol / SPRI</span></div>
      <div class="box-body">
        <form id="formSkdp">
          <div class="form-grid-3">
            <div class="form-row"><label>Jenis Surat</label>
              <select id="skJns" onchange="$('skSepRow').classList.toggle('hidden', this.value==='1'); $('skKartuRow').classList.toggle('hidden', this.value!=='1');">
                <option value="2">Rencana Kontrol (dari No. SEP)</option>
                <option value="1">Rencana Rawat Inap / SPRI (dari No. Kartu)</option>
              </select>
            </div>
            <div class="form-row" id="skSepRow"><label>No. SEP Asal</label><select id="skSep">${sepOpts || '<option value="">(Buat SEP dulu)</option>'}</select></div>
            <div class="form-row hidden" id="skKartuRow"><label>No. Kartu BPJS</label><input type="text" id="skKartu" value="0001234567890" class="mono"></div>
            <div class="form-row"><label>Tgl. Rencana</label><input type="date" id="skTgl" value="${todayStr()}"></div>
            <div class="form-row"><label>Poli Tujuan</label><select id="skPoli">${poliOpts}</select></div>
            <div class="form-row span-2"><label>DPJP Tujuan</label><select id="skDok">${dokOpts}</select></div>
          </div>
          <div class="form-actions">
            <button type="submit" class="btn btn-success">${ICO.save} Simpan Surat</button>
          </div>
        </form>
      </div>
    </div>
    <div class="box"><div class="box-head"><span>List Surat Kontrol &amp; SPRI</span></div><div class="box-body table-wrap">
      <table class="data"><thead><tr><th>No</th><th>No. Surat</th><th>Jenis</th><th>Tgl Rencana</th><th>Peserta</th><th>DPJP</th><th>Aksi</th></tr></thead><tbody>${rows}</tbody></table>
    </div></div>`;

  $('formSkdp').onsubmit = async (e) => {
    e.preventDefault();
    const poliSel = $('skPoli').options[$('skPoli').selectedIndex];
    const dokSel  = $('skDok').options[$('skDok').selectedIndex];
    const res = await api('skdp_create', {
      jnsKontrol: $('skJns').value, noSep: $('skSep').value, noKartu: $('skKartu').value,
      tglRencanaKontrol: $('skTgl').value, poliTujuan: poliSel.value, namaPoliTujuan: poliSel.dataset.nama,
      kodeDokter: dokSel.dataset.kode, namaDokter: dokSel.value
    });
    toast(res.message, 'ok');
    await renderSkdp();
  };
}
async function hapusSkdp(noSuratKontrol) { await api('skdp_delete', { noSuratKontrol }); toast('Dihapus.', 'ok'); await renderSkdp(); }

/* ==================== 9. DIGITAL VALIDATION (DIVA) ==================== */
async function renderDiva(monitoringOnly) {
  const r = await api('diva_list');
  const rows = r.list.map((c, i) => `
    <tr>
      <td>${i+1}</td><td class="mono"><b>${esc(c.noKlaim)}</b></td><td>${esc(c.bulan)}/${esc(c.tahun)}</td>
      <td class="mono">${esc(c.tglKirim)}</td><td><b>${c.kasus}</b></td>
      <td><span class="tag tag-green">${c.sesuai}</span></td><td><span class="tag tag-red">${c.tidakSesuai}</span></td>
      <td class="mono">Rp ${Number(c.biayaPengajuan).toLocaleString('id-ID')}</td><td>${esc(c.keterangan)}</td>
      <td>
        ${c.status === 'Belum Validasi' ? `<button class="btn btn-info btn-sm" onclick="divaValidate('${esc(c.noKlaim)}')">Validasi</button>` : ''}
        ${c.status === 'Belum Diajukan' ? `<button class="btn btn-success btn-sm" onclick="divaSubmit('${esc(c.noKlaim)}')">Ajukan</button>` : ''}
        ${c.status === 'Diajukan' ? '<span class="tag tag-green">BAST-DIVA Terbit</span>' : ''}
      </td>
    </tr>`).join('') || '<tr><td colspan="10" class="empty-state">Belum ada pengajuan klaim DIVA.</td></tr>';

  $('pageContent').innerHTML = `
    <div class="page-header"><div><h1>${monitoringOnly ? 'Monitoring Klaim DIVA' : 'Digital Validation (DIVA)'}</h1><div class="subtitle">Upload file TXT INA-CBG, purifikasi otomatis, dan monitoring BAST-DIVA</div></div><div class="breadcrumb">DIVA</div></div>
    ${monitoringOnly ? '' : `
    <div class="box accent-rose">
      <div class="box-head"><span>Upload File TXT Luaran eKlaim INA-CBG</span></div>
      <div class="box-body">
        <form id="formDiva">
          <div class="form-grid">
            <div class="form-row"><label>Bulan Pelayanan</label><input type="number" id="dBln" min="1" max="12" value="${new Date().getMonth()+1}"></div>
            <div class="form-row"><label>Tahun Pelayanan</label><input type="number" id="dThn" value="${new Date().getFullYear()}"></div>
            <div class="form-row"><label>File TXT Rawat Inap</label><input type="file" id="dFileRi" accept=".txt,.csv"></div>
            <div class="form-row"><label>File TXT Rawat Jalan</label><input type="file" id="dFileRj" accept=".txt,.csv"></div>
          </div>
          <div class="form-actions">
            <button type="submit" class="btn btn-danger">${ICO.upload} Kirim ke DIVA</button>
          </div>
        </form>
      </div>
    </div>`}
    <div class="box"><div class="box-head"><span>Summary &amp; Monitoring Klaim DIVA</span></div><div class="box-body table-wrap">
      <table class="data"><thead><tr><th>No</th><th>No. Klaim</th><th>Periode</th><th>Tgl Kirim</th><th>Kasus</th><th>Sesuai</th><th>Tdk Sesuai</th><th>Biaya</th><th>Keterangan</th><th>Aksi</th></tr></thead><tbody>${rows}</tbody></table>
    </div></div>`;

  if (!monitoringOnly) {
    $('formDiva').onsubmit = async (e) => {
      e.preventDefault();
      const res = await api('diva_upload', {
        bulan: $('dBln').value, tahun: $('dThn').value,
        fileRi: $('dFileRi').files[0]?.name || 'TXT_RI_SIMULASI.TXT',
        fileRj: $('dFileRj').files[0]?.name || 'TXT_RJ_SIMULASI.TXT'
      });
      toast(res.message, 'ok');
      await renderDiva(false);
    };
  }
}
async function divaValidate(noKlaim) { const r = await api('diva_validate', { noKlaim }); toast(r.message, 'ok'); await renderDiva(state.page === 'diva_monitoring'); }
async function divaSubmit(noKlaim) { if (!confirm('Ajukan klaim ' + noKlaim + '?')) return; const r = await api('diva_submit', { noKlaim }); toast(r.message, 'ok'); await renderDiva(state.page === 'diva_monitoring'); }

/* ==================== 10. KIRIM FILE ==================== */
async function renderKirimFile() {
  const r = await api('kirim_list');
  const rows = r.list.map((x, i) => `
    <tr><td>${i+1}</td><td class="mono">${esc(x.namaFile)}</td><td class="mono">${esc(x.tglKirim)}</td><td>${esc(x.pelayanan)}</td><td>${x.jmlRecord}</td><td class="mono">Rp ${Number(x.biayaPengajuan).toLocaleString('id-ID')}</td><td><span class="tag tag-green">${esc(x.status)}</span></td></tr>`
  ).join('') || '<tr><td colspan="7" class="empty-state">Belum ada histori file klaim.</td></tr>';

  $('pageContent').innerHTML = `
    <div class="page-header"><div><h1>Kirim File Klaim</h1><div class="subtitle">Pengiriman file TXT luaran aplikasi eKlaim INA-CBG</div></div><div class="breadcrumb">Kirim File</div></div>
    <div class="box accent-rose">
      <div class="box-head"><span>Upload File TXT</span></div>
      <div class="box-body">
        <form id="formKirim">
          <div class="form-grid">
            <div class="form-row"><label>Jenis Klaim</label><select id="kJenis"><option>Klaim Baru atau Susulan</option><option>Klaim Revisi BA Pengembalian</option></select></div>
            <div class="form-row"><label>Pelayanan</label><select id="kPel"><option>Rawat Jalan</option><option>Rawat Inap</option></select></div>
            <div class="form-row"><label>Versi INA-CBG</label><select id="kVer"><option>Versi 5.9</option><option>Versi 5.8</option></select></div>
            <div class="form-row"><label>Attachment File (.TXT)</label><input type="file" id="kFile" accept=".txt"></div>
          </div>
          <div class="form-actions">
            <button type="submit" class="btn btn-danger">${ICO.upload} Kirim File</button>
          </div>
        </form>
      </div>
    </div>
    <div class="box"><div class="box-head"><span>Histori File Klaim</span></div><div class="box-body table-wrap">
      <table class="data"><thead><tr><th>No</th><th>Nama File</th><th>Tgl Kirim</th><th>Pelayanan</th><th>Record</th><th>Biaya</th><th>Status</th></tr></thead><tbody>${rows}</tbody></table>
    </div></div>`;

  $('formKirim').onsubmit = async (e) => {
    e.preventDefault();
    const res = await api('kirim_upload', {
      jenisKlaim: $('kJenis').value, pelayanan: $('kPel').value, inacbg: $('kVer').value,
      namaFile: $('kFile').files[0]?.name || 'TXT_INACBG_SIMULASI.TXT'
    });
    toast(res.message, 'ok');
    await renderKirimFile();
  };
}

/* ==================== 11. REFERENSI ==================== */
async function resetSimulasi() {
  if (!confirm('Reset seluruh data simulasi (SEP, Rujukan, SKDP, PRB, DIVA)? Master Ruang Rawat & Dokter tetap aman.')) return;
  try {
    const r = await api('admin_reset_store', {});
    toast(r.message, 'ok');
    navigate('dashboard');
  } catch (err) { toast(err.message, 'err'); }
}

function renderRefRuang() {
  const rows = state.dash.ref_ruang.map((r, i) => `
    <tr><td>${i+1}</td><td><b>${esc(r.nama)}</b></td>${state.isStaff ? `<td><button class="btn btn-danger btn-sm" onclick="hapusRuang(${r.id})">${ICO.trash} Hapus</button></td>` : ''}</tr>`
  ).join('');
  $('pageContent').innerHTML = `
    <div class="page-header"><div><h1>Referensi Ruang Rawat</h1><div class="subtitle">Daftar ruang rawat inap FKRTL</div></div><div class="breadcrumb">Referensi / Ruang Rawat</div></div>
    <div class="box accent-blue"><div class="box-head"><span>Kelola Ruang Rawat</span>${state.isStaff ? '' : '<span class="tag tag-amber">Mode Baca (Khusus Dosen/Laboran/Admin untuk ubah)</span>'}</div><div class="box-body">
      ${state.isStaff ? `<div class="input-group" style="max-width:460px;margin-bottom:16px;">
        <input type="text" id="ruangNama" placeholder="Ketik nama ruang rawat (mis. FLAMBOYAN)">
        <button class="btn btn-success" onclick="simpanRuang()">${ICO.plus} Tambah</button>
      </div>` : ''}
      <div class="table-wrap"><table class="data"><thead><tr><th>No</th><th>Nama Ruang</th>${state.isStaff ? '<th>Aksi</th>' : ''}</tr></thead><tbody>${rows}</tbody></table></div>
    </div></div>`;
}
async function simpanRuang() { try { await api('ref_ruang_save', { nama: $('ruangNama').value }); toast('Ruang rawat disimpan.', 'ok'); navigate('ref_ruang'); } catch (e) { toast(e.message, 'err'); } }
async function hapusRuang(id) { if (!confirm('Hapus ruang rawat?')) return; try { await api('ref_ruang_delete', { id }); toast('Dihapus.', 'ok'); navigate('ref_ruang'); } catch (e) { toast(e.message, 'err'); } }

function renderRefDokter() {
  const rows = state.dash.ref_dokter.map((d, i) => `
    <tr>
      <td>${i+1}</td><td class="mono">${esc(d.kode)}</td><td><b>${esc(d.nama)}</b></td>
      <td>${state.isStaff
        ? `<button class="btn btn-sm ${d.aktif ? 'btn-success' : 'btn-danger'}" onclick="toggleDokter(${d.id})">${d.aktif ? 'Aktif' : 'Non Aktif'}</button>`
        : `<span class="tag ${d.aktif ? 'tag-green' : 'tag-red'}">${d.aktif ? 'Aktif' : 'Non Aktif'}</span>`}</td>
    </tr>`).join('');
  $('pageContent').innerHTML = `
    <div class="page-header"><div><h1>Referensi Dokter</h1><div class="subtitle">Daftar DPJP aktif di FKRTL</div></div><div class="breadcrumb">Referensi / Dokter</div></div>
    <div class="box accent-blue"><div class="box-head"><span>Kelola Dokter</span>${state.isStaff ? '' : '<span class="tag tag-amber">Mode Baca (Khusus Dosen/Laboran/Admin untuk ubah)</span>'}</div><div class="box-body">
      ${state.isStaff ? `<div class="input-group" style="max-width:520px;margin-bottom:16px;">
        <input type="text" id="dokNama" placeholder="Ketik nama dokter beserta gelar">
        <button class="btn btn-success" onclick="simpanDokter()">${ICO.plus} Tambah</button>
      </div>` : ''}
      <div class="table-wrap"><table class="data"><thead><tr><th>No</th><th>Kode</th><th>Nama Dokter</th><th>Status</th></tr></thead><tbody>${rows}</tbody></table></div>
    </div></div>`;
}
async function simpanDokter() { try { await api('ref_dokter_save', { nama: $('dokNama').value }); toast('Dokter disimpan.', 'ok'); navigate('ref_dokter'); } catch (e) { toast(e.message, 'err'); } }
async function toggleDokter(id) { try { await api('ref_dokter_toggle', { id }); toast('Status dokter diperbarui.', 'ok'); navigate('ref_dokter'); } catch (e) { toast(e.message, 'err'); } }

function renderRefLogo() {
  const b = state.branding;
  const preview = b.has_logo && b.logo_url
    ? `<img id="logoPreviewImg" src="${esc(b.logo_url)}" alt="Logo Saat Ini" style="max-height:96px;max-width:240px;object-fit:contain;border:1px solid var(--border);border-radius:8px;padding:8px;background:#fff;">`
    : `<div id="logoPreviewPlaceholder" style="width:96px;height:96px;border-radius:14px;background:linear-gradient(135deg,#059669,#2563eb);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:26px;">VC</div>`;

  $('pageContent').innerHTML = `
    <div class="page-header">
      <div><h1>Pengaturan Logo &amp; Identitas</h1><div class="subtitle">Logo tampil otomatis di halaman login, sidebar, favicon, dan cetakan SEP / Rujukan / SKDP / SRB</div></div>
      <div class="breadcrumb">Referensi / Pengaturan Logo</div>
    </div>
    <div class="box accent-green">
      <div class="box-head">
        <span>Branding Aplikasi VirtualClaim</span>
        ${state.isStaff ? '' : '<span class="tag tag-amber">Mode Baca (Khusus Dosen/Laboran/Admin untuk ubah)</span>'}
      </div>
      <div class="box-body">
        <div style="display:flex;align-items:center;gap:20px;margin-bottom:20px;padding:16px;background:#f8fafc;border:1px solid var(--border);border-radius:10px;flex-wrap:wrap;">
          <div id="logoPreviewWrap">${preview}</div>
          <div>
            <div style="font-weight:700;font-size:15px;">${esc(b.rs_name)}</div>
            <div style="font-size:12.5px;color:var(--text-muted);margin-top:2px;">${esc(b.app_subtitle)}</div>
            <div style="font-size:11.5px;color:var(--text-muted);margin-top:6px;">Format didukung: <b>PNG, JPG, WEBP, SVG</b> (maks. 2 MB)</div>
          </div>
        </div>
        ${state.isStaff ? `
        <form id="formBranding">
          <div class="form-grid">
            <div class="form-row"><label>Nama FKRTL / Rumah Sakit</label><input type="text" id="bRsName" value="${esc(b.rs_name)}" required></div>
            <div class="form-row"><label>Subjudul Aplikasi (Halaman Login)</label><input type="text" id="bSubtitle" value="${esc(b.app_subtitle)}" required></div>
            <div class="form-row span-2"><label>Upload Logo Baru (opsional)</label><input type="file" id="bLogoFile" accept=".png,.jpg,.jpeg,.webp,.svg,image/png,image/jpeg,image/webp,image/svg+xml"></div>
          </div>
          <div class="form-actions">
            ${b.has_logo ? `<button type="button" class="btn btn-ghost" onclick="resetLogoBranding()">Reset ke Logo Bawaan</button>` : ''}
            <button type="submit" class="btn btn-success">${ICO.save} Simpan Pengaturan</button>
          </div>
        </form>` : ''}
      </div>
    </div>`;

  if (state.isStaff) {
    $('bLogoFile').onchange = () => {
      const f = $('bLogoFile').files[0];
      if (!f) return;
      const url = URL.createObjectURL(f);
      $('logoPreviewWrap').innerHTML = `<img src="${url}" alt="Preview" style="max-height:96px;max-width:240px;object-fit:contain;border:1px solid var(--border);border-radius:8px;padding:8px;background:#fff;">`;
    };
    $('formBranding').onsubmit = async (e) => {
      e.preventDefault();
      try {
        const fd = new FormData();
        fd.append('rs_name', $('bRsName').value.trim());
        fd.append('app_subtitle', $('bSubtitle').value.trim());
        if ($('bLogoFile').files[0]) fd.append('logo', $('bLogoFile').files[0]);
        const res = await fetch('api.php?action=branding_save', { method: 'POST', body: fd });
        const data = await res.json();
        if (!res.ok || !data.ok) throw new Error(data.message || 'Gagal menyimpan pengaturan');
        applyBranding(data.branding);
        toast(data.message, 'ok');
        renderRefLogo();
      } catch (err) { toast(err.message, 'err'); }
    };
  }
}

async function resetLogoBranding() {
  if (!confirm('Kembalikan logo ke emblem bawaan VirtualClaim?')) return;
  try {
    const r = await api('branding_reset_logo', {});
    applyBranding({ has_logo: false, logo_url: '' });
    toast(r.message, 'ok');
    renderRefLogo();
  } catch (err) { toast(err.message, 'err'); }
}

function renderRefIntegrasi() {
  const basePath = location.pathname.replace(/\/index\.php$/i, '').replace(/\/+$/, '');
  const apiUrl = location.origin + basePath + '/api/vclaim';
  const cfg = state.integration || {};
  const consId = cfg.cons_id || '12345';
  const secret = cfg.secret || 'secret-vclaim-simulasi';
  const userKey = cfg.user_key || 'userkey-vclaim-simulasi';

  $('pageContent').innerHTML = `
    <div class="page-header">
      <div><h1>Integrasi Plug &amp; Play SIMRS</h1><div class="subtitle">Hubungkan SIMGOS, SIMRS Khanza, atau mLITE cukup dengan mengganti Base URL VClaim 2.0</div></div>
      <div class="breadcrumb">Referensi / Integrasi SIMRS</div>
    </div>

    <div class="box accent-green">
      <div class="box-head"><span>Endpoint VClaim 2.0 Aktif</span><span class="tag tag-green">Protokol VClaim 2.0 (AES-256-CBC + LZString)</span></div>
      <div class="box-body">
        <div class="form-grid-3">
          <div class="form-row span-2"><label>Base URL VClaim 2.0</label><input type="text" readonly class="mono" value="${esc(apiUrl)}" onclick="this.select()"></div>
          <div class="form-row"><label>Adapter Data Pasien (.env)</label><input type="text" readonly class="mono" value="${esc(cfg.patient_source || 'none')}"></div>
          <div class="form-row"><label>Cons ID</label><input type="text" readonly class="mono" value="${esc(consId)}" onclick="this.select()"></div>
          <div class="form-row"><label>Secret Key</label><input type="text" readonly class="mono" value="${esc(secret)}" onclick="this.select()"></div>
          <div class="form-row"><label>User Key</label><input type="text" readonly class="mono" value="${esc(userKey)}" onclick="this.select()"></div>
        </div>
      </div>
    </div>

    <div class="form-grid-3">
      <div class="box accent-blue">
        <div class="box-head"><span>1. SIMGOS / SIMpel</span></div>
        <div class="box-body">
          <p style="margin-top:0;font-size:12.5px;color:var(--text-muted);">Edit <code>webservice/config/autoload/local.php</code> pada bagian <code>BPJService</code>, lalu hapus cache config:</p>
          <pre style="background:#0f172a;color:#e2e8f0;padding:10px;border-radius:7px;font-size:11.5px;overflow-x:auto;">'BPJService' => [
  'url' => '${esc(apiUrl)}',
  'id' => '${esc(consId)}',
  'key' => '${esc(secret)}',
  'userKey' => '${esc(userKey)}',
  'version' => '2.0',
]</pre>
        </div>
      </div>

      <div class="box accent-green">
        <div class="box-head"><span>2. SIMRS Khanza</span></div>
        <div class="box-body">
          <p style="margin-top:0;font-size:12.5px;color:var(--text-muted);">Edit <code>setting/database.xml</code> lalu restart aplikasi Khanza:</p>
          <pre style="background:#0f172a;color:#e2e8f0;padding:10px;border-radius:7px;font-size:11.5px;overflow-x:auto;">&lt;entry key="URLAPIBPJS"&gt;${esc(apiUrl)}&lt;/entry&gt;
&lt;entry key="CONSIDAPIBPJS"&gt;${esc(consId)}&lt;/entry&gt;
&lt;entry key="SECRETKEYAPIBPJS"&gt;${esc(secret)}&lt;/entry&gt;
&lt;entry key="USERKEYAPIBPJS"&gt;${esc(userKey)}&lt;/entry&gt;</pre>
        </div>
      </div>

      <div class="box accent-amber">
        <div class="box-head"><span>3. mLITE</span></div>
        <div class="box-body">
          <p style="margin-top:0;font-size:12.5px;color:var(--text-muted);">Buka menu <b>Pengaturan → Bridging BPJS / VClaim</b> lalu isi:</p>
          <pre style="background:#0f172a;color:#e2e8f0;padding:10px;border-radius:7px;font-size:11.5px;overflow-x:auto;">Api URL   : ${esc(apiUrl)}/
Cons ID   : ${esc(consId)}
Secret Key: ${esc(secret)}
User Key  : ${esc(userKey)}</pre>
        </div>
      </div>
    </div>`;
}

/* ==================== 12. LAPORAN ==================== */
function renderLaporan() {
  const items = [
    ['kunjungan', 'Laporan Kunjungan (Daftar SEP)', 'Seluruh SEP rawat jalan & rawat inap'],
    ['kontrol', 'Laporan Rencana Kunjungan Kontrol / Inap', 'Daftar Surat Kontrol (SKDP) dan SPRI'],
    ['eksekutif', 'Laporan Poli Eksekutif', 'Daftar SEP dengan flagging poli eksekutif'],
    ['jaminan', 'Laporan Jaminan (KLL / JKK)', 'SEP kecelakaan lalu lintas & kecelakaan kerja'],
    ['cob', 'Laporan Peserta COB', 'Daftar SEP peserta Coordination of Benefit'],
    ['katarak', 'Laporan Operasi Katarak', 'Daftar SEP dengan flagging operasi katarak'],
    ['meninggal', 'Laporan Peserta Meninggal', 'Daftar SEP dengan status pulang meninggal'],
  ];
  const cards = items.map(([key, title, desc]) => `
    <div class="box accent-green" style="margin-bottom:0;">
      <div class="box-body" style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
        <div>
          <div style="font-weight:700;font-size:14px;">${esc(title)}</div>
          <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">${esc(desc)} • Data No. Kartu &amp; Nama ter-masking</div>
        </div>
        <button class="btn btn-success btn-sm" onclick="openPwdModal('${key}')">${ICO.download} Download CSV</button>
      </div>
    </div>`).join('');

  $('pageContent').innerHTML = `
    <div class="page-header"><div><h1>Laporan VClaim</h1><div class="subtitle">Unduh laporan ter-masking dengan proteksi password</div></div><div class="breadcrumb">Laporan</div></div>
    <div class="form-grid">${cards}</div>`;
}

function openPwdModal(jenis) { state.pendingReportJenis = jenis; $('lapPwdInput').value = ''; $('pwdModal').classList.remove('hidden'); }
function closePwdModal() { $('pwdModal').classList.add('hidden'); }
$('btnPwdConfirm').onclick = () => {
  const p = $('lapPwdInput').value;
  const ok = p.length >= 8 && p.length <= 16 && /[A-Z]/.test(p) && /[a-z]/.test(p) && /[0-9]/.test(p) && /[!@#$%&_?]/.test(p);
  if (!ok) { toast('Password harus 8–16 karakter, berisi huruf besar, kecil, angka, dan simbol (!,@,#,$,%,&,_ atau ?).', 'err'); return; }
  closePwdModal();
  window.location.href = 'api.php?action=laporan_download&jenis=' + encodeURIComponent(state.pendingReportJenis);
  toast('Laporan ter-masking sedang diunduh.', 'ok');
};

boot();
