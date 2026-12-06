<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\Crm\AccessController;
use App\Http\Controllers\Api\V1\Crm\BranchController;
use App\Http\Controllers\Api\V1\Crm\CenterController;
use App\Http\Controllers\Api\V1\Crm\CompanyController;
use App\Http\Middleware\RequireActiveApiUser;
use App\Http\Middleware\UseEducationCenter;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

Route::get('v1/health', fn (): Response => response()->noContent(204, ['Cache-Control' => 'no-store']))
    ->name('api.v1.health');

Route::prefix('v1/auth')->name('api.v1.auth.')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');
    });
});

Route::prefix('v1/centers')->name('api.v1.crm.')->middleware(['auth:sanctum', RequireActiveApiUser::class])->group(function (): void {
    Route::get('/', [CenterController::class, 'index'])->name('centers.index');

    Route::prefix('{center}')->where(['center' => '[0-9]+'])->middleware(UseEducationCenter::class)->group(function (): void {
        Route::get('/', [CenterController::class, 'show'])->name('centers.show');
        Route::put('/', [CenterController::class, 'update'])->name('centers.update');
        Route::get('branches', [BranchController::class, 'index'])->name('branches.index');
        Route::post('branches', [BranchController::class, 'store'])->name('branches.store');
        Route::put('branches/{branch}', [BranchController::class, 'update'])->whereNumber('branch')->name('branches.update');
        Route::get('companies', [CompanyController::class, 'index'])->name('companies.index');
        Route::get('companies/{company}', [CompanyController::class, 'show'])->whereNumber('company')->name('companies.show');
        Route::post('companies', [CompanyController::class, 'save'])->name('companies.store');
        Route::put('companies/{company}', [CompanyController::class, 'save'])->whereNumber('company')->name('companies.update');
        Route::get('access', [AccessController::class, 'index'])->name('access.index');
        Route::post('users', [AccessController::class, 'store'])->name('members.store');
        Route::post('users/attach', [AccessController::class, 'attach'])->name('members.attach');
        Route::put('users/{member}', [AccessController::class, 'update'])->whereNumber('member')->name('members.update');
        Route::post('roles', [AccessController::class, 'saveRole'])->name('roles.store');
        Route::delete('roles/{role}', [AccessController::class, 'deleteRole'])->whereNumber('role')->name('roles.destroy');
        Route::put('roles/{role}', [AccessController::class, 'saveRole'])->whereNumber('role')->name('roles.update');
    });
});
