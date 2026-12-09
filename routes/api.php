<?php

use App\Http\Controllers\Api\V1\AssetClassificationController;
use App\Http\Controllers\Api\V1\AssetController;
use App\Http\Controllers\Api\V1\AssetItemController;
use App\Http\Controllers\Api\V1\AssetLabelController;
use App\Http\Controllers\Api\V1\AssetLabelExportController;
use App\Http\Controllers\Api\V1\AssetLocationController;
use App\Http\Controllers\Api\V1\AssetMaintenanceController;
use App\Http\Controllers\Api\V1\AssetMaintenanceLogController;
use App\Http\Controllers\Api\V1\AssetQrCodeController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\ExtendedAuthController;
use App\Http\Controllers\Api\V1\Auth\SsoController;
use App\Http\Controllers\Api\V1\BackupController;
use App\Http\Controllers\Api\V1\BackupSettingController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DesignGraphicReportController;
use App\Http\Controllers\Api\V1\DesignReportController;
use App\Http\Controllers\Api\V1\DesignRequestController;
use App\Http\Controllers\Api\V1\DesignWorkflowController;
use App\Http\Controllers\Api\V1\ExampleLiveController;
use App\Http\Controllers\Api\V1\HelpdeskReportController;
use App\Http\Controllers\Api\V1\ImpersonationController;
use App\Http\Controllers\Api\V1\InventoryReportController;
use App\Http\Controllers\Api\V1\MaintenanceReportController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\RestoreController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\TicketController;
use App\Http\Controllers\Api\V1\TicketEscalationController;
use App\Http\Controllers\Api\V1\TicketHandlingController;
use App\Http\Controllers\Api\V1\TicketVerificationController;
use App\Http\Controllers\Api\V1\UnitController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::post('auth/login', [AuthController::class, 'login'])->name('auth.login');
    Route::post('auth/register', [ExtendedAuthController::class, 'register'])->name('auth.register');
    Route::post('auth/forgot-password', [ExtendedAuthController::class, 'forgotPassword'])->name('auth.forgot-password');
    Route::post('auth/reset-password', [ExtendedAuthController::class, 'resetPassword'])->name('auth.reset-password');

    Route::get('auth/sso/config', [SsoController::class, 'config'])->name('auth.sso.config');
    Route::get('auth/sso/login', [SsoController::class, 'login'])->name('auth.sso.login');
    Route::get('auth/sso/callback', [SsoController::class, 'callback'])->name('auth.sso.callback');
    Route::post('auth/sso/exchange', [SsoController::class, 'exchange'])->name('auth.sso.exchange');

    Route::get('auth/email/verify/{id}/{hash}', [ExtendedAuthController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('auth.email.verify');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('auth/email/verification-notification', [ExtendedAuthController::class, 'sendVerificationEmail'])
            ->middleware('throttle:6,1')
            ->name('auth.email.verification-notification');
        Route::post('auth/confirm-password', [ExtendedAuthController::class, 'confirmPassword'])
            ->name('auth.confirm-password');

        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
        Route::get('dashboard/live-stats', [DashboardController::class, 'liveStats'])->name('dashboard.live-stats');

        Route::get('example-live', [ExampleLiveController::class, 'index'])
            ->middleware('permission:dashboard-access')
            ->name('example-live.index');
        Route::get('example-live/real-market', [ExampleLiveController::class, 'realMarketData'])
            ->middleware('permission:dashboard-access')
            ->name('example-live.market');
        Route::post('example-live/start', [ExampleLiveController::class, 'startJob'])
            ->middleware('permission:dashboard-access')
            ->name('example-live.start');
        Route::get('example-live/status/{taskId}', [ExampleLiveController::class, 'checkStatus'])
            ->middleware('permission:dashboard-access')
            ->name('example-live.status');

        Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
        Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::patch('notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

        Route::get('assets/generate-number', [AssetController::class, 'previewCode'])
            ->middleware('permission:assets-create')
            ->name('assets.generate-number');
        Route::get('assets/search', [AssetController::class, 'search'])
            ->middleware('permission:tickets-create')
            ->name('assets.search');
        Route::get('assets/uid/{uid}', [AssetController::class, 'showByUid'])
            ->middleware('permission:assets-read')
            ->name('assets.show-by-uid');
        Route::get('assets', [AssetController::class, 'index'])
            ->middleware('permission:assets-read')
            ->name('assets.index');
        Route::post('assets', [AssetController::class, 'store'])
            ->middleware('permission:assets-create')
            ->name('assets.store');
        Route::get('assets/{asset}', [AssetController::class, 'show'])
            ->middleware('permission:assets-read')
            ->name('assets.show');
        Route::match(['put', 'patch'], 'assets/{asset}', [AssetController::class, 'update'])
            ->middleware('permission:assets-update')
            ->name('assets.update');
        Route::post('assets/{asset}', [AssetController::class, 'update'])
            ->middleware('permission:assets-update')
            ->name('assets.update.post');
        Route::delete('assets/{asset}', [AssetController::class, 'destroy'])
            ->middleware('permission:assets-delete')
            ->name('assets.destroy');

        Route::middleware('permission:asset-masters-read')->group(function (): void {
            Route::get('asset-classifications', [AssetClassificationController::class, 'index'])->name('asset-classifications.index');
            Route::get('asset-classifications/{asset_classification}', [AssetClassificationController::class, 'show'])->name('asset-classifications.show');
            Route::get('asset-locations', [AssetLocationController::class, 'index'])->name('asset-locations.index');
            Route::get('asset-locations/{asset_location}', [AssetLocationController::class, 'show'])->name('asset-locations.show');
            Route::get('asset-items', [AssetItemController::class, 'index'])->name('asset-items.index');
            Route::get('asset-items/{asset_item}', [AssetItemController::class, 'show'])->name('asset-items.show');
        });

        Route::middleware('permission:asset-masters-manage')->group(function (): void {
            Route::apiResource('asset-classifications', AssetClassificationController::class)->only(['store', 'update']);
            Route::apiResource('asset-locations', AssetLocationController::class)->only(['store', 'update']);
            Route::apiResource('asset-items', AssetItemController::class)->only(['store', 'update']);
        });

        Route::get('/assets/{asset}/qr', [AssetQrCodeController::class, 'show'])
            ->middleware('permission:assets-read')
            ->name('assets.qr');
        Route::get('/assets/{asset}/label', [AssetLabelController::class, 'show'])
            ->middleware('permission:assets-print-label')
            ->name('assets.label');
        Route::post('asset-label-exports', [AssetLabelExportController::class, 'store'])
            ->middleware('permission:assets-print-label')
            ->name('asset-label-exports.store');

        // Alias untuk inventories
        Route::get('inventories', [AssetController::class, 'index'])
            ->middleware('permission:assets-read')
            ->name('inventories.index');
        Route::post('inventories', [AssetController::class, 'store'])
            ->middleware('permission:assets-create')
            ->name('inventories.store');
        Route::get('inventories/{asset}', [AssetController::class, 'show'])
            ->middleware('permission:assets-read')
            ->name('inventories.show');
        Route::match(['put', 'patch'], 'inventories/{asset}', [AssetController::class, 'update'])
            ->middleware('permission:assets-update')
            ->name('inventories.update');
        Route::delete('inventories/{asset}', [AssetController::class, 'destroy'])
            ->middleware('permission:assets-delete')
            ->name('inventories.destroy');

        // Modul Maintenance: Dilarang untuk role 'user'
        Route::middleware('role:super_admin|super-admin|koordinator_sarpras|koordinator-sarpras|petugas_tik|petugas-tik|petugas_sarpras|petugas-sarpras|manajemen|management')->group(function (): void {
            // Jadwal Maintenance (Induk)
            Route::apiResource('asset-maintenances', AssetMaintenanceController::class)->except(['destroy']);
            // Eksekusi Log Maintenance (Nested)
            Route::post('asset-maintenances/{maintenance}/logs', [AssetMaintenanceLogController::class, 'store'])
                ->name('asset-maintenances.logs.store');
            Route::apiResource('maintenances', AssetMaintenanceController::class)->except(['destroy']);
            Route::post('maintenances/{maintenance}/logs', [AssetMaintenanceLogController::class, 'store'])
                ->name('maintenances.logs.store');
        });

        Route::get('design-requests', [DesignRequestController::class, 'index'])
            ->middleware('permission:design-requests-read')
            ->name('design-requests.index');
        Route::post('design-requests', [DesignRequestController::class, 'store'])
            ->middleware('permission:design-requests-create')
            ->name('design-requests.store');
        Route::get('design-requests/{designRequest}', [DesignRequestController::class, 'show'])
            ->middleware('permission:design-requests-read')
            ->name('design-requests.show')
            ->missing(fn () => response()->json(['message' => 'Resource not found.'], 404));
        Route::get('design-requests/{designRequest}/history', [DesignWorkflowController::class, 'history'])
            ->middleware('permission:design-requests-read')
            ->name('design-requests.history')
            ->missing(fn () => response()->json(['message' => 'Resource not found.'], 404));
        Route::put('design-requests/{designRequest}/assignment', [DesignRequestController::class, 'assign'])
            ->middleware('permission:design-requests-assign')
            ->name('design-requests.assignment')
            ->missing(fn () => response()->json(['message' => 'Resource not found.'], 404));
        Route::post('design-requests/{designRequest}/rejections', [DesignRequestController::class, 'reject'])
            ->middleware('permission:design-requests-reject')
            ->name('design-requests.rejections.store')
            ->missing(fn () => response()->json(['message' => 'Resource not found.'], 404));
        Route::post('design-requests/{id}/drafts', [DesignWorkflowController::class, 'storeDraft'])
            ->middleware('permission:design-drafts-upload')
            ->name('design-requests.drafts.store');
        Route::post('design-requests/{id}/revisions', [DesignWorkflowController::class, 'storeRevision'])
            ->middleware('permission:design-requests-revise')
            ->name('design-requests.revisions.store');
        Route::post('design-requests/{id}/approvals', [DesignWorkflowController::class, 'storeApproval'])
            ->middleware('permission:design-requests-approve')
            ->name('design-requests.approvals.store');
        Route::get('design-requests/{id}/final-file', [DesignWorkflowController::class, 'downloadFinal'])
            ->name('design-requests.final-file');
        Route::get('design-reports', [DesignReportController::class, 'index'])
            ->middleware('permission:design-reports-read')
            ->name('design-reports.index');

        // Reports
        Route::get('reports/helpdesk', [HelpdeskReportController::class, 'index'])
            ->middleware('permission:helpdesk-reports-read')
            ->name('reports.helpdesk.index');
        Route::get('reports/helpdesk/export', [HelpdeskReportController::class, 'export'])
            ->middleware('permission:helpdesk-reports-export')
            ->name('reports.helpdesk.export');
        Route::get('reports/design-graphic', [DesignGraphicReportController::class, 'index'])
            ->middleware('permission:design-reports-read')
            ->name('reports.design-graphic.index');
        Route::get('reports/design-graphic/export', [DesignGraphicReportController::class, 'export'])
            ->middleware('permission:design-reports-export')
            ->name('reports.design-graphic.export');
        Route::get('reports/inventory', [InventoryReportController::class, 'index'])
            ->middleware('permission:inventory-reports-read')
            ->name('reports.inventory.index');
        Route::get('reports/inventory/export', [InventoryReportController::class, 'export'])
            ->middleware('permission:inventory-reports-export')
            ->name('reports.inventory.export');
        Route::get('reports/maintenance', [MaintenanceReportController::class, 'index'])
            ->middleware('permission:maintenance-reports-read')
            ->name('reports.maintenance.index');
        Route::get('reports/maintenance/export', [MaintenanceReportController::class, 'export'])
            ->middleware('permission:maintenance-reports-export')
            ->name('reports.maintenance.export');

        Route::get('tickets', [TicketController::class, 'index'])
            ->middleware('permission:tickets-access')
            ->name('tickets.index');
        Route::post('tickets', [TicketController::class, 'store'])
            ->middleware('permission:tickets-create')
            ->name('tickets.store');
        Route::get('tickets/classification-options', [TicketController::class, 'classificationOptions'])
            ->middleware('permission:tickets-verify')
            ->name('tickets.classification-options');
        Route::post('tickets/{ticket}/classify', [TicketController::class, 'classify'])
            ->middleware('permission:tickets-verify')
            ->name('tickets.classify')
            ->missing(fn () => response()->json(['message' => 'Resource not found.'], 404));
        Route::post('tickets/{ticket}/reject', [TicketController::class, 'reject'])
            ->middleware('permission:tickets-reject')
            ->name('tickets.reject')
            ->missing(fn () => response()->json(['message' => 'Resource not found.'], 404));
        Route::get('tickets/{ticket}/assignee-options', [TicketController::class, 'assigneeOptions'])
            ->middleware('permission:tickets-assign')
            ->name('tickets.assignee-options')
            ->missing(fn () => response()->json(['message' => 'Resource not found.'], 404));
        Route::post('tickets/{ticket}/assign', [TicketController::class, 'assign'])
            ->middleware('permission:tickets-assign')
            ->name('tickets.assign')
            ->missing(fn () => response()->json(['message' => 'Resource not found.'], 404));
        Route::post('tickets/{ticket}/handlings', [TicketHandlingController::class, 'store'])
            ->middleware('permission:tickets-handle')
            ->name('tickets.handlings.store')
            ->missing(fn () => response()->json(['message' => 'Resource not found.'], 404));
        Route::post('tickets/{ticket}/escalate', [TicketEscalationController::class, 'store'])
            ->middleware('permission:tickets-handle')
            ->name('tickets.escalate')
            ->missing(fn () => response()->json(['message' => 'Resource not found.'], 404));
        Route::post('tickets/{ticket}/de-escalate', [TicketEscalationController::class, 'deEscalate'])
            ->middleware('permission:tickets-handle')
            ->name('tickets.de-escalate')
            ->missing(fn () => response()->json(['message' => 'Resource not found.'], 404));
        Route::post('tickets/{ticket}/verify', [TicketVerificationController::class, 'verify'])
            ->name('tickets.verify-resolution')
            ->missing(fn () => response()->json(['message' => 'Resource not found.'], 404));
        Route::get('tickets/{ticket}', [TicketController::class, 'show'])
            ->middleware('permission:tickets-access')
            ->name('tickets.show')
            ->missing(fn () => response()->json(['message' => 'Resource not found.'], 404));

        Route::post('impersonation/{user}/start', [ImpersonationController::class, 'start'])
            ->middleware('permission:impersonate')
            ->name('impersonation.start');
        Route::post('impersonation/stop', [ImpersonationController::class, 'stop'])
            ->name('impersonation.stop');
        Route::get('impersonation/status', [ImpersonationController::class, 'status'])
            ->name('impersonation.status');

        Route::get('backups', [BackupController::class, 'index'])
            ->middleware('permission:backups-access')
            ->name('backups.index');
        Route::post('backups', [BackupController::class, 'store'])
            ->middleware('permission:backups-create')
            ->name('backups.store');
        Route::get('backup-settings', [BackupSettingController::class, 'show'])
            ->middleware('permission:backups-schedule')
            ->name('backup-settings.show');
        Route::put('backup-settings', [BackupSettingController::class, 'update'])
            ->middleware('permission:backups-schedule')
            ->name('backup-settings.update');
        Route::get('backups/{id}', [BackupController::class, 'show'])
            ->middleware('permission:backups-access')
            ->whereNumber('id')
            ->name('backups.show');
        Route::delete('backups/{id}', [BackupController::class, 'destroy'])
            ->middleware('permission:backups-delete')
            ->whereNumber('id')
            ->name('backups.destroy');
        Route::get('backups/{id}/download', [BackupController::class, 'download'])
            ->middleware('permission:backups-download')
            ->whereNumber('id')
            ->name('backups.download-history');

        Route::get('restores', [RestoreController::class, 'index'])
            ->middleware('permission:restores-access')
            ->name('restores.index');
        Route::post('restores', [RestoreController::class, 'store'])
            ->middleware('permission:restores-create')
            ->name('restores.store');
        Route::get('restores/{id}', [RestoreController::class, 'show'])
            ->middleware('permission:restores-access')
            ->whereNumber('id')
            ->name('restores.show');

        Route::get('users/options', [UserController::class, 'options'])
            ->middleware('permission:users-create|users-update')
            ->name('users.options');
        Route::get('users/search', [UserController::class, 'search'])
            ->middleware('permission:users-access')
            ->name('users.search');
        Route::get('users', [UserController::class, 'index'])
            ->middleware('permission:users-access')
            ->name('users.index');
        Route::post('users', [UserController::class, 'store'])
            ->middleware('permission:users-create')
            ->name('users.store');
        Route::get('users/{user}', [UserController::class, 'show'])
            ->middleware('permission:users-access')
            ->name('users.show');
        Route::match(['put', 'patch'], 'users/{user}', [UserController::class, 'update'])
            ->middleware('permission:users-update')
            ->name('users.update');
        Route::patch('users/{user}/status', [UserController::class, 'toggleStatus'])
            ->middleware('permission:users-update')
            ->name('users.status');
        // Route::delete('users/{ids}', [UserController::class, 'destroy'])
        //     ->middleware('permission:users-delete')
        //     ->name('users.destroy');

        Route::get('roles/permissions', [RoleController::class, 'permissions'])
            ->middleware('permission:permissions-access|roles-create|roles-update')
            ->name('roles.permissions');
        Route::get('roles', [RoleController::class, 'index'])
            ->middleware('permission:roles-access')
            ->name('roles.index');
        Route::post('roles', [RoleController::class, 'store'])
            ->middleware('permission:roles-create')
            ->name('roles.store');
        Route::get('roles/{role}', [RoleController::class, 'show'])
            ->middleware('permission:roles-access')
            ->name('roles.show');
        Route::match(['put', 'patch'], 'roles/{role}', [RoleController::class, 'update'])
            ->middleware('permission:roles-update')
            ->name('roles.update');
        Route::delete('roles/{ids}', [RoleController::class, 'destroy'])
            ->middleware('permission:roles-delete')
            ->name('roles.destroy');

        Route::get('units/users', [UnitController::class, 'users'])
            ->middleware('permission:units-update-all|units-update-owned')
            ->name('units.users');
        Route::post('units/{unit}/users', [UnitController::class, 'syncUsers'])
            ->middleware('permission:units-update-all|units-update-owned')
            ->name('units.users.sync');
        Route::get('units', [UnitController::class, 'index'])
            ->middleware('permission:units-access-all|units-access-owned')
            ->name('units.index');
        Route::get('units/search', [UnitController::class, 'search'])
            ->middleware('permission:tickets-create')
            ->name('units.search');
        Route::post('units', [UnitController::class, 'store'])
            ->middleware('permission:units-create-all')
            ->name('units.store');
        Route::get('units/{unit}', [UnitController::class, 'show'])
            ->middleware('permission:units-access-all|units-access-owned')
            ->name('units.show');
        Route::match(['put', 'patch'], 'units/{unit}', [UnitController::class, 'update'])
            ->middleware('permission:units-update-all|units-update-owned')
            ->name('units.update');
        Route::delete('units/{unit}', [UnitController::class, 'destroy'])
            ->middleware('permission:units-delete-all|units-delete-owned')
            ->name('units.destroy');
    });
});
