<?php

namespace App\OpenApi;

use OpenApi\Annotations as OA;

/**
 * @OA\Info(
 *     title="Simple Plan API",
 *     version="1.0.0",
 *     description="REST API documentation for Simple Plan backend. Protected endpoints use Laravel Sanctum Bearer Token."
 * )
 *
 * @OA\Server(
 *     url="/api/v1",
 *     description="Current API server"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="sanctum",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="Sanctum"
 * )
 *
 * @OA\Tag(name="Auth", description="Authentication and account recovery")
 * @OA\Tag(name="SSO", description="IAM/SSO bridge")
 * @OA\Tag(name="Dashboard", description="Statistik dan grafik Dashboard berdasarkan role")
 * @OA\Tag(name="Profile", description="Authenticated user profile")
 * @OA\Tag(name="Users", description="User management")
 * @OA\Tag(name="Roles", description="Role and permission management")
 * @OA\Tag(name="Units", description="Unit management")
 * @OA\Tag(name="Backups", description="MySQL and MinIO backup management")
 * @OA\Tag(name="Backup & Restore", description="Restore requests from backup archives")
 * @OA\Tag(name="Impersonation", description="Sanctum token impersonation")
 * @OA\Tag(name="Notifications", description="Notification and activity summary")
 * @OA\Tag(name="Assets", description="Asset lookup")
 * @OA\Tag(name="Asset Maintenance", description="API for asset maintenance scheduling and execution")
 * @OA\Tag(name="Helpdesk", description="Helpdesk TIK and Sarpras tickets")
 * @OA\Tag(name="Reports", description="Statistik dan laporan")
 * @OA\Tag(name="Design Graphic", description="Graphic design requests and workflow")
 *
 * @OA\Schema(
 *     schema="RestoreHistory",
 *     type="object",
 *     required={"id","backup_history_id","safety_backup_history_id","status","current_step","performed_by","started_at","finished_at","failure_message","rollback_status","rollback_failure_message","created_at"},
 *
 *     @OA\Property(property="id", type="integer"),
 *     @OA\Property(property="backup_history_id", type="integer"),
 *     @OA\Property(property="safety_backup_history_id", type="integer", nullable=true),
 *     @OA\Property(property="backup_source", type="object", description="Source backup details on list responses"),
 *     @OA\Property(property="safety_backup", type="object", nullable=true, description="Safety backup details on list responses, or null before creation"),
 *     @OA\Property(property="status", type="string", enum={"pending","processing","success","failed"}),
 *     @OA\Property(property="current_step", type="string", nullable=true, enum={"validating_archive","preparing_restore","creating_safety_backup","restoring_database","restoring_minio","restoring_local_storage","verifying_restore","rolling_back","finalizing"}),
 *     @OA\Property(property="performed_by", type="object", nullable=true, description="Historical user identity from the stored name snapshot", @OA\Property(property="id", type="integer", nullable=true), @OA\Property(property="name", type="string")),
 *     @OA\Property(property="started_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="finished_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="failure_message", type="string", nullable=true),
 *     @OA\Property(property="rollback_status", type="string", nullable=true, enum={"processing","success","failed"}),
 *     @OA\Property(property="rollback_failure_message", type="string", nullable=true),
 *     @OA\Property(property="created_at", type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="DashboardResponse",
 *     type="object",
 *     required={"data"},
 *
 *     @OA\Property(property="data", type="object", required={"variant","summary"},
 *         @OA\Property(property="variant", type="string", enum={"super-admin","management","koordinator-sarpras","petugas-tik","petugas-sarpras","user"}),
 *         @OA\Property(property="summary", type="object", description="Kartu sesuai variant. Field yang tidak berlaku untuk role tidak dikirim.",
 *             @OA\Property(property="jumlah_tiket_baru", type="integer", example=4),
 *             @OA\Property(property="jumlah_tiket_sarpras_baru", type="integer", example=2),
 *             @OA\Property(property="jumlah_tiket_sarpras_diproses", type="integer", example=3),
 *             @OA\Property(property="jumlah_tiket_ditugaskan", type="integer", example=2),
 *             @OA\Property(property="jumlah_tiket_aktif", type="integer", example=1),
 *             @OA\Property(property="jumlah_tiket_diproses", type="integer", example=3),
 *             @OA\Property(property="jumlah_tiket_menunggu_verifikasi", type="integer", example=1),
 *             @OA\Property(property="jumlah_request_desain_baru", type="integer", example=1),
 *             @OA\Property(property="jumlah_request_menunggu_persetujuan", type="integer", example=1),
 *             @OA\Property(property="jumlah_tugas_desain_aktif", type="integer", example=2),
 *             @OA\Property(property="jumlah_aset_rusak", type="integer", example=2),
 *             @OA\Property(property="jumlah_aset_sarpras_rusak", type="integer", example=1),
 *             @OA\Property(property="jumlah_jadwal_maintenance_minggu_ini", type="integer", example=2),
 *             @OA\Property(property="jumlah_jadwal_maintenance_mendatang", type="integer", example=1)
 *         ),
 *         @OA\Property(property="charts", type="object", description="Hanya untuk super-admin, management, dan koordinator-sarpras.",
 *             @OA\Property(property="tren_tiket_per_bulan", type="object", description="Enam bulan YYYY-MM berurutan, termasuk bulan berjalan dan bulan bernilai 0.", @OA\AdditionalProperties(type="integer")),
 *             @OA\Property(property="komposisi_status_aset", type="object",
 *                 @OA\Property(property="Digunakan", type="integer"),
 *                 @OA\Property(property="Tidak Digunakan", type="integer"),
 *                 @OA\Property(property="Rusak", type="integer"),
 *                 @OA\Property(property="Dipinjam", type="integer")
 *             )
 *         )
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="User",
 *     type="object",
 *
 *     @OA\Property(property="id", type="integer", example=2),
 *     @OA\Property(property="name", type="string", example="Dr. Rani"),
 *     @OA\Property(property="email", type="string", nullable=true, example="rani@hospital.com"),
 *     @OA\Property(property="nip", type="string", nullable=true, example="19801234567754"),
 *     @OA\Property(property="avatar", type="string", nullable=true, description="Temporary URL generated from the avatar object key on the default filesystem disk.", example="https://example.com/avatar.jpg"),
 *     @OA\Property(property="email_verified_at", type="string", nullable=true, format="date-time", example="2026-09-24T10:00:00Z"),
 *     @OA\Property(property="jabatan", type="string", nullable=true, example="Dokter Kandungan"),
 *     @OA\Property(property="no_hp", type="string", nullable=true, example="081234567890"),
 *     @OA\Property(property="status_user", type="string", example="Aktif"),
 *     @OA\Property(property="alasan_nonaktif", type="string", nullable=true, example="Cuti melahirkan"),
 *     @OA\Property(property="role", type="string", example="user"),
 *     @OA\Property(property="unit", ref="#/components/schemas/Unit"),
 *     @OA\Property(property="created_at", type="string", nullable=true, format="date-time", example="2026-09-01T10:00:00Z")
 * )
 *
 * @OA\Schema(
 *     schema="UserSearchUnit",
 *     type="object",
 *     required={"id","unit_name"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="unit_name", type="string", example="ICU")
 * )
 *
 * @OA\Schema(
 *     schema="UserSearchResult",
 *     type="object",
 *     required={"id","name","unit"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Dr. Rani"),
 *     @OA\Property(property="unit", ref="#/components/schemas/UserSearchUnit", nullable=true)
 * )
 *
 * @OA\Schema(
 *     schema="Role",
 *     type="object",
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="super-admin"),
 *     @OA\Property(property="guard_name", type="string", example="web"),
 *     @OA\Property(property="permissions", type="array", @OA\Items(ref="#/components/schemas/Permission")),
 *     @OA\Property(property="created_at", type="string", nullable=true, format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="Permission",
 *     type="object",
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="users-access")
 * )
 *
 * @OA\Schema(
 *     schema="Unit",
 *     type="object",
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="unit_name", type="string", example="ICU"),
 *     @OA\Property(property="slug", type="string", nullable=true, example="icu"),
 *     @OA\Property(property="description", type="string", nullable=true),
 *     @OA\Property(property="users_count", type="integer", nullable=true),
 *     @OA\Property(property="users", type="array", @OA\Items(ref="#/components/schemas/User")),
 *     @OA\Property(property="created_at", type="string", nullable=true, format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="UnitSearchResult",
 *     type="object",
 *     required={"id","unit_name"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="unit_name", type="string", example="ICU")
 * )
 *
 * @OA\Schema(
 *     schema="Notification",
 *     type="object",
 *
 *     @OA\Property(property="id", type="string", format="uuid"),
 *     @OA\Property(property="title", type="string", example="Login berhasil"),
 *     @OA\Property(property="subtitle", type="string"),
 *     @OA\Property(property="target", type="object", nullable=true, description="Navigation metadata; null for notifications without a detail destination. Helpdesk targets include feature=helpdesk, service=tik or sarpras, and resource_id.",
 *         @OA\Property(property="feature", type="string", example="helpdesk"),
 *         @OA\Property(property="service", type="string", enum={"tik","sarpras"}, example="tik"),
 *         @OA\Property(property="resource_id", type="integer", example=123)
 *     ),
 *     @OA\Property(property="ticket_id", type="integer", nullable=true, description="Related ticket ID for ticket notifications"),
 *     @OA\Property(property="nomor_tiket", type="string", nullable=true, description="Related ticket number for ticket notifications"),
 *     @OA\Property(property="url", type="string", nullable=true, description="Frontend ticket detail path: /helpdesk/tik/{id} or /helpdesk/sarpras/{id}", example="/helpdesk/tik/123"),
 *     @OA\Property(property="is_read", type="boolean"),
 *     @OA\Property(property="created_at", type="string", nullable=true, format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="ValidationError",
 *     type="object",
 *
 *     @OA\Property(property="message", type="string", example="The given data was invalid."),
 *     @OA\Property(property="errors", type="object", @OA\AdditionalProperties(type="array", @OA\Items(type="string")))
 * )
 *
 * @OA\Schema(
 *     schema="MessageResponse",
 *     type="object",
 *
 *     @OA\Property(property="message", type="string", example="Operasi berhasil.")
 * )
 *
 * @OA\Schema(
 *     schema="PaginationMeta",
 *     type="object",
 *
 *     @OA\Property(property="current_page", type="integer"),
 *     @OA\Property(property="from", type="integer", nullable=true),
 *     @OA\Property(property="last_page", type="integer"),
 *     @OA\Property(property="path", type="string"),
 *     @OA\Property(property="per_page", type="integer"),
 *     @OA\Property(property="to", type="integer", nullable=true),
 *     @OA\Property(property="total", type="integer")
 * )
 *
 * @OA\Schema(
 *     schema="TicketReporterSummary",
 *     type="object",
 *     required={"id","name"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Rina Pelapor")
 * )
 *
 * @OA\Schema(
 *     schema="TicketUnitSummary",
 *     type="object",
 *     required={"id","name"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Unit Rawat Jalan")
 * )
 *
 * @OA\Schema(
 *     schema="TicketOfficerSummary",
 *     type="object",
 *     required={"id","name"},
 *
 *     @OA\Property(property="id", type="integer", example=2),
 *     @OA\Property(property="name", type="string", example="Petugas Terpilih")
 * )
 *
 * @OA\Schema(
 *     schema="TicketAssetSummary",
 *     type="object",
 *     required={"id","asset_number","name","brand","location","status"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="asset_number", type="string", example="AST-0001"),
 *     @OA\Property(property="name", type="string", example="Komputer Poli"),
 *     @OA\Property(property="detail_item", type="string", nullable=true, example="Lab"),
 *     @OA\Property(property="brand", type="string", nullable=true, example="Dell"),
 *     @OA\Property(property="location", type="string", nullable=true, example="Poli Umum"),
 *     @OA\Property(property="status", type="string", example="active")
 * )
 *
 * @OA\Schema(
 *     schema="Asset",
 *     type="object",
 *     required={"id","asset_uid","asset_type","status","condition"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="asset_uid", type="string", example="01K7A5H3YC0M7WJY3PQ8E6KD2V"),
 *     @OA\Property(property="asset_code", type="object", nullable=true),
 *     @OA\Property(property="asset_type", type="string", enum={"TIK", "Sarpras"}, description="TIK when classification name is Alat IT; Sarpras otherwise."),
 *     @OA\Property(property="detail_item", type="string", nullable=true, example="Lab"),
 *     @OA\Property(property="serial_number", type="string", nullable=true, example="SN-2026-001"),
 *     @OA\Property(property="brand", type="string", nullable=true, example="Dell"),
 *     @OA\Property(property="model_specification", type="string", nullable=true, example="OptiPlex 7090"),
 *     @OA\Property(property="location_detail", type="string", nullable=true, example="Lantai 1"),
 *     @OA\Property(property="purchase_year", type="integer", nullable=true, example=2026),
 *     @OA\Property(property="status", type="string", example="Digunakan"),
 *     @OA\Property(property="condition", type="string", example="Baik"),
 *     @OA\Property(property="warranty_until", type="string", format="date", nullable=true, example="2028-12-31"),
 *     @OA\Property(property="notes", type="string", nullable=true, example="Kondisi baik."),
 *     @OA\Property(
 *         property="calibration_document",
 *         type="object",
 *         nullable=true,
 *         @OA\Property(property="original_name", type="string", nullable=true),
 *         @OA\Property(property="mime_type", type="string", nullable=true),
 *         @OA\Property(property="size", type="integer", nullable=true),
 *         @OA\Property(property="url", type="string", format="uri", nullable=true, description="Temporary signed URL from the configured filesystem disk (included on asset detail response).")
 *     ),
 *     @OA\Property(
 *         property="invoice_document",
 *         type="object",
 *         nullable=true,
 *         @OA\Property(property="original_name", type="string", nullable=true),
 *         @OA\Property(property="mime_type", type="string", nullable=true),
 *         @OA\Property(property="size", type="integer", nullable=true),
 *         @OA\Property(property="url", type="string", format="uri", nullable=true, description="Temporary signed URL from the configured filesystem disk (included on asset detail response).")
 *     ),
 *     @OA\Property(property="created_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="updated_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="histories", type="array", @OA\Items(ref="#/components/schemas/AssetHistory"), nullable=true),
 *     @OA\Property(property="maintenance_histories", type="array", @OA\Items(ref="#/components/schemas/AssetMaintenanceHistory"), nullable=true)
 * )
 *
 * @OA\Schema(
 *     schema="AssetMaintenanceHistory",
 *     type="object",
 *     required={"id","asset_maintenance_id","post_maintenance_condition"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="asset_maintenance_id", type="integer", example=3),
 *     @OA\Property(property="period", type="string", enum={"weekly","monthly","quarterly","semiannually","yearly"}, nullable=true, example="monthly"),
 *     @OA\Property(property="executed_at", type="string", format="date-time", nullable=true, example="2026-11-01T10:15:00.000000Z"),
 *     @OA\Property(property="executor_name", type="string", nullable=true, example="Haris Arifin, S.Kom"),
 *     @OA\Property(property="work_description", type="string", nullable=true, example="Pembersihan debu kipas dan pergantian thermal paste"),
 *     @OA\Property(property="maintenance_result", type="string", nullable=true, example="Suhu laptop kembali dingin dan stabil"),
 *     @OA\Property(property="post_maintenance_condition", type="string", enum={"Baik","Rusak Ringan","Rusak Berat"}, nullable=true, example="Baik"),
 *     @OA\Property(property="photo_url", type="string", format="uri", nullable=true, description="Temporary URL generated at runtime from the proof photo object key on the default filesystem disk.", example="https://simple-plan.internal/storage/local/maintenance_photos/bukti.jpg?expires=1790985600&signature=example")
 * )
 *
 * @OA\Schema(
 *     schema="AssetMaintenanceLog",
 *     type="object",
 *     required={"id","asset_maintenance_id","scheduled_date","work_description","maintenance_result","post_maintenance_condition","started_at","completed_at","proof_photo_object_key","proof_photo_original_name","proof_photo_mime_type","proof_photo_size","proof_photo_url","created_at","updated_at"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="asset_maintenance_id", type="integer", example=3),
 *     @OA\Property(property="scheduled_date", type="string", format="date", example="2026-11-01"),
 *     @OA\Property(property="work_description", type="string", example="Pembersihan debu kipas dan pergantian thermal paste"),
 *     @OA\Property(property="maintenance_result", type="string", example="Suhu laptop kembali dingin dan kipas berputar hening"),
 *     @OA\Property(property="post_maintenance_condition", type="string", enum={"Baik","Rusak Ringan","Rusak Berat"}, example="Baik"),
 *     @OA\Property(property="started_at", type="string", format="date-time", example="2026-11-01T02:00:00.000000Z"),
 *     @OA\Property(property="completed_at", type="string", format="date-time", example="2026-11-01T03:15:00.000000Z"),
 *     @OA\Property(property="proof_photo_object_key", type="string", nullable=true, example="maintenance_photos/bukti.jpg"),
 *     @OA\Property(property="proof_photo_original_name", type="string", nullable=true, example="bukti_maintenance.jpg"),
 *     @OA\Property(property="proof_photo_mime_type", type="string", nullable=true, example="image/jpeg"),
 *     @OA\Property(property="proof_photo_size", type="integer", nullable=true, example=245760),
 *     @OA\Property(property="proof_photo_url", type="string", format="uri", nullable=true, description="Temporary signed URL generated from proof_photo_object_key on the configured filesystem disk, or null when no photo was uploaded.", example="https://simple-plan.internal/storage/local/maintenance_photos/bukti.jpg?expiration=1790985600&signature=example"),
 *     @OA\Property(property="photo_url", type="string", format="uri", nullable=true, description="Alias of proof_photo_url included on GET /asset-maintenances/{id} logs.", example="https://simple-plan.internal/storage/local/maintenance_photos/bukti.jpg?expiration=1790985600&signature=example"),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="AssetMaintenanceDetail",
 *     type="object",
 *     required={"id","asset_code_id","assigned_officer_id","creator_id","maintenance_type","period","next_scheduled_date","status","is_active","last_executed_at","logs","created_at","updated_at"},
 *
 *     @OA\Property(property="id", type="integer", example=3),
 *     @OA\Property(property="asset_code_id", type="integer", example=1),
 *     @OA\Property(property="assigned_officer_id", type="integer", example=4),
 *     @OA\Property(property="creator_id", type="integer", example=1),
 *     @OA\Property(property="maintenance_type", type="string", example="Pembersihan Debu dan Pasta"),
 *     @OA\Property(property="period", type="string", enum={"weekly","monthly","quarterly","semiannually","yearly"}, example="monthly"),
 *     @OA\Property(property="next_scheduled_date", type="string", format="date", example="2026-12-01"),
 *     @OA\Property(property="status", type="string", enum={"terjadwal","selesai","terlambat"}, example="selesai"),
 *     @OA\Property(property="is_active", type="boolean", example=true),
 *     @OA\Property(property="last_executed_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="asset_code", type="object", nullable=true),
 *     @OA\Property(property="assigned_officer", ref="#/components/schemas/User", nullable=true),
 *     @OA\Property(property="creator", ref="#/components/schemas/User", nullable=true),
 *     @OA\Property(property="logs", type="array", @OA\Items(ref="#/components/schemas/AssetMaintenanceLog")),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="AssetHistory",
 *     type="object",
 *     required={"id","event_type","is_location_change","created_at"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="event_type", type="string", example="updated"),
 *     @OA\Property(
 *         property="old_values",
 *         type="object",
 *         nullable=true,
 *         example={"location_name": "Gudang Farmasi", "asset_location_id": 1, "full_code": "1/1/1/1/2026"}
 *     ),
 *     @OA\Property(
 *         property="new_values",
 *         type="object",
 *         nullable=true,
 *         example={"location_name": "Ruang ICU", "asset_location_id": 2, "full_code": "1/2/1/1/2026"}
 *     ),
 *     @OA\Property(property="is_location_change", type="boolean", example=true),
 *     @OA\Property(property="changed_by_name", type="string", nullable=true, example="Super Admin"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2026-10-20T10:00:00.000000Z")
 * )
 *
 * @OA\Schema(
 *     schema="TicketStatusHistory",
 *     type="object",
 *     required={"id","from_status","to_status","changed_by","notes","created_at"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="from_status", type="string", enum={"baru","diklasifikasi","ditugaskan","diproses","eskalasi","terselesaikan","terverifikasi","ditutup","ditolak"}, nullable=true, example="baru"),
 *     @OA\Property(property="to_status", type="string", enum={"baru","diklasifikasi","ditugaskan","diproses","eskalasi","terselesaikan","terverifikasi","ditutup","ditolak"}, example="diklasifikasi"),
 *     @OA\Property(property="changed_by", ref="#/components/schemas/TicketReporterSummary", nullable=true),
 *     @OA\Property(property="notes", type="string", nullable=true),
 *     @OA\Property(property="created_at", type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="TicketFileMetadata",
 *     type="object",
 *     required={"original_name","mime_type","size"},
 *
 *     @OA\Property(property="original_name", type="string", example="kerusakan-komputer.jpg"),
 *     @OA\Property(property="mime_type", type="string", example="image/jpeg"),
 *     @OA\Property(property="size", type="integer", example=245760),
 *     @OA\Property(property="url", type="string", format="uri", description="Temporary URL included only in the ticket detail/show response and generated at runtime from the object key on the configured filesystem disk.", example="https://simple-plan.internal/storage/local/helpdesk/evidence/example.jpg?expires=1790985600&signature=example")
 * )
 *
 * @OA\Schema(
 *     schema="CreateDesignRequestRequest",
 *     type="object",
 *     required={"title","design_type","description","needed_at"},
 *
 *     @OA\Property(property="title", type="string", maxLength=100, example="Poster edukasi pasien"),
 *     @OA\Property(property="design_type", type="string", maxLength=255, example="Poster edukasi"),
 *     @OA\Property(property="description", type="string", example="Poster edukasi untuk ruang tunggu."),
 *     @OA\Property(property="needed_at", type="string", format="date", description="Tidak boleh sebelum hari ini.", example="2026-11-15"),
 *     @OA\Property(property="reference_file", type="string", format="binary", nullable=true, description="File referensi opsional, maksimal 5 MB.")
 * )
 *
 * @OA\Schema(
 *     schema="DesignRequestRead",
 *     type="object",
 *     required={"id","request_number","title","design_type","description","needed_at","status","requester","unit","reference_file","created_at","updated_at"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="request_number", type="string", pattern="^DGR-[0-9]{4}-[0-9]{6}$", example="DGR-2026-123456"),
 *     @OA\Property(property="title", type="string", example="Poster edukasi pasien"),
 *     @OA\Property(property="design_type", type="string", example="Poster"),
 *     @OA\Property(property="description", type="string", example="Poster edukasi untuk ruang tunggu."),
 *     @OA\Property(property="needed_at", type="string", format="date-time"),
 *     @OA\Property(property="status", type="string", enum={"baru","ditugaskan","menunggu_persetujuan","perlu_revisi","selesai","ditolak"}, example="baru"),
 *     @OA\Property(property="requester", ref="#/components/schemas/TicketReporterSummary"),
 *     @OA\Property(property="unit", ref="#/components/schemas/TicketUnitSummary"),
 *     @OA\Property(property="reference_file", ref="#/components/schemas/DesignReferenceFileMetadata", nullable=true),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="DesignReferenceFileMetadata",
 *     type="object",
 *     required={"original_name","mime_type","size"},
 *
 *     @OA\Property(property="original_name", type="string", example="referensi.pdf"),
 *     @OA\Property(property="mime_type", type="string", example="application/pdf"),
 *     @OA\Property(property="size", type="integer", example=245760)
 * )
 *
 * @OA\Schema(
 *     schema="DesignRequestCollectionResponse",
 *     type="object",
 *     required={"data","links","meta"},
 *
 *     @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/DesignRequestRead")),
 *     @OA\Property(property="links", ref="#/components/schemas/TicketPaginationLinks"),
 *     @OA\Property(property="meta", ref="#/components/schemas/TicketPaginationMeta")
 * )
 *
 * @OA\Schema(
 *     schema="DesignReportRequest",
 *     type="object",
 *     required={"id","request_number","title","unit","status","created_at","completed_at"},
 *
 *     @OA\Property(property="id", type="integer"),
 *     @OA\Property(property="request_number", type="string", example="DGR-2026-123456"),
 *     @OA\Property(property="title", type="string"),
 *     @OA\Property(property="unit", ref="#/components/schemas/TicketUnitSummary"),
 *     @OA\Property(property="status", type="string", enum={"baru","ditugaskan","menunggu_persetujuan","perlu_revisi","selesai","ditolak"}),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="completed_at", type="string", format="date-time", nullable=true)
 * )
 *
 * @OA\Schema(
 *     schema="DesignReportResponse",
 *     type="object",
 *     required={"data"},
 *
 *     @OA\Property(property="data", type="object", required={"total","by_status","by_design_type","requests"},
 *         @OA\Property(property="total", type="integer", minimum=0, description="All requests in the selected period, unaffected by search and pagination"),
 *         @OA\Property(property="by_status", type="object", required={"baru","ditugaskan","menunggu_persetujuan","perlu_revisi","selesai","ditolak"},
 *             @OA\Property(property="baru", type="integer", minimum=0),
 *             @OA\Property(property="ditugaskan", type="integer", minimum=0),
 *             @OA\Property(property="menunggu_persetujuan", type="integer", minimum=0),
 *             @OA\Property(property="perlu_revisi", type="integer", minimum=0),
 *             @OA\Property(property="selesai", type="integer", minimum=0),
 *             @OA\Property(property="ditolak", type="integer", minimum=0)
 *         ),
 *         @OA\Property(property="by_design_type", type="array", description="Dynamic design types ordered by count descending, then name ascending", @OA\Items(type="object", required={"design_type","total"},
 *             @OA\Property(property="design_type", type="string"),
 *             @OA\Property(property="total", type="integer", minimum=0)
 *         )),
 *         @OA\Property(property="requests", type="object", required={"data","links","meta"},
 *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/DesignReportRequest")),
 *             @OA\Property(property="links", ref="#/components/schemas/TicketPaginationLinks"),
 *             @OA\Property(property="meta", ref="#/components/schemas/TicketPaginationMeta")
 *         )
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="HelpdeskReportResponse",
 *     type="object",
 *     required={"data"},
 *
 *     @OA\Property(property="data", type="object", required={"summary","charts"},
 *         @OA\Property(property="summary", type="object", required={"jumlah_tiket_masuk","jumlah_tiket_selesai","jumlah_tiket_ditolak","rata_rata_waktu_penyelesaian","persentase_sla_tercapai"},
 *             @OA\Property(property="jumlah_tiket_masuk", type="integer", minimum=0),
 *             @OA\Property(property="jumlah_tiket_selesai", type="integer", minimum=0),
 *             @OA\Property(property="jumlah_tiket_ditolak", type="integer", minimum=0),
 *             @OA\Property(property="rata_rata_waktu_penyelesaian", type="number", format="float", description="Jam, dua angka desimal"),
 *             @OA\Property(property="persentase_sla_tercapai", type="number", format="float", description="Persen, dua angka desimal")
 *         ),
 *         @OA\Property(property="charts", type="object", required={"tiket_per_bulan","status_tiket","tiket_per_kategori","sla"},
 *             @OA\Property(property="tiket_per_bulan", type="array", @OA\Items(type="object", required={"bulan","jumlah"}, @OA\Property(property="bulan", type="string", example="2026-01"), @OA\Property(property="jumlah", type="integer"))),
 *             @OA\Property(property="status_tiket", type="object", required={"baru","diklasifikasi","diproses","eskalasi","terselesaikan","ditutup","ditolak"},
 *                 @OA\Property(property="baru", type="integer"), @OA\Property(property="diklasifikasi", type="integer"), @OA\Property(property="diproses", type="integer"), @OA\Property(property="eskalasi", type="integer"), @OA\Property(property="terselesaikan", type="integer"), @OA\Property(property="ditutup", type="integer"), @OA\Property(property="ditolak", type="integer")
 *             ),
 *             @OA\Property(property="tiket_per_kategori", type="object", required={"sarpras","tik"}, description="Kategori Sarpras dan IT Tag terpisah; masing-masing diurutkan dari jumlah terbanyak.",
 *                 @OA\Property(property="sarpras", type="array", @OA\Items(type="object", required={"kategori","jumlah"}, @OA\Property(property="kategori", type="string"), @OA\Property(property="jumlah", type="integer"))),
 *                 @OA\Property(property="tik", type="array", @OA\Items(type="object", required={"kategori","jumlah"}, @OA\Property(property="kategori", type="string"), @OA\Property(property="jumlah", type="integer")))
 *             ),
 *             @OA\Property(property="sla", type="object", required={"tercapai","terlambat"}, @OA\Property(property="tercapai", type="integer"), @OA\Property(property="terlambat", type="integer"))
 *         )
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="DesignGraphicReportResponse",
 *     type="object",
 *     required={"data"},
 *
 *     @OA\Property(property="data", type="object", required={"summary","charts"},
 *         @OA\Property(property="summary", type="object", required={"jumlah_request_masuk","jumlah_request_selesai","jumlah_request_ditolak","rata_rata_waktu_penyelesaian"},
 *             @OA\Property(property="jumlah_request_masuk", type="integer", minimum=0),
 *             @OA\Property(property="jumlah_request_selesai", type="integer", minimum=0),
 *             @OA\Property(property="jumlah_request_ditolak", type="integer", minimum=0),
 *             @OA\Property(property="rata_rata_waktu_penyelesaian", type="number", format="float", description="Hari, dua angka desimal")
 *         ),
 *         @OA\Property(property="charts", type="object", required={"request_per_bulan","status_request","request_per_jenis_desain"},
 *             @OA\Property(property="request_per_bulan", type="array", description="Termasuk bulan tanpa request, urut kronologis", @OA\Items(type="object", required={"bulan","jumlah"}, @OA\Property(property="bulan", type="string", example="2026-01"), @OA\Property(property="jumlah", type="integer"))),
 *             @OA\Property(property="status_request", type="object", required={"baru","ditugaskan","menunggu_persetujuan","perlu_revisi","selesai","ditolak"},
 *                 @OA\Property(property="baru", type="integer"), @OA\Property(property="ditugaskan", type="integer"), @OA\Property(property="menunggu_persetujuan", type="integer"), @OA\Property(property="perlu_revisi", type="integer"), @OA\Property(property="selesai", type="integer"), @OA\Property(property="ditolak", type="integer")
 *             ),
 *             @OA\Property(property="request_per_jenis_desain", type="array", description="Diurutkan dari jumlah terbanyak; label memakai ejaan pertama setelah spasi dinormalisasi", @OA\Items(type="object", required={"jenis_desain","jumlah"}, @OA\Property(property="jenis_desain", type="string"), @OA\Property(property="jumlah", type="integer")))
 *         )
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="DesignRequestDetail",
 *     type="object",
 *     required={"id","request_number","title","design_type","description","needed_at","status","priority","requester","unit","assigned_officer","assigned_at","completed_at","rejection_note","reference_file","latest_draft","latest_revision","created_at","updated_at"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="request_number", type="string", example="DGR-2026-123456"),
 *     @OA\Property(property="title", type="string", example="Poster edukasi pasien"),
 *     @OA\Property(property="design_type", type="string", example="Poster edukasi"),
 *     @OA\Property(property="description", type="string"),
 *     @OA\Property(property="needed_at", type="string", format="date-time"),
 *     @OA\Property(property="status", type="string", enum={"baru","ditugaskan","menunggu_persetujuan","perlu_revisi","selesai","ditolak"}),
 *     @OA\Property(property="priority", type="string", enum={"rendah","sedang","tinggi"}, nullable=true),
 *     @OA\Property(property="requester", ref="#/components/schemas/TicketReporterSummary"),
 *     @OA\Property(property="unit", ref="#/components/schemas/TicketUnitSummary"),
 *     @OA\Property(property="assigned_officer", ref="#/components/schemas/TicketOfficerSummary", nullable=true),
 *     @OA\Property(property="assigned_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="completed_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="rejection_note", type="string", nullable=true),
 *     @OA\Property(property="reference_file", ref="#/components/schemas/DesignReferenceFileDetail", nullable=true),
 *     @OA\Property(property="latest_draft", ref="#/components/schemas/DesignDraftSummary", nullable=true),
 *     @OA\Property(property="latest_revision", ref="#/components/schemas/DesignRevisionSummary", nullable=true),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="DesignReferenceFileDetail",
 *     type="object",
 *     required={"original_name","mime_type","size","url"},
 *
 *     @OA\Property(property="original_name", type="string", example="draft-poster.png"),
 *     @OA\Property(property="mime_type", type="string", example="image/png"),
 *     @OA\Property(property="size", type="integer", example=245760),
 *     @OA\Property(property="url", type="string", format="uri", description="Temporary signed URL from the configured filesystem disk", example="https://simple-plan.internal/storage/local/design_drafts/1/draft-poster.png?expiration=1790985600&signature=example")
 * )
 *
 * @OA\Schema(
 *     schema="DesignDraftSummary",
 *     type="object",
 *     required={"id","notes","file","uploaded_by","created_at"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="notes", type="string", nullable=true, example="Draft revisi pertama"),
 *     @OA\Property(property="file", ref="#/components/schemas/DesignReferenceFileDetail"),
 *     @OA\Property(property="uploaded_by", ref="#/components/schemas/TicketReporterSummary"),
 *     @OA\Property(property="created_at", type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="DesignRevisionSummary",
 *     type="object",
 *     required={"id","design_draft_id","revision_note","requested_by","created_at"},
 *
 *     @OA\Property(property="id", type="integer"),
 *     @OA\Property(property="design_draft_id", type="integer"),
 *     @OA\Property(property="revision_note", type="string"),
 *     @OA\Property(property="requested_by", ref="#/components/schemas/TicketReporterSummary"),
 *     @OA\Property(property="created_at", type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="DesignRequestHistoryDraft",
 *     type="object",
 *     required={"type","id","created_at","file","notes","uploaded_by"},
 *
 *     @OA\Property(property="type", type="string", enum={"draft"}),
 *     @OA\Property(property="id", type="integer"),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="file", ref="#/components/schemas/DesignReferenceFileDetail"),
 *     @OA\Property(property="notes", type="string", nullable=true),
 *     @OA\Property(property="uploaded_by", ref="#/components/schemas/TicketReporterSummary")
 * )
 *
 * @OA\Schema(
 *     schema="DesignRequestHistoryRevision",
 *     type="object",
 *     required={"type","id","created_at","design_draft_id","revision_note","requested_by"},
 *
 *     @OA\Property(property="type", type="string", enum={"revision"}),
 *     @OA\Property(property="id", type="integer"),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="design_draft_id", type="integer"),
 *     @OA\Property(property="revision_note", type="string"),
 *     @OA\Property(property="requested_by", ref="#/components/schemas/TicketReporterSummary")
 * )
 *
 * @OA\Schema(
 *     schema="DesignRequestHistoryActivity",
 *     oneOf={
 *         @OA\Schema(ref="#/components/schemas/DesignRequestHistoryDraft"),
 *         @OA\Schema(ref="#/components/schemas/DesignRequestHistoryRevision")
 *     }
 * )
 * @OA\Schema(
 *     schema="DesignRequestHistoryResponse",
 *     type="object",
 *     required={"data"},
 *
 *     @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/DesignRequestHistoryActivity"))
 * )
 *
 * @OA\Schema(
 *     schema="DesignRequestDetailResponse",
 *     type="object",
 *     required={"data"},
 *
 *     @OA\Property(property="data", ref="#/components/schemas/DesignRequestDetail")
 * )
 *
 * @OA\Schema(
 *     schema="DesignRequestAssignmentRequest",
 *     type="object",
 *     required={"priority","assigned_officer_id"},
 *
 *     @OA\Property(property="priority", type="string", enum={"rendah","sedang","tinggi"}, example="sedang"),
 *     @OA\Property(property="assigned_officer_id", type="integer", description="ID pengguna aktif dengan role petugas-tik dan permission design-drafts-upload", example=2)
 * )
 *
 * @OA\Schema(
 *     schema="DesignRequestAssignmentResponse",
 *     type="object",
 *     required={"message","data"},
 *
 *     @OA\Property(property="message", type="string", example="Request desain berhasil ditugaskan."),
 *     @OA\Property(property="data", ref="#/components/schemas/DesignRequestDetail")
 * )
 *
 * @OA\Schema(
 *     schema="DesignRequestRejectionRequest",
 *     type="object",
 *     required={"rejection_note"},
 *
 *     @OA\Property(property="rejection_note", type="string", example="Informasi kebutuhan desain belum lengkap.")
 * )
 *
 * @OA\Schema(
 *     schema="DesignRequestRejectionResponse",
 *     type="object",
 *     required={"message","data"},
 *
 *     @OA\Property(property="message", type="string", example="Request desain berhasil ditolak."),
 *     @OA\Property(property="data", ref="#/components/schemas/DesignRequestDetail")
 * )
 *
 * @OA\Schema(
 *     schema="DesignRequestCreateResponse",
 *     type="object",
 *     required={"message","data"},
 *
 *     @OA\Property(property="message", type="string", example="Request desain berhasil dibuat."),
 *     @OA\Property(property="data", ref="#/components/schemas/DesignRequestRead")
 * )
 *
 * @OA\Schema(
 *     schema="DesignDraft",
 *     type="object",
 *     required={"id","design_request_id","file_object_key","file_original_name","file_mime_type","file_size","uploaded_by_id","created_at","updated_at","url"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="design_request_id", type="integer", example=1),
 *     @OA\Property(property="file_object_key", type="string", example="design_drafts/1/draft.png"),
 *     @OA\Property(property="file_original_name", type="string", example="draft.png"),
 *     @OA\Property(property="file_mime_type", type="string", example="image/png"),
 *     @OA\Property(property="file_size", type="integer", example=1048576),
 *     @OA\Property(property="notes", type="string", nullable=true, example="Draft revisi pertama"),
 *     @OA\Property(property="uploaded_by_id", type="integer", example=2),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time"),
 *     @OA\Property(property="url", type="string", format="uri", description="Temporary signed URL from the configured filesystem disk", example="https://simple-plan.internal/storage/local/design_drafts/1/draft.png?expiration=1790985600&signature=example")
 * )
 *
 * @OA\Schema(
 *     schema="DesignRevision",
 *     type="object",
 *     required={"id","design_request_id","design_draft_id","revision_note","requested_by_id","created_at","updated_at"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="design_request_id", type="integer", example=1),
 *     @OA\Property(property="design_draft_id", type="integer", example=1),
 *     @OA\Property(property="revision_note", type="string", example="Tolong ubah warna latar belakang menjadi biru rumah sakit."),
 *     @OA\Property(property="requested_by_id", type="integer", example=3),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="TicketHandling",
 *     type="object",
 *     required={"id","notes","status","started_at","completed_at","handled_by","result_photo","created_at"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="notes", type="string", example="Kabel daya dikencangkan dan perangkat diuji."),
 *     @OA\Property(property="status", type="string", enum={"diproses","terselesaikan"}, description="Current ticket status, not a ticket_handlings column.", example="diproses"),
 *     @OA\Property(property="started_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="completed_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="handled_by", ref="#/components/schemas/TicketOfficerSummary"),
 *     @OA\Property(property="result_photo", ref="#/components/schemas/TicketFileMetadata", nullable=true),
 *     @OA\Property(property="created_at", type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="TicketNamedReference",
 *     type="object",
 *     required={"id","name"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Perangkat Komputer")
 * )
 *
 * @OA\Schema(
 *     schema="ClassificationOptionsResponse",
 *     type="object",
 *     required={"data"},
 *
 *     @OA\Property(
 *         property="data",
 *         type="object",
 *         required={"service","quality_categories","it_tags","sarpras_categories"},
 *         @OA\Property(property="service", type="string", enum={"tik","sarpras"}, example="tik"),
 *         @OA\Property(property="quality_categories", type="array", @OA\Items(ref="#/components/schemas/TicketNamedReference")),
 *         @OA\Property(property="it_tags", type="array", @OA\Items(ref="#/components/schemas/TicketNamedReference")),
 *         @OA\Property(property="sarpras_categories", type="array", @OA\Items(ref="#/components/schemas/TicketNamedReference"))
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="TicketTikDetail",
 *     type="object",
 *     required={"quality_category","it_tag","custom_it_tag_text"},
 *
 *     @OA\Property(property="quality_category", ref="#/components/schemas/TicketNamedReference"),
 *     @OA\Property(property="it_tag", ref="#/components/schemas/TicketNamedReference"),
 *     @OA\Property(property="custom_it_tag_text", type="string", nullable=true)
 * )
 *
 * @OA\Schema(
 *     schema="TicketSarprasDetail",
 *     type="object",
 *     required={"sarpras_category"},
 *
 *     @OA\Property(property="sarpras_category", ref="#/components/schemas/TicketNamedReference")
 * )
 *
 * @OA\Schema(
 *     schema="TicketRead",
 *     type="object",
 *     required={"id","ticket_number","service","category","tik_detail","sarpras_detail","description","status","rejection_reason","priority","asset","reporter","unit","assigned_officer","classified_by","initial_evidence","classified_at","assigned_at","sla_started_at","sla_deadline","completed_at","closed_at","created_at","updated_at"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="ticket_number", type="string", pattern="^(TIK|SPR)-[0-9]{4}-[0-9]{6}$", example="TIK-2026-000001"),
 *     @OA\Property(property="service", type="string", enum={"tik","sarpras"}, example="tik"),
 *     @OA\Property(property="category", type="string", nullable=true, description="Compatibility label derived from the ticket detail relation.", example="Perangkat Komputer"),
 *     @OA\Property(property="tik_detail", ref="#/components/schemas/TicketTikDetail", nullable=true),
 *     @OA\Property(property="sarpras_detail", ref="#/components/schemas/TicketSarprasDetail", nullable=true),
 *     @OA\Property(property="description", type="string", example="Komputer tidak dapat menyala."),
 *     @OA\Property(property="status", type="string", enum={"baru","diklasifikasi","diproses","eskalasi","terselesaikan","ditutup","ditolak"}, example="baru"),
 *     @OA\Property(property="rejection_reason", type="string", nullable=true, description="Compatibility field derived from the latest rejected status history notes.", example="Informasi kerusakan tidak sesuai."),
 *     @OA\Property(property="priority", type="string", enum={"critical","high","medium","low"}, nullable=true, example="high"),
 *     @OA\Property(property="asset", ref="#/components/schemas/TicketAssetSummary", nullable=true),
 *     @OA\Property(property="reporter", ref="#/components/schemas/TicketReporterSummary"),
 *     @OA\Property(property="unit", ref="#/components/schemas/TicketUnitSummary"),
 *     @OA\Property(property="assigned_officer", ref="#/components/schemas/TicketOfficerSummary", nullable=true),
 *     @OA\Property(property="classified_by", ref="#/components/schemas/TicketReporterSummary", nullable=true),
 *     @OA\Property(property="initial_evidence", ref="#/components/schemas/TicketFileMetadata", nullable=true),
 *     @OA\Property(property="classified_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="assigned_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="sla_started_at", type="string", format="date-time", nullable=true, description="Time the ticket first entered diproses and its SLA started."),
 *     @OA\Property(property="sla_deadline", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="completed_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="closed_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="handlings", type="array", @OA\Items(ref="#/components/schemas/TicketHandling")),
 *     @OA\Property(property="status_histories", type="array", @OA\Items(ref="#/components/schemas/TicketStatusHistory")),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="CreateTicketRequest",
 *     type="object",
 *     required={"service","description"},
 *
 *     @OA\Property(property="reporter_id", type="integer", nullable=true, example=1),
 *     @OA\Property(property="service", type="string", enum={"tik","sarpras"}, example="tik"),
 *     @OA\Property(property="asset_id", type="integer", nullable=true, example=1),
 *     @OA\Property(property="description", type="string", example="Komputer tidak dapat menyala."),
 *     @OA\Property(property="initial_evidence", type="string", format="binary", nullable=true)
 * )
 *
 * @OA\Schema(
 *     schema="TicketCreateResponse",
 *     type="object",
 *     required={"message","data"},
 *
 *     @OA\Property(property="message", type="string", example="Tiket berhasil dibuat."),
 *     @OA\Property(property="data", ref="#/components/schemas/TicketRead")
 * )
 *
 * @OA\Schema(
 *     schema="RejectTicketRequest",
 *     type="object",
 *     required={"reason"},
 *
 *     @OA\Property(property="reason", type="string", example="Informasi kerusakan tidak sesuai.")
 * )
 *
 * @OA\Schema(
 *     schema="ClassifyTicketRequest",
 *     description="Request shape is selected from the ticket service in the path.",
 *     oneOf={
 *         @OA\Schema(ref="#/components/schemas/ClassifyTikTicketRequest"),
 *         @OA\Schema(ref="#/components/schemas/ClassifySarprasTicketRequest")
 *     }
 * )
 * @OA\Schema(
 *     schema="ClassifyTikTicketRequest",
 *     type="object",
 *     required={"quality_category_id","it_tag_id"},
 *
 *     @OA\Property(property="quality_category_id", type="integer", example=1),
 *     @OA\Property(property="it_tag_id", type="integer", example=1),
 *     @OA\Property(property="custom_it_tag_text", type="string", maxLength=255, nullable=true, description="Optional and only accepted when the selected IT Tag is Lain-lain.")
 * )
 *
 * @OA\Schema(
 *     schema="ClassifySarprasTicketRequest",
 *     type="object",
 *     required={"sarpras_category_id"},
 *
 *     @OA\Property(property="sarpras_category_id", type="integer", description="Active Sarpras, Elektronik, or Alkes category ID.", example=1)
 * )
 *
 * @OA\Schema(
 *     schema="AssignTicketRequest",
 *     type="object",
 *     required={"assigned_officer_id"},
 *
 *     @OA\Property(property="assigned_officer_id", type="integer", example=2),
 *     @OA\Property(property="priority", type="string", enum={"critical","high","medium","low"}, description="Required for initial assignment and prohibited for reassignment.", example="high")
 * )
 *
 * @OA\Schema(
 *     schema="AssigneeOption",
 *     type="object",
 *     required={"id","name","jabatan"},
 *
 *     @OA\Property(property="id", type="integer", example=2),
 *     @OA\Property(property="name", type="string", example="Budi Petugas"),
 *     @OA\Property(property="jabatan", type="string", nullable=true, example="Teknisi Jaringan")
 * )
 *
 * @OA\Schema(
 *     schema="AssigneeOptionCollectionResponse",
 *     type="object",
 *     required={"data"},
 *
 *     @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/AssigneeOption"))
 * )
 *
 * @OA\Schema(
 *     schema="CreateTicketHandlingRequest",
 *     type="object",
 *     required={"notes","status","started_at","completed_at"},
 *
 *     @OA\Property(property="notes", type="string", example="Kabel daya dikencangkan dan perangkat diuji."),
 *     @OA\Property(property="status", type="string", enum={"diproses","terselesaikan"}, description="Diproses accepts diproses or terselesaikan. Stored on tickets.status, not ticket_handlings.", example="diproses"),
 *     @OA\Property(property="started_at", type="string", format="date-time", description="Required repair start time, editable by the officer."),
 *     @OA\Property(property="completed_at", type="string", format="date-time", description="Required repair completion time. Must be equal to or after started_at."),
 *     @OA\Property(property="result_photo", type="string", format="binary", nullable=true)
 * )
 *
 * @OA\Schema(
 *     schema="TicketActionResponse",
 *     type="object",
 *     required={"message","data"},
 *
 *     @OA\Property(property="message", type="string", example="Tiket berhasil diklasifikasi."),
 *     @OA\Property(property="data", ref="#/components/schemas/TicketRead")
 * )
 *
 * @OA\Schema(
 *     schema="TicketPaginationLinks",
 *     type="object",
 *     required={"first","last","prev","next"},
 *
 *     @OA\Property(property="first", type="string", format="uri"),
 *     @OA\Property(property="last", type="string", format="uri"),
 *     @OA\Property(property="prev", type="string", format="uri", nullable=true),
 *     @OA\Property(property="next", type="string", format="uri", nullable=true)
 * )
 *
 * @OA\Schema(
 *     schema="TicketPaginationLinkItem",
 *     type="object",
 *     required={"url","label","page","active"},
 *
 *     @OA\Property(property="url", type="string", format="uri", nullable=true),
 *     @OA\Property(property="label", type="string"),
 *     @OA\Property(property="page", type="integer", nullable=true),
 *     @OA\Property(property="active", type="boolean")
 * )
 *
 * @OA\Schema(
 *     schema="TicketPaginationMeta",
 *     type="object",
 *     required={"current_page","from","last_page","links","path","per_page","to","total"},
 *
 *     @OA\Property(property="current_page", type="integer", example=1),
 *     @OA\Property(property="from", type="integer", nullable=true, example=1),
 *     @OA\Property(property="last_page", type="integer", example=3),
 *     @OA\Property(property="links", type="array", @OA\Items(ref="#/components/schemas/TicketPaginationLinkItem")),
 *     @OA\Property(property="path", type="string", format="uri"),
 *     @OA\Property(property="per_page", type="integer", example=15),
 *     @OA\Property(property="to", type="integer", nullable=true, example=15),
 *     @OA\Property(property="total", type="integer", example=42)
 * )
 *
 * @OA\Schema(
 *     schema="TicketCollectionResponse",
 *     type="object",
 *     required={"data","links","meta"},
 *
 *     @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/TicketRead")),
 *     @OA\Property(property="links", ref="#/components/schemas/TicketPaginationLinks"),
 *     @OA\Property(property="meta", ref="#/components/schemas/TicketPaginationMeta")
 * )
 *
 * @OA\Schema(
 *     schema="TicketReadResponse",
 *     type="object",
 *     required={"data"},
 *
 *     @OA\Property(property="data", ref="#/components/schemas/TicketRead")
 * )
 *
 * @OA\Schema(
 *     schema="TicketReadError",
 *     type="object",
 *     required={"message"},
 *
 *     @OA\Property(property="message", type="string", example="Resource not found."),
 *     @OA\Property(property="errors", type="object", nullable=true, @OA\AdditionalProperties(type="array", @OA\Items(type="string")))
 * )
 *
 * @OA\Parameter(
 *     parameter="PageParam",
 *     name="page",
 *     in="query",
 *
 *     @OA\Schema(type="integer", minimum=1)
 * )
 *
 * @OA\Parameter(
 *     parameter="PerPageParam",
 *     name="per_page",
 *     in="query",
 *     description="Number of records per page or all.",
 *
 *     @OA\Schema(oneOf={@OA\Schema(type="integer", minimum=1), @OA\Schema(type="string", enum={"all"})})
 * )
 *
 * @OA\Parameter(
 *     parameter="SearchParam",
 *     name="search",
 *     in="query",
 *
 *     @OA\Schema(type="string")
 * )
 *
 * @OA\Parameter(
 *     parameter="IncludeParam",
 *     name="include",
 *     in="query",
 *
 *     @OA\Schema(type="string", example="roles,units")
 * )
 */
class ApiDocumentation
{
    /**
     * @OA\Post(
     *     path="/auth/login",
     *     tags={"Auth"},
     *     summary="Login and create Sanctum bearer token",
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *
     *         @OA\Property(property="email", type="string", example="rsch@gmail.com"),
     *         @OA\Property(property="nip", type="string", example="0000.00000"),
     *         @OA\Property(property="login", type="string", example="rsch@gmail.com"),
     *         @OA\Property(property="password", type="string", example="password"),
     *         @OA\Property(property="device_name", type="string", example="swagger")
     *     )),
     *
     *     @OA\Response(response=200, description="Login successful", @OA\JsonContent(
     *
     *         @OA\Property(property="message", type="string"),
     *         @OA\Property(property="token_type", type="string", example="Bearer"),
     *         @OA\Property(property="token", type="string"),
     *         @OA\Property(property="user", ref="#/components/schemas/User")
     *     )),
     *
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function login(): void {}

    /**
     * @OA\Post(
     *     path="/auth/logout",
     *     tags={"Auth"},
     *     summary="Logout and revoke current token",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(response=200, description="Logged out", @OA\JsonContent(ref="#/components/schemas/MessageResponse")),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function logout(): void {}

    /**
     * @OA\Get(
     *     path="/auth/me",
     *     tags={"Auth"},
     *     summary="Get authenticated user",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(response=200, description="Current user", @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/User"))),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function me(): void {}

    /**
     * @OA\Post(
     *     path="/auth/register",
     *     tags={"Auth"},
     *     summary="Register user",
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"name","email","password","password_confirmation"},
     *
     *         @OA\Property(property="name", type="string"),
     *         @OA\Property(property="email", type="string"),
     *         @OA\Property(property="nip", type="string", nullable=true),
     *         @OA\Property(property="password", type="string"),
     *         @OA\Property(property="password_confirmation", type="string"),
     *         @OA\Property(property="device_name", type="string")
     *     )),
     *
     *     @OA\Response(response=201, description="Registered", @OA\JsonContent(
     *
     *         @OA\Property(property="message", type="string"),
     *         @OA\Property(property="token_type", type="string", example="Bearer"),
     *         @OA\Property(property="token", type="string"),
     *         @OA\Property(property="user", ref="#/components/schemas/User")
     *     )),
     *
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function register(): void {}

    /**
     * @OA\Post(
     *     path="/auth/forgot-password",
     *     tags={"Auth"},
     *     summary="Send reset password link",
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(required={"email"}, @OA\Property(property="email", type="string"))),
     *
     *     @OA\Response(response=200, description="Reset link response", @OA\JsonContent(ref="#/components/schemas/MessageResponse"))
     * )
     */
    public function forgotPassword(): void {}

    /**
     * @OA\Post(
     *     path="/auth/reset-password",
     *     tags={"Auth"},
     *     summary="Reset password",
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"token","email","password","password_confirmation"},
     *
     *         @OA\Property(property="token", type="string"),
     *         @OA\Property(property="email", type="string"),
     *         @OA\Property(property="password", type="string"),
     *         @OA\Property(property="password_confirmation", type="string")
     *     )),
     *
     *     @OA\Response(response=200, description="Password reset response", @OA\JsonContent(ref="#/components/schemas/MessageResponse"))
     * )
     */
    public function resetPassword(): void {}

    /**
     * @OA\Post(
     *     path="/auth/email/verification-notification",
     *     tags={"Auth"},
     *     summary="Resend email verification notification",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(response=200, description="Verification email response", @OA\JsonContent(ref="#/components/schemas/MessageResponse"))
     * )
     */
    public function resendVerification(): void {}

    /**
     * @OA\Get(
     *     path="/auth/email/verify/{id}/{hash}",
     *     tags={"Auth"},
     *     summary="Verify email with signed URL",
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="hash", in="path", required=true, @OA\Schema(type="string")),
     *
     *     @OA\Response(response=200, description="Email verified", @OA\JsonContent(ref="#/components/schemas/MessageResponse")),
     *     @OA\Response(response=403, description="Invalid signature")
     * )
     */
    public function verifyEmail(): void {}

    /**
     * @OA\Post(
     *     path="/auth/confirm-password",
     *     tags={"Auth"},
     *     summary="Confirm current password",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(required={"password"}, @OA\Property(property="password", type="string"))),
     *
     *     @OA\Response(response=200, description="Password confirmed", @OA\JsonContent(ref="#/components/schemas/MessageResponse"))
     * )
     */
    public function confirmPassword(): void {}

    /**
     * @OA\Get(
     *     path="/auth/sso/config",
     *     tags={"SSO"},
     *     summary="Get SSO configuration",
     *
     *     @OA\Response(response=200, description="SSO config", @OA\JsonContent(
     *
     *         @OA\Property(property="data", type="object",
     *             @OA\Property(property="enabled", type="boolean"),
     *             @OA\Property(property="local_login_allowed", type="boolean"),
     *             @OA\Property(property="login_url", type="string", nullable=true),
     *             @OA\Property(property="logout_url", type="string", nullable=true)
     *         )
     *     ))
     * )
     */
    public function ssoConfig(): void {}

    /**
     * @OA\Get(
     *     path="/auth/sso/login",
     *     tags={"SSO"},
     *     summary="Redirect to IAM login",
     *
     *     @OA\Response(response=302, description="Redirect response"),
     *     @OA\Response(response=409, description="SSO disabled")
     * )
     */
    public function ssoLogin(): void {}

    /**
     * @OA\Get(
     *     path="/auth/sso/callback",
     *     tags={"SSO"},
     *     summary="Receive IAM callback and create one-time exchange code",
     *
     *     @OA\Parameter(name="token", in="query", required=false, @OA\Schema(type="string")),
     *
     *     @OA\Response(response=302, description="Redirect to frontend callback")
     * )
     */
    public function ssoCallback(): void {}

    /**
     * @OA\Post(
     *     path="/auth/sso/exchange",
     *     tags={"SSO"},
     *     summary="Exchange one-time SSO code for Sanctum token",
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"code"},
     *
     *         @OA\Property(property="code", type="string"),
     *         @OA\Property(property="device_name", type="string", example="simple-plan-fe")
     *     )),
     *
     *     @OA\Response(response=200, description="Token response", @OA\JsonContent(
     *
     *         @OA\Property(property="message", type="string"),
     *         @OA\Property(property="token_type", type="string", example="Bearer"),
     *         @OA\Property(property="token", type="string"),
     *         @OA\Property(property="user", ref="#/components/schemas/User")
     *     ))
     * )
     */
    public function ssoExchange(): void {}

    /**
     * @OA\Get(
     *     path="/dashboard",
     *     tags={"Dashboard"},
     *     summary="Dashboard berdasarkan role",
     *     description="Statistik kartu dan grafik sesuai role pengguna login. Super Admin dan Management melihat seluruh sistem; Koordinator Sarpras hanya data Sarpras; petugas hanya tugas yang ditugaskan kepadanya; User hanya aktivitasnya. Tren enam bulan dan minggu Maintenance memakai zona Asia/Jakarta. Kalender dan notifikasi diambil dari API terpisah.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(response=200, description="Statistik dan grafik Dashboard", @OA\JsonContent(ref="#/components/schemas/DashboardResponse")),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function dashboard(): void {}

    /**
     * @OA\Get(
     *     path="/profile",
     *     tags={"Profile"},
     *     summary="Get profile",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(response=200, description="Profile", @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/User")))
     * )
     */
    public function profileShow(): void {}

    /**
     * @OA\Patch(
     *     path="/profile",
     *     tags={"Profile"},
     *     summary="Update profile",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="multipart/form-data", @OA\Schema(
     *
     *         @OA\Property(property="name", type="string"),
     *         @OA\Property(property="email", type="string"),
     *         @OA\Property(property="nip", type="string", nullable=true),
     *         @OA\Property(property="avatar", type="string", format="binary", nullable=true)
     *     ))),
     *
     *     @OA\Response(response=200, description="Updated profile", @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/User")))
     * )
     */
    public function profileUpdate(): void {}

    /**
     * @OA\Put(
     *     path="/profile/password",
     *     tags={"Profile"},
     *     summary="Update password",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"current_password","password","password_confirmation"},
     *
     *         @OA\Property(property="current_password", type="string"),
     *         @OA\Property(property="password", type="string"),
     *         @OA\Property(property="password_confirmation", type="string")
     *     )),
     *
     *     @OA\Response(response=200, description="Password updated", @OA\JsonContent(ref="#/components/schemas/MessageResponse"))
     * )
     */
    public function profilePassword(): void {}

    /**
     * @OA\Delete(
     *     path="/profile",
     *     tags={"Profile"},
     *     summary="Delete authenticated account",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(required={"password"}, @OA\Property(property="password", type="string"))),
     *
     *     @OA\Response(response=200, description="Account deleted", @OA\JsonContent(ref="#/components/schemas/MessageResponse"))
     * )
     */
    public function profileDestroy(): void {}

    /**
     * @OA\Get(
     *     path="/users",
     *     tags={"Users"},
     *     summary="List users",
     *     description="Paginated users, including inactive accounts. filter[search] matches name, NIP, or role name. filter[role] matches a role name exactly (hyphen and underscore variants accepted).",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(ref="#/components/parameters/PageParam"),
     *     @OA\Parameter(ref="#/components/parameters/PerPageParam"),
     *     @OA\Parameter(name="filter[search]", in="query", description="Search by name, NIP, or role name", @OA\Schema(type="string")),
     *     @OA\Parameter(name="filter[role]", in="query", description="Filter by exact role name", @OA\Schema(type="string", example="petugas-tik")),
     *     @OA\Parameter(name="filter[status_user]", in="query", description="Filter by account status", @OA\Schema(type="string", enum={"Aktif", "Nonaktif"})),
     *     @OA\Parameter(name="filter[unit_id]", in="query", description="Filter by unit ID", @OA\Schema(type="integer")),
     *     @OA\Parameter(ref="#/components/parameters/IncludeParam"),
     *     @OA\Parameter(name="sort", in="query", @OA\Schema(type="string", example="-created_at")),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Normal Flow & Alternative Flow (Pencarian Ditemukan/Tidak Ditemukan)",
     *
     *         @OA\JsonContent(
     *
     *             @OA\Examples(example="found", summary="Normal Flow (Ditemukan berdasar unit)", value={"success": true, "message": "Berhasil mengambil daftar user.", "data": {{"id": 2, "nama": "Dr. Andi Setiawan", "unit_id": 1, "role": "user"}}}),
     *             @OA\Examples(example="not_found", summary="Alternative Flow (Tidak ditemukan)", value={"success": true, "message": "Berhasil mengambil daftar user.", "data": {}}),
     *
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/User")),
     *             @OA\Property(property="meta", ref="#/components/schemas/PaginationMeta")
     *         )
     *     )
     * )
     */
    public function usersIndex(): void {}

    /**
     * @OA\Post(
     *     path="/users",
     *     tags={"Users"},
     *     summary="Create user",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"name","email","password","password_confirmation"},
     *         example={
     *             "name": "Dr. Rani",
     *             "email": "rani@hospital.com",
     *             "nip": "19801234567754",
     *             "password": "password123",
     *             "password_confirmation": "password123",
     *             "unit_id": 1,
     *             "jabatan": "Dokter Kandungan",
     *             "no_hp": "081234567890",
     *             "role": "user"
     *         },
     *
     *         @OA\Property(property="name", type="string"),
     *         @OA\Property(property="email", type="string"),
     *         @OA\Property(property="nip", type="string", nullable=true),
     *         @OA\Property(property="password", type="string"),
     *         @OA\Property(property="password_confirmation", type="string"),
     *         @OA\Property(property="unit_id", type="integer"),
     *         @OA\Property(property="jabatan", type="string"),
     *         @OA\Property(property="no_hp", type="string"),
     *         @OA\Property(property="role", type="string", enum={"super admin","koordinator-sarpras","petugas-tik","petugas-sarpras","user","management"})
     *     )),
     *
     *     @OA\Response(response=201, description="Created user", @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/User"))),
     *     @OA\Response(response=422, description="Alternative Flow: Validasi Gagal (Atribut kosong atau NIP/No HP sudah ada)", @OA\JsonContent(example={"message": "Form wajib diisi", "errors": {"nip": {"NIP sudah terdaftar di sistem."}, "password": {"Form wajib diisi"}}}))
     * )
     */
    public function usersStore(): void {}

    /**
     * @OA\Get(
     *     path="/users/options",
     *     tags={"Users"},
     *     summary="Get role and unit options for user forms",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(response=200, description="User form options")
     * )
     */
    public function usersOptions(): void {}

    /**
     * @OA\Get(
     *     path="/users/search",
     *     tags={"Users"},
     *     summary="Search users by name and/or role",
     *     description="Returns only active users (status active and status_user Aktif). At least one of name or role is required; both filters apply when provided.",
     *     operationId="searchUsers",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="name",
     *         in="query",
     *         required=false,
     *         description="Full or partial user name",
     *
     *         @OA\Schema(type="string", minLength=1, maxLength=255, example="Rani")
     *     ),
     *
     *     @OA\Parameter(name="role", in="query", required=false, description="Exact role name; name or role is required", @OA\Schema(type="string", minLength=1, maxLength=255, example="petugas-tik")),
     *
     *     @OA\Response(
     *         response=200,
     *         description="User search results",
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *
     *                 @OA\Items(ref="#/components/schemas/UserSearchResult")
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Missing users-access permission"),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function usersSearch(): void {}

    /**
     * @OA\Get(
     *     path="/assets/search",
     *     tags={"Assets"},
     *     summary="Search assets by asset number or name",
     *     operationId="searchAssets",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="location_id", in="query", required=true, description="Asset Location ID", @OA\Schema(type="integer", example=1)),
     *     @OA\Parameter(name="search", in="query", required=false, description="Search by full_code, item name, asset_uid, detail_item, serial_number, brand, or model_specification", @OA\Schema(type="string", minLength=1, maxLength=255, example="Meja")),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Asset search results",
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/TicketAssetSummary"))
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Missing tickets-create permission"),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function assetsSearch(): void {}

    /**
     * @OA\Get(
     *     path="/users/{user}",
     *     tags={"Users"},
     *     summary="Show user",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="user", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Normal Flow: Berhasil mengambil detail user", @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/User")))
     * )
     */
    public function usersShow(): void {}

    /**
     * @OA\Put(
     *     path="/users/{user}",
     *     tags={"Users"},
     *     summary="Update user",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="user", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         example={
     *             "name": "Dr. Rani (Updated)",
     *             "email": "rani.updated@hospital.com",
     *             "nip": "19801234567754",
     *             "unit_id": 1,
     *             "jabatan": "Dokter Kandungan",
     *             "no_hp": "081234567899",
     *             "role": "user"
     *         },
     *
     *         @OA\Property(property="name", type="string"),
     *         @OA\Property(property="email", type="string"),
     *         @OA\Property(property="nip", type="string", nullable=true),
     *         @OA\Property(property="password", type="string", nullable=true),
     *         @OA\Property(property="password_confirmation", type="string", nullable=true),
     *         @OA\Property(property="unit_id", type="integer"),
     *         @OA\Property(property="jabatan", type="string"),
     *         @OA\Property(property="no_hp", type="string"),
     *         @OA\Property(property="role", type="string", enum={"super admin","koordinator-sarpras","petugas-tik","petugas-sarpras","user","management"})
     *     )),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Updated user",
     *
     *         @OA\JsonContent(
     *             example={
     *                 "data": {
     *                     "id": 2,
     *                     "name": "Dr. Rani (Updated)",
     *                     "email": "rani.updated@hospital.com",
     *                     "nip": "19801234567754",
     *                     "unit_id": 1,
     *                     "jabatan": "Dokter Kandungan",
     *                     "no_hp": "081234567899",
     *                     "role": "user"
     *                 }
     *             }
     *         )
     *     ),
     *
     *     @OA\Response(response=422, description="Alternative Flow: Data tidak lengkap/format salah", @OA\JsonContent(example={"message": "Format data tidak sesuai", "errors": {"no_hp": {"Format data tidak sesuai."}}}))
     * )
     */
    public function usersUpdate(): void {}

    /**
     * @OA\Patch(
     *     path="/users/{user}/status",
     *     tags={"Users"},
     *     summary="Toggle user status (Aktif/Nonaktif)",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="user", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(
     *         required=true,
     *         description="Menangani dua skenario: Nonaktif dengan alasan, atau Aktif kembali dengan alasan_nonaktif null",
     *
     *         @OA\JsonContent(
     *             example={"status_user": "Nonaktif", "alasan_nonaktif": "Pindah tugas"},
     *
     *             @OA\Property(property="status_user", type="string", enum={"Aktif","Nonaktif"}),
     *             @OA\Property(property="alasan_nonaktif", type="string", nullable=true)
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Normal & Alternative Flow: Berhasil menonaktifkan user ATAU berhasil mengaktifkan kembali user.",
     *
     *         @OA\JsonContent(
     *
     *             @OA\Examples(example="deactivated", summary="Normal Flow (Berhasil menonaktifkan)", value={"message": "Status user berhasil diubah.", "data": {"status_user": "Nonaktif", "alasan_nonaktif": "Cuti Panjang"}}),
     *             @OA\Examples(example="reactivated", summary="Alternative Flow (Berhasil mengaktifkan kembali)", value={"message": "Status user berhasil diubah.", "data": {"status_user": "Aktif", "alasan_nonaktif": null}}),
     *
     *             @OA\Property(property="data", ref="#/components/schemas/User")
     *         )
     *     ),
     *
     *     @OA\Response(response=422, description="Alternative Flow: Alasan nonaktif tidak dipilih saat menonaktifkan", @OA\JsonContent(example={"message": "Format data tidak sesuai", "errors": {"alasan_nonaktif": {"Format data tidak sesuai."}}}))
     * )
     */
    public function usersToggleStatus(): void {}

    /**
     * @OA\Get(
     *     path="/roles",
     *     tags={"Roles"},
     *     summary="List roles",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(ref="#/components/parameters/PageParam"),
     *     @OA\Parameter(ref="#/components/parameters/PerPageParam"),
     *     @OA\Parameter(ref="#/components/parameters/SearchParam"),
     *     @OA\Parameter(ref="#/components/parameters/IncludeParam"),
     *
     *     @OA\Response(response=200, description="Paginated roles", @OA\JsonContent(@OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Role"))))
     * )
     */
    public function rolesIndex(): void {}

    /**
     * @OA\Post(
     *     path="/roles",
     *     tags={"Roles"},
     *     summary="Create role",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(required={"name","permissions"}, @OA\Property(property="name", type="string"), @OA\Property(property="permissions", type="array", @OA\Items(type="integer")))),
     *
     *     @OA\Response(response=201, description="Created role", @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/Role")))
     * )
     */
    public function rolesStore(): void {}

    /**
     * @OA\Get(
     *     path="/roles/permissions",
     *     tags={"Roles"},
     *     summary="List available permissions",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(response=200, description="Permissions", @OA\JsonContent(@OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Permission"))))
     * )
     */
    public function rolesPermissions(): void {}

    /**
     * @OA\Get(
     *     path="/roles/{role}",
     *     tags={"Roles"},
     *     summary="Show role",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="role", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Role", @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/Role")))
     * )
     */
    public function rolesShow(): void {}

    /**
     * @OA\Put(
     *     path="/roles/{role}",
     *     tags={"Roles"},
     *     summary="Update role",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="role", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(required={"name","permissions"}, @OA\Property(property="name", type="string"), @OA\Property(property="permissions", type="array", @OA\Items(type="integer")))),
     *
     *     @OA\Response(response=200, description="Updated role", @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/Role")))
     * )
     */
    public function rolesUpdate(): void {}

    /**
     * @OA\Delete(
     *     path="/roles/{ids}",
     *     tags={"Roles"},
     *     summary="Delete one or many roles",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="ids", in="path", required=true, description="Comma separated IDs", @OA\Schema(type="string")),
     *
     *     @OA\Response(response=200, description="Deleted", @OA\JsonContent(ref="#/components/schemas/MessageResponse"))
     * )
     */
    public function rolesDestroy(): void {}

    /**
     * @OA\Get(
     *     path="/units",
     *     tags={"Units"},
     *     summary="List units",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(ref="#/components/parameters/PageParam"),
     *     @OA\Parameter(ref="#/components/parameters/PerPageParam"),
     *     @OA\Parameter(ref="#/components/parameters/SearchParam"),
     *     @OA\Parameter(ref="#/components/parameters/IncludeParam"),
     *
     *     @OA\Response(response=200, description="Paginated units", @OA\JsonContent(@OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Unit"))))
     * )
     */
    public function unitsIndex(): void {}

    /**
     * @OA\Get(
     *     path="/units/search",
     *     tags={"Units"},
     *     summary="Search units by name",
     *     operationId="searchUnits",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="search", in="query", required=false, description="Unit name", @OA\Schema(type="string", minLength=1, maxLength=255, example="ICU")),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Unit search results",
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/UnitSearchResult"))
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Missing tickets-create permission"),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function unitsSearch(): void {}

    /**
     * @OA\Post(
     *     path="/units",
     *     tags={"Units"},
     *     summary="Create unit",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(required={"unit_name"}, @OA\Property(property="unit_name", type="string"), @OA\Property(property="description", type="string", nullable=true))),
     *
     *     @OA\Response(response=201, description="Created unit", @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/Unit")))
     * )
     */
    public function unitsStore(): void {}

    /**
     * @OA\Get(
     *     path="/units/users",
     *     tags={"Units"},
     *     summary="List users available for unit sync",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(response=200, description="Users options")
     * )
     */
    public function unitsUsers(): void {}

    /**
     * @OA\Get(
     *     path="/units/{unit}",
     *     tags={"Units"},
     *     summary="Show unit",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="unit", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Unit", @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/Unit")))
     * )
     */
    public function unitsShow(): void {}

    /**
     * @OA\Put(
     *     path="/units/{unit}",
     *     tags={"Units"},
     *     summary="Update unit",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="unit", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(required={"unit_name"}, @OA\Property(property="unit_name", type="string"), @OA\Property(property="description", type="string", nullable=true))),
     *
     *     @OA\Response(response=200, description="Updated unit", @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/Unit")))
     * )
     */
    public function unitsUpdate(): void {}

    /**
     * @OA\Post(
     *     path="/units/{unit}/users",
     *     tags={"Units"},
     *     summary="Sync unit users",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="unit", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(required={"user_ids"}, @OA\Property(property="user_ids", type="array", @OA\Items(type="integer")))),
     *
     *     @OA\Response(response=200, description="Synced unit users", @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/Unit")))
     * )
     */
    public function unitsSyncUsers(): void {}

    /**
     * @OA\Delete(
     *     path="/units/{unit}",
     *     tags={"Units"},
     *     summary="Delete unit",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="unit", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Deleted", @OA\JsonContent(ref="#/components/schemas/MessageResponse"))
     * )
     */
    public function unitsDestroy(): void {}

    /**
     * @OA\Get(
     *     path="/backups",
     *     tags={"Backups"},
     *     summary="List paginated backup history, including failed backups",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="page", in="query", @OA\Schema(type="integer", minimum=1)),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer", minimum=1, maximum=100)),
     *     @OA\Parameter(name="type", in="query", @OA\Schema(type="string", enum={"manual","automatic","safety"})),
     *     @OA\Parameter(name="status", in="query", @OA\Schema(type="string", enum={"pending","processing","success","failed"})),
     *     @OA\Parameter(name="date_from", in="query", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="date_to", in="query", @OA\Schema(type="string", format="date")),
     *
     *     @OA\Response(response=200, description="Paginated backup history"),
     *     @OA\Response(response=403, description="backups-access permission required"),
     *     @OA\Response(response=422, description="Invalid filters")
     * )
     */
    public function backupsIndex(): void {}

    /**
     * @OA\Post(
     *     path="/backups",
     *     tags={"Backups"},
     *     summary="Queue a manual MySQL and MinIO backup",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(response=202, description="Backup queued; response includes history ID and pending status"),
     *     @OA\Response(response=403, description="backups-create permission required"),
     *     @OA\Response(response=409, description="Another backup is pending or processing")
     * )
     */
    public function backupsStore(): void {}

    /**
     * @OA\Post(
     *     path="/restores",
     *     tags={"Backup & Restore"},
     *     summary="Queue a restore from a backup archive (Super Admin)",
     *     description="Requires restores-create permission. The archive must use a supported restore format and match the current migrations. Restore runs on the backups queue. Active operations or an unsafe recovery state cause a conflict.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(required={"backup_history_id","confirmation"}, @OA\Property(property="backup_history_id", type="integer", minimum=1), @OA\Property(property="confirmation", type="string", enum={"RESTORE"}))),
     *
     *     @OA\Response(response=202, description="Restore queued", @OA\JsonContent(required={"message","data"}, @OA\Property(property="message", type="string", example="Restore berhasil dimasukkan ke antrean."), @OA\Property(property="data", ref="#/components/schemas/RestoreHistory"))),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Super Admin and restores-create permission required"),
     *     @OA\Response(response=404, description="Backup history or archive not found"),
     *     @OA\Response(response=409, description="Invalid source backup, active operation, or unsafe recovery state"),
     *     @OA\Response(response=422, description="Invalid input or confirmation is not RESTORE"),
     *     @OA\Response(response=500, description="Failed to queue restore")
     * )
     */
    public function restoresStore(): void {}

    /**
     * @OA\Get(
     *     path="/restores",
     *     tags={"Backup & Restore"},
     *     summary="List restore history (Super Admin)",
     *     description="Requires restores-access permission. Results are ordered by newest creation time and ID. Date filters use the Asia/Jakarta timezone. User identity comes from the stored name snapshot.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="page", in="query", @OA\Schema(type="integer", minimum=1, default=1)),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer", minimum=1, maximum=100, default=15)),
     *     @OA\Parameter(name="status", in="query", @OA\Schema(type="string", enum={"pending","processing","success","failed"})),
     *     @OA\Parameter(name="backup_history_id", in="query", @OA\Schema(type="integer", minimum=1)),
     *     @OA\Parameter(name="start_date", in="query", description="Inclusive creation date in Asia/Jakarta", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="end_date", in="query", description="Inclusive creation date in Asia/Jakarta; must be on or after start_date", @OA\Schema(type="string", format="date")),
     *
     *     @OA\Response(response=200, description="Paginated restore history", @OA\JsonContent(required={"data","links","meta"}, @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/RestoreHistory")), @OA\Property(property="links", type="object"), @OA\Property(property="meta", type="object"))),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Super Admin and restores-access permission required"),
     *     @OA\Response(response=422, description="Invalid filters or pagination")
     * )
     */
    public function restoresIndex(): void {}

    /**
     * @OA\Get(
     *     path="/restores/{id}",
     *     tags={"Backup & Restore"},
     *     summary="Get restore status and details (Super Admin)",
     *     description="Requires restores-access permission. This endpoint remains reachable during maintenance mode for polling; Sanctum authentication and Super Admin authorization still apply. User identity comes from the stored name snapshot.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", minimum=1)),
     *
     *     @OA\Response(response=200, description="Restore history with source and safety backup details", @OA\JsonContent(required={"data"}, @OA\Property(property="data", ref="#/components/schemas/RestoreHistory"))),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Super Admin and restores-access permission required"),
     *     @OA\Response(response=404, description="Restore history not found")
     * )
     */
    public function restoresShow(): void {}

    /**
     * @OA\Get(
     *     path="/backups/{id}",
     *     tags={"Backups"},
     *     summary="Get backup status and details",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Backup history"),
     *     @OA\Response(response=403, description="backups-access permission required"),
     *     @OA\Response(response=404, description="Backup history not found")
     * )
     */
    public function backupsShow(): void {}

    /**
     * @OA\Delete(
     *     path="/backups/{id}",
     *     tags={"Backups"},
     *     summary="Delete a successful backup ZIP while retaining its history (Super Admin)",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=204, description="Backup ZIP deleted or already unavailable"),
     *     @OA\Response(response=403, description="Super Admin and backups-delete permission required"),
     *     @OA\Response(response=404, description="Backup history not found"),
     *     @OA\Response(response=409, description="Backup is not successful"),
     *     @OA\Response(response=500, description="Storage deletion failed")
     * )
     */
    public function backupsDestroy(): void {}

    /**
     * @OA\Get(
     *     path="/backup-settings",
     *     tags={"Backups"},
     *     summary="Get automatic backup settings (Super Admin)",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(response=200, description="Backup settings"),
     *     @OA\Response(response=403, description="Super Admin and backups-schedule permission required")
     * )
     */
    public function backupSettingsShow(): void {}

    /**
     * @OA\Put(
     *     path="/backup-settings",
     *     tags={"Backups"},
     *     summary="Update automatic backup settings (Super Admin)",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(required={"is_active","frequency","backup_time"}, @OA\Property(property="is_active", type="boolean"), @OA\Property(property="frequency", type="string", enum={"daily","weekly","monthly"}), @OA\Property(property="backup_time", type="string", example="02:00"), @OA\Property(property="day_of_week", type="integer", minimum=1, maximum=7), @OA\Property(property="day_of_month", type="integer", minimum=1, maximum=28))),
     *
     *     @OA\Response(response=200, description="Backup settings updated"),
     *     @OA\Response(response=403, description="Super Admin and backups-schedule permission required"),
     *     @OA\Response(response=422, description="Invalid settings")
     * )
     */
    public function backupSettingsUpdate(): void {}

    /**
     * @OA\Get(
     *     path="/backups/{id}/download",
     *     tags={"Backups"},
     *     summary="Stream a successful backup ZIP for Super Admin",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Private backup ZIP", @OA\MediaType(mediaType="application/zip")),
     *     @OA\Response(response=403, description="Super Admin and backups-download permission required"),
     *     @OA\Response(response=404, description="Backup history or file not found"),
     *     @OA\Response(response=409, description="Backup is not successful")
     * )
     */
    public function backupsDownloadHistory(): void {}

    /**
     * @OA\Post(
     *     path="/impersonation/{user}/start",
     *     tags={"Impersonation"},
     *     summary="Start impersonating a user",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="user", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Impersonation token response"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function impersonationStart(): void {}

    /**
     * @OA\Post(
     *     path="/impersonation/stop",
     *     tags={"Impersonation"},
     *     summary="Stop impersonation and revoke impersonation token",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(response=200, description="Impersonation stopped")
     * )
     */
    public function impersonationStop(): void {}

    /**
     * @OA\Get(
     *     path="/impersonation/status",
     *     tags={"Impersonation"},
     *     summary="Get impersonation status",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(response=200, description="Impersonation status")
     * )
     */
    public function impersonationStatus(): void {}

    /**
     * @OA\Get(
     *     path="/notifications",
     *     tags={"Notifications"},
     *     summary="List notifications and activity summary",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="page", in="query", @OA\Schema(type="integer", minimum=1, default=1)),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer", minimum=1, maximum=100, default=15)),
     *
     *     @OA\Response(response=200, description="Notifications", @OA\JsonContent(
     *
     *         @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Notification")),
     *         @OA\Property(property="activity", type="array", @OA\Items(type="object",
     *             @OA\Property(property="id", type="string"),
     *             @OA\Property(property="title", type="string"),
     *             @OA\Property(property="subtitle", type="string")
     *         )),
     *         @OA\Property(property="unread_count", type="integer"),
     *         @OA\Property(property="current_page", type="integer"),
     *         @OA\Property(property="last_page", type="integer"),
     *         @OA\Property(property="per_page", type="integer"),
     *         @OA\Property(property="total", type="integer")
     *     ))
     * )
     */
    public function notificationsIndex(): void {}

    /**
     * @OA\Patch(
     *     path="/notifications/{id}/read",
     *     tags={"Notifications"},
     *     summary="Mark one notification as read",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *
     *     @OA\Response(response=200, description="Notification read")
     * )
     */
    public function notificationsRead(): void {}

    /**
     * @OA\Patch(
     *     path="/notifications/read-all",
     *     tags={"Notifications"},
     *     summary="Mark all notifications as read",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(response=200, description="Notifications read")
     * )
     */
    public function notificationsReadAll(): void {}

    /**
     * @OA\Get(
     *     path="/tickets",
     *     operationId="listTickets",
     *     tags={"Helpdesk"},
     *     summary="List Helpdesk tickets",
     *     description="Returns TIK and Sarpras tickets ordered from newest to oldest. Requires the tickets-access permission.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer", minimum=1, default=1)),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", minimum=1, maximum=100, default=15)),
     *     @OA\Parameter(name="service", in="query", required=false, description="Ticket service.", @OA\Schema(type="string", enum={"tik","sarpras"})),
     *     @OA\Parameter(name="status", in="query", required=false, description="Ticket status.", @OA\Schema(type="string", enum={"baru","diklasifikasi","diproses","eskalasi","terselesaikan","ditutup","ditolak"})),
     *     @OA\Parameter(name="priority", in="query", required=false, description="Ticket priority.", @OA\Schema(type="string", enum={"critical","high","medium","low"})),
     *     @OA\Parameter(name="date_from", in="query", required=false, description="Inclusive created date lower bound.", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="date_to", in="query", required=false, description="Inclusive created date upper bound.", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="search", in="query", required=false, description="Search by ticket reporter name or unit name.", @OA\Schema(type="string", maxLength=255)),
     *     @OA\Parameter(name="status_sla", in="query", required=false, description="Filter tiket berdasarkan status SLA secara on-the-fly.", @OA\Schema(type="string", enum={"melewati_batas","mendekati_batas","tepat_waktu"})),
     *
     *     @OA\Response(response=200, description="Paginated tickets", @OA\JsonContent(ref="#/components/schemas/TicketCollectionResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Missing tickets-access permission", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid filters", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function ticketsIndex(): void {}

    /**
     * @OA\Post(
     *     path="/tickets",
     *     operationId="createTicket",
     *     tags={"Helpdesk"},
     *     summary="Create a Helpdesk ticket",
     *     description="Creates a TIK or Sarpras ticket with status baru. Reporter and unit are taken from the authenticated user or customized by super-admin role. Requires the tickets-create permission.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="multipart/form-data", @OA\Schema(ref="#/components/schemas/CreateTicketRequest"))),
     *
     *     @OA\Response(response=201, description="Ticket created", @OA\JsonContent(ref="#/components/schemas/TicketCreateResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Missing tickets-create permission", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid ticket data", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function ticketsStore(): void {}

    /**
     * @OA\Post(
     *     path="/design-requests",
     *     operationId="createDesignRequest",
     *     tags={"Design Graphic"},
     *     summary="Create a graphic design request",
     *     description="Creates a request with status baru. Requester and unit are taken from the authenticated user. Requires design-requests-create permission.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="multipart/form-data", @OA\Schema(ref="#/components/schemas/CreateDesignRequestRequest"))),
     *
     *     @OA\Response(response=201, description="Design request created", @OA\JsonContent(ref="#/components/schemas/DesignRequestCreateResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Missing design-requests-create permission", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid design request data", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function designRequestsStore(): void {}

    /**
     * @OA\Get(
     *     path="/design-requests",
     *     operationId="listDesignRequests",
     *     tags={"Design Graphic"},
     *     summary="List graphic design requests",
     *     description="Requires design-requests-read permission. Defaults to the authenticated user's requests. Assigned shows requests assigned to the user; all is restricted to super-admin.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="scope", in="query", required=false, description="Visible request scope.", @OA\Schema(type="string", enum={"mine","assigned","all"}, default="mine")),
     *     @OA\Parameter(name="search", in="query", required=false, description="Search by request number or title.", @OA\Schema(type="string", maxLength=255)),
     *     @OA\Parameter(name="status", in="query", required=false, description="Design request status.", @OA\Schema(type="string", enum={"baru","ditugaskan","menunggu_persetujuan","perlu_revisi","selesai","ditolak"})),
     *     @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer", minimum=1, default=1)),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", minimum=1, maximum=100, default=15)),
     *
     *     @OA\Response(response=200, description="Paginated design requests", @OA\JsonContent(ref="#/components/schemas/DesignRequestCollectionResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Missing permission or all scope outside super-admin", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid filters", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function designRequestsIndex(): void {}

    /**
     * @OA\Get(
     *     path="/design-reports",
     *     operationId="listDesignReports",
     *     tags={"Design Graphic"},
     *     summary="Get graphic design request report",
     *     description="Requires design-reports-read permission. Date filters apply to all counts and the list. Search affects only the list; pagination does not affect the counts.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="search", in="query", required=false, description="Search list by request number or title.", @OA\Schema(type="string", maxLength=255)),
     *     @OA\Parameter(name="start_date", in="query", required=false, description="Inclusive request creation date lower bound.", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="end_date", in="query", required=false, description="Inclusive request creation date upper bound.", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer", minimum=1, default=1)),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", minimum=1, maximum=100, default=15)),
     *
     *     @OA\Response(response=200, description="Design report", @OA\JsonContent(ref="#/components/schemas/DesignReportResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Missing design-reports-read permission", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid filters", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function designReportsIndex(): void {}

    /**
     * @OA\Get(
     *     path="/reports/helpdesk",
     *     operationId="getHelpdeskReport",
     *     tags={"Reports"},
     *     summary="Get Helpdesk report",
     *     description="Requires helpdesk-reports-read. Super admin and management see all services; koordinator-sarpras is restricted to Sarpras. Dates filter tickets.created_at inclusively and must be supplied by the client; the frontend may initially select the last six months. Completion time is in hours; SLA uses only completed tickets with both completed_at and sla_deadline.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="periode_awal", in="query", required=true, @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="periode_akhir", in="query", required=true, description="Inclusive end date; must be on or after periode_awal.", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="jenis_layanan", in="query", required=false, description="Defaults to semua within the actor's service scope.", @OA\Schema(type="string", enum={"semua","tik","sarpras"}, default="semua")),
     *
     *     @OA\Response(response=200, description="Helpdesk summary and charts", @OA\JsonContent(ref="#/components/schemas/HelpdeskReportResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Role or permission denied", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid filters", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function helpdeskReportIndex(): void {}

    /**
     * @OA\Get(
     *     path="/reports/helpdesk/export",
     *     operationId="exportHelpdeskReport",
     *     tags={"Reports"},
     *     summary="Export Helpdesk report",
     *     description="Requires helpdesk-reports-export. The selected period is inclusive. Koordinator-sarpras is restricted to Sarpras, including when jenis_layanan is manipulated. PDF contains summary and charts; XLSX contains six worksheets with ticket details and report aggregates.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="format", in="query", required=true, @OA\Schema(type="string", enum={"pdf","xlsx"})),
     *     @OA\Parameter(name="periode_awal", in="query", required=true, @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="periode_akhir", in="query", required=true, description="Inclusive end date; must be on or after periode_awal.", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="jenis_layanan", in="query", required=false, @OA\Schema(type="string", enum={"semua","tik","sarpras"}, default="semua")),
     *
     *     @OA\Response(response=200, description="PDF or XLSX attachment", @OA\MediaType(mediaType="application/pdf"), @OA\MediaType(mediaType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Role or permission denied", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid filters or format", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function helpdeskReportExport(): void {}

    /**
     * @OA\Get(
     *     path="/reports/design-graphic",
     *     operationId="getDesignGraphicReport",
     *     tags={"Reports"},
     *     summary="Get graphic design report",
     *     description="Requires design-reports-read and super-admin or management role. Required dates filter design_requests.created_at inclusively. Average completion time uses completed_at and is measured in days. Design types are grouped without case and excess whitespace differences.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="periode_awal", in="query", required=true, @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="periode_akhir", in="query", required=true, description="Inclusive end date; must be on or after periode_awal.", @OA\Schema(type="string", format="date")),
     *
     *     @OA\Response(response=200, description="Design graphic summary and charts", @OA\JsonContent(ref="#/components/schemas/DesignGraphicReportResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Role or permission denied", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid period", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function designGraphicReportIndex(): void {}

    /**
     * @OA\Schema(
     *     schema="InventoryReportResponse",
     *     type="object",
     *     required={"data"},
     *
     *     @OA\Property(property="data", type="object", required={"summary","charts"},
     *         @OA\Property(property="summary", type="object", required={"total_aset","total_rusak","total_dipinjam"},
     *             @OA\Property(property="total_aset", type="integer", minimum=0),
     *             @OA\Property(property="total_rusak", type="integer", minimum=0),
     *             @OA\Property(property="total_dipinjam", type="integer", minimum=0)
     *         ),
     *         @OA\Property(property="charts", type="object", required={"per_klasifikasi","per_kondisi","per_lokasi"},
     *             @OA\Property(property="per_klasifikasi", type="array", description="Jumlah aset per klasifikasi, diurutkan dari jumlah terbanyak", @OA\Items(type="object", required={"klasifikasi","jumlah"}, @OA\Property(property="klasifikasi", type="string"), @OA\Property(property="jumlah", type="integer", minimum=0))),
     *             @OA\Property(property="per_kondisi", type="object", required={"Baik","Rusak Ringan","Rusak Berat"},
     *                 @OA\Property(property="Baik", type="integer", minimum=0),
     *                 @OA\Property(property="Rusak Ringan", type="integer", minimum=0),
     *                 @OA\Property(property="Rusak Berat", type="integer", minimum=0)
     *             ),
     *             @OA\Property(property="per_lokasi", type="array", description="Seluruh lokasi ruangan dengan jumlah aset, diurutkan dari jumlah terbanyak (tanpa limit)", @OA\Items(type="object", required={"lokasi","jumlah"}, @OA\Property(property="lokasi", type="string"), @OA\Property(property="jumlah", type="integer", minimum=0)))
     *         )
     *     )
     * )
     */
    public function inventoryReportSchema(): void {}

    /**
     * @OA\Get(
     *     path="/reports/design-graphic/export",
     *     operationId="exportDesignGraphicReport",
     *     tags={"Reports"},
     *     summary="Export graphic design report",
     *     description="Requires design-reports-export and super-admin or management role. Required dates filter design_requests.created_at inclusively. PDF contains summary and charts; XLSX contains five worksheets with request details and report aggregates.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="format", in="query", required=true, @OA\Schema(type="string", enum={"pdf","xlsx"})),
     *     @OA\Parameter(name="periode_awal", in="query", required=true, @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="periode_akhir", in="query", required=true, description="Inclusive end date; must be on or after periode_awal.", @OA\Schema(type="string", format="date")),
     *
     *     @OA\Response(response=200, description="PDF or XLSX attachment", @OA\MediaType(mediaType="application/pdf"), @OA\MediaType(mediaType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Role or permission denied", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid period or format", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function designGraphicReportExport(): void {}

    /**
     * @OA\Get(
     *     path="/reports/inventory",
     *     operationId="getInventoryReport",
     *     tags={"Reports"},
     *     summary="Get inventory report",
     *     description="Requires inventory-reports-read and super-admin, management, or koordinator-sarpras role. Super admin and management can access all asset classifications; koordinator-sarpras excludes Alat IT at query level. Does not use a date period filter.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="classification_id", in="query", required=false, description="Filter by asset_classifications.id.", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="status", in="query", required=false, description="Filter by asset status.", @OA\Schema(type="string", enum={"Digunakan","Tidak Digunakan","Rusak","Dipinjam"})),
     *     @OA\Parameter(name="location_id", in="query", required=false, description="Filter by asset_locations.id.", @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Inventory summary and charts", @OA\JsonContent(ref="#/components/schemas/InventoryReportResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Role or permission denied", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid filters", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function inventoryReportIndex(): void {}

    /**
     * @OA\Get(
     *     path="/reports/inventory/export",
     *     operationId="exportInventoryReport",
     *     tags={"Reports"},
     *     summary="Export inventory report as PDF or XLSX",
     *     description="Requires inventory-reports-export and super-admin, management, or koordinator-sarpras role. Uses the same base filters and role scope as GET /reports/inventory. PDF uses dedicated layout (reports.inventory.pdf) with summary cards, donut chart SVG, horizontal condition/location bars, and page footer; XLSX is multi-sheet (Sheet 1 'Semua Data' + per-classification sheets) with table headers directly on row 1 and No. Inventaris/Kode Aset stored as text strings.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="format", in="query", required=true, description="Export file format.", @OA\Schema(type="string", enum={"pdf","xlsx"})),
     *     @OA\Parameter(name="classification_id", in="query", required=false, description="Filter by asset_classifications.id.", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="status", in="query", required=false, description="Filter by asset status.", @OA\Schema(type="string", enum={"Digunakan","Tidak Digunakan","Rusak","Dipinjam"})),
     *     @OA\Parameter(name="location_id", in="query", required=false, description="Filter by asset_locations.id.", @OA\Schema(type="integer")),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Inventory report binary file download",
     *
     *         @OA\MediaType(mediaType="application/pdf", @OA\Schema(type="string", format="binary")),
     *         @OA\MediaType(mediaType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet", @OA\Schema(type="string", format="binary"))
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Role or permission denied", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid filters or export format", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function inventoryReportExport(): void {}

    /**
     * @OA\Schema(
     *     schema="MaintenanceReportResponse",
     *     type="object",
     *     required={"data"},
     *
     *     @OA\Property(property="data", type="object", required={"summary","charts"},
     *         @OA\Property(property="summary", type="object", required={"jumlah_jadwal","jadwal_selesai","presentase_jadwal_selesai"},
     *             @OA\Property(property="jumlah_jadwal", type="integer", minimum=0, description="Total seluruh jadwal occurrence maintenance pada cakupan filter"),
     *             @OA\Property(property="jadwal_selesai", type="integer", minimum=0, description="Total occurrence berstatus selesai"),
     *             @OA\Property(property="presentase_jadwal_selesai", type="number", format="float", minimum=0, maximum=100, description="Persentase penyelesaian: round((jadwal_selesai / jumlah_jadwal) * 100, 2), bernilai 0 jika jumlah_jadwal = 0")
     *         ),
     *         @OA\Property(property="charts", type="object", required={"per_bulan","kondisi_pasca_pemeliharaan","per_petugas"},
     *             @OA\Property(property="per_bulan", type="array", description="Selalu 12 bulan berurutan Jan..Des berdasarkan scheduled_date (bernilai 0 jika kosong)", @OA\Items(type="object", required={"bulan","jumlah"}, @OA\Property(property="bulan", type="string", enum={"Jan","Feb","Mar","Apr","Mei","Jun","Jul","Agu","Sep","Okt","Nov","Des"}), @OA\Property(property="jumlah", type="integer", minimum=0))),
     *             @OA\Property(property="kondisi_pasca_pemeliharaan", type="object", required={"Baik","Rusak Ringan","Rusak Berat"}, description="Distribusi kondisi pasca pemeliharaan khusus dari occurrence berstatus selesai",
     *                 @OA\Property(property="Baik", type="integer", minimum=0),
     *                 @OA\Property(property="Rusak Ringan", type="integer", minimum=0),
     *                 @OA\Property(property="Rusak Berat", type="integer", minimum=0)
     *             ),
     *             @OA\Property(property="per_petugas", type="array", description="Jumlah occurrence selesai per petugas pelaksana, diurutkan terbanyak ke terkecil (tanpa limit)", @OA\Items(type="object", required={"petugas","jumlah"}, @OA\Property(property="petugas", type="string"), @OA\Property(property="jumlah", type="integer", minimum=0)))
     *         )
     *     )
     * )
     */
    public function maintenanceReportSchema(): void {}

    /**
     * @OA\Get(
     *     path="/reports/maintenance",
     *     operationId="getMaintenanceReport",
     *     tags={"Reports"},
     *     summary="Get maintenance report",
     *     description="Requires maintenance-reports-read and super-admin, management, or koordinator-sarpras role. Super admin and management can access all asset classifications; koordinator-sarpras excludes Alat IT at query level. Date range (periode_awal, periode_akhir) filters scheduled_date inclusively. Completion percentage is round((jadwal_selesai / jumlah_jadwal) * 100, 2).",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="periode_awal", in="query", required=false, description="Start date filter for scheduled_date (YYYY-MM-DD).", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="periode_akhir", in="query", required=false, description="End date filter for scheduled_date (YYYY-MM-DD, >= periode_awal when both provided).", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="klasifikasi", in="query", required=false, description="Filter by asset_classifications.id.", @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Maintenance summary and charts", @OA\JsonContent(ref="#/components/schemas/MaintenanceReportResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Role or permission denied", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid filters", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function maintenanceReportIndex(): void {}

    /**
     * @OA\Get(
     *     path="/reports/maintenance/export",
     *     operationId="exportMaintenanceReport",
     *     tags={"Reports"},
     *     summary="Export maintenance report as PDF or XLSX",
     *     description="Requires maintenance-reports-export and super-admin, management, or koordinator-sarpras role. Uses the same base query, filters, and role scope as GET /reports/maintenance. PDF uses dedicated layout (reports.maintenance.pdf) with summary cards, 12-month vertical bar chart SVG, post-maintenance condition donut chart SVG, horizontal officer bars, and page footer; XLSX is multi-sheet (Sheet 1 'Semua Data' + per-classification sheets) with table headers directly on row 1 and No. Inventaris/Kode Aset stored as text strings.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="format", in="query", required=true, description="Export file format.", @OA\Schema(type="string", enum={"pdf","xlsx"})),
     *     @OA\Parameter(name="periode_awal", in="query", required=false, description="Start date filter for scheduled_date (YYYY-MM-DD).", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="periode_akhir", in="query", required=false, description="End date filter for scheduled_date (YYYY-MM-DD, >= periode_awal when both provided).", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="klasifikasi", in="query", required=false, description="Filter by asset_classifications.id.", @OA\Schema(type="integer")),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Maintenance report binary file download",
     *
     *         @OA\MediaType(mediaType="application/pdf", @OA\Schema(type="string", format="binary")),
     *         @OA\MediaType(mediaType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet", @OA\Schema(type="string", format="binary"))
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Role or permission denied", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid filters or export format", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function maintenanceReportExport(): void {}

    /**
     * @OA\Get(
     *     path="/design-requests/{id}",
     *     operationId="getDesignRequest",
     *     tags={"Design Graphic"},
     *     summary="Get graphic design request detail",
     *     description="Visible to its requester, assigned officer, or super-admin. Requires design-requests-read permission.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Design request detail", @OA\JsonContent(ref="#/components/schemas/DesignRequestDetailResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Missing permission or ownership", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=404, description="Design request not found", @OA\JsonContent(ref="#/components/schemas/TicketReadError"))
     * )
     */
    public function designRequestsShow(): void {}

    /**
     * @OA\Get(
     *     path="/design-requests/{id}/history",
     *     operationId="getDesignRequestHistory",
     *     tags={"Design Graphic"},
     *     summary="Get graphic design draft and revision history",
     *     description="Returns a chronological timeline with temporary signed URLs for draft files. Requires design-requests-read permission and access as super-admin, requester, or assigned officer.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Design request history", @OA\JsonContent(ref="#/components/schemas/DesignRequestHistoryResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Missing permission or ownership", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=404, description="Design request not found", @OA\JsonContent(ref="#/components/schemas/TicketReadError"))
     * )
     */
    public function designRequestsHistory(): void {}

    /**
     * @OA\Put(
     *     path="/design-requests/{id}/assignment",
     *     operationId="assignDesignRequest",
     *     tags={"Design Graphic"},
     *     summary="Assign a graphic design request",
     *     description="Only super-admin with design-requests-assign permission may assign a request in status baru to an active petugas-tik with design-drafts-upload permission. Sets priority, assigned officer, assigned_at, and status ditugaskan.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/DesignRequestAssignmentRequest")),
     *
     *     @OA\Response(response=200, description="Design request assigned", @OA\JsonContent(ref="#/components/schemas/DesignRequestAssignmentResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Missing permission or super-admin role", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=404, description="Design request not found", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=409, description="Request is not in status baru", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid priority or officer", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function designRequestsAssign(): void {}

    /**
     * @OA\Post(
     *     path="/design-requests/{id}/rejections",
     *     operationId="rejectDesignRequest",
     *     tags={"Design Graphic"},
     *     summary="Reject a graphic design request",
     *     description="Only super-admin with design-requests-reject permission may reject a request in status baru. Stores the rejection note and changes status to ditolak. Rejected requests cannot be assigned.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/DesignRequestRejectionRequest")),
     *
     *     @OA\Response(response=200, description="Design request rejected", @OA\JsonContent(ref="#/components/schemas/DesignRequestRejectionResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Missing permission or super-admin role", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=404, description="Design request not found", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=409, description="Request is not in status baru", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Missing or invalid rejection note", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function designRequestsReject(): void {}

    /**
     * @OA\Post(
     *     path="/design-requests/{id}/drafts",
     *     operationId="uploadDesignDraft",
     *     tags={"Design Graphic"},
     *     summary="Mengunggah draft",
     *     description="Upload a new design draft file for the design request. Requires design-drafts-upload permission.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Design Request ID",
     *
     *         @OA\Schema(type="integer", minimum=1)
     *     ),
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *
     *             @OA\Schema(
     *                 required={"file"},
     *
     *                 @OA\Property(property="file", type="string", format="binary", description="File draft maksimal 10 MB"),
     *                 @OA\Property(property="notes", type="string", nullable=true, description="Catatan draft")
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=201,
     *         description="Draft desain berhasil diunggah",
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(property="message", type="string", example="Draft desain berhasil diunggah."),
     *             @OA\Property(property="data", ref="#/components/schemas/DesignDraft")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=409, description="Request status changed", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function designWorkflowStoreDraft(): void {}

    /**
     * @OA\Post(
     *     path="/design-requests/{id}/revisions",
     *     operationId="createDesignRevision",
     *     tags={"Design Graphic"},
     *     summary="Mengajukan revisi",
     *     description="Submit a revision note for the latest design draft. Requires design-requests-revise permission.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Design Request ID",
     *
     *         @OA\Schema(type="integer", minimum=1)
     *     ),
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"revision_note"},
     *
     *             @OA\Property(property="revision_note", type="string", example="Perbaiki tata letak teks logo")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=201,
     *         description="Revisi desain berhasil diajukan",
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(property="message", type="string", example="Revisi desain berhasil diajukan."),
     *             @OA\Property(property="data", ref="#/components/schemas/DesignRevision")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=409, description="Request status changed", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function designWorkflowStoreRevision(): void {}

    /**
     * @OA\Post(
     *     path="/design-requests/{id}/approvals",
     *     operationId="approveDesignRequest",
     *     tags={"Design Graphic"},
     *     summary="Menyetujui desain",
     *     description="Approve the design request and mark it as selesai. Requires design-requests-approve permission.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Design Request ID",
     *
     *         @OA\Schema(type="integer", minimum=1)
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Request desain berhasil disetujui",
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(property="message", type="string", example="Request desain berhasil disetujui.")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=404, description="Resource not found", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=409, description="Request status changed", @OA\JsonContent(ref="#/components/schemas/TicketReadError"))
     * )
     */
    public function designWorkflowStoreApproval(): void {}

    /**
     * @OA\Get(
     *     path="/design-requests/{id}/final-file",
     *     operationId="downloadDesignFinalFile",
     *     tags={"Design Graphic"},
     *     summary="Mengunduh file final",
     *     description="Get a temporary signed URL and file metadata when the request is selesai.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Design Request ID",
     *
     *         @OA\Schema(type="integer", minimum=1)
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="URL file final berhasil diambil",
     *
     *         @OA\JsonContent(
     *             required={"final_file_url","file"},
     *
     *             @OA\Property(property="final_file_url", type="string", format="uri", description="Temporary signed URL from the configured filesystem disk", example="https://simple-plan.internal/storage/local/design_drafts/1/final.png?expiration=1790985600&signature=example"),
     *             @OA\Property(property="file", ref="#/components/schemas/DesignReferenceFileMetadata")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=404, description="Resource not found", @OA\JsonContent(ref="#/components/schemas/TicketReadError"))
     * )
     */
    public function designWorkflowDownloadFinal(): void {}

    /**
     * @OA\Get(
     *     path="/tickets/classification-options",
     *     operationId="listTicketClassificationOptions",
     *     tags={"Helpdesk"},
     *     summary="Get ticket classification options",
     *     description="Returns active quality categories and IT tags for TIK, or active Sarpras categories for Sarpras. Requires the tickets-verify permission.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="service", in="query", required=true, description="Ticket service.", @OA\Schema(type="string", enum={"tik","sarpras"}, example="tik")),
     *
     *     @OA\Response(response=200, description="Classification options", @OA\JsonContent(ref="#/components/schemas/ClassificationOptionsResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Missing tickets-verify permission", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid service", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function ticketClassificationOptions(): void {}

    /**
     * @OA\Post(
     *     path="/tickets/{ticket}/classify",
     *     operationId="classifyTicket",
     *     tags={"Helpdesk"},
     *     summary="Classify a new Helpdesk ticket",
     *     description="TIK classification is limited to Super Admin. Sarpras classification is allowed for Super Admin and Koordinator Sarpras. The endpoint retains tickets-verify as its general capability permission.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="ticket", in="path", required=true, description="Internal ticket ID.", @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/ClassifyTicketRequest")),
     *
     *     @OA\Response(response=200, description="Ticket classified", @OA\JsonContent(ref="#/components/schemas/TicketActionResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Actor cannot classify this ticket service", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=404, description="Ticket not found", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=409, description="Ticket state conflict", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid classification data", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function ticketsClassify(): void {}

    /**
     * @OA\Post(
     *     path="/tickets/{ticket}/reject",
     *     operationId="rejectTicket",
     *     tags={"Helpdesk"},
     *     summary="Reject a new Helpdesk ticket",
     *     description="The actor must be allowed to classify the ticket service, the ticket must be new, and the tickets-reject permission is required.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="ticket", in="path", required=true, description="Internal ticket ID.", @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/RejectTicketRequest")),
     *
     *     @OA\Response(response=200, description="Ticket rejected", @OA\JsonContent(ref="#/components/schemas/TicketActionResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Missing tickets-reject permission", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=404, description="Ticket not found", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=409, description="Ticket state conflict", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid rejection data", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function ticketsReject(): void {}

    /**
     * @OA\Get(
     *     path="/tickets/{ticket}/assignee-options",
     *     operationId="getTicketAssigneeOptions",
     *     tags={"Helpdesk"},
     *     summary="Search eligible officers for assignment",
     *     description="Returns active Super Admin or Petugas TIK for a TIK ticket, and active Koordinator Sarpras or Petugas Sarpras for a Sarpras ticket. Search matches name or jabatan. TIK is limited to Super Admin; Sarpras is limited to Koordinator Sarpras. Requires the tickets-assign permission.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="ticket", in="path", required=true, description="Internal ticket ID.", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="search", in="query", required=false, description="Optional name or jabatan search.", @OA\Schema(type="string", maxLength=255)),
     *
     *     @OA\Response(response=200, description="Eligible assignee options", @OA\JsonContent(ref="#/components/schemas/AssigneeOptionCollectionResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Actor cannot assign this ticket service", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=404, description="Ticket not found", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=409, description="Ticket state conflict", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid search query", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function ticketAssigneeOptions(): void {}

    /**
     * @OA\Post(
     *     path="/tickets/{ticket}/assign",
     *     operationId="assignTicket",
     *     tags={"Helpdesk"},
     *     summary="Assign or reassign a ticket officer",
     *     description="TIK assignment is limited to Super Admin and accepts Super Admin or Petugas TIK as assignee. Sarpras assignment is limited to Koordinator Sarpras and accepts Koordinator Sarpras or Petugas Sarpras as assignee. Initial assignment from diklasifikasi requires priority, sets assigned_at and sla_started_at, starts the SLA deadline, and transitions directly to diproses. Reassignment from diproses updates the officer and assigned_at without resetting the first SLA start or deadline. Requires the tickets-assign permission.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="ticket", in="path", required=true, description="Internal ticket ID.", @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/AssignTicketRequest")),
     *
     *     @OA\Response(response=200, description="Officer assigned", @OA\JsonContent(ref="#/components/schemas/TicketActionResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Actor or selected officer is not eligible for this ticket service", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=404, description="Ticket not found", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=409, description="Ticket state conflict", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid assignment data", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function ticketsAssign(): void {}

    /**
     * @OA\Post(
     *     path="/tickets/{ticket}/escalate",
     *     operationId="escalateTicket",
     *     tags={"Helpdesk"},
     *     summary="Escalate a processing ticket",
     *     description="Super Admin may escalate TIK and Sarpras tickets without assignment. Koordinator Sarpras may escalate Sarpras tickets without assignment. Petugas TIK and Petugas Sarpras may only escalate assigned tickets for their respective service. Targets are Manajemen, Vendor, or Tim Terkait. Requires tickets-handle permission.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="ticket", in="path", required=true, description="Internal ticket ID.", @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"target", "notes"},
     *
     *         @OA\Property(property="target", type="string", enum={"Manajemen","Vendor","Tim Terkait"}, example="Manajemen"),
     *         @OA\Property(property="notes", type="string", example="Butuh persetujuan anggaran pergantian sparepart.")
     *     )),
     *
     *     @OA\Response(response=200, description="Ticket escalated", @OA\JsonContent(ref="#/components/schemas/TicketActionResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Missing permission or actor is outside the allowed service and assignment scope", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=404, description="Ticket not found", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid escalation data", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function ticketsEscalate(): void {}

    /**
     * @OA\Post(
     *     path="/tickets/{ticket}/de-escalate",
     *     operationId="deEscalateTicket",
     *     tags={"Helpdesk"},
     *     summary="Menarik kembali tiket dari status eskalasi (De-escalate)",
     *     description="Hanya petugas yang ditugaskan dengan permission tickets-handle yang dapat melakukan ini.",
     *     security={{"sanctum": {}}},
     *
     *     @OA\Parameter(
     *         name="ticket",
     *         in="path",
     *         required=true,
     *         description="ID dari tiket",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\Parameter(
     *         name="Accept",
     *         in="header",
     *         required=true,
     *         description="Wajib diisi application/json agar tidak ter-redirect ke rute login",
     *
     *         @OA\Schema(type="string", default="application/json")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Berhasil ditarik"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated - Token tidak valid atau tidak dikirim"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Missing permission or wrong officer",
     *
     *         @OA\JsonContent(ref="#/components/schemas/TicketReadError")
     *     ),
     *
     *     @OA\Response(
     *         response=404,
     *         description="Ticket not found",
     *
     *         @OA\JsonContent(ref="#/components/schemas/TicketReadError")
     *     ),
     *
     *     @OA\Response(
     *         response=409,
     *         description="Ticket state conflict",
     *
     *         @OA\JsonContent(ref="#/components/schemas/TicketReadError")
     *     )
     * )
     */
    public function ticketsDeEscalate(): void {}

    /**
     * @OA\Post(
     *     path="/tickets/{ticket}/handlings",
     *     operationId="createTicketHandling",
     *     tags={"Helpdesk"},
     *     summary="Add ticket handling history",
     *     description="Super Admin may handle TIK and Sarpras tickets without assignment. Koordinator Sarpras may handle Sarpras tickets without assignment. Petugas TIK and Petugas Sarpras may only handle tickets currently assigned to them for their respective service. A diproses ticket can remain diproses without status history or become terselesaikan with status history. tickets.completed_at uses the manually supplied completed_at value. Handling never recalculates SLA. Requires the tickets-handle permission.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="ticket", in="path", required=true, description="Internal ticket ID.", @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="multipart/form-data", @OA\Schema(ref="#/components/schemas/CreateTicketHandlingRequest"))),
     *
     *     @OA\Response(response=200, description="Ticket handling history stored", @OA\JsonContent(ref="#/components/schemas/TicketActionResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Missing tickets-handle permission or actor is outside the allowed service and assignment scope", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=404, description="Ticket not found", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=409, description="Ticket state conflict", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=422, description="Invalid handling data", @OA\JsonContent(ref="#/components/schemas/ValidationError"))
     * )
     */
    public function ticketHandlingsStore(): void {}

    /**
     * @OA\Post(
     *     path="/tickets/{ticket}/verify",
     *     operationId="verifyTicketResolution",
     *     tags={"Helpdesk"},
     *     summary="Verify a completed ticket and close it",
     *     description="Only the ticket reporter may verify a terselesaikan ticket. Verification transitions directly to ditutup, records closed_at, and creates status history without using terverifikasi.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="ticket", in="path", required=true, description="Internal ticket ID.", @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"is_approved"},
     *
     *         @OA\Property(property="is_approved", type="boolean", example=true),
     *         @OA\Property(property="keterangan_kendala", type="string", nullable=true, example="Masalah jaringan masih berlanjut.")
     *     )),
     *
     *     @OA\Response(response=200, description="Ticket resolution verified and closed", @OA\JsonContent(ref="#/components/schemas/TicketActionResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Actor is not the ticket reporter", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=404, description="Ticket not found", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=409, description="Ticket is not completed", @OA\JsonContent(ref="#/components/schemas/TicketReadError"))
     * )
     */
    public function ticketVerifyResolution(): void {}

    /**
     * @OA\Get(
     *     path="/tickets/{ticket}",
     *     operationId="showTicket",
     *     tags={"Helpdesk"},
     *     summary="Show a Helpdesk ticket",
     *     description="Requires the tickets-access permission.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="ticket", in="path", required=true, description="Internal ticket ID.", @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Ticket detail", @OA\JsonContent(ref="#/components/schemas/TicketReadResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=403, description="Missing tickets-access permission", @OA\JsonContent(ref="#/components/schemas/TicketReadError")),
     *     @OA\Response(response=404, description="Ticket not found", @OA\JsonContent(ref="#/components/schemas/TicketReadError"))
     * )
     */
    public function ticketShow(): void {}

    /**
     * @OA\Get(
     *     path="/asset-classifications",
     *     tags={"Inventory - Master Data"},
     *     summary="List asset classifications",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="search", in="query", required=false, description="Live search by name or code", @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, description="Items per page", @OA\Schema(type="integer", default=15)),
     *
     *     @OA\Response(response=200, description="Successful operation")
     * )
     */
    public function assetClassificationsIndex(): void {}

    /**
     * @OA\Post(
     *     path="/asset-classifications",
     *     tags={"Inventory - Master Data"},
     *     summary="Create asset classification",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *
     *         @OA\Property(property="name", type="string")
     *     )),
     *
     *     @OA\Response(response=201, description="Created")
     * )
     */
    public function assetClassificationsStore(): void {}

    /**
     * @OA\Get(
     *     path="/asset-classifications/{id}",
     *     tags={"Inventory - Master Data"},
     *     summary="Get asset classification",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Successful operation")
     * )
     */
    public function assetClassificationsShow(): void {}

    /**
     * @OA\Put(
     *     path="/asset-classifications/{id}",
     *     tags={"Inventory - Master Data"},
     *     summary="Update asset classification",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *
     *         @OA\Property(property="name", type="string")
     *     )),
     *
     *     @OA\Response(response=200, description="Updated")
     * )
     */
    public function assetClassificationsUpdate(): void {}

    /**
     * @OA\Get(
     *     path="/asset-locations",
     *     tags={"Inventory - Master Data"},
     *     summary="List asset locations",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="search", in="query", required=false, description="Live search by name or code", @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, description="Items per page", @OA\Schema(type="integer", default=15)),
     *     @OA\Parameter(name="page", in="query", required=false, description="Page number", @OA\Schema(type="integer", default=1)),
     *
     *     @OA\Response(response=200, description="Successful operation")
     * )
     */
    public function assetLocationsIndex(): void {}

    /**
     * @OA\Post(
     *     path="/asset-locations",
     *     tags={"Inventory - Master Data"},
     *     summary="Create asset location",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *
     *         @OA\Property(property="name", type="string")
     *     )),
     *
     *     @OA\Response(response=201, description="Created")
     * )
     */
    public function assetLocationsStore(): void {}

    /**
     * @OA\Get(
     *     path="/asset-locations/{id}",
     *     tags={"Inventory - Master Data"},
     *     summary="Get asset location",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Successful operation")
     * )
     */
    public function assetLocationsShow(): void {}

    /**
     * @OA\Put(
     *     path="/asset-locations/{id}",
     *     tags={"Inventory - Master Data"},
     *     summary="Update asset location",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *
     *         @OA\Property(property="name", type="string")
     *     )),
     *
     *     @OA\Response(response=200, description="Updated")
     * )
     */
    public function assetLocationsUpdate(): void {}

    /**
     * @OA\Get(
     *     path="/asset-items",
     *     tags={"Inventory - Master Data"},
     *     summary="List asset items",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="search", in="query", required=false, description="Live search by name or code", @OA\Schema(type="string")),
     *     @OA\Parameter(name="location_id", in="query", required=false, description="Only items used by active assets at this location", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="per_page", in="query", required=false, description="Items per page", @OA\Schema(type="integer", default=15)),
     *     @OA\Parameter(name="page", in="query", required=false, description="Page number", @OA\Schema(type="integer", default=1)),
     *
     *     @OA\Response(response=200, description="Successful operation"),
     *     @OA\Response(response=422, description="Invalid location_id")
     * )
     */
    public function assetItemsIndex(): void {}

    /**
     * @OA\Post(
     *     path="/asset-items",
     *     tags={"Inventory - Master Data"},
     *     summary="Create asset item",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"asset_classification_id", "name"},
     *
     *         @OA\Property(property="asset_classification_id", type="integer", example=1),
     *         @OA\Property(property="name", type="string", example="Tensimeter Digital")
     *     )),
     *
     *     @OA\Response(response=201, description="Created")
     * )
     */
    public function assetItemsStore(): void {}

    /**
     * @OA\Get(
     *     path="/asset-items/{id}",
     *     tags={"Inventory - Master Data"},
     *     summary="Get asset item",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Successful operation")
     * )
     */
    public function assetItemsShow(): void {}

    /**
     * @OA\Put(
     *     path="/asset-items/{id}",
     *     tags={"Inventory - Master Data"},
     *     summary="Update asset item",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *
     *         @OA\Property(property="name", type="string")
     *     )),
     *
     *     @OA\Response(response=200, description="Updated")
     * )
     */
    public function assetItemsUpdate(): void {}

    /**
     * @OA\Get(
     *     path="/assets/generate-number",
     *     tags={"Inventory - Assets"},
     *     summary="Preview asset code generation",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="asset_classification_id", in="query", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="asset_location_id", in="query", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="asset_item_id", in="query", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="year", in="query", required=true, description="Purchase year", @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Preview code")
     * )
     */
    public function assetsGenerateNumber(): void {}

    /**
     * @OA\Get(
     *     path="/assets",
     *     tags={"Inventory - Assets"},
     *     summary="List assets",
     *     description="Filters are optional and combined with AND before pagination. Assets are ordered by descending ID. A true moved_last_3_months value requires a location change in the last three months; false does not restrict results.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="search", in="query", required=false, description="Live search by asset_uid, full code, serial number, brand, model_specification, detail_item, location_detail, notes, item name, location name, or classification name", @OA\Schema(type="string")),
     *     @OA\Parameter(name="asset_classification_id", in="query", required=false, description="Filter by classification ID", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="asset_type", in="query", required=false, description="TIK for Alat IT classification; Sarpras for all others", @OA\Schema(type="string", enum={"TIK", "Sarpras"})),
     *     @OA\Parameter(name="asset_location_id", in="query", required=false, description="Filter by location ID", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="asset_item_id", in="query", required=false, description="Filter by item ID", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="item_id", in="query", required=false, description="Alias of asset_item_id", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="status", in="query", required=false, description="Filter by asset status", @OA\Schema(type="string", enum={"Digunakan", "Tidak Digunakan", "Rusak", "Dipinjam"})),
     *     @OA\Parameter(name="condition", in="query", required=false, description="Filter by asset condition", @OA\Schema(type="string", enum={"Baik", "Rusak Ringan", "Rusak Berat"})),
     *     @OA\Parameter(name="purchase_year", in="query", required=false, description="Filter by purchase year", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="year", in="query", required=false, description="Alias of purchase_year", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="moved_last_3_months", in="query", required=false, description="When true, require a location change history from the last three months", @OA\Schema(type="boolean")),
     *     @OA\Parameter(name="per_page", in="query", required=false, description="Items per page (max 100)", @OA\Schema(type="integer", default=15)),
     *     @OA\Parameter(name="page", in="query", required=false, description="Page number", @OA\Schema(type="integer", default=1)),
     *
     *     @OA\Response(response=200, description="Paginated assets"),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Inventory access forbidden"),
     *     @OA\Response(response=422, description="Invalid filter value")
     * )
     */
    public function assetsIndex(): void {}

    /**
     * @OA\Post(
     *     path="/assets",
     *     tags={"Inventory - Assets"},
     *     summary="Create asset",
     *     description="Hanya dapat diakses oleh Super Admin dan Koordinator Sarpras.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="multipart/form-data", @OA\Schema(
     *
     *         @OA\Property(property="asset_classification_id", type="integer"),
     *         @OA\Property(property="asset_location_id", type="integer"),
     *         @OA\Property(property="asset_item_id", type="integer"),
     *         @OA\Property(property="purchase_year", type="integer", nullable=true),
     *         @OA\Property(property="serial_number", type="string", nullable=true, maxLength=255),
     *         @OA\Property(property="brand", type="string", nullable=true, maxLength=255),
     *         @OA\Property(property="model_specification", type="string", nullable=true, maxLength=255),
     *         @OA\Property(property="detail_item", type="string", nullable=true, maxLength=255, example="Lab"),
     *         @OA\Property(property="location_detail", type="string", nullable=true, maxLength=255),
     *         @OA\Property(property="status", type="string", enum={"Digunakan", "Tidak Digunakan", "Rusak", "Dipinjam"}),
     *         @OA\Property(property="condition", type="string", enum={"Baik", "Rusak Ringan", "Rusak Berat"}),
     *         @OA\Property(property="warranty_until", type="string", format="date", nullable=true),
     *         @OA\Property(property="notes", type="string", nullable=true),
     *         @OA\Property(property="calibration_document", type="string", format="binary", nullable=true),
     *         @OA\Property(property="invoice_document", type="string", format="binary", nullable=true)
     *     ))),
     *
     *     @OA\Response(
     *         response=201,
     *         description="Created",
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(property="data", ref="#/components/schemas/Asset"),
     *             @OA\Property(property="message", type="string", example="Asset created successfully.")
     *         )
     *     )
     * )
     */
    public function assetsStore(): void {}

    /**
     * @OA\Get(
     *     path="/assets/{asset}",
     *     tags={"Inventory - Assets"},
     *     summary="Get asset",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="asset", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Asset details",
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(property="data", ref="#/components/schemas/Asset")
     *         )
     *     )
     * )
     */
    public function assetsShow(): void {}

    /**
     * @OA\Post(
     *     path="/assets/{asset}",
     *     tags={"Inventory - Assets"},
     *     summary="Update asset",
     *     description="Update asset details (supports multipart/form-data and partial update). Uses POST with method spoofing _method=PUT.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="asset", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=false, @OA\MediaType(mediaType="multipart/form-data", @OA\Schema(
     *
     *         @OA\Property(property="_method", type="string", enum={"PUT"}, default="PUT", description="Method spoofing for PUT multipart"),
     *         @OA\Property(property="asset_classification_id", type="integer", nullable=true),
     *         @OA\Property(property="asset_location_id", type="integer", nullable=true),
     *         @OA\Property(property="asset_item_id", type="integer", nullable=true),
     *         @OA\Property(property="purchase_year", type="integer", nullable=true),
     *         @OA\Property(property="serial_number", type="string", nullable=true, maxLength=255),
     *         @OA\Property(property="brand", type="string", nullable=true, maxLength=255),
     *         @OA\Property(property="model_specification", type="string", nullable=true, maxLength=255),
     *         @OA\Property(property="detail_item", type="string", nullable=true, maxLength=255, example="Lab"),
     *         @OA\Property(property="location_detail", type="string", nullable=true, maxLength=255),
     *         @OA\Property(property="status", type="string", enum={"Digunakan", "Tidak Digunakan", "Rusak", "Dipinjam"}, nullable=true),
     *         @OA\Property(property="condition", type="string", enum={"Baik", "Rusak Ringan", "Rusak Berat"}, nullable=true),
     *         @OA\Property(property="warranty_until", type="string", format="date", nullable=true),
     *         @OA\Property(property="notes", type="string", nullable=true),
     *         @OA\Property(property="calibration_document", type="string", format="binary", nullable=true),
     *         @OA\Property(property="invoice_document", type="string", format="binary", nullable=true)
     *     ))),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Updated",
     *
     *         @OA\JsonContent(
     *
     *             @OA\Property(property="data", ref="#/components/schemas/Asset"),
     *             @OA\Property(property="message", type="string", example="Asset updated successfully.")
     *         )
     *     )
     * )
     */
    public function assetsUpdate(): void {}

    /**
     * @OA\Delete(
     *     path="/assets/{asset}",
     *     tags={"Inventory - Assets"},
     *     summary="Delete asset",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="asset", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Deleted")
     * )
     */
    public function assetsDestroy(): void {}

    /**
     * @OA\Get(
     *     path="/assets/{asset}/qr",
     *     operationId="getAssetQrCode",
     *     tags={"Inventory - QrCode Label"},
     *     summary="Generate Asset QR Code",
     *     description="Generates an SVG QR code containing {FRONTEND_URL}/helpdesk/inventory-detail?uid={asset_uid}.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="asset",
     *         in="path",
     *         required=true,
     *         description="Unique asset ID (assets.id)",
     *
     *         @OA\Schema(
     *             type="integer",
     *             example=1
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Asset QR code generated successfully",
     *
     *         @OA\MediaType(
     *             mediaType="image/svg+xml",
     *
     *             @OA\Schema(
     *                 type="string",
     *                 format="binary"
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden. You do not have permission to access this asset."
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Asset not found"
     *     )
     * )
     */
    public function assetsQrCodeShow(): void {}

    /**
     * @OA\Get(
     *     path="/assets/uid/{uid}",
     *     operationId="getAssetByUid",
     *     tags={"Inventory - QrCode Label"},
     *     summary="Get Asset by UID After QR Scan",
     *     description="Finds an asset by its permanent UID. Classification is TIK for Alat IT and SARPRAS otherwise. Detail location comes from assets.location_detail.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="uid", in="path", required=true, description="Permanent asset UID", @OA\Schema(type="string", minLength=26, maxLength=26)),
     *
     *     @OA\Response(response=200, description="Asset found", @OA\JsonContent(
     *
     *         @OA\Property(property="data", type="object",
     *             @OA\Property(property="id", type="integer"),
     *             @OA\Property(property="uid", type="string"),
     *             @OA\Property(property="classification", type="string", enum={"TIK", "SARPRAS"}),
     *             @OA\Property(property="asset_code", type="string", nullable=true),
     *             @OA\Property(property="location", type="string", nullable=true),
     *             @OA\Property(property="detail_location", type="string", nullable=true),
     *             @OA\Property(property="name", type="string", nullable=true),
     *             @OA\Property(property="detail_name", type="string", nullable=true),
     *             @OA\Property(property="brand", type="string", nullable=true),
     *             @OA\Property(property="status", type="string")
     *         )
     *     )),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Asset access forbidden"),
     *     @OA\Response(response=404, description="Asset UID not found")
     * )
     */
    public function assetsShowByUid(): void {}

    /**
     * @OA\Get(
     *     path="/assets/{asset}/label",
     *     operationId="getAssetLabel",
     *     tags={"Inventory - QrCode Label"},
     *     summary="Get Asset Label",
     *     description="Generates a label with the RS Citra Husada letterhead, inventory number, name (asset_items.name followed by assets.detail_item when present), location, condition, and permanent UID QR code. Supports HTML, PNG, and PDF formats.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(
     *         name="asset",
     *         in="path",
     *         required=true,
     *         description="Unique asset ID",
     *
     *         @OA\Schema(
     *             type="integer",
     *             example=1
     *         )
     *     ),
     *
     *     @OA\Parameter(
     *         name="format",
     *         in="query",
     *         required=false,
     *         description="Label output format. Defaults to HTML.",
     *
     *         @OA\Schema(
     *             type="string",
     *             enum={"html", "png", "pdf"},
     *             default="html"
     *         )
     *     ),
     *
     *    @OA\Parameter(
     *        name="width_mm",
     *        in="query",
     *        required=false,
     *        description="Label width in millimeters.",
     *
     *        @OA\Schema(
     *            type="number",
     *            format="float",
     *            minimum=50,
     *            maximum=150,
     *            default=50,
     *            example=50
     *        )
     *    ),
     *
     *    @OA\Parameter(
     *        name="height_mm",
     *        in="query",
     *        required=false,
     *        description="Label height in millimeters.",
     *
     *        @OA\Schema(
     *            type="number",
     *            format="float",
     *            minimum=25,
     *            maximum=100,
     *            default=60,
     *            example=60
     *        )
     *    ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Asset label generated successfully",
     *
     *         @OA\MediaType(
     *             mediaType="text/html",
     *
     *             @OA\Schema(type="string")
     *         ),
     *
     *         @OA\MediaType(
     *             mediaType="image/png",
     *
     *             @OA\Schema(
     *                 type="string",
     *                 format="binary"
     *             )
     *         ),
     *
     *         @OA\MediaType(
     *             mediaType="application/pdf",
     *
     *             @OA\Schema(
     *                 type="string",
     *                 format="binary"
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Asset not found"
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Invalid label format"
     *     )
     * )
     */
    public function assetLabelShow(): void {}

    /**
     * @OA\Post(
     *     path="/asset-label-exports",
     *     operationId="exportAssetLabels",
     *     tags={"Inventory - QrCode Label"},
     *     summary="Export inventory labels as a PDF",
     *     description="Generates one PDF synchronously with one label per page. Each page uses width_mm by height_mm and zero margins. Selected mode follows asset_ids order; omitting selection_mode keeps legacy selected behavior. All_filtered mode reapplies list filters without pagination and orders labels by descending asset ID. Only coded Inventory assets can be printed. Each asset requires printLabel authorization.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         oneOf={
     *
     *             @OA\Schema(required={"asset_ids", "width_mm", "height_mm"},
     *
     *                 @OA\Property(property="selection_mode", type="string", enum={"selected"}, default="selected"),
     *                 @OA\Property(property="asset_ids", type="array", minItems=1, uniqueItems=true, @OA\Items(type="integer", minimum=1), example={1,2,3}),
     *                 @OA\Property(property="width_mm", type="number", format="float", minimum=50, maximum=150, example=50),
     *                 @OA\Property(property="height_mm", type="number", format="float", minimum=25, maximum=100, example=60)
     *             ),
     *
     *             @OA\Schema(required={"selection_mode", "filters", "width_mm", "height_mm"},
     *
     *                 @OA\Property(property="selection_mode", type="string", enum={"all_filtered"}),
     *                 @OA\Property(property="filters", type="object", description="Same filters as GET /assets; page and per_page are accepted but ignored",
     *                     @OA\Property(property="search", type="string"),
     *                     @OA\Property(property="location_id", type="integer"),
     *                     @OA\Property(property="classification_id", type="integer"),
     *                     @OA\Property(property="status", type="string", enum={"Digunakan", "Tidak Digunakan", "Rusak", "Dipinjam"}),
     *                     @OA\Property(property="moved_last_3_months", type="boolean"),
     *                     @OA\Property(property="asset_location_id", type="integer", description="Alias of location_id"),
     *                     @OA\Property(property="asset_classification_id", type="integer", description="Alias of classification_id"),
     *                     @OA\Property(property="asset_item_id", type="integer"),
     *                     @OA\Property(property="condition", type="string", enum={"Baik", "Rusak Ringan", "Rusak Berat"}),
     *                     @OA\Property(property="purchase_year", type="integer"),
     *                     @OA\Property(property="year", type="integer", description="Alias of purchase_year"),
     *                     @OA\Property(property="page", type="integer", description="Ignored for export"),
     *                     @OA\Property(property="per_page", type="integer", description="Ignored for export")
     *                 ),
     *                 @OA\Property(property="width_mm", type="number", format="float", minimum=50, maximum=150, example=50),
     *                 @OA\Property(property="height_mm", type="number", format="float", minimum=25, maximum=100, example=60)
     *             )
     *         }
     *     )),
     *
     *     @OA\Response(response=200, description="PDF containing one selected label per page", @OA\MediaType(mediaType="application/pdf", @OA\Schema(type="string", format="binary"))),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Printing at least one selected asset is forbidden"),
     *     @OA\Response(response=422, description="Invalid selection, filters, dimensions, or no printable assets matched")
     * )
     */
    public function assetLabelExportsStore(): void {}

    /**
     * @OA\Get(
     *     path="/asset-maintenances",
     *     operationId="listAssetMaintenances",
     *     tags={"Asset Maintenance"},
     *     summary="Retrieve a list of asset maintenance schedules.",
     *     description="Retrieve a paginated list of asset maintenance schedules. Supports search and filtering by date range, status, and active state.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer", minimum=1, default=1)),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", minimum=1, maximum=100, default=15)),
     *     @OA\Parameter(name="search", in="query", required=false, description="Search by inventory code (full_code), item name (assetItem.name), officer name, or maintenance type", @OA\Schema(type="string")),
     *     @OA\Parameter(name="date_from", in="query", required=false, description="Start date limit for maintenance schedule (YYYY-MM-DD)", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="date_to", in="query", required=false, description="End date limit for maintenance schedule (YYYY-MM-DD)", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="status", in="query", required=false, description="Maintenance status", @OA\Schema(type="string", enum={"terjadwal", "selesai", "terlambat"})),
     *     @OA\Parameter(name="maintenance_type", in="query", required=false, description="Filter by maintenance type", @OA\Schema(type="string")),
     *     @OA\Parameter(name="assigned_officer_id", in="query", required=false, description="Filter by assigned officer ID", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="is_active", in="query", required=false, description="Filter schedule active status", @OA\Schema(type="boolean")),
     *
     *     @OA\Response(response=200, description="Asset maintenance schedules retrieved successfully"),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function assetMaintenancesIndex(): void {}

    /**
     * @OA\Post(
     *     path="/asset-maintenances",
     *     operationId="createAssetMaintenance",
     *     tags={"Asset Maintenance"},
     *     summary="Create a new asset maintenance schedule.",
     *     description="Superadmin manages IT and Sarpras assets & assigns matching officers (petugas-tik for Alat IT, petugas-sarpras for Sarpras). Sarpras Coordinator manages Sarpras assets & assigns Sarpras Officers.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"asset_code_id", "assigned_officer_id", "maintenance_type", "period", "next_scheduled_date"},
     *
     *         @OA\Property(property="asset_code_id", type="integer", example=1, description="Physical asset code ID"),
     *         @OA\Property(property="assigned_officer_id", type="integer", example=3, description="Assigned officer ID (IT Officer / Sarpras Officer)"),
     *         @OA\Property(property="maintenance_type", type="string", example="Routine Cleaning and Inspection", description="Maintenance type"),
     *         @OA\Property(property="period", type="string", enum={"weekly", "monthly", "quarterly", "semiannually", "yearly"}, example="monthly", description="Recurring maintenance period"),
     *         @OA\Property(property="next_scheduled_date", type="string", format="date", example="2026-11-01", description="First scheduled maintenance date (minimum today)")
     *     )),
     *
     *     @OA\Response(response=201, description="Asset maintenance schedule created successfully"),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function assetMaintenancesStore(): void {}

    /**
     * @OA\Get(
     *     path="/asset-maintenances/{id}",
     *     operationId="showAssetMaintenance",
     *     tags={"Asset Maintenance"},
     *     summary="Retrieve details of a specific asset maintenance schedule.",
     *     description="Retrieve details of a maintenance schedule along with relations (asset, officer, creator, and execution logs).",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, description="Maintenance schedule ID", @OA\Schema(type="integer")),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Asset maintenance schedule details",
     *
     *         @OA\JsonContent(
     *             required={"data"},
     *
     *             @OA\Property(property="data", ref="#/components/schemas/AssetMaintenanceDetail")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Maintenance schedule not found")
     * )
     */
    public function assetMaintenancesShow(): void {}

    /**
     * @OA\Put(
     *     path="/asset-maintenances/{id}",
     *     operationId="updateAssetMaintenance",
     *     tags={"Asset Maintenance"},
     *     summary="Update an existing asset maintenance schedule.",
     *     description="Update allowed fields (maintenance_type, period, next_scheduled_date, assigned_officer_id, is_active). Validates that the new assigned officer matches the asset classification.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, description="Maintenance schedule ID", @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *
     *         @OA\Property(property="maintenance_type", type="string", example="Component Check and Calibration", description="Maintenance type"),
     *         @OA\Property(property="period", type="string", enum={"weekly", "monthly", "quarterly", "semiannually", "yearly"}, example="quarterly", description="Maintenance period"),
     *         @OA\Property(property="next_scheduled_date", type="string", format="date", example="2026-12-01", description="Next scheduled maintenance date"),
     *         @OA\Property(property="assigned_officer_id", type="integer", example=4, description="New assigned officer ID"),
     *         @OA\Property(property="is_active", type="boolean", example=true, description="Active status of the maintenance schedule")
     *     )),
     *
     *     @OA\Response(response=200, description="Asset maintenance schedule updated successfully"),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Maintenance schedule not found"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function assetMaintenancesUpdate(): void {}

    /**
     * @OA\Post(
     *     path="/asset-maintenances/{id}/logs",
     *     operationId="submitAssetMaintenanceLog",
     *     tags={"Asset Maintenance"},
     *     summary="Submit an execution log for an asset maintenance schedule.",
     *     description="Submit maintenance execution log by the assigned officer. Supports proof photo upload. Next scheduled date is automatically recalculated from the previous schedule date.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, description="Maintenance schedule ID", @OA\Schema(type="integer")),
     *
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="multipart/form-data", @OA\Schema(
     *         required={"work_description", "maintenance_result", "post_maintenance_condition", "started_at", "completed_at"},
     *
     *         @OA\Property(property="work_description", type="string", example="Pembersihan komponen debu dan penggantian thermal paste"),
     *         @OA\Property(property="maintenance_result", type="string", example="Suhu normal kembali dan perangkat berfungsi stabil"),
     *         @OA\Property(property="post_maintenance_condition", type="string", enum={"Baik", "Rusak Ringan", "Rusak Berat"}, example="Baik"),
     *         @OA\Property(property="started_at", type="string", format="date-time", example="2026-10-28T09:00:00+07:00", description="Wajib ISO 8601 dengan offset"),
     *         @OA\Property(property="completed_at", type="string", format="date-time", example="2026-10-28T10:30:00+07:00", description="ISO 8601 dengan offset; harus sama atau setelah started_at"),
     *         @OA\Property(property="photo", type="string", format="binary", description="Maintenance proof photo (JPG/PNG, max 5MB)")
     *     ))),
     *
     *     @OA\Response(
     *         response=201,
     *         description="Maintenance log recorded successfully and next schedule has been updated",
     *
     *         @OA\JsonContent(
     *             required={"data","message"},
     *
     *             @OA\Property(property="data", ref="#/components/schemas/AssetMaintenanceLog"),
     *             @OA\Property(property="message", type="string", example="Log pemeliharaan berhasil dicatat dan jadwal berikutnya telah diperbarui.")
     *         )
     *     ),
     *
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Only the assigned officer can submit a maintenance log"),
     *     @OA\Response(response=404, description="Maintenance schedule not found"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function assetMaintenanceLogsStore(): void {}
}
