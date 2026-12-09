<p align="center"><a href="https://github.com/dindarahmawatii/EDUSAFE" target="_blank"><img src="docs/logo.svg" width="400" alt="EduSafe Logo"></a></p>

<p align="center">
<img src="https://img.shields.io/badge/Laravel-0B2E91?style=flat&logo=laravel&logoColor=white" alt="Laravel">
<img src="https://img.shields.io/badge/Vite-0B2E91?style=flat&logo=vite&logoColor=white" alt="Vite">
<img src="https://img.shields.io/badge/MySQL-0B2E91?style=flat&logo=mysql&logoColor=white" alt="MySQL">
<img src="https://img.shields.io/badge/Status-Dalam%20Pengembangan-0B2E91?style=flat" alt="Status">
</p>

## Tentang EduSafe

EduSafe adalah platform pembelajaran online berbasis web yang dirancang untuk memberikan edukasi mengenai bahaya malware di dunia digital. Pengguna dapat mempelajari materi tentang jenis-jenis malware, cara penyebaran, dan pencegahannya, lalu mengukur pemahaman melalui kuis interaktif. Seluruh konten dikelola oleh Admin, sementara User fokus belajar dan memantau hasilnya. Fitur EduSafe mengacu pada Kebutuhan Fungsional (KF) dalam dokumen SKPL:

- **Login** User dan Admin dengan validasi data dan autentikasi sesi (KF-01).
- **Tampilkan Materi** edukasi bahaya malware yang tersusun per bab (KF-02).
- **Kerjakan Kuis** dan jawaban diproses oleh sistem (KF-03).
- **Hitung Nilai** otomatis berdasarkan jawaban dan tersimpan di sistem (KF-04).
- **Tampilkan Nilai** hasil kuis beserta pembahasan (KF-05).
- **Kelola Materi** oleh Admin: tambah, ubah, dan hapus materi (KF-06).
- **Kelola Kuis** oleh Admin: buat, edit, dan hapus soal beserta kunci jawaban (KF-07).
- **Kelola Evaluasi** oleh Admin: beri evaluasi atau saran berdasarkan nilai User (KF-08).
- **Cetak Rekap** hasil pengerjaan kuis dalam bentuk laporan PDF (KF-09).

EduSafe dapat diakses melalui browser modern tanpa instalasi tambahan, dengan seluruh antarmuka dalam Bahasa Indonesia.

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
| Beranda | `/beranda` | Daftar modul materi dan akses ke kuis |
| Nilai | `/siswa/nilai` | Ringkasan nilai dan detail nilai per modul |
| Evaluasi | `/siswa/evaluasi` | Catatan evaluasi dari Admin |
| Rekap | `/siswa/rekap` | Rekap aktivitas dan status penyelesaian modul |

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

npm run dev
php artisan serve
```

Buka `http://127.0.0.1:8000` di browser.

## Dibangun Dengan

EduSafe dibangun di atas [Laravel](https://laravel.com) dengan [Vite](https://vitejs.dev) sebagai build tool dan MySQL sebagai basis data. Keamanan dijaga lewat autentikasi sesi, enkripsi password (bcrypt), dan proteksi CSRF.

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