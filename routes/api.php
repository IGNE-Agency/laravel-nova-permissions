<?php

declare(strict_types=1);

use Igne\NovaPermissions\Http\Controllers\Api\AssignRoleController;
use Igne\NovaPermissions\Http\Controllers\Api\CopyPreviewController;
use Igne\NovaPermissions\Http\Controllers\Api\CopyRoleController;
use Igne\NovaPermissions\Http\Controllers\Api\DestroyRoleController;
use Igne\NovaPermissions\Http\Controllers\Api\ListRolesController;
use Igne\NovaPermissions\Http\Controllers\Api\ListRoleUsersController;
use Igne\NovaPermissions\Http\Controllers\Api\RemoveRoleController;
use Igne\NovaPermissions\Http\Controllers\Api\RenameRoleController;
use Igne\NovaPermissions\Http\Controllers\Api\SearchUsersController;
use Igne\NovaPermissions\Http\Controllers\Api\ShowRoleController;
use Igne\NovaPermissions\Http\Controllers\Api\ShowTreeController;
use Igne\NovaPermissions\Http\Controllers\Api\StoreRoleController;
use Igne\NovaPermissions\Http\Controllers\Api\UpdateRolePermissionsController;
use Illuminate\Support\Facades\Route;

Route::get('roles', ListRolesController::class);
Route::post('roles', StoreRoleController::class);
Route::get('tree', ShowTreeController::class);
Route::get('users', SearchUsersController::class);
Route::get('roles/{role}', ShowRoleController::class);
Route::patch('roles/{role}', RenameRoleController::class);
Route::delete('roles/{role}', DestroyRoleController::class);
Route::post('roles/{role}/copy-preview', CopyPreviewController::class);
Route::post('roles/{role}/copy', CopyRoleController::class);
Route::patch('roles/{role}/permissions', UpdateRolePermissionsController::class);
Route::get('roles/{role}/users', ListRoleUsersController::class);
Route::post('roles/{role}/users', AssignRoleController::class);
Route::delete('roles/{role}/users/{user}', RemoveRoleController::class);
