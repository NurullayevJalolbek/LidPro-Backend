<?php

use App\Enums\Panel;
use App\Http\Controllers\Api\V1\PlatformController;
use App\Http\Middleware\RequirePanel;

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\Crm\AccessController;
use App\Http\Controllers\Api\V1\Crm\BranchController;
use App\Http\Controllers\Api\V1\Crm\CenterController;
use App\Http\Controllers\Api\V1\Crm\CompanyController;
use App\Http\Controllers\Api\V1\Crm\LeadController;
use App\Http\Controllers\Api\V1\Crm\ScheduleController;
use App\Http\Controllers\Api\V1\Crm\MetaLeadController;
use App\Http\Controllers\Api\V1\Crm\PositionController;
use App\Http\Controllers\Api\V1\Crm\StudentController;
use App\Http\Controllers\Api\V1\MetaLeadWebhookController;
use App\Http\Controllers\PrivacyController;
use App\Http\Middleware\RequireActiveApiUser;
use App\Http\Middleware\UseEducationCenter;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

Route::get('v1/health', fn (): Response => response()->noContent(204, ['Cache-Control' => 'no-store']))
    ->name('api.v1.health');

Route::get('v1/webhooks/meta/leads', [MetaLeadWebhookController::class, 'verify'])->name('api.v1.meta.leads.verify');
Route::post('v1/webhooks/meta/leads', [MetaLeadWebhookController::class, 'receive'])->name('api.v1.meta.leads.receive');

Route::prefix('v1/auth')->name('api.v1.auth.')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');
    });
});

Route::prefix('v1/admin')->name('api.v1.admin.')->middleware(['auth:sanctum', RequireActiveApiUser::class, RequirePanel::class.':'.Panel::Admin->value, 'cache.headers:no_store'])->group(function (): void {
    Route::get('overview', [PlatformController::class, 'overview'])->name('overview');
    Route::get('centers', [PlatformController::class, 'centers'])->name('centers');
    Route::get('centers/{id}', [PlatformController::class, 'center'])->whereNumber('id')->name('center');
});

Route::prefix('v1/centers')->name('api.v1.crm.')->middleware(['auth:sanctum', RequireActiveApiUser::class, RequirePanel::class.':'.Panel::Crm->value])->group(function (): void {
    Route::get('/', [CenterController::class, 'index'])->name('centers.index');

    Route::prefix('{center}')->where(['center' => '[0-9]+'])->middleware(UseEducationCenter::class)->group(function (): void {
        Route::get('/', [CenterController::class, 'show'])->name('centers.show');
        Route::get('privacy-policy', [PrivacyController::class, 'settings'])->name('privacy.settings');
        Route::put('privacy-policy', [PrivacyController::class, 'update'])->name('privacy.update');
        Route::post('privacy-policy/preview/{document}', [PrivacyController::class, 'preview'])->whereIn('document', ['privacy-policy', 'data-deletion'])->name('privacy.preview');
        Route::get('settings-counts', [CenterController::class, 'settingsCounts'])->name('centers.settings-counts');
        Route::put('/', [CenterController::class, 'update'])->name('centers.update');
        Route::get('branches', [BranchController::class, 'index'])->name('branches.index');
        Route::get('branches/company-options', [BranchController::class, 'companyOptions'])->name('branches.company-options');
        Route::post('branches', [BranchController::class, 'store'])->name('branches.store');
        Route::put('branches/{branch}', [BranchController::class, 'update'])->whereNumber('branch')->name('branches.update');
        Route::get('companies', [CompanyController::class, 'index'])->name('companies.index');
        Route::get('companies/locations', [CompanyController::class, 'locations'])->name('companies.locations');
        Route::get('companies/{company}', [CompanyController::class, 'show'])->whereNumber('company')->name('companies.show');
        Route::post('companies', [CompanyController::class, 'save'])->name('companies.store');
        Route::put('companies/{company}', [CompanyController::class, 'save'])->whereNumber('company')->name('companies.update');
        Route::prefix('schedule')->name('schedule.')->group(function (): void {
            Route::get('/', [ScheduleController::class, 'index'])->name('index');
            Route::post('resources', [ScheduleController::class, 'resource'])->name('resource');
            Route::post('lessons', [ScheduleController::class, 'lesson'])->name('lesson');
            Route::delete('lessons/{lesson}', [ScheduleController::class, 'cancel'])->whereNumber('lesson')->name('cancel');
        });
        Route::prefix('leads')->name('leads.')->group(function (): void {
            Route::get('/', [LeadController::class, 'index'])->name('index');
            Route::get('options', [LeadController::class, 'options'])->name('options');
            Route::post('assign', [LeadController::class, 'assign'])->name('assign');
            Route::post('pipelines', [LeadController::class, 'pipeline'])->name('pipelines.store');
            Route::put('pipelines/{pipeline}', [LeadController::class, 'pipeline'])->whereNumber('pipeline')->name('pipelines.update');
            Route::post('/', [LeadController::class, 'save'])->name('store');
            Route::get('{lead}', [LeadController::class, 'show'])->whereNumber('lead')->name('show');
            Route::put('{lead}', [LeadController::class, 'save'])->whereNumber('lead')->name('update');
            Route::patch('{lead}/stage', [LeadController::class, 'move'])->whereNumber('lead')->name('move');
            Route::post('{lead}/accept', [LeadController::class, 'accept'])->whereNumber('lead')->name('accept');
            Route::post('{lead}/archive', [LeadController::class, 'archive'])->whereNumber('lead')->name('archive');
            Route::post('{lead}/restore', [LeadController::class, 'archive'])->whereNumber('lead')->name('restore');
        });
        Route::prefix('lead-integrations/meta')->name('lead-integrations.meta.')->group(function (): void {
            Route::get('/', [MetaLeadController::class, 'index'])->name('index');
            Route::post('/', [MetaLeadController::class, 'connect'])->name('connect');
            Route::delete('{connection}', [MetaLeadController::class, 'disconnect'])->whereNumber('connection')->name('disconnect');
            Route::post('{connection}/retry', [MetaLeadController::class, 'retry'])->whereNumber('connection')->name('retry');
        });
        Route::prefix('students')->name('students.')->group(function (): void {
            Route::get('/', [StudentController::class, 'index'])->name('index');
            Route::post('/', [StudentController::class, 'save'])->name('store');
            Route::get('options', [StudentController::class, 'options'])->name('options');
            Route::get('statistics', [StudentController::class, 'statistics'])->name('statistics');
            Route::get('template', [StudentController::class, 'template'])->name('template');
            Route::get('export', [StudentController::class, 'export'])->name('export');
            Route::post('import', [StudentController::class, 'import'])->name('import');
            Route::post('groups', [StudentController::class, 'createGroup'])->name('groups.store');
            Route::get('{student}', [StudentController::class, 'show'])->whereNumber('student')->name('show');
            Route::put('{student}', [StudentController::class, 'save'])->whereNumber('student')->name('update');
            Route::post('{student}/archive', [StudentController::class, 'archive'])->whereNumber('student')->name('archive');
            Route::post('{student}/restore', [StudentController::class, 'archive'])->whereNumber('student')->name('restore');
            Route::put('{student}/assignment', [StudentController::class, 'assign'])->whereNumber('student')->name('assign');
        });
        Route::get('positions', [PositionController::class, 'index'])->name('positions.index');
        Route::post('positions', [PositionController::class, 'save'])->name('positions.store');
        Route::put('positions/{position}', [PositionController::class, 'save'])->whereNumber('position')->name('positions.update');
        Route::delete('positions/{position}', [PositionController::class, 'destroy'])->whereNumber('position')->name('positions.destroy');
        Route::get('access', [AccessController::class, 'index'])->name('access.index');
        Route::post('users', [AccessController::class, 'store'])->name('members.store');
        Route::post('users/attach', [AccessController::class, 'attach'])->name('members.attach');
        Route::put('users/{member}', [AccessController::class, 'update'])->whereNumber('member')->name('members.update');
        Route::delete('users/{member}', [AccessController::class, 'deleteMember'])->whereNumber('member')->name('members.destroy');
        Route::post('roles', [AccessController::class, 'saveRole'])->name('roles.store');
        Route::delete('roles/{role}', [AccessController::class, 'deleteRole'])->whereNumber('role')->name('roles.destroy');
        Route::put('roles/{role}', [AccessController::class, 'saveRole'])->whereNumber('role')->name('roles.update');
    });
});

Route::prefix('v1')->name('api.v1.')->middleware(['auth:sanctum', RequireActiveApiUser::class])->group(function (): void {
    Route::get('privacy-policy', [PrivacyController::class, 'settings'])->name('privacy.settings');
    Route::put('privacy-policy', [PrivacyController::class, 'update'])->name('privacy.update');
    Route::post('privacy-policy/preview/{document}', [PrivacyController::class, 'preview'])->whereIn('document', ['privacy-policy', 'data-deletion'])->name('privacy.preview');
});

Route::get('v1/public/{document}/{slug?}', [PrivacyController::class, 'show'])
    ->whereIn('document', ['privacy-policy', 'data-deletion'])->where('slug', '[a-z0-9-]+')->name('api.v1.privacy.show');
