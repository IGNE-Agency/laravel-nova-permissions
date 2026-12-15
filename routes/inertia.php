<?php

declare(strict_types=1);

use Igne\NovaPermissions\Http\Controllers\Web\ShowToolController;
use Illuminate\Support\Facades\Route;

Route::get('/', ShowToolController::class)->name('nova-permissions.tool');
