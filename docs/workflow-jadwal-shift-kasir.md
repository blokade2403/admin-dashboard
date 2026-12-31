# Rancangan workflow jadwal shift PJ Kasir

> **Status: diterapkan.** Kalender, draft dan persetujuan jadwal, konfigurasi shift, serta pengajuan izin/cuti/sakit dan pengganti sudah dibuat. Migrasi tabel fitur ini sudah dijalankan. Jam shift dapat diatur Administrator; perubahan darurat dicatat sebagai usulan sementara dan menunggu validasi atasan. Aturan operasional yang belum diketahui tetap ditandai sebagai keputusan terbuka.

## Tujuan dan cakupan

Fitur ini dipakai untuk menyusun, melihat, dan mengesahkan jadwal kerja kasir dalam kalender. PJ Kasir menyusun jadwal untuk pegawai dalam cakupan unit/organisasinya. KSP atau atasan berikutnya pada hirarki memeriksa dan memberi keputusan.

Jenis shift awal:

| Shift | Jam |
| --- | --- |
| Pagi | Ditentukan melalui pengaturan shift |
| Siang | Ditentukan melalui pengaturan shift |
| Malam | Ditentukan melalui pengaturan shift |

Nama shift tidak mengunci jam. Jam mulai dan selesai perlu dapat dikonfigurasi karena kebijakan unit dapat berbeda. Kalender menampilkan pegawai, tanggal, shift, dan status jadwal.

## Peran dan hak akses yang diusulkan

| Peran | Hak utama |
| --- | --- |
| PJ Kasir | Membuat draft jadwal untuk cakupan assignment aktifnya, menyimpan perubahan, mengajukan, dan memperbaiki jadwal yang diminta revisi. |
| KSP / atasan hirarki | Melihat antrean pengajuan dalam cakupan hirarki, memeriksa kalender, menyetujui, atau meminta revisi dengan catatan. |
| Administrator | Mengelola konfigurasi shift dan membantu operasional sesuai hak akses aplikasi. Hak mengubah jadwal yang sudah disetujui perlu ditetapkan secara eksplisit. |
| Pegawai kasir | Melihat kalender jadwal dirinya; tidak mengubah jadwal kecuali kebijakan aplikasi nanti memberi hak tersebut. |

Otorisasi sebaiknya memeriksa assignment jabatan yang aktif (status, tanggal berlaku, serta cakupan unit), bukan hanya menyembunyikan menu. Penentuan validator mengikuti relasi hirarki jabatan dan assignment aktif, sejalan dengan workflow aplikasi yang sudah ada.

## Alur utama

1. PJ Kasir membuka menu **Jadwal Shift** dan memilih bulan atau rentang tanggal serta unit dalam cakupannya.
2. PJ Kasir mengisi kalender dengan memilih pegawai, tanggal, dan shift pagi/siang/malam. Jam mengikuti konfigurasi shift.
3. Sistem memeriksa kelengkapan serta konflik sebelum pengajuan: pegawai/unit valid, tidak ada penugasan ganda pada waktu yang sama, dan aturan operasional yang sudah dikonfigurasi terpenuhi.
4. Jadwal disimpan sebagai **Draft**. PJ Kasir dapat menyimpan bertahap dan memperbaiki draft.
5. PJ Kasir mengajukan jadwal. Sistem mengunci versi yang diajukan sebagai snapshot, memberi status **Menunggu Validasi**, dan mengirimnya ke atasan sesuai hirarki.
6. KSP/atasan meninjau kalender dan ringkasan konflik/cakupan. Validator memilih:
   - **Setujui**: jadwal menjadi **Disetujui** dan terlihat sebagai jadwal resmi.
   - **Minta Revisi**: catatan wajib; jadwal kembali ke PJ Kasir sebagai **Perlu Revisi**.
   - **Tolak** (opsional): mengakhiri pengajuan dengan catatan; PJ Kasir membuat atau mengajukan kembali sesuai kebijakan.
7. PJ Kasir memperbaiki jadwal revisi, lalu mengajukan ulang. Riwayat versi dan keputusan sebelumnya tetap dapat ditelusuri.
8. Jika pegawai berhalangan karena izin, cuti, atau sakit, PJ Kasir mencatat ketidakhadiran pada tanggal/shift terkait dan mengusulkan pengganti bila tersedia. Perubahan diajukan kepada validator; kalender resmi diperbarui setelah disetujui.
9. Perubahan lain setelah disetujui juga dilakukan melalui perubahan terkontrol: buat revisi jadwal, ajukan kembali kepada validator, dan pertahankan versi resmi sampai revisi disetujui.

```mermaid
flowchart TD
    A[PJ Kasir pilih bulan dan unit] --> B[Isi kalender: pegawai, tanggal, shift]
    B --> C{Validasi jadwal}
    C -->|Ada konflik / data kurang| B
    C -->|Lolos| D[Simpan Draft]
    D --> E[PJ Kasir ajukan]
    E --> F[Snapshot versi dan Menunggu Validasi]
    F --> G[KSP / atasan hirarki memeriksa]
    G -->|Setujui| H[Disetujui dan menjadi jadwal resmi]
    G -->|Minta revisi| I[Perlu Revisi dengan catatan]
    I --> B
    G -->|Tolak, jika diaktifkan| J[Ditolak dengan catatan]
    J --> B
    H --> K[Perubahan dibuat sebagai revisi baru]
    K --> E
```

## Ketidakhadiran dan penggantian petugas

Ketidakhadiran dicatat sebagai perubahan terhadap jadwal, bukan dengan menghapus atau menimpa jadwal yang sudah disetujui. Jenis alasan pada rancangan awal adalah **izin**, **cuti**, dan **sakit**. Catatan ini untuk kebutuhan penjadwalan; pencatatan tidak otomatis berarti permohonan cuti/izin telah disetujui oleh proses kepegawaian lain.

### Alur ketidakhadiran terencana

1. PJ Kasir memilih pegawai, tanggal, dan shift yang terdampak, lalu mencatat jenis alasan dan keterangan seperlunya.
2. PJ Kasir mengusulkan pegawai pengganti, atau mengirim perubahan tanpa pengganti jika belum ada orang yang tersedia.
3. Sistem memeriksa pegawai pengganti masih aktif, berada dalam cakupan yang boleh dijadwalkan, dan tidak memiliki shift yang bentrok. Aturan jeda dan beban kerja mengikuti kebijakan yang ditetapkan.
4. Perubahan diajukan kepada KSP/atasan aktif sesuai hirarki. Pengajuan menampilkan jadwal semula dan perubahan yang diminta.
5. Jika disetujui, kalender resmi menandai pegawai asal tidak bertugas pada shift itu dan menampilkan pengganti. Jika tidak ada pengganti, kebutuhan shift terlihat sebagai belum terisi.
6. Jika diminta revisi, PJ Kasir memperbaiki pengganti atau keterangan dan mengajukan ulang. Jika ditolak, jadwal resmi sebelumnya tetap tercatat sampai ada perubahan yang disetujui.

### Kondisi mendadak

Untuk sakit atau keadaan mendadak, PJ Kasir dapat mencatat **perubahan darurat** dengan waktu kejadian, alasan, shift terdampak, dan pengganti sementara bila ada. Perubahan ditandai **Menunggu Validasi Darurat** dan masuk antrean KSP/atasan untuk pengesahan setelah kejadian.

Sampai aturan darurat disepakati, catatan darurat tidak menghapus versi resmi yang disetujui; kalender membedakan penugasan resmi dari perubahan sementara; dan atasan meninjau perubahan dalam tenggat yang ditentukan. Jika disahkan, perubahan menjadi bagian riwayat resmi. Jika tidak disahkan, riwayat tetap menyimpan kejadian dan keputusan untuk tindak lanjut unit. Aplikasi mencatat siapa yang memasukkan dan mengesahkan perubahan beserta waktunya.

Dokumen pendukung sakit/cuti/izin sebaiknya opsional kecuali kebijakan kepegawaian mensyaratkannya. Jika diwajibkan, akses file dibatasi kepada pihak berwenang karena dapat memuat informasi pribadi.

## Kalender dan tampilan

- **Tampilan bulanan**: grid tanggal dengan daftar pegawai/shift ringkas dan penanda status.
- **Tampilan mingguan/harian**: detail jam, pegawai, unit, dan catatan.
- Filter: bulan/rentang tanggal, unit yang diizinkan, pegawai, jenis shift, dan status.
- Warna shift konsisten (pagi, siang, malam); status approval memiliki penanda terpisah agar tidak membingungkan.
- Detail jadwal menampilkan pembuat, waktu pengajuan, validator aktif, catatan revisi/penolakan, serta riwayat versi.
- Cetak/unduh kalender dapat dipertimbangkan setelah format keluaran disepakati.

## Status yang diusulkan

| Status | Arti |
| --- | --- |
| `draft` | Disimpan PJ Kasir dan belum diajukan. |
| `pending` | Menunggu keputusan validator. |
| `revision` | Dikembalikan kepada PJ Kasir dengan catatan untuk diperbaiki. |
| `rejected` | Ditolak; tidak berlaku sebagai jadwal resmi. |
| `approved` | Disetujui dan berlaku sebagai jadwal resmi. |

Status berlaku pada satu paket jadwal untuk unit dan periode tertentu. Setiap pengajuan ulang membuat versi/snapshot baru agar pemeriksa dan auditor dapat mengetahui data yang diputuskan.

## Validasi yang disarankan

### Pemeriksaan dasar

- Setiap baris berisi pegawai aktif yang boleh dijadwalkan di unit cakupan PJ Kasir.
- Shift terdaftar dan jam mulai/selesai valid.
- Pegawai tidak memiliki dua shift yang waktunya bertumpang tindih.
- Baris yang sama tidak boleh terduplikasi.
- Pengajuan harus memiliki setidaknya satu jadwal.
- Validator harus merupakan atasan aktif sesuai hirarki saat pengajuan; keputusan hanya dapat dilakukan oleh validator yang ditugaskan.
- Setelah diajukan, perubahan isi tidak mengubah snapshot yang sedang diperiksa. Koreksi dilakukan lewat revisi atau pengajuan ulang.

### Aturan operasional yang perlu diputuskan

Belum ada kebijakan yang dapat disimpulkan dari kode aplikasi. Sebelum implementasi, pemilik proses perlu menentukan:

1. Jam pasti shift pagi, siang, malam, serta apakah shift dapat melewati tengah malam.
2. Apakah satu pegawai boleh mendapat lebih dari satu shift per hari dan batas minimal jeda antarshift.
3. Batas maksimum hari kerja berturut-turut/jam kerja per minggu serta pengecualian lembur.
4. Aturan akhir pekan, hari libur nasional, cuti, izin, dan pertukaran shift.
5. Apakah jadwal disusun per bulan kalender penuh, per periode lain, dan kapan tenggat pengajuan.
6. Apakah penolakan final diperlukan, atau validator hanya boleh menyetujui/minta revisi.
7. Jalur saat KSP tidak memiliki assignment aktif: naik ke atasan berikutnya otomatis, dialihkan, atau diblokir sampai data jabatan diperbaiki.
8. Siapa yang boleh membatalkan/mengubah jadwal yang telah disetujui dan apakah harus ada persetujuan ulang.
9. Apakah pegawai menerima notifikasi dan melalui kanal apa.
10. Apakah PJ Kasir mengelola satu unit atau beberapa unit menurut assignment aktif.

Tambahan keputusan terkait ketidakhadiran:

11. Apakah perubahan darurat boleh berlaku sementara sebelum disahkan, siapa yang boleh mencatatnya, dan tenggat pengesahan atasan.
12. Apakah alasan sakit/cuti/izin memerlukan lampiran dan siapa yang boleh melihatnya.
13. Apakah perubahan tanpa pengganti boleh disetujui sebagai shift belum terisi atau harus menunggu pengganti.

## Data konseptual untuk implementasi

Skema akhir perlu mengikuti pola dan penamaan proyek. Secara konseptual dibutuhkan:

- **Paket jadwal**: periode, unit/cakupan, pembuat, status aktif, versi, waktu pengajuan/keputusan.
- **Baris shift**: paket, pegawai, tanggal, konfigurasi shift, waktu aktual bila ada kebutuhan khusus, catatan.
- **Konfigurasi shift**: nama, jam mulai/selesai, status aktif, aturan melewati tengah malam.
- **Riwayat approval**: validator/assignment, keputusan, catatan, waktu, dan versi jadwal yang dinilai.

Simpan jejak keputusan dan snapshot data yang diajukan. Pemeriksaan benturan harus dilakukan ulang di server saat menyimpan dan mengajukan, bukan hanya melalui validasi kalender pada browser. Pengajuan/keputusan perlu disimpan atomik agar status jadwal tidak terpisah dari riwayat approval.

## Rencana layar

1. **Kalender jadwal**: navigasi bulan, filter unit/status, kalender, dan tombol buat jadwal sesuai hak akses.
2. **Editor jadwal**: tambah/edit baris, pilih pegawai dan shift, duplikasi pola bila diperlukan, serta ringkasan konflik.
3. **Detail pengajuan**: kalender snapshot, ringkasan periode/unit, status, riwayat, dan catatan.
4. **Antrean validator**: daftar pengajuan menunggu validasi dengan filter unit/periode.
5. **Perubahan/ketidakhadiran**: daftar alasan, shift terdampak, pengganti, status validasi, dan riwayat keputusan.
6. **Pengaturan shift**: nama dan jam shift; akses Administrator sesuai kebijakan.

## Kriteria penerimaan rancangan

- PJ Kasir hanya dapat menyusun jadwal pada cakupan assignment aktif yang diizinkan.
- Kalender memperlihatkan shift dan status pengesahan untuk periode yang dipilih.
- Pengajuan dialihkan kepada validator yang benar berdasarkan struktur hirarki dan assignment aktif.
- Validator melihat snapshot yang diajukan serta dapat menyetujui atau meminta revisi dengan catatan.
- Jadwal revisi dapat diperbaiki dan diajukan lagi tanpa menghapus riwayat.
- Ketidakhadiran dan usulan pengganti ditautkan ke shift terdampak; kalender resmi berubah setelah perubahan disetujui.
- Perubahan darurat, jika kebijakan mengaktifkannya, terlihat terpisah dari jadwal yang disahkan dan memiliki jejak pencatatan serta validasi.
- Konflik jadwal dan akses tidak sah ditolak oleh server.
- Perubahan pada jadwal resmi memiliki jejak versi dan tidak diam-diam mengubah data yang telah disetujui.

## Kaitan dengan struktur aplikasi saat ini

Aplikasi memakai assignment posisi aktif yang nama jabatannya tepat **PJ Kasir** untuk mengenali pengelola jadwal, lalu mencari atasan aktif melalui relasi parent posisi. `level_jabatan` tidak dipakai untuk menentukan hak PJ Kasir. Tabel shift menyimpan paket per unit/bulan, baris penugasan, snapshot jam saat disusun, keputusan jadwal, dan pengajuan perubahan ketidakhadiran. Snapshot jam menjaga kalender historis tetap sama walaupun konfigurasi shift diubah kemudian.

Route fitur memakai prefix `/jadwal-shift`. PJ Kasir membuat draft dan mengajukan jadwal; atasan aktif pada hirarki menyetujui, meminta revisi, atau menolak dengan catatan. Pengajuan ketidakhadiran juga menunggu keputusan atasan. Untuk perubahan darurat, sistem menandai permintaan terpisah pada kalender tetapi tidak mengganti penugasan resmi sampai disetujui.

Administrator perlu mengatur nama serta jam shift sebelum jadwal dapat dibuat. Pengaturan shift awal tidak diisi otomatis karena jam resmi belum ditentukan. Perubahan aturan jam kerja, batas jeda antarshift, kebijakan lampiran alasan, dan tenggat validasi darurat masih mengikuti keputusan pemilik proses.

### Cara menyiapkan dan memakai fitur

1. Administrator memastikan setiap pegawai kasir sudah terdaftar sebagai pengguna aktif pada unit yang benar dan memiliki role aplikasi **Pegawai**. Daftar pilihan pegawai/pengganti di editor jadwal hanya mengambil pengguna aktif dengan role `Pegawai` pada unit tersebut; nama pegawai tidak ditambahkan dari kalender.
2. Administrator membuat atau memilih data jabatan dengan **Nama Jabatan = PJ Kasir**, menghubungkannya ke unit, lalu memberi pengguna assignment aktif pada jabatan tersebut dengan tanggal berlaku yang mencakup hari ini. Isi `level_jabatan` tidak menentukan hak akses fitur ini.
3. Administrator membuka **Jadwal Shift → Atur jam shift**, lalu menambahkan/menamai shift pagi, siang, dan malam serta mengisi jam mulai dan selesai.
4. PJ Kasir membuka kalender. Setelah assignment dan konfigurasi siap, tombol **Susun jadwal** tersedia. PJ memilih pegawai, tanggal, dan shift pada setiap baris, menyimpan draft, lalu mengajukan jadwal.
5. KSP/atasan aktif terdekat pada hirarki membuka **Jadwal Shift** untuk menyetujui atau meminta revisi. Pegawai melihat jadwal pribadinya yang sudah disetujui.

Jika tombol **Susun jadwal** tidak tampil, halaman memberi petunjuk bahwa assignment PJ Kasir belum dikenali atau unit pada jabatan belum tersedia. Jika shift belum diatur, Administrator akan melihat tautan ke formulir konfigurasi shift.


