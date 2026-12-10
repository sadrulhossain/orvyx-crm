<?php

use App\Http\Controllers\Api\V1\ActivityController;
use App\Http\Controllers\Api\V1\AttachmentController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\ContactController;
use App\Http\Controllers\Api\V1\CrmCsvController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DealController;
use App\Http\Controllers\Api\V1\DemoController;
use App\Http\Controllers\Api\V1\DuplicateController;
use App\Http\Controllers\Api\V1\EmailLogController;
use App\Http\Controllers\Api\V1\EmailTemplateController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\LeadController;
use App\Http\Controllers\Api\V1\LeadConversionController;
use App\Http\Controllers\Api\V1\LocalesController;
use App\Http\Controllers\Api\V1\LogoutController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MeMenusController;
use App\Http\Controllers\Api\V1\MeNotificationController;
use App\Http\Controllers\Api\V1\MenuController;
use App\Http\Controllers\Api\V1\MeSessionController;
use App\Http\Controllers\Api\V1\NotificationTemplateController;
use App\Http\Controllers\Api\V1\OwnerController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\PipelineController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SettingController;
use App\Http\Controllers\Api\V1\SettingImageController;
use App\Http\Controllers\Api\V1\TagController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\UserCsvController;
use App\Http\Controllers\Api\V1\UserSessionController;
use App\Http\Controllers\Api\V1\UserStatusController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('health', HealthController::class);
    Route::middleware('throttle:public')->group(function (): void {
        Route::get('meta/locales', LocalesController::class);
        Route::get('public/settings', [SettingController::class, 'publicShow']);
        Route::get('meta/demo', DemoController::class);
    });

    // Authenticated routes. Module routes add ->middleware('can:<permission>').
    Route::middleware(['auth:api', EnsureUserIsActive::class, 'throttle:api'])->group(function (): void {
        Route::get('me', MeController::class);
        Route::get('me/menus', MeMenusController::class);
        Route::patch('me', [ProfileController::class, 'update']);
        Route::get('me/sessions', [MeSessionController::class, 'index']);
        Route::delete('me/sessions/{session}', [MeSessionController::class, 'destroy']);
        Route::get('me/notifications', [MeNotificationController::class, 'index']);
        Route::post('me/notifications/read-all', [MeNotificationController::class, 'readAll']);
        Route::post('me/notifications/{notification}/read', [MeNotificationController::class, 'read']);
        Route::post('logout', LogoutController::class);
        Route::get('dashboard', DashboardController::class)->middleware('can:dashboard.view');

        Route::post('settings/logo', [SettingImageController::class, 'storeLogo']);
        Route::delete('settings/logo', [SettingImageController::class, 'destroyLogo']);
        Route::post('settings/favicon', [SettingImageController::class, 'storeFavicon']);
        Route::delete('settings/favicon', [SettingImageController::class, 'destroyFavicon']);
        Route::apiSingleton('settings', SettingController::class);

        // Access: users, roles (+ the permission list for the matrix), menu tree
        Route::patch('users/{user}/status', UserStatusController::class);
        Route::get('users/{user}/sessions', [UserSessionController::class, 'index']);
        Route::delete('users/{user}/sessions', [UserSessionController::class, 'destroy']);
        Route::get('users/export', [UserCsvController::class, 'export']);
        Route::post('users/import', [UserCsvController::class, 'import']);
        Route::apiResource('users', UserController::class);
        Route::apiResource('roles', RoleController::class);
        Route::get('permissions', PermissionController::class)->middleware('can:roles.view');
        Route::put('menus/reorder', [MenuController::class, 'reorder']);
        Route::get('menus', [MenuController::class, 'index']);
        Route::patch('menus/{menu}', [MenuController::class, 'update']);
        Route::post('menus', [MenuController::class, 'store']);
        Route::delete('menus/{menu}', [MenuController::class, 'destroy']);
        Route::apiResource('audit-logs', AuditLogController::class)->only(['index', 'show'])->parameters(['audit-logs' => 'auditLog'])->middleware('can:audit.view');

        // Platform services: files on records, notification wording
        Route::get('attachments/{type}/{id}', [AttachmentController::class, 'index'])->whereNumber('id');
        Route::post('attachments/{type}/{id}', [AttachmentController::class, 'store'])->whereNumber('id');
        Route::get('attachments/{attachment}', [AttachmentController::class, 'show']);
        Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy']);
        Route::get('notification-templates', [NotificationTemplateController::class, 'index']);
        Route::patch('notification-templates/{notificationTemplate}', [NotificationTemplateController::class, 'update']);

        // CRM
        Route::get('owners', OwnerController::class)->middleware('can:contacts.view');
        Route::post('leads/{lead}/convert', LeadConversionController::class);
        foreach (['contacts', 'companies', 'deals'] as $type) {
            Route::get("{$type}/export", [CrmCsvController::class, 'export'])->defaults('type', $type)->middleware('throttle:heavy');
            Route::post("{$type}/import", [CrmCsvController::class, 'import'])->defaults('type', $type)->middleware('throttle:heavy');
        }
        foreach (['contacts', 'companies'] as $type) {
            Route::get("{$type}/duplicates", [DuplicateController::class, 'index'])->defaults('type', $type);
            Route::post("{$type}/merge", [DuplicateController::class, 'merge'])->defaults('type', $type)->middleware('throttle:heavy');
        }
        Route::get('imports/{import}', [CrmCsvController::class, 'show']);
        Route::prefix('reports')->middleware('can:reports.view')->group(function (): void {
            Route::get('overview', [ReportController::class, 'overview']);
            Route::get('pipeline', [ReportController::class, 'pipeline']);
            Route::get('win-rate', [ReportController::class, 'winRate']);
            Route::get('sales-cycle', [ReportController::class, 'salesCycle']);
            Route::get('leads-by-source', [ReportController::class, 'leadsBySource']);
            Route::get('activities', [ReportController::class, 'activities']);
            Route::get('tasks', [ReportController::class, 'tasks']);
        });
        Route::apiResource('companies', CompanyController::class);
        Route::apiResource('contacts', ContactController::class);
        Route::apiResource('leads', LeadController::class);
        Route::apiResource('pipelines', PipelineController::class);
        Route::apiResource('deals', DealController::class);
        Route::apiResource('tags', TagController::class);
        Route::apiResource('activities', ActivityController::class);
        Route::get('email-templates/fields', [EmailTemplateController::class, 'fields']);
        Route::apiResource('email-templates', EmailTemplateController::class);
        Route::apiResource('email-logs', EmailLogController::class)->only(['index', 'show', 'store']);
        // <make:module routes> new modules register their routes above this line
    });
});
