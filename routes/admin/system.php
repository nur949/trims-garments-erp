<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

/* Included inside the signed-in panel group of routes/web.php: names get the "admin." prefix. */

// Template screens for menu options that are laid out but not built yet.
Route::get('pages/{page}', [Admin\PageController::class, 'show'])->name('page')->where('page', '[a-z0-9._-]+');
