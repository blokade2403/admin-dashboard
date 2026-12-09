# Implementasi UI Si Penguin

## Struktur komponen

- `resources/views/login/index.blade.php` mengikuti referensi `halaman_login_modern_si_penguin.html`: panel split navy/royal, aksen geometris, alur kerja bergambar, emblem penguin, ikon field, dropdown tahun anggaran, toggle password, banner error, dan footer. Form memakai POST, token `@csrf`, serta data tahun dan validasi dari database.
- `resources/views/dashboard/dashboard_index.blade.php` adalah ringkasan sesudah login: navigasi kiri, pemilih tahun, kartu pagu/RKBU/usulan/realisasi, perbandingan anggaran, ringkasan per unit, dan alur proses. Blade mencetak teks dengan `{{ }}` sehingga nilai dinamis di-escape HTML.
- `public/css/admin-dashboard.css` memuat sistem warna, komponen dashboard, gaya login, serta breakpoint desktop, tablet, dan ponsel. `public/js/admin-dashboard.js` mengatur navigasi ponsel. `public/js/login.js` mengatur toggle password dan status loading saat form dikirim ke server; tidak ada simulasi login sukses dan tidak memakai `innerHTML`.
- `app/Http/Controllers/Dashboard/DashboardController.php` tetap menjadi sumber agregat. Tahun anggaran berasal dari `tahun_anggarans`; pagu dari `pagu_anggarans`; RKBU dari `rkbus` dan tabel detail kategori; usulan dari `usulan_belanjas`/`usulan_belanja_items`; realisasi dari SPJ dan transaksi pembayaran jika tabel transaksi tersedia.

## Integrasi data dan alur kerja

Dashboard membaca status yang sudah digunakan aplikasi (`draft`, `proses`, `revision`, `approved`, `rejected`) dan status usulan yang sudah ada. Ia tidak menulis status dan tidak membuat tabel/migrasi baru. Pemilih tahun meneruskan `tahun_anggaran_id` ke controller yang sama; controller juga memperbarui konteks tahun di sesi sebagaimana sebelumnya.

Navigasi mengarah ke route modul yang sudah tersedia: RKBU barang/jasa, approval workflow, usulan belanja, pengadaan, SPJ, dan profil. Item menu disaring memakai peran/relasi validator pengguna. Otorisasi backend tetap dijalankan oleh middleware/controller/service modul; menyembunyikan menu bukan pengganti pemeriksaan backend. Tahapan persetujuan dan transisi status tetap ditentukan service workflow aplikasi.

## Catatan keamanan

- **XSS:** gunakan interpolasi Blade `{{ }}` untuk semua nilai database/pengguna. Hindari `{!! !!}` untuk nilai dinamis. JavaScript UI hanya mengubah class dan atribut aksesibilitas.
- **CSRF:** grup route web memakai `VerifyCsrfToken` dan pengecualiannya kosong. Semua form POST baru menyertakan `@csrf`; logout menggunakan POST.
- **Validasi:** login memvalidasi kredensial dan tahun anggaran di controller. Modul RKBU, usulan, pengadaan, dan dokumen punya validasi server yang sudah ada (misalnya nominal, persentase pajak, ukuran, dan tipe lampiran). Validasi HTML di browser hanya membantu pengguna, bukan kontrol keamanan.
- **RBAC:** tautan disembunyikan berdasarkan peran/assignment validator. Route yang ada tetap menjadi otoritas. Setiap endpoint mutasi wajib mempertahankan policy/middleware/cek kepemilikan yang ada.
- **Sesi:** autentikasi Laravel meregenerasi ID sesi sesudah login; logout menghapus sesi. Gunakan cookie `Secure`, `HttpOnly`, `SameSite` yang sesuai dan HTTPS pada deployment.
- **Lampiran dan pesan error:** gunakan validasi tipe serta batas ukuran yang sudah ada pada controller terkait, simpan file melalui storage privat bila dokumen tidak untuk umum, dan sajikan lewat endpoint yang mengotorisasi pemohon. Pastikan `APP_DEBUG=false` di production; handler Laravel tidak boleh menampilkan stack trace ke pengguna.

## Batas cakupan layar

Perubahan ini menyiapkan shell dashboard dan navigasi ke route modul yang sudah tersedia. Saat pemeriksaan, view Blade untuk halaman RKBU, approval, pengadaan, dan SPJ belum ada di `resources/views`, walaupun route dan controller-nya terdaftar. Karena itu layar-layar modul tersebut belum dapat dianggap selesai atau siap dipakai sampai view-nya dibuat dan diperiksa bersama kontrak data controller terkait. Referensi HTML login telah dibaca dan diterapkan; file acuan modul lain belum dapat dibaca pada sesi ini. Tidak ada skema atau alur workflow yang diubah.
