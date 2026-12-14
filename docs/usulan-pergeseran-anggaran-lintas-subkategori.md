# Usulan Workflow Pergeseran Anggaran Lintas Subkategori RKBU

> **Status: diterapkan.** Paket pergeseran tersedia pada halaman `/rkbu/change-requests`. Dokumen ini menjelaskan perilaku dan batasan implementasi saat ini.

## 1. Contoh kasus

Dalam satu unit dan tahun anggaran yang sama:

- Subkategori A masih memiliki anggaran yang dapat dialihkan.
- Subkategori B kekurangan anggaran untuk kebutuhan yang harus dipenuhi.
- Unit mengusulkan pengurangan dari A dan penambahan dengan nilai yang sama ke B.

Contoh ini diperlakukan sebagai **satu paket pergeseran**. Sisi tambah dan kurang tidak boleh diproses sebagai dua permintaan yang berdiri sendiri karena salah satunya bisa disetujui atau diterapkan tanpa sisi pasangannya. Nilai pengurangan dan penambahan tidak harus selalu sama, tetapi selisihnya harus dicatat dan tujuan anggarannya jelas.

Asumsi awal rancangan: unit, tahun anggaran, dan sumber dana tetap sama. Jika nilai pengurangan lebih besar daripada penambahan, selisihnya adalah **pengurangan bersih** yang mengurangi total alokasi RKBU unit dan harus dicatat sebagai sisa pagu yang belum dialokasikan/dikembalikan ke pagu unit, sesuai kebijakan. Selisih itu bukan nilai yang hilang atau otomatis ditambahkan ke subkategori tujuan. Jika kebijakan tidak mengizinkan total alokasi unit berkurang, selisih harus dialokasikan ke tujuan lain atau paket tidak dapat diproses.

## 2. Arti kolom anggaran

Untuk setiap baris rekening atau uraian belanja:

```text
Menjadi = Semula + Tambah - Kurang
```

| Kolom       | Makna                                                    |
| ----------- | -------------------------------------------------------- |
| **Semula**  | Alokasi sebelum paket perubahan pada baris tersebut.     |
| **Tambah**  | Nilai yang ditambahkan ke alokasi baris tersebut.        |
| **Kurang**  | Nilai yang dikurangi dari alokasi baris tersebut.        |
| **Menjadi** | Alokasi setelah perubahan. Nilainya tidak boleh negatif. |

Baris sumber (A) mengisi kolom **Kurang**; baris tujuan (B) mengisi kolom **Tambah**. Selisih bersih dihitung `Σ Kurang - Σ Tambah`. Jika hasilnya positif, itulah nilai yang tidak dialihkan ke subkategori tujuan dan mengurangi total alokasi RKBU unit; jika negatif, paket meminta tambahan bersih dari luar sumber pengurangan sehingga perlu sumber anggaran dan persetujuan tersendiri. Untuk paket netral, selisih bersih nol dan total `Menjadi` sama dengan total `Semula`.

Contoh angka sederhana:

| Baris     |           Semula |           Tambah |           Kurang |          Menjadi |
| --------- | ---------------: | ---------------: | ---------------: | ---------------: |
| Sumber A  |     Rp20.000.000 |                — |     Rp10.000.000 |     Rp10.000.000 |
| Tujuan B  |      Rp5.000.000 |     Rp10.000.000 |                — |     Rp15.000.000 |
| **Total** | **Rp25.000.000** | **Rp10.000.000** | **Rp10.000.000** | **Rp25.000.000** |

Contoh dengan selisih:

| Ringkasan paket                                       |    Nilai |
| ----------------------------------------------------- | -------: |
| Total pengurangan                                     |    Rp122 |
| Total penambahan                                      |    Rp100 |
| **Pengurangan bersih / sisa pagu belum dialokasikan** | **Rp22** |

Dalam contoh ini, Rp100 dialihkan ke subkategori tujuan, sedangkan Rp22 dicatat sebagai pengurangan bersih pada total alokasi unit (atau dikembalikan ke pagu unit jika mekanisme pagu menyediakan pencatatan tersebut). Total alokasi setelah paket menjadi Rp22 lebih rendah. Laporan harus menampilkan rekonsiliasi ini agar reviewer dapat melihat ke mana nilai pengurangan dialokasikan. Jangan menyebut Rp22 sebagai transfer ke subkategori lain kecuali memang ada baris tujuan untuk nilai tersebut.

Nilai pengurangan dibatasi pada sisa anggaran detail sumber setelah reservasi Usulan Belanja berstatus proses atau approved dikurangkan. RKBU sumber dan tujuan existing harus sudah berstatus approved. Sistem memeriksa saldo saat pengajuan, saat reviewer mengonfirmasi, dan kembali sebelum approval terakhir menerapkan paket. Jika saldo berubah setelah paket diajukan, proses konfirmasi/penerapan ditolak agar paket diajukan ulang berdasarkan saldo terbaru.

## 3. Alur yang diterapkan

```mermaid
flowchart TD
    A[Operator memakai unit dan tahun aktif dari sesi] --> B[Pilih sumber A dan tujuan B]
    B --> C[Isi rincian tambah dan kurang dalam satu paket]
    C --> D[Sistem hitung Semula, Tambah, Kurang, Menjadi]
    D --> E{Validasi paket}
    E -->|Gagal| C
    E -->|Lolos| F[Pratinjau laporan PDF]
    F --> G[Kirim satu permintaan: pending]
    G --> H{Reviewer: Perencana / Super Admin}
    H -->|Tolak dengan alasan| I[rejected; tidak ada perubahan nilai]
    H -->|Konfirmasi| J[confirmed; mulai workflow approval]
    J --> K[Kabag/Kabid]
    K --> L[Direktur]
    L -->|Setuju| M[Validasi ulang pagu rekening]
    M --> N[Terapkan semua baris atomik]
    N --> O[processed; RKBU tetap approved]
    O --> P[Sesuaikan pagu subkategori dan simpan audit]
```

### Langkah operator

1. Dari halaman Permintaan Perubahan RKBU, pilih **Pergeseran Anggaran** atau **Paket Tambah/Kurang**.
2. Pastikan unit dari assignment aktif, tahun anggaran, dan sumber dana paket benar.
3. Pilih satu atau lebih baris sumber dari subkategori yang memiliki saldo dapat dialihkan.
4. Pilih satu atau lebih baris tujuan pada subkategori yang kekurangan anggaran; isi kebutuhan dan nilai tambah.
5. Isi alasan, data surat/Nota Dinas, dan lampiran yang diwajibkan.
6. Periksa pratinjau. Sistem menampilkan rincian dan total sebelum permintaan dikirim.
7. Kirim sebagai satu paket agar seluruh baris mendapat satu nomor permintaan dan melewati satu rangkaian keputusan.

### Validasi paket

- Semua baris sumber dan tujuan berasal dari unit, tahun anggaran, serta sumber dana yang sama.
- Kategori tujuan aktif dan memiliki pemetaan rekening belanja yang valid.
- Nilai **Kurang** tidak melebihi saldo RKBU sumber setelah reservasi Usulan Belanja aktif diperhitungkan. Saldo diperiksa ulang ketika review dan penerapan.
- Nilai **Menjadi** setiap baris tidak negatif.
- Selisih `Σ Kurang - Σ Tambah` harus dihitung dan ditampilkan. Selisih positif hanya boleh diproses jika kebijakan mengizinkan pengurangan bersih dan sistem mencatatnya terhadap pagu unit; selisih negatif memerlukan sumber dana tambahan yang jelas.
- Permintaan yang sama tidak boleh dipesan ganda oleh paket lain berstatus menunggu atau sudah dikonfirmasi.
- Seluruh data tambah/kurang tersimpan sebagai satu paket; kegagalan menyimpan salah satu sisi harus membatalkan seluruh transaksi.

### Review dan penerapan

- Reviewer memeriksa alasan, subkategori, rekening, sumber dana, saldo sumber, pagu tujuan, Nota Dinas, serta pratinjau laporan.
- Keputusan berlaku untuk seluruh paket, bukan per baris. Penolakan harus mencantumkan alasan dan tidak menerapkan perubahan.
- Setelah Perencana/Super Admin mengonfirmasi, workflow berlanjut ke Kabag/Kabid lalu Direktur sesuai urutan assignment/workflow RKBU. Operator tidak lagi menjalankan tombol “Terapkan paket”.
- Setelah Direktur menyetujui, sistem memvalidasi ulang pagu Rekening Belanja lalu menerapkan seluruh perubahan dalam satu transaksi. Jika satu baris gagal, transaksi dibatalkan.
- RKBU existing tetap berstatus approved. RKBU tujuan baru juga menjadi approved karena persetujuan paket sudah melewati rangkaian approval tersebut; tidak dibuat draft untuk diajukan lagi ke workflow RKBU normal.
- Keputusan reviewer permintaan tetap konfirmasi atau tolak. Jika approval berikutnya menolak, tidak ada nilai RKBU atau pagu subkategori yang berubah.

## 4. Batas lintas rekening belanja

Implementasi saat ini hanya mengizinkan paket dalam rekening belanja dan sumber dana yang sama. Rekening sumber dan setiap tujuan harus cocok; sumber dana BLUD dan Non BLUD juga tidak dapat dicampur. Pagu Rekening Belanja menjadi batas validasi total setelah pergeseran, dengan perhitungan `total RKBU aktif - total pengurangan + total penambahan`. Pagu subkategori bukan batas untuk paket lintas subkategori.

Rancangan yang disarankan:

- Transfer dalam rekening belanja yang sama dapat diproses setelah saldo sumber dan pagu tujuan tervalidasi.
- Transfer lintas rekening belanja ditolak oleh implementasi awal. Dukungan lintas rekening memerlukan validasi pagu dan persetujuan otoritas yang sesuai, sehingga belum termasuk ruang lingkup ini.
- Sumber dana BLUD dan Non BLUD tidak dicampur dalam satu paket. Perpindahan antar-sumber dana memerlukan aturan dan persetujuan tersendiri.
- Semua keputusan, nilai sebelum/sesudah, rekening asal/tujuan, pengguna, waktu, alasan, dan lampiran dicatat untuk audit.

Jika kebijakan nantinya memperbolehkan pergeseran lintas rekening, aturan validasi dan persetujuannya perlu dikembangkan terlebih dahulu.

## 5. Rancangan laporan PDF

Laporan dibuat dari seluruh baris paket yang sama, bukan dari permintaan tambah dan kurang yang terpisah.

### Bagian kepala

- Teks **Lampiran Nota Dinas**, nomor, dan tanggal.
- Judul: **Rincian Pergeseran / Perubahan Uraian dalam Rincian Obyek Belanja**.
- Tahun anggaran, unit, sumber dana, nomor permintaan, dan status paket.

### Tabel

Struktur mengikuti contoh gambar:

| No. | Kode rekening | Program/Kegiatan/Subkegiatan/Rekening Belanja/Uraian Belanja |  Semula (Rp) |      Tambah (Rp) |       Kurang (Rp) | Menjadi (Rp) | Keterangan         |
| --- | ------------- | ------------------------------------------------------------ | -----------: | ---------------: | ----------------: | -----------: | ------------------ |
| ... | ...           | Baris sumber dari subkategori A                              |   nilai asal |                — | nilai pengurangan |  nilai akhir | alasan pengurangan |
| ... | ...           | Baris tujuan dari subkategori B                              | nilai asal/0 | nilai penambahan |                 — |  nilai akhir | kebutuhan tujuan   |
|     |               | **TOTAL**                                                    |       jumlah |    jumlah tambah |     jumlah kurang | jumlah akhir |                    |

Di bawah total tabel, laporan harus menampilkan rekonsiliasi: **Selisih bersih = Total Kurang - Total Tambah**. Jika selisihnya positif, tampilkan sebagai **Pengurangan bersih / sisa pagu belum dialokasikan** dan jelaskan bahwa total alokasi unit berkurang sebesar nilai itu atau nilai dikembalikan ke pagu unit sesuai aturan. Jika selisihnya negatif, tampilkan sebagai **Kebutuhan tambahan bersih** beserta sumber anggaran yang menutupinya. Jangan membiarkan total laporan seolah-olah seimbang ketika nilainya berbeda.

Baris induk Program/Kegiatan/Subkegiatan/Rekening Belanja ditampilkan sebagai pengelompokan; baris rincian menunjukkan objek belanja yang berubah. Jika satu paket memiliki beberapa sumber atau tujuan, setiap baris tetap ditampilkan dan nilai total dihitung otomatis.

### Bagian pengesahan

Bagian pengesahan memuat nama dan NIP Operator, Perencana/Reviewer, serta seluruh pejabat yang memiliki rekam approval pada workflow. QR Operator merekam pengajuan beserta identitas, NIP, dan waktu pengajuan. Untuk setiap approval berstatus disetujui, laporan menampilkan QR berisi identitas pejabat, NIP, jabatan, nomor permintaan, dan waktu persetujuan. Approval yang masih menunggu atau ditolak tetap menampilkan nama, NIP, dan status tanpa QR. QR merupakan ringkasan rekam pengajuan/persetujuan sistem, bukan tanda tangan elektronik tersertifikasi.

## 6. Cakupan dan batasan implementasi

Paket menyimpan beberapa baris sumber dan tujuan dalam satu permintaan. Tujuan existing memilih detail RKBU tertentu dan memasukkan volume tambahan; nilai tambah dihitung dari formula yang sama dengan detail (volume dan harga/PPN, rencana jumlah persediaan, atau bulan serta komponen gaji). Saat diterapkan, kuantitas dan total detail terpilih diperbarui tanpa membuat duplikat. Tujuan baru memilih subkategori dan membuat RKBU baru yang langsung berstatus approved setelah approval Direktur. Seluruh penerapan berjalan dalam satu transaksi; bila satu baris gagal, seluruh paket dibatalkan.

Setelah Direktur menyetujui, baris sumber mencatat pengurangan terlacak dan tujuan existing diperbarui tanpa membuat duplikat. Tujuan baru dibuat dengan nilai tambah sebagai nilai anggaran dan langsung berstatus approved. Formula detail existing diperiksa ulang saat konfirmasi dan sebelum penerapan agar perubahan harga, kuantitas, atau komponen tidak mengubah nilai yang disetujui. Perubahan dan status RKBU ditulis dalam transaksi yang sama.

Saat paket diterapkan, pagu alokasi pada `/setting-input/pagu-subkategori` ikut disesuaikan: pagu subkategori sumber turun sebesar pengurangan, dan pagu subkategori tujuan naik sebesar penambahan. Jika belum ada pagu sumber, sistem tidak membuat nilai negatif; pagu tujuan yang belum tersedia dibuat dari nilai penambahan. Perubahan dicatat pada riwayat pagu subkategori. Nilai RKBU approved dan sisa pagu pada halaman ikut terhitung ulang.

Selisih positif dicatat sebagai pengurangan bersih pada paket dan laporan, bukan dialihkan otomatis. Paket yang total tambahnya melebihi total kurang ditolak karena memerlukan sumber anggaran tersendiri. Implementasi tidak membuat transaksi terpisah untuk mengembalikan selisih ke pagu; catatan selisih pada laporan adalah jejak rekonsiliasi pengurangan bersih.

## 7. Keputusan dan batasan yang sudah ditetapkan

1. Paket dibatasi pada unit, tahun, modul, rekening belanja, dan sumber dana yang sama.
2. Selisih positif menjadi pengurangan bersih yang dicatat dan ditampilkan. Total tambah melebihi total kurang ditolak.
3. Saldo sumber yang dapat dialihkan adalah nilai setelah reservasi Usulan Belanja aktif diperhitungkan.
4. Reviewer tetap mengikuti hak review request yang ada: Perencana atau Super Admin.
5. Surat usulan PDF wajib diunggah sebagai lampiran; laporan mencantumkan nama lampiran, nomor permintaan, tahun, sumber dana, dan tanggal. Nomor/tanggal Nota Dinas belum menjadi field terstruktur.
6. PDF menyediakan area tanda tangan, bukan tanda tangan digital.
7. Setelah konfirmasi reviewer, paket melewati approval Kabag/Kabid dan Direktur. Persetujuan Direktur menerapkan paket atomik; RKBU terdampak tetap approved dan nilai pagu subkategori sumber/tujuan disesuaikan otomatis.
8. Pagu Rekening Belanja menjadi acuan kecukupan anggaran. Pagu subkategori dapat berubah atau lebih kecil; halaman `/setting-input/pagu-subkategori` menampilkan alokasi dan total RKBU approved setelah pergeseran.

## Rujukan

- Perilaku halaman saat ini: [Panduan Permintaan Perubahan RKBU](./panduan-permintaan-perubahan-rkbu.md).
- Alur fase dan workflow approval yang sudah berjalan: [Dokumentasi workflow RKBU](./workflow-rkbu.md).
