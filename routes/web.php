<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/'.trim(config('app.admin_path'), '/'));

/*
|--------------------------------------------------------------------------
| Panel
|--------------------------------------------------------------------------
| admin:<module> needs the view permission on the module; can:<module>.<action>
| checks one action (see config/permissions.php). Generic resources check
| their own module per action in ResourceController.
*/
Route::prefix(config('app.admin_path'))->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'show'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->name('login.submit')->middleware('throttle:10,1');

    Route::middleware(['auth', 'admin', 'admin.ajax'])->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('profile', [Admin\UserController::class, 'profile'])->name('profile');
        Route::put('profile', [Admin\UserController::class, 'updateProfile'])->name('profile.update');
        Route::post('theme', Admin\ThemeController::class)->name('theme')->middleware('throttle:30,1');
        Route::post('company', Admin\CompanySwitchController::class)->name('company.switch');
        Route::post('branch', Admin\BranchSwitchController::class)->name('branch.switch');

        Route::get('/', Admin\DashboardController::class)->name('dashboard')->middleware('admin:dashboard');

        Route::middleware('admin:users')->group(function () {
            Route::get('users', [Admin\UserController::class, 'index'])->name('users.index');
            Route::get('users/create', [Admin\UserController::class, 'create'])->name('users.create')->middleware('can:users.create');
            Route::post('users', [Admin\UserController::class, 'store'])->name('users.store')->middleware('can:users.create');
            Route::get('users/{user}/edit', [Admin\UserController::class, 'edit'])->name('users.edit')->middleware('can:users.edit');
            Route::put('users/{user}', [Admin\UserController::class, 'update'])->name('users.update')->middleware('can:users.edit');
            Route::delete('users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy')->middleware('can:users.delete');
        });

        Route::middleware('admin:roles')->group(function () {
            Route::get('roles', [Admin\RoleController::class, 'index'])->name('roles.index');
            Route::get('roles/create', [Admin\RoleController::class, 'create'])->name('roles.create')->middleware('can:roles.create');
            Route::post('roles', [Admin\RoleController::class, 'store'])->name('roles.store')->middleware('can:roles.create');
            Route::get('roles/{role}/edit', [Admin\RoleController::class, 'edit'])->name('roles.edit')->middleware('can:roles.edit');
            Route::put('roles/{role}', [Admin\RoleController::class, 'update'])->name('roles.update')->middleware('can:roles.edit');
            Route::delete('roles/{role}', [Admin\RoleController::class, 'destroy'])->name('roles.destroy')->middleware('can:roles.delete');
        });

        Route::middleware('admin:activity')->group(function () {
            Route::get('activity', [Admin\ActivityLogController::class, 'index'])->name('activity.index');
            Route::get('logins', [Admin\LoginHistoryController::class, 'index'])->name('logins.index');
        });

        Route::middleware('admin:settings')->group(function () {
            Route::get('settings/{group?}', [Admin\SettingController::class, 'edit'])->name('settings');
            Route::put('settings/{group}', [Admin\SettingController::class, 'update'])->name('settings.update')->middleware('can:settings.edit');
        });

        // One file per module, each owns its routes and permission middleware.
        foreach (['catalog', 'stock', 'parties', 'documents', 'payments', 'accounts', 'expenses', 'hr', 'logistics', 'system', 'reports'] as $module) {
            require __DIR__.'/admin/'.$module.'.php';
        }

        // Generic CRUD; ResourceController checks each resource's module per action.
        Route::get('r/{resource}', [Admin\ResourceController::class, 'index'])->name('resource.index');
        Route::get('r/{resource}/create', [Admin\ResourceController::class, 'create'])->name('resource.create');
        Route::post('r/{resource}', [Admin\ResourceController::class, 'store'])->name('resource.store');
        Route::get('r/{resource}/{id}/edit', [Admin\ResourceController::class, 'edit'])->name('resource.edit')->whereNumber('id');
        Route::put('r/{resource}/{id}', [Admin\ResourceController::class, 'update'])->name('resource.update')->whereNumber('id');
        Route::delete('r/{resource}/{id}', [Admin\ResourceController::class, 'destroy'])->name('resource.destroy')->whereNumber('id');
        Route::post('r/{resource}/{id}/restore', [Admin\ResourceController::class, 'restore'])->name('resource.restore')->whereNumber('id');
        Route::post('r/{resource}/{id}/toggle', [Admin\ResourceController::class, 'toggle'])->name('resource.toggle')->whereNumber('id');
    });
});
