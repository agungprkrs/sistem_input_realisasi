================================================================================
                    PT PGAS TELEKOMUNIKASI NUSANTARA (PGN COM)
                          DIVISI IT & ICS OPERATION
================================================================================
          DOKUMEN SERAH TERIMA (HANDOVER NOTE) SISTEM INFORMASI
               "SISTEM INPUT REALISASI & PGN MONITORING"
================================================================================

Disusun Oleh       : Dimas Wijanarko (Universitas Bina Sarana Informatika - UBSI)
Mentor Lapangan    : Gilang Kukuh Prabowo (Kepala Departemen IT & ICS Operation)
Entitas            : PT PGAS Telekomunikasi Nusantara (PGN COM)
Tahun Rilis        : 2026
Status Dokumen     : Pedoman Resmi Serah Terima Sistem (Handover Guide)

--------------------------------------------------------------------------------
1. INFORMASI UMUM & AKSES LOKAL APLIKASI
--------------------------------------------------------------------------------
Aplikasi dibangun menggunakan framework modern Laravel 10 dengan basis data MySQL.

Akses Web Lokal    : http://localhost:8000
                     (atau http://input-realisasi.test via vhost Laragon)
Web Server Rekom   : Laragon (Apache 2.4, PHP 8.2+, MySQL 8.0)

Koneksi Basis Data (Default):
- Host Database    : 127.0.0.1 (localhost)
- Port             : 3306
- Nama Database    : db_input
- Username DB      : root
- Password DB      : (kosong / default Laragon)

--------------------------------------------------------------------------------
2. DAFTAR AKUN LOGIN UJI COBA (DEFAULT SEEDER)
--------------------------------------------------------------------------------
PENTING: Seluruh akun di bawah ini memiliki Password Default yang sama:
>>> PASSWORD SEMUA AKUN: password

A. ADMINISTRATOR SISTEM (Role: admin)
   - Hak Akses: AKSES PENUH ke seluruh fitur sistem (semua menu dan semua
     aksi milik role DMO, Service Manager, QC, Procurement), termasuk manajemen
     akun pengguna, aktivasi/deaktivasi user, penguncian periode akuntansi
     (Period Lock), sesi penyamaran akun (Impersonate), dan audit log operasional.
   - Akun Utama  : admin@pgncom.co.id
   - Akun Staf   : masyita.mustikas@pgncom.co.id
   - Akun Staf   : mekar.fauzia@pgncom.co.id

B. DATA MANAGEMENT OFFICER (Role: dmo)
   - Hak Akses: Pendaftaran kontrak baru, pencatatan realisasi belanja harian,
     impor massal data realisasi via file Excel (Batch Import), penerbitan
     draf dokumen BASTO resmi, dan pembuatan Work Order (WO).
   - Akun Utama  : dmo@pgncom.co.id

C. QUALITY CONTROL INSPECTOR (Role: osm_qc)
   - Hak Akses: Verifikasi 4 butir checklist mutu BASTO (kesesuaian item fisik,
     lampiran nota/invoice sah, kelengkapan dokumentasi foto pekerjaan, dan
     persetujuan PIC lapangan) sebelum berkas dilimpahkan ke Service Manager.
   - Akun Utama  : qc@pgncom.co.id
   - Akun Kedua  : qc2@pgncom.co.id

D. OSM SERVICE MANAGER (Role: osm_service_manager)
   - Hak Akses: SAMA DENGAN ROLE DMO (pendaftaran/pengelolaan proyek, realisasi,
     impor Excel, riwayat impor, PO/SPK, monitoring) KECUALI membuat/mengajukan
     BASTO, DITAMBAH otorisasi digital persetujuan definitif (Approval) berkas
     BASTO (Single Approval dan Batch Approval massal), persetujuan addendum, dan
     update prognosa. SM dapat melihat SEMUA proyek; antrean BASTO tetap hanya
     yang ditujukan kepada SM bersangkutan.
   - Akun SM Gilang Kukuh : gilang@pgncom.co.id
   - Akun SM Jihad        : jihad@pgncom.co.id
   - Akun SM Jody         : jody@pgncom.co.id
   - Akun SM Riki         : riki@pgncom.co.id
   - Akun SM Rizky        : rizky@pgncom.co.id
   - Akun SM Sandi        : sandi@pgncom.co.id
   - Akun SM Sukma        : sukma@pgncom.co.id
   - Akun SM Taufan       : taufan@pgncom.co.id
   - Akun SM Tita         : tita@pgncom.co.id
   - Akun SM Yiyip        : yiyip@pgncom.co.id
   - Akun SM Ahmad        : ahmad@pgncom.co.id

E. PROCUREMENT / PENGADAAN (Role: procurement)
   - Hak Akses: Validasi tata kelola rekonsiliasi 3-Way Matching antara
     Purchase Order (PO), BASTO sah berstatus Approved, dan tagihan faktur vendor.
   - Akun Utama  : reza@pgncom.co.id

F. SALES / ACCOUNT MANAGER (Role: sales)
   - Hak Akses: Pemantauan realisasi belanja dan progres faktur tagihan pelanggan
     khusus pada portofolio kontrak yang ditangani.
   - Akun Utama  : ulfa@pgncom.co.id

G. FINANCE OFFICER (Role: finance)
   - Hak Akses: Pencatatan pembayaran invoice rekanan, rekapitulasi pelaporan pajak
     (Bupot PPh 23), dan sinkronisasi saldo kas keluar.
   - Akun Utama  : finance@pgncom.co.id

--------------------------------------------------------------------------------
3. PANDUAN CEPAT DEPLOYMENT / PEMELIHARAAN (UNTUK TIM IT DEVELOPER)
--------------------------------------------------------------------------------
Jika tim IT PGN COM ingin memindahkan atau menyalakan sistem di server/komputer lain:

Langkah 1: Ekstrak Source Code
- Letakkan folder project di direktori web server (contoh: C:\laragon\www\Input_Realisasi).

Langkah 2: Restore Basis Data MySQL
- Buat database baru bernama `db_input` melalui HeidiSQL / phpMyAdmin / MySQL CLI.
- Import berkas database `db_input (10).sql` ke dalam database `db_input`.

Langkah 3: Konfigurasi File Environment (.env)
- Pastikan berkas `.env` ada di root project. Jika belum ada, salin dari `.env.example`.
- Sesuaikan konfigurasi database:
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=db_input
    DB_USERNAME=root
    DB_PASSWORD=

Langkah 4: Jalankan Perintah Pemeliharaan Artisan
Buka terminal / PowerShell di dalam folder project, lalu jalankan secara berurutan:
1. `composer install`                 (Memasang pustaka dependensi PHP)
2. `php artisan key:generate`         (Membuat application encryption key)
3. `php artisan storage:link`         (WAJIB! Menghubungkan direktori lampiran BASTO/PDF)
4. `php artisan optimize:clear`       (Membersihkan seluruh cache routing & view)
5. `php artisan serve --port=8000`    (Menjalankan web server aplikasi)

--------------------------------------------------------------------------------
4. PANDUAN PENGGUNAAN FITUR IMPOR BATCH EXCEL (UNTUK STAF DMO)
--------------------------------------------------------------------------------
1. Gunakan file template resmi: `Template_Import_Massal_Realisasi_PGNCOM.xlsx`
2. Kolom-kolom kunci yang wajib diisi:
   - Project ID          : Wajib persis sesuai dengan Project ID pada Master Kontrak.
   - Tanggal Transaksi   : Format YYYY-MM-DD atau DD/MM/YYYY.
   - Uraian Pekerjaan    : Deskripsi belanja operasional / material.
   - Nilai Realisasi     : Nominal angka murni tanpa simbol 'Rp' atau titik ribuan.
3. Setelah klik tombol "Unggah & Proses Impor", periksa jendela Import History Log:
   - Status 'Success'  : Data langsung masuk dan memperbarui serapan anggaran.
   - Status 'Rejected' : Sistem akan memberitahu nomor baris yang bermasalah 
     (misal: pagu anggaran overbudget atau Project ID tidak terdaftar).

--------------------------------------------------------------------------------
5. DOKUMEN PENDUKUNG RESMI DI DALAM PAKET INI
--------------------------------------------------------------------------------
1. [Buku Panduan PDF 48 Halaman]:
   MODUL_PANDUAN_PEMELIHARAAN_DAN_MODIFIKASI_SISTEM_INPUT_REALISASI.pdf
   -> Berisi SOP operasional seluruh role, arsitektur MVC, ERD basis data,
      dan panduan penanganan error teknis.
2. [Master File Word]:
   MODUL_PANDUAN_PEMELIHARAAN_DAN_MODIFIKASI_SISTEM_INPUT_REALISASI.docx
   -> Arsip dokumen yang dapat diedit oleh PGN COM jika terjadi perubahan SOP.
3. [Modul Web Interaktif]:
   BUKU_PANDUAN_SISTEM_INPUT_REALISASI.html
   -> Modul buku panduan modern berbasis HTML mandiri yang dapat dibuka langsung
      di web browser tanpa perlu aplikasi pembaca PDF.
4. [Template Excel Impor]:
   Template_Import_Massal_Realisasi_PGNCOM.xlsx

================================================================================
Kontak Handover & Pengembang:
Dimas Wijanarko - Divisi IT & ICS Operation PT PGAS Telekomunikasi Nusantara
Universitas Bina Sarana Informatika (UBSI)
================================================================================
