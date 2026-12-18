<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'))->name('home');

/*
| Module routes. Each module's routes.php is wrapped in "module:{key}" so a module
| switched off in Settings → Modules returns 404.
*/
foreach (array_keys(config('modules', [])) as $module) {
    $file = app_path('Modules/'.Str::studly($module).'/routes.php');

    if (is_file($file)) {
        Route::middleware("module:{$module}")->group($file);
    }
}
