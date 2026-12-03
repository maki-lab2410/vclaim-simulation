<p align="center">
  <img src="docs/brand/makilab-banner.png" alt="MakiLab" width="100%">
</p>

# VClaim Simulation

Simulator **BPJS Kesehatan VClaim 2.0** (Web UI + Mock REST API terenkripsi) yang *plug & play* untuk praktikum **Rekam Medis dan Informasi Kesehatan (RMIK)**, pengujian bridging **SIMGOS**, **SIMRS Khanza**, dan **mLITE**.

> **DISCLAIMER PENTING:**  
> Proyek ini adalah **simulator edukasi independen** untuk praktikum dan pengujian bridging. Proyek ini **tidak berafiliasi dengan BPJS Kesehatan**, **bukan pengganti aplikasi VClaim resmi**, dan **dilarang digunakan untuk data pasien nyata**. Seluruh dokumen cetakan (SEP, Rujukan, SKDP/SPRI, SRB) diberi watermark **PASIEN DUMMY**.

---

## Fitur Utama

1. **Plug & Play API VClaim 2.0 (`/api/vclaim/`)**
   - Mengimplementasikan protokol resmi VClaim 2.0 (`X-cons-id`, `X-timestamp`, enkripsi `AES-256-CBC` + kompresi `LZString` murni PHP tanpa Composer).
   - Langsung kompatibel dengan **SIMGOS / SIMpel**, **SIMRS Khanza**, dan **mLITE** cukup dengan mengganti **1 baris Base URL VClaim**.
   - Mendukung endpoint: *Peserta (No. Kartu & NIK), SEP 2.0 (Insert, Update, Delete, Cek, Update Pulang, Pengajuan/Approval, FingerPrint), Rujukan, Rencana Kontrol/SKDP/SPRI, Referensi,* dan *Monitoring*.
2. **Web UI VirtualClaim Terpadu**
   - **Dashboard** (4 kartu statistik RI/RJ + tombol pintas + Reset Data Simulasi khusus pengelola).
   - **SEP:** Pembuatan SEP (RJTL, RITL, IGD, Naik Kelas Permenkes 3/2023, KLL/KK), Cari/Edit/Hapus, **Cetak SEP Elektronik ber-QR Code**, Persetujuan SEP, dan Update Pulang SEP.
   - **Rujukan:** Form Rujukan Antar FKRTL (Penuh, Partial, Rujuk Balik Non-PRB) + Cetak, dan Rujukan Khusus (HD, Thalasemia–Hemofilia, CAPD, Kemoterapi–Radioterapi).
   - **Rujuk Balik (PRB):** Form SRB + daftar obat generik + Cetak SRB.
   - **Kontrol / Inap:** Surat Rencana Kontrol (SKDP) & Surat Perintah Rawat Inap (SPRI) + Cetak.
   - **Digital Validation (DIVA) & Kirim File:** Simulasi upload `.TXT` luaran eKlaim INA-CBG, purifikasi, dan BAST-DIVA.
   - **Referensi & Pengaturan:** Ruang Rawat, Dokter, **Pengaturan Logo & Identitas**, serta halaman **Integrasi SIMRS** (*copy-paste snippet*).
   - **Laporan:** 7 jenis laporan ter-masking dengan dialog proteksi password.
3. **Zero-Config & Multi-SIMRS Adapter (`.env`)**
   - Jalan langsung tanpa database (`PATIENT_SOURCE=none`), atau hubungkan baca-saja ke database pasien **SIMGOS**, **SIMRS Khanza**, maupun **mLITE**.
   - **SSO SOPAN opsional:** otomatis disembunyikan bila tidak dikonfigurasi.

---

## Cara Menjalankan (Plug & Play)

### Opsi 1 — Docker *(Paling Cepat)*
```bash
git clone https://github.com/maki-lab2410/vclaim-simulation.git
cd vclaim-simulation
docker compose up -d
```
Buka browser: `http://localhost:8090`  
Akun default: `vclaim` / `vclaim123` (petugas) atau `admin` / `admin123` (pengelola).

### Opsi 2 — XAMPP / Laragon / Apache / PHP Built-in
1. Letakkan folder `vclaim-simulation` di `htdocs/` (atau `www/`).
2. Pastikan modul `mod_rewrite` aktif dan folder `data/` dapat ditulis oleh PHP.
3. *(Opsional)* Salin `.env.example` menjadi `.env` untuk menyesuaikan nama RS, kredensial VClaim, atau adapter database (`simgos` / `khanza` / `mlite`).
4. Akses `http://localhost/vclaim-simulation/`.

---

## Integrasi dengan SIMRS (1 Baris URL)

Gunakan Base URL `http://<host-anda>/api/vclaim` (atau lihat menu **Referensi → Integrasi SIMRS** di dalam aplikasi):

| SIMRS | Lokasi Konfigurasi | Parameter |
|---|---|---|
| **SIMGOS / SIMpel** | `webservice/config/autoload/local.php` | `services.BPJService.url` = `http://<host>/api/vclaim` |
| **SIMRS Khanza** | `setting/database.xml` | `URLAPIBPJS` = `http://<host>/api/vclaim` |
| **mLITE** | Pengaturan → Bridging BPJS / VClaim | `Api URL` = `http://<host>/api/vclaim/` |

Samakan `Cons ID`, `Secret Key`, dan `User Key` dengan nilai pada `.env` (default: `12345` / `secret-vclaim-simulasi` / `userkey-vclaim-simulasi`).

---

## Struktur Proyek

```text
vclaim-simulation/
├── api/vclaim/index.php        # Endpoint VClaim 2.0 REST API (AES-256-CBC + LZString)
├── api.php                     # Backend JSON API untuk Web UI
├── index.php                   # Halaman utama & Login Web UI
├── print.php                   # Template cetak SEP QR, Rujukan, SKDP/SPRI, SRB
├── sso.php                     # Integrasi opsional SOPAN SSO & auto-login SIMGOS
├── assets/                     # app.css & app.js (tanpa ketergantungan CDN)
├── lib/
│   ├── config.php              # Loader .env & konfigurasi default
│   ├── lzstring.php            # Pure-PHP LZString encoder (zero Composer)
│   └── store.php               # Store JSON + adapter pasien (none/simgos/khanza/mlite)
├── deploy/vclaim.conf          # Contoh konfigurasi Apache Alias
├── docs/PANDUAN_VIRTUALCLAIM.md
├── Dockerfile
├── docker-compose.yml
├── .env.example
└── LICENSE
```

---

## Lisensi

Proyek ini dirilis di bawah **PolyForm Noncommercial License 1.0.0** (lihat berkas [LICENSE](LICENSE)).

- **Diizinkan:** Penggunaan gratis, studi, praktikum pendidikan, riset, dan modifikasi untuk tujuan **non-komersial** dengan mencantumkan atribusi **`@maki`**.
- **Dilarang:** Penggunaan komersial, penjualan kembali, penyewaan, atau pemaketan dalam produk/layanan berbayar tanpa izin tertulis dari pemegang hak cipta (**`@maki`**).

---
© 2026 **@maki**
