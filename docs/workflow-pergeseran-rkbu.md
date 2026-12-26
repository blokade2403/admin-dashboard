# Rancangan workflow pergeseran RKBU

> **Status: diterapkan.** Antrean paket terpisah tersedia di `/workflow/transfer-approval`. Workflow pergeseran membaca konfigurasi validator dari `workflow_steps`; step Perencana menjadi gerbang konfirmasi request dan step Kabag/Kabid serta Direktur dicatat sebagai approval workflow.

## Tujuan

Pergeseran anggaran adalah keputusan atas satu paket sumber dan tujuan. Paket perlu diproses utuh, tetapi persetujuan dampaknya harus melibatkan semua Kabag/Kabid yang unitnya terdampak. Sesudah disetujui, nilai detail RKBU diperbarui pada record yang sama agar halaman approval RKBU menampilkan nilai terbaru tanpa membuat item ganda.

Prinsip yang dituju:

- . Usulan dan approval paket pergeseran tidak menjadi baris atau tab di halaman tersebut.
- Paket memiliki halaman antrean dan riwayat sendiri di `/workflow/transfer-approval` dan `/workflow/transfer-approval/history`.
- Pengaju paket adalah KSP/Ka.Ins dengan assignment aktif. Perencana mengonfirmasi kelengkapan sebelum paket masuk workflow pejabat.
- Paket satu Kabag/Kabid meminta satu validasi dari Kabag/Kabid itu. Paket lintas Kabag/Kabid meminta validasi dari masing-masing Kabag/Kabid terdampak secara paralel.
- Direktur memberi persetujuan final setelah semua Kabag/Kabid yang diminta menyetujui.
- Persetujuan atau penolakan berlaku untuk keseluruhan paket. Tidak ada penerapan parsial.

## Entitas dan tampilan antrean

Pergeseran ditampilkan sebagai **paket**, bukan sebagai approval RKBU individual. Satu paket menyimpan identitas pengaju, unit terdampak, seluruh detail sumber dan tujuan, alasan, lampiran, snapshot nilai, keputusan Perencana, keputusan tiap pejabat, dan status penerapan.

Halaman khusus pergeseran setidaknya menyediakan antrean aktif dan riwayat. Kartu/baris paket menampilkan nomor paket, pengaju, tanggal, jumlah unit/Kabag terdampak, total kurang/tambah, status, dan tahap yang sedang menunggu. Halaman detail menampilkan seluruh baris dan laporan yang sama bagi Perencana, tiap Kabag/Kabid, Direktur, dan pengaju, dengan akses keputusan sesuai peran.

### Pemisahan dari halaman Approval RKBU

`/workflow/approval` mempertahankan daftar RKBU berdasarkan workflow reguler. Paket pergeseran tidak boleh muncul sebagai approval atau menggandakan nama barang di daftar itu.

Setelah paket final disetujui, sistem memperbarui detail RKBU existing yang dipilih. Jika Item A bertambah 10, halaman RKBU biasa membaca kuantitas dan total terbaru pada Item A yang sama; jika Item B berkurang 10, halaman itu membaca nilai terbaru pada Item B yang sama. Tampilan sebelum/sesudah paket dan jejak persetujuannya tersedia di halaman riwayat paket pergeseran, bukan sebagai approval RKBU baru.

## Aktor dan tahapan

| Tahap             | Aktor                      | Tindakan dan hasil                                                                                                                                                  |
| ----------------- | -------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Pengajuan         | KSP/Ka.Ins                 | Menyusun paket sumber-kurang dan tujuan-tambah, memilih alasan, dan mengirim lampiran. Sistem menyimpan snapshot serta validasi awal.                               |
| Konfirmasi        | Perencana                  | Memeriksa kelengkapan, rekening/sumber dana, saldo, dan laporan. Konfirmasi meneruskan paket ke workflow pejabat; penolakan menghentikan paket tanpa mengubah RKBU. |
| Validasi dampak   | Kabag/Kabid unit terdampak | Setiap pejabat memeriksa dampak paket pada unit tanggung jawabnya. Untuk beberapa Kabag/Kabid, tahap ini berjalan paralel dan menunggu semuanya.                    |
| Persetujuan final | Direktur                   | Memeriksa paket utuh setelah semua Kabag/Kabid menyetujui. Persetujuan memicu validasi final dan penerapan atomik.                                                  |

Penolakan atau permintaan revisi di tahap mana pun menghentikan seluruh paket, menutup approval paralel lain yang masih menunggu, dan tidak mengubah RKBU. Paket yang dihentikan tidak dibuka kembali; pengaju mengirim paket baru setelah memperbaiki usulan.

## Cakupan RKBU sumber dan pembatasan kepemilikan

> **Status: diterapkan.** Daftar detail sumber dan validasi saat pengiriman membatasi RKBU sumber ke cakupan organisasi pada assignment KSP/Ka.Ins aktif pengaju. Cakupan meliputi unit pada posisi assignment dan unit yang terhubung ke posisi turunannya. Urutan approval paket tidak berubah.

- Daftar RKBU sumber hanya menampilkan detail berstatus approved yang `unit_id` RKBU-nya termasuk dalam unit pada posisi assignment KSP/Ka.Ins aktif atau unit yang terhubung ke posisi turunannya.
- Server memeriksa ulang kepemilikan unit saat paket dikirim. Penyaringan dropdown saja tidak cukup karena nilai form dapat diubah sebelum dikirim.
- Mode **Ajukan Paket Pergeseran** membatasi pilihan sumber dan tujuan existing ke unit-unit dalam cakupan KSP/Ka.Ins aktif pengaju. Mode **Ajukan Paket Lintas Unit** tetap membatasi sumber ke cakupan itu, tetapi membuka pilihan tujuan existing dari unit lain dan menampilkan unit pemiliknya. Kabag/Kabid semua unit terdampak menyetujui secara paralel, lalu Direktur memberi persetujuan final seperti alur yang sudah ada.
- Jika sumber berada di luar cakupan assignment aktif, paket harus diajukan oleh KSP/Ka.Ins yang menaungi unit sumber. Assignment aktif pada satu unit tidak otomatis memberi hak mengambil sumber dari cakupan KSP/Ka.Ins lain.
- Label sumber menampilkan nama unit pemilik bersama nomor RKBU, subkategori, dan nama detail agar pemohon serta reviewer mudah memastikan dampaknya.

Perubahan membatasi kepemilikan pada sisi sumber dan memvalidasinya di server. Step Perencana, approval paralel Kabag/Kabid unit terdampak, serta approval akhir Direktur tetap mengikuti konfigurasi workflow yang sama.

## Tiga skenario unit dan alur persetujuan

Semua skenario mengikuti syarat paket yang sama: sumber berasal dari unit dalam cakupan assignment aktif KSP/Ka.Ins pengaju; tahun, modul, rekening belanja, dan sumber dana konsisten; dan setiap sumber/tujuan existing berstatus approved. Jika sumber di luar cakupan, KSP/Ka.Ins yang menaungi unit sumber yang mengajukan. Tujuan existing boleh berada di unit lain. Tujuan berupa draft baru dibuat pada unit pengaju, sehingga tujuan baru tidak digunakan untuk mengirim alokasi ke unit lain.

| Skenario | Pemohon dan baris paket | Validasi Kabag/Kabid | Tahap akhir |
| --- | --- | --- | --- |
| Unit sama | KSP/Ka.Ins unit A memilih sumber dan tujuan existing dari unit A. | Kabag/Kabid unit A menerima satu approval yang mencakup sisi kurang dan tambah. | Direktur menyetujui paket utuh. |
| Unit berbeda, Kabag/Kabid sama | KSP/Ka.Ins unit A memilih sumber unit A dan tujuan existing unit B yang berada di bawah Kabag/Kabid yang sama. | Kabag/Kabid tersebut menerima satu approval dengan dampak kedua unit. | Direktur menyetujui paket utuh. |
| Unit berbeda, Kabag/Kabid berbeda | KSP/Ka.Ins unit A memilih sumber unit A dan tujuan existing unit B di bawah Kabag/Kabid lain. | Kabag/Kabid unit A dan B menerima approval paralel; keduanya harus menyetujui. | Setelah semua setuju, Direktur menyetujui paket utuh. |

Untuk ketiga skenario, **Perencana lebih dulu mengonfirmasi kelengkapan paket**. Setelah persetujuan Direktur, sistem memvalidasi ulang saldo dan pagu lalu menerapkan semua perubahan dalam satu transaksi. Jika satu approver menolak, tidak ada baris paket yang diterapkan.

### Skenario 1: pergeseran dalam unit yang sama

Contoh: Unit A mengurangi Item B sebesar 10 dan menambah 10 ke Item A existing pada unit yang sama. Pengaju adalah KSP/Ka.Ins unit A. Kabag/Kabid yang menaungi unit A menyetujui dampak kurang dan tambah satu kali, kemudian Direktur memberi persetujuan final.

```mermaid
flowchart LR
    A[KSP/Ka.Ins Unit A mengajukan] --> B[Perencana konfirmasi]
    B --> C[Kabag/Kabid Unit A menyetujui]
    C --> D[Direktur menyetujui]
    D --> E[Validasi ulang dan terapkan paket]
```

Jika daftar sumber kosong untuk kasus ini, periksa tahun anggaran aktif, assignment KSP/Ka.Ins pengaju, unit pada RKBU, dan status approved. `unit_id` RKBU harus termasuk cakupan organisasi assignment tersebut; nilainya tidak harus sama dengan `unit_id` pada posisi KSP/Ka.Ins.

### Skenario 2: unit berbeda di bawah Kabag/Kabid yang sama

Contoh: Unit A dan Unit B berada di bawah Kabag 1. KSP/Ka.Ins Unit A mengajukan pengurangan dari sumber Unit A dan penambahan ke RKBU existing Unit B. Kabag 1 menerima satu approval yang memperlihatkan dampak kedua unit, lalu Direktur menyetujui paket.

```mermaid
flowchart LR
    A[KSP/Ka.Ins Unit A mengajukan] --> B[Perencana konfirmasi]
    B --> C[Kabag/Kabid 1 menyetujui dampak Unit A dan B]
    C --> D[Direktur menyetujui]
    D --> E[Validasi ulang dan terapkan paket]
```

KSP/Ka.Ins yang menaungi Unit A dapat memilih sumber dari unit-unit dalam cakupannya. Jika sumber Unit B berada dalam cakupan yang sama, pengaju yang sama dapat memilihnya. Jika Unit B berada di luar cakupan, paket harus diajukan oleh KSP/Ka.Ins yang menaungi Unit B.

### Skenario 3: unit berada di bawah Kabag/Kabid yang berbeda

Contoh: Unit A berada di bawah Kabag 1 dan Unit B di bawah Kabag 2. KSP/Ka.Ins Unit A mengajukan pengurangan dari RKBU Unit A dan penambahan ke RKBU existing Unit B. Perencana mengonfirmasi kelengkapan; Kabag 1 dan Kabag 2 memeriksa dampak pada unit masing-masing secara paralel. Direktur menyetujui setelah keduanya setuju.

```mermaid
flowchart TD
    A[KSP/Ka.Ins Unit A mengajukan] --> B[Perencana konfirmasi]
    B --> C1[Kabag/Kabid 1 memeriksa pengurangan Unit A]
    B --> C2[Kabag/Kabid 2 memeriksa penambahan Unit B]
    C1 --> D{Semua Kabag/Kabid setuju?}
    C2 --> D
    D -->|Ya| E[Direktur menyetujui paket]
    E --> F[Validasi ulang dan terapkan paket]
    D -->|Tidak| G[Paket berhenti tanpa perubahan]
```

Jika paket melibatkan lebih banyak unit, sistem meminta persetujuan satu kali dari setiap Kabag/Kabid unik yang terdampak. Setelah seluruh Kabag/Kabid setuju, Direktur yang sama-sama menaungi mereka memberi persetujuan final.

## Konfigurasi workflow step melalui database

Workflow paket membaca konfigurasi dari record `workflows` dan `workflow_steps` untuk modul `PERGESERAN RKBU`. Tipe validator, jabatan/role/level hierarki, dan mode approval dibaca dari baris step aktif. Admin dapat mengganti validator dari halaman **Workflow Step**; paket baru mengikuti konfigurasi terbaru. Urutan bisnis dan mode parallel untuk tahap terdampak serta sequential untuk tahap Direktur tetap divalidasi agar paket tidak dapat melewati persetujuan wajib.

Pengajuan KSP/Ka.Ins adalah pemicu workflow, bukan approval. Paket kemudian mengikuti step yang dikonfigurasi. Rekomendasi konfigurasi awal:

| `step_order` | Nama bisnis                    | Konfigurasi pada `workflow_steps`                                                                                                                     | Mode       | Kondisi selesai                                                                                                                 |
| -----------: | ------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------- | ---------- | ------------------------------------------------------------------------------------------------------------------------------- |
|            1 | Konfirmasi Perencanaan         | Validator Perencana yang dipilih pada step: posisi atau role sesuai data workflow yang berlaku                                                        | Sequential | Perencana mengonfirmasi. Penolakan/revisi menghentikan paket; tidak ada perubahan RKBU.                                         |
|            2 | Validasi Kabag/Kabid terdampak | Validator kontekstual `affected_unit_head`: sistem membentuk approver dari unit sumber dan tujuan paket, lalu mengambil Kabag/Kabid aktif setiap unit | Parallel   | Semua Kabag/Kabid unik menyetujui. Satu penolakan/revisi menghentikan paket dan menutup approval pending lainnya pada step ini. |
|            3 | Persetujuan Direktur           | Posisi Direktur yang dipilih pada step atau validator kontekstual atasan bersama dari Kabag/Kabid terdampak                                           | Sequential | Semua approver step 2 selesai dan Direktur menyetujui; sistem memvalidasi ulang lalu menerapkan paket secara atomik.            |

Konfirmasi Perencana berjalan pada layar permintaan sebelum workflow instance approval pejabat dibuat. Hak konfirmasi ditentukan oleh validator step 1 `workflow_steps`; identitas, waktu, keputusan, dan catatan tersimpan pada request. Step 2 dan 3 menjadi approval pada workflow instance.

### Batas konfigurasi dan dukungan sistem

Kolom workflow step menyimpan `step_order`, `validator_type`, `position_id`, `role_id`/`validator_role_id`, `hierarchy_level`, dan `approval_type`. Untuk step hierarchy Kabag/Kabid, sistem menerapkan level hierarki yang dikonfigurasi kepada assignment unit pada setiap RKBU terdampak lalu menggabungkan assignment unik. Untuk step Direktur, level hierarki diterapkan kepada semua pejabat step sebelumnya dan hasilnya harus satu assignment bersama.

Untuk tipe validator yang telah didukung (`hierarchy`, `position`, `role`, dan `user`), admin dapat mengganti konfigurasi validator melalui Workflow Step tanpa perubahan kode. Perubahan jenis aturan resolver baru tetap memerlukan perubahan sistem.

Contoh arti konfigurasi setelah resolver kontekstual tersedia:

| Perubahan admin di Workflow Step                                                       | Hasil untuk paket baru                                                                            |
| -------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------- |
| Mengganti step 1 dari satu posisi Perencana ke role Perencana lain yang sudah tersedia | Konfirmasi dialihkan ke assignment aktif role yang dipilih.                                       |
| Mengubah validator step 2 ke tipe/posisi lain yang sudah didukung                      | Sistem meminta persetujuan dari approver hasil resolver baru.                                     |
| Mengubah `approval_type` step 2 menjadi parallel                                       | Semua approver terdampak menerima tugas bersamaan dan step menunggu semuanya.                     |
| Mengganti posisi Direktur pada step 3 ke posisi Direktur lain                          | Paket baru memakai assignment aktif posisi tersebut.                                              |
| Mengubah `step_order`                                                                  | Urutan tahap paket baru berubah mengikuti konfigurasi, setelah lolos validasi aturan wajib paket. |

### Penentuan assignment untuk step Kabag/Kabid

Untuk setiap baris sumber, ambil unit pemilik RKBU sumber. Untuk setiap tujuan existing, ambil unit pemilik RKBU tujuan. Untuk tujuan baru, gunakan unit pengaju/pemilik paket sesuai kebijakan. Dari himpunan unit tersebut, cari assignment aktif Kabag/Kabid yang menaungi masing-masing unit.

- Jika sumber dan tujuan berada di bawah Kabag/Kabid yang sama, buat **satu approval** Kabag/Kabid. Tampilkan dampak sumber dan tujuan bersama di satu pekerjaan.
- Jika sumber dan tujuan berada di bawah Kabag/Kabid berbeda, buat **satu approval per Kabag/Kabid** dan kirim bersamaan. Step hanya selesai setelah keduanya menyetujui.
- Jika paket menyentuh lebih dari dua Kabag/Kabid, buat satu approval untuk setiap Kabag/Kabid unik. Satu pejabat yang menaungi beberapa unit cukup menyetujui sekali; detail pekerjaan mencantumkan semua unitnya.
- Jangan membuat approval berdasarkan jumlah baris. Kunci deduplikasi adalah assignment/posisi pejabat dan unit yang diwakilinya, bukan nama barang.

Contoh konfigurasi runtime:

| Paket                                                                           | Approver step 2              | Jumlah approval | Step 3                                    |
| ------------------------------------------------------------------------------- | ---------------------------- | --------------: | ----------------------------------------- |
| Item B kurang pada Unit 1, Item A tambah pada Unit 2; keduanya di bawah Kabag 1 | Kabag 1                      |               1 | Direktur bersama                          |
| Item B kurang pada Unit/Kabag 2, Item A tambah pada Unit/Kabag 1                | Kabag 1 dan Kabag 2, paralel |               2 | Direktur bersama setelah keduanya setuju  |
| Banyak baris sumber/tujuan pada tiga Kabag berbeda                              | Tiga Kabag unik, paralel     |               3 | Direktur bersama setelah ketiganya setuju |

Jika unit terdampak tidak memiliki Kabag/Kabid aktif, atau para Kabag/Kabid tidak berada di bawah satu Direktur bersama, Perencana tidak dapat meneruskan paket. Sistem harus menandai assignment/struktur yang belum lengkap agar diperbaiki; sistem tidak boleh melewati pejabat yang hilang atau memilih Direktur secara tebakan.

### Aturan hasil keputusan

- **Approve pada step 1:** teruskan ke step 2.
- **Approve pada step 2:** simpan keputusan tiap Kabag/Kabid; teruskan ke step 3 hanya setelah semua approver unik menyetujui.
- **Approve pada step 3:** validasi ulang snapshot, saldo, formula, dan pagu; jika valid, terapkan paket dalam satu transaksi.
- **Reject atau revision pada step mana pun:** hentikan paket penuh, tutup semua approval paralel yang masih pending, simpan catatan keputusan, dan jangan mengubah record RKBU atau pagu.
- Jika validasi final gagal setelah Direktur menyetujui, paket berstatus gagal validasi/ditolak untuk diproses ulang sebagai paket baru; tidak ada perubahan sebagian.

Jika produk workflow hanya mendukung step statis, definisikan satu step kontekstual **Validasi Kabag/Kabid terdampak** dengan mode paralel dan resolver approver dari daftar unit paket. Jangan membuat dua step Kabag/Kabid tetap: paket satu Kabag/Kabid akan meminta approval ganda, sedangkan paket lintas dapat melibatkan jumlah pejabat yang berubah-ubah.

Konfigurasi workflow menentukan jenis step dan aturan penyelesaiannya; runtime paket menentukan assignment aktual berdasarkan unit sumber dan tujuan. Saat paket dimulai, simpan snapshot approver, assignment, posisi, dan unit yang diwakili. Perubahan struktur assignment berikutnya tidak boleh mengganti approver pada paket yang sedang berjalan.

Sebelum workflow dimulai, validasi bahwa setiap unit memiliki Kabag/Kabid aktif dan semua Kabag/Kabid tersebut berada di bawah satu Direktur bersama. Jika tidak, tahan paket dan tampilkan alasan yang dapat ditindaklanjuti kepada Perencana; jangan memilih Direktur secara ambigu atau menerapkan paket sebagian.

## Tabel laporan paket

Laporan memperlihatkan satu baris per detail RKBU unik yang berubah. Identifikasi memakai ID detail RKBU, bukan nama barang saja. Jika satu detail terkena beberapa baris transaksi, jumlahkan tambah/kurang pada satu baris laporan dan hitung baseline hanya satu kali.

| Nama Barang     | Unit / Kabag-Kabid | Sebelum | Tambah | Kurang | Menjadi |
| --------------- | ------------------ | ------: | -----: | -----: | ------: |
| Item A          | Unit 1 / Kabag 1   |     100 |     10 |      — |     110 |
| Item B          | Unit 2 / Kabag 2   |     100 |      — |     10 |      90 |
| **Total paket** |                    | **200** | **10** | **10** | **200** |

`Menjadi per detail = Sebelum + Tambah - Kurang`. Total paket dihitung dari detail terdampak unik. Laporan juga mencantumkan nomor RKBU, subkategori, spesifikasi/detail, unit pemilik, nilai dan volume yang berubah, alasan, status validasi, serta identitas dan waktu setiap keputusan.

Jika total kurang lebih besar daripada total tambah, tampilkan selisih secara eksplisit sebagai pengurangan bersih sesuai kebijakan pagu. Jika total tambah lebih besar daripada total kurang, paket harus memiliki sumber dana tambahan yang disetujui; jangan menyamarkannya sebagai pergeseran netral. Kebijakan ini harus konsisten dengan validasi pagu yang ditetapkan sebelum implementasi.

Laporan yang sudah menjadi dasar keputusan disimpan sebagai snapshot dan tidak berubah ketika RKBU mengalami perubahan berikutnya. Perubahan baru tercatat pada snapshot paket atau transaksi berikutnya.

## Validasi sebelum penerapan

Sebelum Direktur menyelesaikan paket, sistem mengunci dan memeriksa ulang seluruh record yang dirujuk:

- Semua sumber masih berada pada unit dan detail yang disetujui, saldo tersedia cukup, dan formula belum berubah dari snapshot.
- Tujuan existing masih menunjuk detail yang sama, pada unit yang sama, dan formula/nilai dasarnya belum berubah.
- Semua baris memenuhi tahun anggaran, modul, rekening belanja, dan sumber dana yang diperbolehkan.
- Jumlah penambahan/pengurangan memenuhi aturan pagu dan tidak menghasilkan nilai negatif.
- Konfirmasi Perencana dan semua persetujuan Kabag/Kabid serta Direktur telah lengkap.
- Tidak ada permintaan aktif lain yang membuat sumber/tujuan berubah atau dipesan ganda.

Jika seluruh pemeriksaan lolos, update detail RKBU existing, status paket, penyesuaian pagu yang diwajibkan, dan audit dilakukan dalam satu transaksi. Jika satu operasi gagal, transaksi dibatalkan seluruhnya.

## Pembaruan RKBU tanpa duplikasi

- Baris sumber mengurangi kuantitas atau nilai pada detail RKBU sumber yang dipilih.
- Baris tujuan existing menambah kuantitas atau nilai pada detail existing yang dipilih, termasuk tujuan lintas Kabag/Kabid. Sistem tidak membuat record detail baru untuk item yang sama.
- Tujuan berupa kebutuhan baru membuat RKBU/detail baru pada unit pemilik pengajuan hanya jika kebijakan mengizinkan; record baru dibuat setelah persetujuan final dan tidak masuk kembali ke approval RKBU reguler.
- Halaman RKBU dan tampilan data terkini membaca nilai record setelah pergeseran. Antrean `/workflow/approval` tidak menerima baris approval paket.
- Riwayat paket menjadi sumber audit untuk nilai sebelum/sesudah dan seluruh keputusan.

## Catatan batas implementasi

Konfirmasi Perencana tetap berada pada layar permintaan, tetapi validatornya dibaca dari step 1 `workflow_steps`. Step Kabag/Kabid dan Direktur berasal dari step 2 dan 3. Tujuan lintas unit dapat diproses selama assignment Kabag/Kabid dan Direktur memenuhi validasi struktur workflow. Laporan PDF memakai snapshot paket; perhitungan total laporan per detail unik masih perlu penyempurnaan terpisah.

Dokumen perilaku paket: [Perilaku implementasi paket pergeseran lintas subkategori RKBU](./usulan-pergeseran-anggaran-lintas-subkategori.md). Alur RKBU reguler: [Workflow RKBU](./workflow-rkbu.md).
