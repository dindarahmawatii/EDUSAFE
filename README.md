<p align="center"><a href="https://github.com/dindarahmawatii/EDUSAFE" target="_blank"><img src="docs/logo.svg" width="400" alt="EduSafe Logo"></a></p>

<p align="center">
<img src="https://img.shields.io/badge/Laravel-0B2E91?style=flat&logo=laravel&logoColor=white" alt="Laravel">
<img src="https://img.shields.io/badge/Vite-0B2E91?style=flat&logo=vite&logoColor=white" alt="Vite">
<img src="https://img.shields.io/badge/MySQL-0B2E91?style=flat&logo=mysql&logoColor=white" alt="MySQL">
<a href="https://edusafe.antofisalia.my.id/"><img src="https://img.shields.io/badge/Demo-edusafe.antofisalia.my.id-0B2E91?style=flat" alt="Demo"></a>
<img src="https://img.shields.io/badge/Status-Dalam%20Pengembangan-0B2E91?style=flat" alt="Status">
</p>

## Tentang EduSafe

EduSafe adalah platform pembelajaran online berbasis web yang dirancang untuk memberikan edukasi mengenai bahaya malware di dunia digital. Pengguna (siswa) dapat mempelajari materi tentang jenis-jenis malware, cara penyebaran, dan pencegahannya, lalu mengukur pemahaman melalui kuis interaktif. Seluruh konten dikelola oleh Admin, sementara User fokus belajar dan memantau hasilnya, termasuk membaca evaluasi dari Admin.

EduSafe dapat diakses melalui browser modern tanpa instalasi tambahan, dengan seluruh antarmuka dalam Bahasa Indonesia. Versi yang sudah di-deploy tersedia di **[edusafe.antofisalia.my.id](https://edusafe.antofisalia.my.id/)**.

## Fitur

Fitur EduSafe mengacu pada 12 Kebutuhan Fungsional (KF) dalam dokumen SKPL.

**Sisi User (siswa) dan akses bersama**

- **Login** User dan Admin dengan validasi data dan autentikasi sesi (KF-01).
- **Tampilkan Materi** edukasi bahaya malware yang tersusun per bab (KF-02).
- **Kerjakan Kuis** dan jawaban diproses oleh sistem (KF-03).
- **Hitung Nilai** otomatis berdasarkan jawaban dan tersimpan di sistem (KF-04).
- **Tampilkan Nilai** hasil kuis beserta pembahasan (KF-05).
- **Logout** untuk mengakhiri sesi dan kembali ke halaman login (KF-10).
- **Register** akun siswa baru (KF-11).
- **Lihat Evaluasi** catatan evaluasi atau saran dari Admin berdasarkan nilai User (KF-12).

**Sisi Admin**

- **Kelola Materi**: tambah, ubah, dan hapus materi (KF-06).
- **Kelola Kuis**: buat, edit, dan hapus soal beserta kunci jawaban (KF-07).
- **Kelola Evaluasi**: beri evaluasi atau saran berdasarkan nilai User (KF-08).
- **Cetak Rekap** hasil pengerjaan kuis dalam bentuk laporan PDF (KF-09).

## Hak Akses

| Fitur | Siswa | Admin |
|-------|:-----:|:-----:|
| Login dan logout | Ya | Ya |
| Registrasi akun siswa | Ya | Tidak |
| Lihat materi | Ya | Tidak |
| Kerjakan kuis | Ya | Tidak |
| Lihat nilai dan pembahasan | Ya | Tidak |
| Lihat evaluasi dari Admin | Ya | Tidak |
| Kelola materi | Tidak | Ya |
| Kelola kuis | Tidak | Ya |
| Kelola evaluasi dan data pelajar | Tidak | Ya |
| Cetak rekap dan laporan | Tidak | Ya |

- Pengunjung yang belum login diarahkan ke halaman login untuk setiap rute yang dilindungi.
- Siswa masuk ke `/beranda`. Membuka rute `/admin` ditolak dengan kode 403.
- Admin masuk ke `/admin` lewat middleware `EnsureUserIsAdmin` dan alias `admin`. Akun admin dibuat lewat seeder.

## Materi Pembelajaran

EduSafe menyediakan kurikulum terstruktur yang terdiri dari 5 modul:

1. Bab 1: Pendahuluan Malware & Anatomi Ancaman Siber
2. Bab 2: Ciri-Ciri Sistem Terinfeksi & Indikator Kompromi (IoC)
3. Bab 3: Jenis-Jenis Malware Klasik & Cara Penyebarannya
4. Bab 4: Ancaman Malware Tingkat Menengah & Lanjutan
5. Bab 5: Strategi Mitigasi, Pertahanan Berlapis & Respons Insiden

## Halaman Utama

| Halaman | Route | Fungsi |
|---------|-------|--------|
| Login | `/` | Masuk sebagai siswa atau admin |
| Register | `/register` | Pendaftaran akun siswa |
| Beranda | `/beranda` | Daftar modul materi dan akses ke kuis |
| Nilai | `/siswa/nilai` | Ringkasan nilai dan detail nilai per modul |
| Evaluasi | `/siswa/evaluasi` | Catatan evaluasi dari Admin (KF-12) |
| Rekap | `/siswa/rekap` | Rekap aktivitas dan status penyelesaian modul |
| Dashboard Admin | `/admin` | Pengelolaan materi, kuis, evaluasi, rekap, dan laporan |

## Alur Pengguna

- **Siswa:** Register, Login, Beranda, Buka materi, Kerjakan kuis, Nilai dan review, Lihat evaluasi dan rekap.
- **Admin:** Login, Dashboard admin, Kelola materi dan kuis, Evaluasi siswa, Rekap dan laporan.

## Detail Teknis

- **Autentikasi dan otorisasi.** Peran disimpan pada tabel `users`. Login mengarahkan admin ke `/admin` dan siswa ke `/beranda`. Logout mengakhiri sesi lalu kembali ke halaman login.
- **Modul admin.** `AdminController` menyajikan dashboard, data pelajar, evaluasi per siswa, rekap, laporan bulanan, dan data cetak Member Report untuk setiap siswa.
- **Modul siswa.** `SiswaController` menampilkan nilai per modul, rekap, evaluasi, dan review jawaban yang membandingkan jawaban siswa dengan kunci beserta pembahasan.
- **Pelacakan waktu aktual.** Kolom `durasi_detik` mencatat lama membaca materi dan mengerjakan kuis, sehingga waktu belajar memakai data nyata, bukan estimasi.
- **Error logging.** Service `ErrorLogger` mencatat setiap error secara global ke file teks harian, file kumulatif, dan tabel `error_logs`.
- **API.** Laravel Sanctum untuk token, rate limiting `throttle:api`, validasi lewat Form Request, dan respons berformat JSON.

## Basis Data

| Tabel | Fungsi |
|-------|--------|
| `users` | Akun dan peran |
| `materi` | Materi per bab |
| `kuis` | Paket kuis |
| `soal` | Bank soal dan kunci jawaban |
| `mengerjakan_kuis` | Riwayat kuis dan nilai |
| `progres_membaca` | Progres baca materi |
| `evaluasi_dan_rekap` | Evaluasi hasil kuis |
| `evaluasi_instruktur` | Catatan Admin untuk siswa, dibaca siswa lewat halaman Evaluasi |
| `error_logs` | Catatan error sistem |

## Instalasi

Pastikan PHP, Composer, Node.js, dan MySQL sudah terpasang, lalu jalankan:

```bash
git clone https://github.com/dindarahmawatii/EDUSAFE.git
cd EDUSAFE

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Atur koneksi database di file `.env` (misalnya `DB_DATABASE=edusafe`), kemudian:

```bash
php artisan migrate
php artisan db:seed

npm run dev
php artisan serve
```

Perintah `db:seed` membuat akun admin. Buka `http://127.0.0.1:8000` di browser.

## Dibangun Dengan

EduSafe dibangun di atas [Laravel](https://laravel.com) dengan [Vite](https://vitejs.dev) sebagai build tool dan MySQL sebagai basis data. Keamanan dijaga lewat autentikasi sesi, enkripsi password (bcrypt), proteksi CSRF, query Eloquent yang aman dari SQL injection, penutupan celah HTML injection dan DOM XSS, serta Content Security Policy (CSP) dengan nonce.

## Pengujian Keamanan

Pengujian dilakukan dengan OWASP ZAP pada 18 dan 19 November 2026 oleh dua kelompok penguji. Tidak ada temuan Critical maupun High. Laporan terlengkap memuat 14 temuan (4 Medium, 7 Low, 3 Informational), dengan temuan utama berupa mode debug aktif dan header keamanan yang belum aktif. Login sudah dibatasi rate limit, dan SQL injection maupun XSS tidak ditemukan.

Tindak lanjut sebelum deploy:

- Setel `APP_DEBUG=false` dan buat migrasi tabel `evaluasi_instruktur`.
- Daftarkan middleware `SecurityHeaders` dan aktifkan HttpOnly pada cookie.
- Sembunyikan header `X-Powered-By` dan pasang SRI pada resource luar.
- Ulangi uji ZAP sebelum deploy.

## Tim Pengembang

Kelas 2-B, Program Studi Teknologi Rekayasa Perangkat Lunak, Politeknik Negeri Madiun (2026).

| Nama | NIM |
|------|-----|
| Dinda Rahmawati | 254311038 |
| Octha Fitrian Auliya Mustain | 254311048 |
| Willman Tegar Pradana | 254311049 |

## Kontribusi

Terima kasih sudah tertarik berkontribusi pada EduSafe. Silakan fork repository ini, buat branch baru untuk perubahanmu, lalu ajukan Pull Request. Untuk saran atau laporan bug, buka tab [Issues](https://github.com/dindarahmawatii/EDUSAFE/issues) di repository ini.

## Keamanan

Jika kamu menemukan celah keamanan pada EduSafe, mohon jangan dipublikasikan di Issues. Hubungi tim pengembang secara langsung agar bisa segera ditangani.

## Lisensi

EduSafe dikembangkan untuk keperluan akademik di Politeknik Negeri Madiun. Framework [Laravel](https://laravel.com) yang menjadi dasarnya berlisensi [MIT](https://opensource.org/licenses/MIT).
