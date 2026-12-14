# Dokumentasi workflow RKBU

Dokumen ini menjelaskan alur RKBU yang diterapkan. Nama dan urutan fase mengikuti pembagian: Perencanaan (1), Perubahan (2), Rancangan Perubahan (3), dan APBD-P (4 atau lebih).

## Ringkasan dua alur

RKBU memakai dua konsep alur yang saling terkait tetapi berbeda:

1. **Fase tahun anggaran** menentukan hak membuat dan mengubah RKBU serta cara pagu diperiksa. Fase diambil dari `tahun_anggarans.fase.urutan`.
2. **Workflow approval** menentukan urutan pejabat yang memeriksa usulan setelah diajukan. Urutan workflow berasal dari `workflows` dan `workflow_steps` untuk modul `RKBU`.
3. **Permintaan perubahan RKBU** menjadi jalur Operator untuk mengusulkan penambahan atau pergeseran. Permintaan biasa memerlukan surat usulan PDF dan konfirmasi Perencana atau Super Admin. Paket pergeseran setelah dikonfirmasi diteruskan ke workflow approval Kabag/Kabid dan Direktur; persetujuan Direktur menerapkan perubahan secara atomik tanpa mengubah RKBU approved menjadi draft.

```mermaid
flowchart TD
    A[Periksa fase tahun anggaran] --> B{Fase}
    B -->|Perencanaan: urutan 1| C[Alur RKBU normal; cek pagu subkategori]
    B -->|Fase urutan >= 2| D[Perubahan langsung oleh Administrator/Super Admin]
    B -->|Fase urutan >= 2| E[Operator membuat request penambahan/pergeseran]
    E --> F[Unggah surat usulan PDF wajib]
    F --> G{Perencana atau Super Admin mengonfirmasi?}
    G -->|Tolak dengan catatan| H[Request ditolak]
    G -->|Konfirmasi paket| T[Validasi saldo, rekening, dan pagu rekening]
    T --> U[Approval Kabag/Kabid]
    U --> V[Approval Direktur]
    V --> W[Validasi ulang lalu terapkan paket atomik]
    W --> K[RKBU tetap approved; pagu subkategori disesuaikan]
    G -->|Konfirmasi request biasa| I{Validasi sumber dan pagu}
    I -->|Tidak lolos; tetap pending| G
    I -->|Lolos| J[Operator melanjutkan ke form RKBU biasa]
    J --> K
    C --> L[Pengusul mengajukan RKBU]
    D --> L
    K --> L
    L --> M[Buat workflow instance dan approval tahap pertama]
    M --> N{Keputusan validator}
    N -->|Setujui| O{Ada tahap berikutnya?}
    O -->|Ya| P[Buat approval pending tahap berikutnya]
    P --> N
    O -->|Tidak| Q[RKBU approved; cek pagu akhir]
    N -->|Revisi| R[RKBU revision; kembali untuk diperbaiki]
    R --> L
    N -->|Tolak| S[RKBU rejected]
```

Jalur request tersedia mulai fase urutan 2. Untuk paket pergeseran, status `confirmed` berarti konfirmasi reviewer selesai dan approval Kabag/Kabid serta Direktur masih berjalan. Status `processed` berarti approval final selesai dan seluruh perubahan telah diterapkan.

Paket pergeseran hanya dapat memakai RKBU sumber dan tujuan existing yang sudah approved. Setelah approval Direktur, perubahan semua detail, status RKBU tujuan baru, dan penyesuaian pagu subkategori tersimpan dalam satu transaksi. Jika approval ditolak atau validasi pagu gagal, nilai RKBU dan pagu subkategori tidak berubah.

## Route dan akses

- Route RKBU didefinisikan di `routes/web.php` di dalam grup autentikasi.
- Grup `/rkbu` menerapkan `EnforceRkbuPhaseAccess` dan `checkRole:Operator,Administrator,Super Admin`. Route daftar, tambah, edit, impor, dan tindakan RKBU ada di dalam grup tersebut.
- Route `/workflow/approval/...` ada di dalam grup autentikasi, tetapi tidak memakai middleware fase RKBU. Hak akses approval diperiksa pada `WorkflowApprovalController` berdasarkan peran, assignment aktif, approval pending, dan fase tahun anggaran.
- Layar konfigurasi workflow ada pada route `/workflow`; perubahan workflow dibatasi ke Administrator dan Super Admin.
- Route `/rkbu/change-requests` menyediakan daftar request bagi Operator, Perencana, dan Super Admin. Operator dapat membuat request serta mengunduh suratnya; Perencana atau Super Admin dapat mengonfirmasi atau menolak dengan catatan. Paket pergeseran memiliki form multi-sumber/multi-tujuan dan laporan PDF; setelah konfirmasi, workflow approval berlanjut di `/workflow/approval` dan Direktur menerapkan seluruh paket saat menyetujui. Halaman request tidak menyediakan keputusan "minta revisi".
- Middleware RKBU menerima hak tambah/edit Operator hanya jika ada request `confirmed` yang cocok dengan pengguna, tahun, modul, jenis tindakan, dan RKBU asal.

Panduan penggunaan halaman daftar, filter, keputusan reviewer, dan tindak lanjut Operator tersedia di [Panduan Permintaan Perubahan RKBU](./panduan-permintaan-perubahan-rkbu.md).
Alur, laporan, penanganan selisih, serta batas rekening/saldo paket tersedia di [Pergeseran Anggaran Lintas Subkategori RKBU](./usulan-pergeseran-anggaran-lintas-subkategori.md).

## Siklus status RKBU

Status bisnis utama berada pada record RKBU:

| Status | Makna dan transisi |
| --- | --- |
| `draft` | Data disimpan, belum masuk pemeriksaan. Pengusul dapat mengajukan. |
| `proses` | Sudah diajukan dan sedang menunggu validator pada tahap aktif. |
| `revision` | Validator meminta perbaikan. Pengusul dapat memperbaiki dan mengajukan kembali. |
| `rejected` | Validator menolak. Data tidak selesai disetujui; beberapa halaman mengizinkan edit dan pengajuan ulang. |
| `approved` | Semua langkah selesai dan validasi pagu akhir berhasil. |

Status request disimpan terpisah: `pending`, `confirmed`, `rejected`, atau `processed`. Untuk paket, `confirmed` menunggu approval berjenjang dan `processed` berarti paket telah diterapkan setelah approval final. Request biasa tetap mengikuti tindak lanjut form yang sudah ada.

Pengajuan dilakukan oleh pemilik RKBU (`created_by` harus sama dengan pengguna yang login) melalui `WorkflowApprovalService::submit`. Layanan ini memeriksa status yang dapat diajukan, ketersediaan pagu subkategori pada fase perencanaan, workflow `RKBU`, langkah pertama, assignment aktif pengusul, serta adanya atasan langsung dan assignment aktif atasan. Setelah lolos, layanan membuat `workflow_instance`, mengubah status RKBU menjadi `proses`, membuat approval `pending` tahap pertama, dan menulis log `submit`.

Workflow harus memiliki setidaknya satu `workflow_step`. Pemilihan tahap pertama dilakukan dengan `step_order` terkecil.

## Penentuan validator

Setiap `workflow_step` dapat menentukan validator dengan tipe berikut (lihat `WorkflowStep`):

| Tipe | Cara mencari assignment validator aktif |
| --- | --- |
| `position` | Assignment aktif pada jabatan `position_id`. |
| `hierarchy` | Naik sejumlah `hierarchy_level` dari jabatan validator saat ini, lalu cari assignment aktif di jabatan tersebut. Nilai minimal level adalah 1. |
| `role` | Assignment aktif pengguna yang memiliki role sistem `role_id`. |
| `user` | Assignment aktif pengguna yang memiliki `validator_role_id`. |

Assignment dianggap aktif jika `is_active = true`, tanggal mulai sudah berlaku, tanggal selesai kosong atau belum lewat, dan pengguna berstatus aktif. Untuk pengajuan baru, langkah pertama diinisialisasi kepada assignment aktif atasan langsung pengusul; konfigurasi langkah pertama tetap disimpan pada approval.

Saat validator biasa menyetujui, sistem memilih assignment aktif yang sesuai dengan langkah berikutnya. Super Admin/Administrator diminta memilih assignment tujuan dari daftar kandidat yang sesuai. Langkah selanjutnya ditentukan dengan `step_order` lebih besar yang paling kecil. Jika tidak ada lagi langkah, workflow dan RKBU ditandai selesai (`approved`).

## Keputusan validator

- **Setujui (`approve`)**: hanya approval `pending` yang dapat diproses. Approval sekarang ditutup dan dicatat di log. Sistem membuat approval `pending` baru untuk langkah berikutnya, atau menyelesaikan workflow jika tidak ada tahap berikutnya.
- **Minta revisi (`revision`)**: catatan wajib diisi. Approval, workflow instance, dan RKBU berstatus `revision`. Pengajuan ulang membuat instance/approval tahap pertama baru melalui `submit`.
- **Tolak (`reject`)**: approval, workflow instance, dan RKBU menjadi `rejected`; tindakan ditulis ke log.

Daftar approval validator biasa dibatasi oleh assignment jabatan aktif mereka. Jalur Super Admin/Administrator menggunakan cakupan approval tahun aktif yang lebih luas. Untuk Super Admin/Administrator, approval satu per satu harus dilakukan dari halaman detail agar assignment pejabat berikutnya dapat dipilih; persetujuan massal tidak tersedia.

## Fase dan pagu

`PaguAnggaranService::phaseOrder` membaca urutan fase dari tahun anggaran RKBU. Jika fase tidak ditemukan, kode menggunakan urutan `1` sebagai nilai bawaan.

| Urutan fase | Perilaku yang diterapkan |
| --- | --- |
| `1` (Perencanaan) | Pengajuan dan persetujuan memeriksa pagu subkategori berdasarkan tahun dan sumber dana. Pagu yang belum ditetapkan atau tidak cukup menahan pengajuan/persetujuan. |
| `2` (Perubahan / Penetapan) | Pagu subkategori tidak membatasi pengajuan atau perubahan pada fase ini. Request Operator diperiksa terhadap Pagu Rekening Belanja. Perubahan langsung hanya oleh Administrator/Super Admin. |
| `3` (Rancangan Perubahan) | Persetujuan RKBU normal memeriksa pagu subkategori dan rekening. Request biasa memeriksa pagu Rekening Belanja saat konfirmasi dan eksekusi form. Paket pergeseran memeriksa pagu Rekening Belanja berdasarkan total aktif dikurangi pengurangan dan ditambah penambahan; pagu subkategori disesuaikan saat approval final. Perubahan langsung masih dibatasi untuk Administrator/Super Admin. |
| `>= 4` (APBD-P dan fase sesudahnya) | Perubahan langsung hanya oleh Administrator/Super Admin. Operator dapat mengajukan request dengan surat usulan; pagu request diperiksa pada Rekening Belanja. |

Semua request pada fase `>= 2` memuat nilai total setelah perubahan yang diminta (bukan hanya selisih penambahan). Rekening Belanja ditentukan dari pemetaan subkategori dan sumber dana yang sudah ada. Untuk pengurangan pada RKBU sumber dengan subkategori/rekening tujuan yang sama, sistem mencatat nilai serta rekening asal; konfirmasi mengizinkan penurunan tanpa sisa pagu tambahan dan mengaktifkan tombol edit khusus pada baris RKBU sumber. Setelah Operator menyimpan nilai yang lebih rendah, nilai aktual RKBU itu mengurangi pemakaian rekening sehingga ruang pagu dapat dipakai oleh request penambahan berikutnya. Penambahan atau kenaikan tetap memeriksa pagu rekening dan reservasi request lain yang sudah dikonfirmasi. Untuk RKBU hasil request, validasi akhir menggunakan pagu rekening. RKBU normal pada fase 1 dan 3 tetap memeriksa pagu subkategori; pemeriksaan rekening juga berlaku untuk persetujuan akhir.

Middleware perubahan langsung masih mengelompokkan semua urutan `>= 2` sebagai satu aturan Administrator/Super Admin. Jalur request memeriksa sisa pagu rekening pada seluruh fase tersebut.

## Data permintaan perubahan

Request disimpan di tabel `rkbu_change_requests`; surat disimpan pada disk `public` dan path serta nama berkas dicatat di database. Berkas dapat diunduh oleh pengusul dan reviewer dari halaman request.

| Kolom | Tujuan |
| --- | --- |
| `id` | ID permintaan. |
| `rkbu_id` | Relasi ke RKBU yang diminta untuk digeser/diubah; nullable hanya jika permintaan penambahan belum memiliki record RKBU. |
| `tahun_anggaran_id` | Tahun anggaran dan fase terkait. |
| `requested_by` | Operator pengaju. |
| `sub_kategori_rkbu_id` | Subkategori tujuan permintaan. |
| `module` | Modul RKBU terkait: Barjas, Persediaan, Modal Kantor, Modal Alkes, atau Pegawai. |
| `jenis_permintaan` | `penambahan`, `pergeseran`, atau `paket_pergeseran`. |
| `jenis_sumber_dana` | Sumber dana yang pagunya diperiksa dan dipakai pada form RKBU. |
| `nama_barang`, `spesifikasi`, `nilai_anggaran_diminta`, `alasan` | Ringkasan kebutuhan, alasan, dan batas total setelah perubahan yang diminta. |
| `nilai_anggaran_sebelum` | Total RKBU sumber saat permintaan pergeseran diajukan, untuk mengenali pengurangan. |
| `rekening_belanja_asal_id` | Rekening Belanja RKBU sumber. Pengurangan bebas dari pemeriksaan sisa pagu hanya jika rekening ini sama dengan rekening tujuan. |
| `jenis_sumber_dana_sebelum` | Sumber dana RKBU asal; harus sama dengan sumber dana tujuan agar bisa dikenali sebagai pengurangan pada rekening yang sama. |
| `surat_usulan_path`, `surat_usulan_name` | Lokasi dan nama surat usulan wajib (PDF, maksimum 10 MB). |
| `status` | `pending`, `confirmed`, `rejected`, atau `processed`. |
| `confirmed_by` | Perencana atau Super Admin yang memberi keputusan. |
| `confirmed_at` | Waktu konfirmasi. |
| `catatan_konfirmasi` | Catatan pengembalian atau penolakan. |
| `processed_by`, `processed_at` | Untuk request biasa: Operator dan waktu saat hasil request disimpan sebagai draft RKBU. Untuk paket pergeseran: approver terakhir dan waktu penerapan paket setelah approval final. |
| `created_at`, `updated_at` | Waktu pencatatan dan pembaruan. |

Konfirmasi request biasa hanya mengizinkan Operator melanjutkan form RKBU yang ditautkan. Berbeda dengan itu, paket pergeseran membuat workflow approval terpisah yang ditautkan ke RKBU sumber sebagai dokumen referensi dan ke `rkbu_change_request_id` sebagai identitas paket. Approval Kabag/Kabid dan Direktur menggunakan antrean `/workflow/approval`; perubahan data hanya diterapkan pada approval final. Surat dan laporan dapat dibuka reviewer dari daftar approval.

Untuk `paket_pergeseran`, tabel `rkbu_change_request_lines` menyimpan banyak baris sumber dan tujuan. Saldo sumber divalidasi setelah reservasi Usulan Belanja aktif diperhitungkan dan diperiksa ulang saat konfirmasi serta approval final. Tujuan existing menunjuk satu detail RKBU dan menerima tambahan kuantitas berdasarkan formula dan harga/PPN atau komponen gaji detail tersebut; penerapan memperbarui detail yang dipilih, bukan membuat duplikat. Tujuan baru langsung dibuat approved setelah approval Direktur. Pagu subkategori sumber dan tujuan disesuaikan sebesar total pengurangan/penambahan, dengan riwayat perubahan; validasi kecukupan tetap menggunakan Pagu Rekening Belanja. Snapshot formula detail existing diperiksa sebelum penerapan. Pengurangan dan penambahan diproses atomik; selisih positif dicatat sebagai pengurangan bersih, sedangkan total tambah melebihi total kurang ditolak. Implementasi membatasi unit, tahun, modul, rekening belanja, dan sumber dana agar sama pada satu paket. Laporan PDF menampilkan nilai semula, tambah, kurang, menjadi, dan selisih.

## Tabel data penting

| Data | Peran |
| --- | --- |
| `workflows` | Definisi alur berdasarkan `modul`; RKBU dicari sebagai `RKBU`. |
| `workflow_steps` | Daftar langkah, tipe validator, jabatan/role, level hierarki, dan `step_order`. |
| `workflow_instances` | Proses satu pengajuan: dokumen, langkah dan jabatan saat ini, pengaju, waktu, serta status proses. |
| `approvals` | Pekerjaan persetujuan per langkah, validator/assignment, status, urutan, dan waktu. |
| `approval_logs` | Riwayat tindakan seperti submit, approve, revision, dan reject beserta aktor dan catatan. |
| `rkbus` | Data induk RKBU dan status yang ditampilkan pada modul. |

## Catatan untuk review alur

1. **Makna role di halaman approval perlu dikonfirmasi.** `isSuperAdmin()` pada controller bernilai benar untuk `Super Admin` maupun `Administrator`; sebagian alur memperlakukan keduanya sebagai cakupan luas, walau beberapa pesan/label menyebut Super Admin. Periksa apakah Administrator memang dimaksudkan memiliki kemampuan yang sama.
2. **Direct edit antar fase masih satu aturan teknis.** `phaseOrder() >= 2` membatasi tambah/edit langsung ke Administrator/Super Admin pada fase 2, 3, dan 4+, sementara Operator memakai request.
3. **Request menyimpan ringkasan, bukan semua bidang form.** Rincian lengkap diisi Operator setelah konfirmasi. Nilai total form menjadi batas maksimum nilai yang dikonfirmasi.
4. **Surat terhubung ke request.** Surat dapat diunduh pada halaman request; belum disisipkan otomatis ke PDF KAP yang dihasilkan modul RKBU.
5. **Pastikan konsistensi status approval lama.** `revision` dan `reject` menutup alur dengan status terminal untuk instance saat ini. Pengajuan ulang membuat instance baru; riwayat instance lama tetap penting saat menelusuri audit.
6. **Nama tahap tidak dikodekan sebagai role tetap.** Untuk mereview pejabat sebenarnya, ambil isi tabel `workflows`, `workflow_steps`, hubungan subkategori, dan assignment aktif dari database lingkungan yang sedang ditinjau.

## Kode rujukan

- `routes/web.php`
- `app/Http/Middleware/EnforceRkbuPhaseAccess.php`
- `app/Services/Workflow/WorkflowApprovalService.php`
- `app/Services/Workflow/WorkflowService.php`
- `app/Services/Workflow/PositionAssignmentService.php`
- `app/Services/Workflow/PaguAnggaranService.php`
- `app/Http/Controllers/WorkFlow/WorkflowApprovalController.php`
- `app/Models/WorkFlow/WorkflowStep.php`
- `app/Http/Controllers/Rkbu/RkbuChangeRequestController.php`
- `app/Models/Rkbu/RkbuChangeRequest.php`
- `database/migrations/2026_12_12_000001_create_rkbu_change_requests_table.php`
- `database/migrations/2026_12_12_000002_add_reduction_tracking_to_rkbu_change_requests.php`
