# Panduan Permintaan Perubahan RKBU

Dokumen ini menjelaskan penggunaan halaman [Permintaan Perubahan RKBU](/rkbu/change-requests), termasuk pengajuan Operator, keputusan reviewer, dan approval lanjutan untuk paket pergeseran.

## Akses dan cakupan data

- Halaman memerlukan login dan menampilkan data untuk tahun anggaran yang sedang aktif pada sesi pengguna.
- Operator melihat permintaan miliknya sendiri. Perencana dan Super Admin melihat permintaan pada tahun anggaran aktif dan dapat melakukan review.
- Pembuatan permintaan hanya tersedia untuk Operator dengan `status_edit` aktif, serta hanya pada fase tahun anggaran dengan urutan 2 atau lebih.
- Administrator tidak termasuk role reviewer pada halaman ini.
- Daftar menampilkan 20 permintaan per halaman. Pencarian menerima nomor permintaan/ID, nama barang, serta kode atau nama subkategori. Filter status tersedia untuk menunggu verifikasi, disetujui, diproses, dan ditolak.
- Pada paket pergeseran, `confirmed` berarti konfirmasi reviewer selesai dan menunggu approval Kabag/Kabid serta Direktur; `processed` berarti paket sudah diterapkan setelah approval final.
- Tautan **Unduh PDF** hanya dapat digunakan oleh pengaju atau reviewer yang berwenang.

## Alur ringkas

```mermaid
flowchart TD
    A[Operator membuat permintaan] --> B[Status pending]
    B --> C{Perencana atau Super Admin}
    C -->|Tolak dan isi alasan| D[Status rejected]
    C -->|Konfirmasi setelah validasi pagu| E[Status confirmed]
    E --> F[Approval Kabag/Kabid]
    F --> G[Approval Direktur]
    G -->|Setuju| H[Terapkan paket atomik]
    H --> I[Status processed; RKBU tetap approved]
```

Paket tidak lagi diterapkan oleh Operator dan RKBU hasilnya tidak menjadi draft. Nilai baru diterapkan setelah Direktur menyetujui; RKBU existing tetap approved dan RKBU tujuan baru langsung menjadi approved.

## Membuat permintaan sebagai Operator

1. Buka halaman daftar. Untuk permintaan biasa pilih **Ajukan Permintaan**; untuk pergeseran multi-baris pilih **Ajukan Paket Pergeseran**.
2. Pilih jenis permintaan:
   - **Penambahan Baru** untuk membuat item RKBU baru.
   - **Pergeseran / Pengurangan RKBU** untuk mengubah item RKBU milik sendiri.
3. Pilih modul, sumber dana, dan subkategori tujuan. Pilihan subkategori disaring mengikuti modul.
4. Lengkapi rincian:
   - Untuk penambahan, isi rincian item sesuai modul. Nilai total diminta dihitung server dengan rumus modul (misalnya volume, harga, dan PPN bila berlaku). Nilai total harus lebih dari nol. Lampiran KAP per item bersifat opsional.
   - Untuk pergeseran, pilih RKBU asal pada modul yang sama dan isi nilai anggaran **total setelah perubahan**, bukan selisih dari nilai saat ini. Sistem menampilkan serta menyimpan nilai awal untuk pemeriksaan.
5. Isi alasan dan unggah surat usulan resmi berformat PDF. Surat wajib, maksimum 10 MB.
6. Kirim permintaan. Jika validasi berhasil, statusnya menjadi `pending` dan permintaan muncul pada daftar reviewer.

Untuk permintaan pengurangan, rekening belanja tujuan dan sumber dana harus sama dengan rekening dan sumber dana RKBU asal. Permintaan yang memiliki permintaan lain berstatus `pending` atau `confirmed` untuk RKBU asal yang sama tidak dapat dibuat.

## Mengajukan paket pergeseran multi-baris

Paket digunakan untuk menggabungkan satu atau lebih baris pengurangan dan penambahan dalam satu permintaan dan satu penerapan atomik setelah approval final.

1. Pilih modul dan sumber dana, lalu pilih satu atau lebih detail RKBU sumber berstatus approved. Form menampilkan volume, satuan, koefisien, harga satuan, PPN, total, serta sisa volume dan anggaran. Rincian formula bersifat baca-saja.
2. Tambahkan satu atau lebih tujuan. Untuk tujuan existing, pilih detail RKBU approved tertentu dan isi volume tambahan; form menampilkan formula yang tersimpan dan sistem menghitung nilai tambah memakai harga/PPN atau komponen gaji detail tersebut. Rincian formula bersifat baca-saja. Untuk tujuan baru, pilih subkategori, isi nama item, dan nilai tambah awal.
3. Pilih mode paket dari halaman permintaan. **Ajukan Paket Pergeseran** menampilkan detail sumber dan tujuan approved dalam cakupan assignment aktif KSP/Ka.Ins. **Ajukan Paket Lintas Unit** tetap membatasi sumber ke cakupan tersebut, tetapi menampilkan detail tujuan approved dari semua unit dan mencantumkan nama unit pemilik. Server memeriksa ulang batasan ini saat paket dikirim. Paket tetap harus memakai tahun, modul, rekening belanja, dan sumber dana yang konsisten; versi saat ini tidak mengizinkan transfer lintas rekening atau lintas sumber dana.
4. Untuk setiap sumber, isi volume yang dikurangi (bulan untuk pegawai, jumlah untuk persediaan, atau volume 1 untuk detail lainnya). Form menghitung estimasi nominal dari formula sumber; nilai ini tidak diedit langsung. Pengurangan dibatasi oleh sisa volume dan anggaran setelah reservasi Usulan Belanja aktif diperhitungkan. Sistem memeriksa formula dan saldo saat pengajuan, saat konfirmasi, dan sebelum penerapan oleh approval terakhir.
5. Periksa total pengurangan, total penambahan, dan selisih. Selisih positif dicatat sebagai pengurangan bersih/sisa pagu belum dialokasikan; nilai tambah yang lebih besar daripada pengurangan ditolak karena membutuhkan sumber anggaran tersendiri.
6. Isi alasan, unggah surat usulan PDF, lalu kirim. Daftar permintaan menyediakan laporan PDF paket dengan kolom semula, tambah, kurang, menjadi, serta ringkasan selisih.

Jika form menampilkan **Detail sumber dalam cakupan belum tersedia**, tidak ada RKBU approved pada tahun aktif yang unitnya termasuk cakupan assignment KSP/Ka.Ins aktif pengaju. Untuk pergeseran dalam unit yang sama, pastikan unit RKBU ada dalam cakupan assignment dan RKBU sudah approved. Jika sumber berada di luar cakupan, KSP/Ka.Ins yang menaungi unit sumber mengajukan paket.

Tiga pola paket yang didukung: sumber dan tujuan di unit yang sama; sumber dan tujuan di unit berbeda tetapi di bawah Kabag/Kabid yang sama; atau sumber dan tujuan di bawah Kabag/Kabid berbeda. Gunakan mode biasa untuk tujuan dalam cakupan KSP/Ka.Ins dan mode **Ajukan Paket Lintas Unit** saat tujuan berada di luar cakupan tersebut. Pada pola kedua, Kabag/Kabid yang sama memberi satu approval. Pada pola ketiga, Kabag/Kabid kedua unit menyetujui secara paralel. Semua paket melewati konfirmasi Perencana lebih dulu dan persetujuan final Direktur sesudah approval Kabag/Kabid. Tujuan lintas unit memilih RKBU existing; tujuan draft baru dibuat pada unit pengaju.

Detail tujuan existing yang dipilih diperbarui setelah approval Direktur, bukan membuat baris detail duplikat. Sistem memeriksa ulang detail dan rumusnya saat reviewer mengonfirmasi serta sebelum approval final menerapkan paket.

## Memeriksa dan memutuskan sebagai reviewer

Reviewer menemukan permintaan berstatus **Menunggu** melalui filter atau pencarian. Periksa modul, subkategori, nilai yang diminta, RKBU asal (jika ada), alasan, dan surat PDF sebelum mengambil keputusan.

- **Konfirmasi** mengubah status menjadi `confirmed` setelah sistem memeriksa fase aktif, pagu rekening belanja, reservasi permintaan lain, serta kondisi RKBU asal untuk pergeseran. Jika pemeriksaan gagal, keputusan tidak tersimpan; periksa pesan validasi dan data pagu/pemetaan.
- **Tolak** wajib disertai alasan. Status menjadi `rejected` dan catatan keputusan serta identitas reviewer ditampilkan di daftar.

Setelah reviewer mengonfirmasi paket, approval diteruskan ke Kabag/Kabid dan Direktur sesuai workflow RKBU yang dikonfigurasi. Approval ditolak pada tahap lanjutan tidak mengubah nilai RKBU maupun pagu subkategori. Permintaan ditolak tidak dapat diedit atau diajukan ulang dari baris yang sama; Operator perlu memperbaiki informasi dan membuat permintaan baru.

Untuk paket, reviewer dan approver memvalidasi setiap sumber dan tujuan. Saldo sumber yang berubah sejak paket dibuat membuat pemeriksaan gagal dan paket perlu diajukan ulang. Keputusan berlaku pada seluruh paket. Buka laporan PDF dari antrean `/workflow/approval` untuk meninjau seluruh rincian paket.

## Menindaklanjuti permintaan yang dikonfirmasi

Tindak lanjut berbeda berdasarkan jenis permintaan:

- **Penambahan:** buka **Periksa & simpan RKBU**. Form RKBU baru akan menerima rincian yang sudah diisi pada permintaan; Operator memeriksa dan menyimpan draft.
- **Pergeseran/pengurangan:** buka **Terapkan pengurangan** untuk mengedit RKBU asal yang dipilih. Isikan perubahan yang disetujui dan simpan.
- **Paket pergeseran:** tidak ada tindakan penerapan manual oleh Operator. Setelah Direktur menyetujui, sistem menerapkan seluruh baris dalam satu transaksi, mempertahankan status approved RKBU existing, membuat RKBU tujuan baru berstatus approved, dan menyesuaikan pagu subkategori sumber/tujuan secara otomatis.

Permintaan biasa tetap mengikuti tindak lanjut form RKBU seperti sebelumnya. Paket berubah menjadi `processed` sesudah approval Direktur dan nilai RKBU approved serta alokasi pada `/setting-input/pagu-subkategori` langsung mencerminkan pergeseran. Acuan kecukupan anggaran paket adalah pagu Rekening Belanja, bukan batas pagu subkategori.

## Arti status pada halaman

| Status | Makna | Tindak lanjut |
| --- | --- | --- |
| `pending` | Menunggu review. | Reviewer dapat mengonfirmasi atau menolak dengan alasan. |
| `confirmed` | Reviewer mengonfirmasi; untuk paket, approval berjenjang sedang berjalan. | Permintaan biasa bisa ditindaklanjuti Operator; paket menunggu Kabag/Kabid dan Direktur. |
| `processed` | Paket sudah diterapkan setelah approval final atau permintaan biasa telah disimpan. | RKBU hasil paket tetap approved; hasil permintaan biasa mengikuti alur RKBU terkait. |
| `rejected` | Reviewer menolak permintaan. | Baca catatan dan buat permintaan baru jika diperlukan. |
| `revision` | Status lama/legacy dapat dihitung pada kartu ringkasan. | Bukan keputusan yang tersedia pada form reviewer saat ini. |

## Rujukan implementasi

- Route dan role: `routes/web.php` (`rkbu.change-requests.*`).
- Query daftar, validasi pengajuan, pemeriksaan keputusan, dan unduh surat: `app/Http/Controllers/Rkbu/RkbuChangeRequestController.php`.
- Tampilan daftar dan aksi reviewer: `resources/views/rkbu/change-requests/index.blade.php`.
- Tampilan formulir pengajuan: `resources/views/rkbu/change-requests/create.blade.php`.
- Pemeriksaan pagu dan reservasi: `app/Services/Workflow/PaguAnggaranService.php`.
- Siklus approval RKBU setelah draft dibuat: [Dokumentasi workflow RKBU](./workflow-rkbu.md).
