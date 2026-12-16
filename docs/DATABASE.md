# SIMPLE-PLAN Database Guidelines

Panduan ini hanya membahas aturan database SIMPLE-PLAN: MySQL, migration,
schema evolution, naming, relationship, constraint, transaction, index/query,
file metadata, dan data integrity.

Requirement dan business flow mengacu pada `docs/SRS.md`.
Arsitektur backend mengacu pada `docs/BACKEND-ARCHITECTURE.md`.

Dokumen ini tidak mendefinisikan schema final. Schema berkembang mengikuti
requirement yang sudah disepakati.

## Inventory identity and history

- `assets.asset_uid` adalah ULID `CHAR(26)` unik dan permanen untuk identitas QR; `assets.id` tetap primary key dan target `tickets.asset_id`.
- `assets.asset_code_id` unik. Aset Inventory selalu memiliki satu record `asset_codes`; aset Helpdesk tanpa kode tetap dapat dibaca.
- Aset tidak memiliki relasi ke unit pengguna. Lokasi ruangan aset berasal dari `asset_codes.asset_location_id`; `tickets.unit_id` tetap menyimpan unit pelapor.
- Merek, model/spesifikasi, detail item, dan detail lokasi disimpan pada aset fisik. `asset_items` menyimpan klasifikasi, kode, dan nama barang; `asset_locations` adalah master ruangan.
- Tahun di akhir `asset_codes.full_code` berasal dari `assets.purchase_year`. `asset_codes.year` dan `is_assigned` tidak digunakan. Kolom `asset_codes.deleted_at` tersedia, tetapi kode tidak di-soft-delete saat mutasi.
- Mutasi kode memperbarui record yang sama. `asset_histories.old_values` dan `new_values` menyimpan hanya perubahan, termasuk `full_code` lama dan baru. Kode saat ini maupun kode dalam riwayat tidak boleh terbit ulang.
- Kode master yang telah dirujuk aset tidak dapat diubah agar kode inventaris yang tersimpan tetap konsisten.
- Migration Inventory pada tahap development mengasumsikan database kosong. Seed default tidak mengisi master maupun aset inventaris. Jalankan `InventoryRealDataSeeder` dan `UserExcelSeeder` secara terpisah setelah file impor masing-masing tersedia; impor inventaris membuat master dari CSV.

---

## 1. Database Platform

Gunakan MySQL sebagai DBMS utama.

Konfigurasi development yang disarankan:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=simple_plan
DB_USERNAME=
DB_PASSWORD=
```

Gunakan Eloquent dan Query Builder selama cukup jelas. Hindari implementasi
yang mengunci project ke DBMS lain tanpa kebutuhan.

---

## 2. Schema Source

Urutan saat menentukan struktur data:

```text
SRS/requirement -> kebutuhan fitur -> entity/relationship -> migration -> model
```

`database/migrations/` adalah representasi utama schema yang sudah
diimplementasikan. Jangan menganggap rancangan tabel yang belum dimigrasikan
sebagai schema final.

---

## 3. Schema Evolution

Sebelum membuat atau mengubah schema:

1. baca requirement terkait;
2. periksa migration existing;
3. periksa model dan relationship terkait;
4. tentukan data yang benar-benar dibutuhkan;
5. buat perubahan melalui Laravel Migration;
6. sesuaikan test yang relevan.

Jangan merancang seluruh database sekaligus jika requirement modul belum final.
Jika migration lama sudah digunakan bersama atau sudah masuk environment lain,
buat migration baru untuk perubahan lanjutan.

Migration harus:

- fokus pada perubahan yang jelas;
- memiliki `up()` dan `down()` yang sesuai;
- tidak bergantung pada perubahan database manual;
- dapat dijalankan pada environment lain.

---

## 4. Naming and Relationships

Ikuti convention Laravel dan MySQL:

- `snake_case` untuk tabel dan kolom;
- nama tabel plural;
- foreign key jelas seperti `user_id`, `asset_id`, `ticket_id`;
- relationship Eloquent sesuai kebutuhan.

Gunakan foreign key untuk menjaga referential integrity jika sesuai. Hindari
menyimpan data yang dapat diperoleh dari relationship tanpa alasan jelas.

---

## 5. Keys and Constraints

Gunakan primary key sesuai convention project.

Business identifier seperti `nomor_tiket` atau `kode_aset` dipisahkan dari
primary key jika memang dibutuhkan.

Gunakan constraint berdasarkan business rule yang sudah jelas:

- `NOT NULL`;
- `UNIQUE`;
- foreign key;
- check constraint;
- default value.

Jangan membuat constraint berdasarkan asumsi requirement yang belum disepakati.

---

## 6. Controlled Values

Status, role, priority, type, dan nilai workflow lain mengikuti requirement yang
sudah disepakati.

Gunakan pendekatan yang konsisten:

- PHP Enum;
- string/varchar dengan validation;
- MySQL constraint jika nilainya stabil.

Hindari MySQL native ENUM untuk nilai yang masih mungkin sering berubah.
State transition tetap divalidasi di Service layer.

---

## 7. Date and Time

Gunakan tipe waktu MySQL melalui Laravel Migration.

Gunakan `created_at` dan `updated_at` jika relevan. Jangan menyimpan tanggal
atau waktu sebagai string.

Timezone handling harus konsisten untuk data seperti waktu tiket, penugasan,
maintenance, penyelesaian, dan approval.

Untuk Helpdesk, `assigned_at` mencatat assignment terbaru, sedangkan
`sla_started_at` mencatat waktu pertama tiket masuk status `diproses` dan tidak
direset saat reassignment. `completed_at` tiket berasal dari waktu selesai yang
diinput manual pada handling yang mengubah tiket menjadi `terselesaikan`.

---

## 8. File Metadata

MySQL menyimpan metadata file, bukan file fisik.

File fisik dikelola melalui Laravel Filesystem. Storage dapat berpindah dari
local disk ke MinIO tanpa mengubah schema selama database menyimpan referensi
yang portable.

Gunakan `object_key` sebagai referensi utama file.

Metadata yang umum:

```text
object_key
original_name
mime_type
size
uploaded_by
created_at
```

Contoh `object_key`:

```text
helpdesk/evidence/{uuid}.jpg
maintenance/{uuid}.pdf
design/drafts/{uuid}.png
```

Jangan menyimpan:

- binary file;
- absolute local path;
- temporary URL;
- endpoint MinIO;
- access key atau secret key;
- permanent public URL.

---

## Pengaturan dan histori Backup

`backup_settings` menyimpan pengaturan backup otomatis. `is_active` bernilai
false secara default; `frequency` berisi daily, weekly, atau monthly.
Baris pengaturan memakai ID 1. `backup_time` menggunakan zona Asia/Jakarta.
`day_of_week` memakai angka 1 untuk Senin sampai 7 untuk Minggu;
`day_of_month` dibatasi 1 sampai 28. Field hari/tanggal hanya disimpan untuk
frekuensi yang sesuai. Scheduler membaca baris ini setiap menit.

`backup_histories` mencatat proses manual, otomatis, atau safety melalui `type`,
dengan `status` pending, processing, success, atau failed. `performed_by_id`
tidak memiliki foreign key ke `users`, sedangkan `performed_by_name` menyimpan
snapshot nama pelaku. Keduanya boleh kosong untuk proses otomatis. Lokasi ZIP
disimpan sebagai `disk` dan `object_key`; `file_name` dan `file_size` hanya
metadata. `started_at`, `finished_at`, dan `failure_message` mencatat hasil
proses. Proses gagal atau belum selesai boleh tidak memiliki metadata file.
Setelah ZIP dihapus, `disk` dan `object_key` dikosongkan. Histori tetap berstatus
success dan `file_name` serta `file_size` tetap menyimpan metadata proses semula.

`restore_histories` menyimpan histori pemulihan dengan referensi wajib ke
`backup_histories` sumber dan referensi opsional ke backup safety. Kedua relasi
melarang penghapusan backup yang direferensikan, tanpa cascade delete.
`performed_by_id` tidak memiliki foreign key ke `users`; identitas historis
menggunakan `performed_by_name` sebagai snapshot. Status restore adalah pending,
processing, success, atau failed. `current_step` berisi tahap berjalan dan
kosong sebelum proses dimulai atau setelah selesai dengan aman.
`rollback_status` kosong jika rollback tidak dilakukan, atau berisi processing,
success, atau failed. Pesan kegagalan restore dan rollback disimpan terpisah,
bersama waktu mulai dan selesai.

## Fondasi Design Request

`design_requests` menyimpan nomor request unik (maksimal 20 karakter), pemohon,
unit, kebutuhan waktu, status, penugasan, dan metadata file referensi opsional.
Status awal adalah `baru`; nilai status lain mengikuti `DesignRequestStatus`.
`design_type` diisi manual oleh pemohon sebagai teks bebas (maksimal 255 karakter),
tanpa daftar nilai tetap. `priority` ditetapkan saat penugasan dengan nilai
`rendah`, `sedang`, atau `tinggi`.

`design_drafts` menyimpan setiap file draft sebagai `file_object_key` dan metadata,
serta pencatat unggahan. `design_revisions` mencatat catatan revisi untuk satu
draft dalam satu request dan pengguna yang meminta revisi. Relasi `design_request_id`
di kedua tabel harus merujuk request yang sama saat revisi dibuat; layanan aplikasi
nantinya menegakkan aturan ini. File final berasal dari draft terakhir yang
disetujui saat request berstatus `selesai`, tanpa kolom atau tabel file final.

## Pelacakan Kejadian Jadwal Maintenance

`asset_maintenance_occurrences` mencatat setiap siklus/kejadian dari master jadwal
`asset_maintenances`. Setiap baris menyimpan `asset_maintenance_id`, `asset_code_id`,
`period`, `scheduled_date`, `status` (`terjadwal`, `selesai`, `terlambat`),
referensi opsional `asset_maintenance_log_id`, waktu realisasi `realized_at`, dan
penanda keterlambatan realisasi `is_late`.

Kombinasi (`asset_maintenance_id`, `scheduled_date`) bersifat unik agar sinkronisasi
penjadwalan berjalan idempoten tanpa duplikasi, dan `asset_maintenance_log_id`
bersifat unik untuk memastikan satu log realisasi terhubung ke paling banyak satu
kejadian jadwal. Saat log eksekusi dicatat melalui `AssetMaintenanceService`,
kejadian jadwal pada siklus tersebut berubah menjadi `selesai` dengan `realized_at`
dan `is_late` dihitung dari perbandingan tanggal realisasi terhadap `scheduled_date`,
serta kejadian siklus berikutnya otomatis dibuat jika jadwal masih aktif.

---

## 9. Audit and History

Workflow yang membutuhkan histori dapat menggunakan struktur data terpisah jika
requirement memerlukan.

Contoh histori:

- perubahan status tiket;
- assignment petugas;
- riwayat penanganan;
- perubahan kondisi aset;
- hasil maintenance;
- revisi dan approval desain.

History harus cukup untuk traceability. Hindari audit table generik yang
kompleks sebelum ada kebutuhan nyata.

---

## 10. Indexing and Query Performance

Tambahkan index berdasarkan pola query nyata.

Prioritaskan kolom yang sering digunakan untuk:

- foreign key;
- unique lookup;
- filter;
- sorting;
- join;
- tanggal/status.

Hindari index di semua kolom tanpa kebutuhan. Gunakan eager loading,
pagination, dan query yang tidak berulang dalam loop. Raw SQL hanya digunakan
jika ada alasan teknis yang jelas.

---

## 11. Transactions and Storage Consistency

Gunakan transaction untuk operasi database multi-write yang harus atomic.

```php
DB::transaction(function () {
    // related database writes
});
```

Database transaction tidak mencakup file storage. Jika proses melibatkan
database dan file:

- tangani kegagalan secara eksplisit;
- lakukan cleanup file bila diperlukan;
- jangan menandai proses berhasil jika penyimpanan file gagal.

Tidak perlu membuat distributed transaction yang kompleks.

---

## 12. Delete Strategy

Gunakan `cascade`, `restrict`, `set null`, atau soft delete sesuai karakter data
dan requirement.

Jangan menggunakan cascade delete pada data penting tanpa mempertimbangkan
history dan audit. Soft delete tidak otomatis untuk semua tabel.

Penghapusan record yang memiliki file harus mengikuti business rule fitur:

- file ikut dihapus;
- file tetap disimpan sebagai history;
- file dipertahankan untuk audit.

---

## 13. Seeder and Factory

Gunakan Factory untuk testing jika diperlukan.

Gunakan Seeder untuk initial/reference data yang memang dibutuhkan, seperti
role, data referensi stabil, atau data development/demo.

Jangan memasukkan credential production atau data sensitif ke Seeder.

---

## 14. Security and Integrity

- Jangan menyimpan secret atau credential di migration, seeder, atau source
  code.
- Password harus menggunakan hashing Laravel.
- Credential MySQL dan object storage disimpan melalui environment
  configuration.
- Hak akses data dan file ditegakkan pada application layer melalui
  authentication dan authorization.
- Setiap perubahan schema harus sesuai architecture project, didukung test yang
  relevan, dan tidak mengarang business requirement baru.
