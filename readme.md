# LUMORA — Sistem Manajemen Media Publikasi dan Pengelolaan Karya Digital

## Tim Pengembang (Kelompok 6)

Proyek ini dikembangkan untuk memenuhi tugas mata kuliah Rekayasa Perangkat Lunak Universitas Indraprasta PGRI:

* Shabrina Nurul Fatah (202343501539)

* Laqisya Naela Puteri Santosa (202343501564)

* Miftahul Zanah Azzahra (202343501573)

Aplikasi berbasis web untuk publikasi, kurasi, dan pengelolaan karya seni lukisan secara daring. Platform ini menghubungkan **Public/Visitor**, **Artist/User**, dan **Admin** dalam satu ekosistem galeri digital mulai dari eksplorasi galeri dan panduan kurasi, pengunggahan karya (**Draft**/**Pending**), moderasi karya beserta catatan kurator dan revisi, hingga pengelolaan data pengguna dan kategori **Lukisan**.

## Fitur Utama

### 1. Public / Visitor

* **Beranda & Galeri Publik**: Menjelajahi karya seni berstatus `Approved` tanpa perlu login.

* **Pencarian Karya**: Mencari karya berdasarkan judul atau kata kunci.

* **Preview Karya & Panduan Kurasi**: Melihat pratinjau karya, catatan kurator singkat, serta membaca halaman **Panduan Kurasi** sebagai acuan standar karya.

* **Detail Karya Terproteksi**: Pengunjung yang belum login akan diarahkan ke halaman Login/Registrasi saat ingin melihat informasi detail lengkap karya (gambar, deskripsi, tahun pembuatan, media/bahan, dimensi fisik, dan nama seniman).

### 2. Artist / User

* **Autentikasi & Profil**: Registrasi akun baru (kata sandi minimal 8 karakter), login sesuai peran, dan pembaruan **Profil Artist** (nama, bio, spesialisasi, dan foto profil).

* **Manajemen Karya**: Mengunggah karya baru pada kategori **Lukisan** dengan pilihan simpan sebagai **Draft** atau ajukan moderasi (**Pending**), serta mengubah dan menghapus karya milik sendiri.

* **Dashboard & Status Moderasi**: Memantau jumlah karya dan status moderasi (`Draft`, `Pending`, `Approved`, `Rejected`) beserta catatan kurator atau alasan dan catatan revisi dari Admin.

### 3. Admin

* **Dashboard Ringkasan**: Melihat ringkasan jumlah pengguna, karya, antrean moderasi, dan kategori.

* **Moderasi Karya Seni**: Meninjau gambar dan metadata karya berstatus `Pending`, lalu melakukan **Approve** (wajib mengisi catatan kurator) atau **Reject** (wajib memilih alasan revisi dan mengisi catatan revisi). Hanya karya `Approved` yang tampil di galeri publik.

* **Manajemen Data**: Melihat daftar serta detail akun pengguna dan mengubah status akun pengguna (tanpa penghapusan akun), serta memantau kategori tunggal **Lukisan**.

## Teknologi yang Digunakan

* **Back-End**: PHP Native (MySQLi)

* **Database**: MySQL / MariaDB

* **Front-End**: HTML, CSS, JavaScript

* **Lingkungan Lokal**: XAMPP / Laragon / Apache Web Server

## Struktur Proyek

```
lumora/
├── index.php                     # Titik masuk utama aplikasi
├── beranda.html                  # Halaman beranda
├── galeri.html                   # Halaman galeri publik
├── detail_karya.php              # Halaman detail karya lengkap (wajib login)
├── karya_publik.php              # Pengambilan data karya publik berstatus Approved
├── panduan_kurasi.html           # Halaman statis panduan kurasi
├── panduan_kurasi.php            # Halaman panduan kurasi dinamis
├── public_dashboard.php          # Tampilan dasbor publik
├── README.md                     # Dokumentasi proyek
├── config/
│   └── koneksi.php               # Konfigurasi koneksi database MySQL
├── auth/
│   ├── login.html                # Form login pengguna
│   ├── login_admin.php           # Halaman login khusus Admin
│   ├── register.html             # Form registrasi akun baru
│   ├── proses_login.php          # Pemrosesan autentikasi login
│   ├── proses_register.php       # Pemrosesan pendaftaran akun
│   ├── cek_login.php             # Validasi sesi login
│   ├── status_sesi.php           # Pengecekan status sesi pengguna
│   └── logout.php                # Mengakhiri sesi pengguna
├── artist/
│   ├── dashboard_artist.php      # Dashboard dan daftar karya Artist/User
│   ├── tambah_karya.php          # Form unggah karya baru (Draft/Pending)
│   └── profil.php                # Pengelolaan profil Artist/User
└── admin/
    ├── dashboard_admin.php       # Dashboard ringkasan Admin
    ├── moderasi_seni.php         # Halaman daftar antrean moderasi karya
    ├── proses_moderasi.php       # Pemrosesan Approve / Reject karya
    └── manajemen_data.php        # Pengelolaan status pengguna dan kategori


```

## Cara Menjalankan Secara Lokal

1. **Siapkan Web Server Lokal**
   Pastikan **Apache** dan **MySQL** berjalan (misalnya menggunakan XAMPP atau Laragon).

2. **Salin Folder Proyek**
   Ekstrak atau salin seluruh file proyek ke dalam direktori root web server:

   * XAMPP: `htdocs/lumora/`

   * Laragon: `www/lumora/`

3. **Buat Database**

   * Buka `http://localhost/phpmyadmin`

   * Buat database baru dengan nama **`lumora`** (encoding `utf8mb4`).

   * Impor skema tabel database Lumora ke dalam database `lumora`.

4. **Periksa Konfigurasi Database**
   Buka file `config/koneksi.php` dan pastikan kredensial sesuai dengan lingkungan lokal Anda:

   ```
   $host = "localhost";
   $username = "root";
   $password = "";
   $database = "lumora";
   
   
   
   ```

5. **Jalankan di Browser**
   Akses aplikasi melalui browser pada alamat:

   ```
   http://localhost/lumora/
   
   
   
   ```

## Ketentuan Media Karya

* Format gambar yang didukung: **JPG**, **PNG**, dan **TIFF**.

* Resolusi minimal gambar: **2500 piksel** pada sisi terpanjang.

* Setiap karya yang diajukan oleh Artist harus melalui proses moderasi Admin sebelum tampil di galeri publik.