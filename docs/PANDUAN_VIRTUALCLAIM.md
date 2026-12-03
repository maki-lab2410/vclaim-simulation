# Buku Panduan Penggunaan Aplikasi VirtualClaim (Simulasi VClaim BPJS)

**Untuk Praktikum Laboratorium Rekam Medis dan Informasi Kesehatan (RMIK)**  
**Versi:** Simulasi VClaim 6.7 • **Integrasi:** SIMGOS & SOPAN • **Kredit:** © 2026 @maki

---

## 1. Pendahuluan

**VirtualClaim (VClaim Simulasi)** adalah aplikasi web simulasi layanan BPJS Kesehatan FKRTL yang dirancang khusus untuk praktikum mahasiswa, dosen, dan laboran RMIK. Aplikasi ini terhubung langsung (*real-time*) dengan **SIMGOS** melalui mock API protokol **VClaim 2.0**, sehingga seluruh proses penerbitan SEP, surat kontrol, rujukan, hingga pengajuan klaim dapat dipraktikkan secara mandiri tanpa terhubung ke server BPJS Kesehatan sungguhan.

### Alamat Akses
| Lingkungan | Contoh URL |
|---|---|
| **Docker / Lokal** | `http://localhost:8090/` |
| **LAN Lab / Intranet** | `http://<IP-SERVER-LAB>/vclaim/` |
| **Publik (HTTPS)** | `https://<DOMAIN-ANDA>/vclaim/` |

> [!TIP]
> Jika mengakses dari komputer lab kampus, gunakan alamat **LAN** agar lebih cepat dan tidak bergantung pada koneksi internet.

---

## 2. Alur Integrasi SIMGOS ↔ VirtualClaim

```mermaid
flowchart LR
    A["1. Login SOPAN / SIMGOS"] --> B["2. Pendaftaran Pasien BPJS di SIMGOS"]
    B -->|"Cek Peserta & Generate SEP"| C["Mock VClaim 2.0 (Sinkron Real-Time)"]
    C <--> D["3. VirtualClaim Web (/vclaim/)"]
    D --> E["4. Cetak SEP QR / SKDP / SPRI / Rujukan / PRB"]
    E --> F["5. Koding & Upload TXT INA-CBG (DIVA)"]
    F --> G["6. Unduh Laporan Ter-masking"]
```

---

## 3. Cara Masuk (Login) & Disclaimer

Tersedia **3 cara masuk** ke VirtualClaim:

1. **Otomatis dari SIMGOS *(Paling Cepat)*:**  
   Setelah login di SIMGOS, klik tombol hijau-biru **VirtualClaim** pada bilah atas (header) SIMGOS → otomatis masuk ke Dashboard VirtualClaim di tab baru tanpa mengetik ulang password.
2. **Login with SOPAN *(Utama)*:**  
   Buka `/vclaim/` → klik **Login with SOPAN** → masukkan akun SOPAN (NIM/username & password SOPAN).
3. **Akses Demo / Manual *(Cadangan)*:**  
   Klik **Akses Demo / Login Manual** → masukkan `vclaim` / `vclaim123` + 5 karakter captcha → klik **Sign In**.

### Persetujuan Disclaimer
Saat login melalui halaman login `/vclaim/`, akan muncul jendela **DISCLAIMER!** mengenai kerahasiaan data peserta. Centang **Saya telah membaca dan menyetujui ketentuan di atas**, lalu klik **Setuju & Masuk**.

---

## 4. Hak Akses Pengguna

| Fitur / Modul | Mahasiswa | Dosen / Laboran / Admin |
|---|---|---|
| Dashboard & seluruh modul transaksi (SEP, Rujukan, PRB, Kontrol/Inap, DIVA, Kirim File, Laporan) | Penuh | Penuh |
| Persetujuan SEP (Ajukan & Setujui simulasi) | Penuh | Penuh |
| Edit / Hapus data SEP, Rujukan, PRB, SKDP | Hanya data buatan sendiri | Semua data |
| Referensi (Ruang Rawat & Dokter) | Mode baca | Tambah, ubah status, hapus |
| **Reset Data Simulasi** (bersihkan data antar kelas) | Tidak tersedia | Tersedia di Dashboard |

---

## 5. Panduan Setiap Modul

### 5.1 Dashboard
Menampilkan 4 ringkasan kartu statistik (*Rawat Inap* & *Rawat Jalan* untuk *Hari Ini* dan *Kemarin*), tombol pintas (*Buat SEP Baru, Buat Rujukan, Surat Kontrol/SPRI, Pengajuan DIVA*), rekap kunjungan per poli, serta daftar ruang rawat.  
Khusus **Dosen/Laboran/Admin**, tersedia tombol **Reset Data Simulasi** di kanan atas untuk mengosongkan data transaksi antar sesi praktikum tanpa menghapus master Ruang Rawat & Dokter.

---

### 5.2 Menu SEP

#### A. Pembuatan SEP (RJTL, RITL, IGD, Naik Kelas, KLL/KK)
1. Buka **SEP → Pembuatan SEP**.
2. **Cari Peserta:** pilih *No. Kartu BPJS* atau *NIK*, masukkan nomor (contoh: `0001234567890`), lalu klik **Cari**.
   - Sistem menampilkan **Kartu Eligibilitas KIS Digital** (status `AKTIF`, hak kelas, segmen peserta, Faskes 1) dan daftar rujukan FKTP.
   - Klik **Pilih** pada salah satu rujukan FKTP untuk mengisi otomatis No. Rujukan, PPK Perujuk, Poli, dan Diagnosa.
3. **Lengkapi Form Penerbitan SEP:**
   - Pilih **Pelayanan** (*Rawat Jalan* atau *Rawat Inap*).
   - Jika **Rawat Inap** dan pasien naik kelas, centang **Naik Kelas Rawat Inap (Permenkes 3/2023)** lalu isi kelas naik, pembiayaan, dan penanggung jawab *(validasi otomatis menolak naik kelas bagi peserta PBI Kelas 3)*.
   - Pilih **Status Kecelakaan** bila kasus KLL atau Dugaan Kecelakaan Kerja.
   - Centang opsi tambahan (*Poli Eksekutif*, *Peserta COB*, atau *Operasi Katarak*) bila sesuai skenario.
4. Klik **Simpan & Terbitkan SEP**. Nomor SEP format BPJS (`1801R001<MMYY>V<6-digit>`) langsung terbit.
5. **Cari / Edit / Hapus / Cetak SEP:**
   - Gunakan kotak **Cari SEP** di kanan atas untuk langsung membuka cetakan SEP.
   - Pada tabel *Daftar SEP Terbit*, klik **Cetak** untuk mencetak **SEP Elektronik ber-QR Code**, klik ikon **Edit** untuk memperbarui diagnosa/telepon/catatan, atau ikon **Hapus** untuk membatalkan SEP.

#### B. Persetujuan SEP (Backdate / Fingerprint)
1. Buka **SEP → Persetujuan SEP**.
2. Isi *Tgl. SEP*, *No. Kartu BPJS*, *Pelayanan*, *Jenis Persetujuan* (*Backdate* atau *Fingerprint*), dan *Keterangan*, lalu klik **Simpan Pengajuan**.
3. Klik tombol **Setujui** pada baris pengajuan untuk mensimulasikan persetujuan.

#### C. Update Pulang SEP
1. Buka **SEP → Update Pulang SEP**.
2. Klik **Pilih** pada salah satu SEP di tabel bawah.
3. Pilih **Status Pulang** (*Atas Persetujuan Dokter, Atas Permintaan Sendiri, Meninggal, Lain-Lain*) dan **Tgl. Pulang**.
   - Bila memilih **Meninggal**, wajib mengisi *No. Surat Ket. Meninggal* (data pulang meninggal tidak dapat diubah kembali).
4. Klik **Simpan Update Pulang**.

---

### 5.3 Menu Rujukan

#### A. Form Rujukan (Antar FKRTL)
1. Buka **Rujukan → Form Rujukan**.
2. Pilih **No. SEP**, *Tgl. Rujukan*, *Pelayanan*, dan **Tipe Rujukan** (*Penuh*, *Partial*, atau *Rujuk Balik Non-PRB*).
3. Isi *PPK Tujuan*, *Poli*, *Diagnosa*, dan *Catatan*, lalu klik **Simpan Rujukan**.
4. Klik **Cetak** pada tabel *List Rujukan* untuk mencetak **Surat Rujukan**.

#### B. Rujukan Khusus (Perpanjangan)
1. Buka **Rujukan → Rujukan Khusus**.
2. Pilih pelayanan (*Hemodialisa, Thalasemia–Hemofilia, CAPD,* atau *Radioterapi/Kemoterapi*), masukkan No. Rujukan FKTP, No. Kartu, Diagnosa, dan Procedure (khusus HD).
3. Klik **Simpan Perpanjangan** (masa berlaku otomatis diperpanjang 90 hari).

---

### 5.4 Rujuk Balik (PRB)
1. Buka **Rujuk Balik (PRB)**.
2. Pilih **No. SEP Terakhir**, **Program PRB** (*Diabetes Melitus, Hipertensi, Jantung,* dll.), alamat, dan saran untuk FKTP.
3. Tambahkan daftar **Obat Generik PRB** (nama obat, signa, jumlah) lalu klik **+ Obat**.
4. Klik **Simpan & Terbitkan SRB**, lalu klik **Cetak SRB** pada tabel di bawah.

---

### 5.5 Kunjungan Kontrol / Inap (Surat Kontrol & SPRI)
1. Buka **Kontrol / Inap**.
2. Pilih **Jenis Surat**:
   - **Rencana Kontrol (SKDP):** berbasis *No. SEP Asal*.
   - **Rencana Rawat Inap (SPRI):** berbasis *No. Kartu BPJS*.
3. Tentukan *Tgl. Rencana*, *Poli Tujuan*, dan *DPJP Tujuan*, lalu klik **Simpan Surat**.
4. Klik **Cetak** untuk mencetak Surat Rencana Kontrol / SPRI.

---

### 5.6 Digital Validation (DIVA) & Kirim File
Digunakan untuk simulasi pengajuan klaim luaran eKlaim INA-CBG:
1. **Digital Validation → Form Diva:** pilih *Bulan & Tahun Pelayanan*, lampirkan file `.TXT` (Rawat Inap / Rawat Jalan), lalu klik **Kirim ke DIVA**.
2. Pada tabel *Summary*, klik **Validasi** untuk menjalankan simulasi purifikasi (*Sesuai* vs *Tidak Sesuai*).
3. Klik **Ajukan** hingga status berubah menjadi **BAST-DIVA Terbit** (dapat dipantau juga di menu **Monitoring Klaim Diva**).
4. **Kirim File:** alternatif unggah file `.TXT` INA-CBG per jenis pelayanan dan versi INA-CBG.

---

### 5.7 Referensi (Ruang Rawat & Dokter)
- **Mahasiswa:** dapat melihat daftar Ruang Rawat dan Dokter aktif (mode baca).
- **Dosen / Laboran / Admin:** dapat menambah/menghapus Ruang Rawat, menambah Dokter, dan mengubah status **Aktif / Non Aktif** dokter.

---

### 5.8 Laporan (Download Ter-masking)
1. Buka menu **Laporan** (tersedia 7 jenis: *Kunjungan, Rencana Kontrol/Inap, Poli Eksekutif, Jaminan KLL/JKK, COB, Operasi Katarak,* dan *Peserta Meninggal*).
2. Klik **Download CSV**.
3. Masukkan **Password Proteksi Laporan** sesuai aturan VClaim: **8–16 karakter**, wajib mengandung **huruf besar, huruf kecil, angka, dan simbol** (`! @ # $ % & _ ?`), contoh: `Simulasi@2026`.
4. Klik **OK & Download**. Data *No. Kartu* dan *Nama Peserta* di dalam file CSV otomatis ter-masking (`0001*****7890`).

---

## 6. Catatan Teknis & Bantuan
- **Data tidak muncul di SIMGOS / VirtualClaim?** Pastikan menekan **Refresh** pada tabel atau halaman.
- **Tombol VirtualClaim tidak muncul di SIMGOS?** Lakukan *hard refresh* (`Cmd + Shift + R` di Mac atau `Ctrl + Shift + R` di Windows).
- **Perhatian:** Seluruh dokumen cetakan (SEP, Rujukan, SKDP, SPRI, SRB) bertanda **DOKUMEN SIMULASI PRAKTIKUM** dan tidak berlaku sebagai dokumen resmi BPJS Kesehatan.

---
*Disusun untuk Laboratorium RMIK • © 2026 @maki*
