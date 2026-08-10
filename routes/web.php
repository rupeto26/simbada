<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ItemImportController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ItemRequestController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationCenterController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PwaAssetController;
use App\Http\Controllers\ReferenceImportController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\VerificationController;

Route::get('manifest.webmanifest', [PwaAssetController::class, 'manifest']);
Route::get('service-worker.js', [PwaAssetController::class, 'serviceWorker']);

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.store');
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('verify/movement/{token}', [VerificationController::class, 'movement'])
    ->middleware('throttle:30,1')
    ->name('verify.movement');
Route::get('verify/opname/{token}', [VerificationController::class, 'opname'])
    ->middleware('throttle:30,1')
    ->name('verify.opname');

Route::middleware('auth')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('notifications', [NotificationCenterController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationCenterController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{key}/open', [NotificationCenterController::class, 'open'])->where('key', '[a-f0-9]{64}')->name('notifications.open');
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index')->middleware('role:admin');
    Route::get('audit-logs.xlsx', [AuditLogController::class, 'excel'])->name('audit-logs.excel')->middleware('role:admin');
    Route::get('audit-logs.pdf', [AuditLogController::class, 'pdf'])->name('audit-logs.pdf')->middleware('role:admin');
    Route::get('items/import', [ItemImportController::class, 'create'])->name('items.import.create')->middleware('role:admin');
    Route::get('items/import/template', [ItemImportController::class, 'template'])->name('items.import.template')->middleware('role:admin');
    Route::get('items/export.csv', [ItemImportController::class, 'export'])->name('items.export')->middleware('role:admin');
    Route::post('items/import/preview', [ItemImportController::class, 'preview'])->name('items.import.preview')->middleware('role:admin');
    Route::post('items/import', [ItemImportController::class, 'store'])->name('items.import.store')->middleware('role:admin');
    Route::get('items/trash', [ItemController::class, 'trash'])->name('items.trash')->middleware('role:admin');
    Route::post('items/{item}/restore', [ItemController::class, 'restore'])->name('items.restore')->middleware('role:admin');
    Route::delete('items/{item}/force-delete', [ItemController::class, 'forceDelete'])->name('items.force-delete')->middleware('role:admin');
    Route::get('items/{item}/label', [ItemController::class, 'label'])->name('items.label')->middleware('role:admin');
    Route::resource('items', ItemController::class)->middleware('role:admin');
    Route::get('categories/reference.csv', [CategoryController::class, 'reference'])->name('categories.reference')->middleware('role:admin');
    Route::get('locations/reference.csv', [LocationController::class, 'reference'])->name('locations.reference')->middleware('role:admin');
    Route::get('units/reference.csv', [UnitController::class, 'reference'])->name('units.reference')->middleware('role:admin');
    Route::get('data-exchange', [ReferenceImportController::class, 'index'])->name('data-exchange.index')->middleware('role:admin');
    Route::get('reference-imports/{type}', [ReferenceImportController::class, 'create'])->whereIn('type', ['categories', 'locations', 'units'])->name('reference-imports.create')->middleware('role:admin');
    Route::get('reference-imports/{type}/template', [ReferenceImportController::class, 'template'])->whereIn('type', ['categories', 'locations', 'units'])->name('reference-imports.template')->middleware('role:admin');
    Route::get('reference-imports/{type}/export', [ReferenceImportController::class, 'export'])->whereIn('type', ['categories', 'locations', 'units'])->name('reference-imports.export')->middleware('role:admin');
    Route::post('reference-imports/{type}', [ReferenceImportController::class, 'store'])->whereIn('type', ['categories', 'locations', 'units'])->name('reference-imports.store')->middleware('role:admin');
    Route::resource('categories', CategoryController::class)->except(['show'])->middleware('role:admin');
    Route::resource('locations', LocationController::class)->except(['show'])->middleware('role:admin');
    Route::resource('units', UnitController::class)->except(['show'])->middleware('role:admin');
    Route::get('users/trash', [UserController::class, 'trash'])->name('users.trash')->middleware('role:admin');
    Route::post('users/{user}/restore', [UserController::class, 'restore'])->name('users.restore')->middleware('role:admin');
    Route::delete('users/{user}/force-delete', [UserController::class, 'forceDelete'])->name('users.force-delete')->middleware('role:admin');
    Route::resource('users', UserController::class)->except(['show'])->middleware('role:admin');
    Route::post('users/{user}/approve', [UserController::class, 'approve'])->name('users.approve')->middleware('role:admin');
    Route::post('users/{user}/reject', [UserController::class, 'reject'])->name('users.reject')->middleware('role:admin');
    Route::get('stock', [ItemController::class, 'index'])->name('stock.index');
    Route::get('catalog', [ItemController::class, 'catalog'])->name('catalog.index');
    Route::get('stock/{item}', [ItemController::class, 'show'])->name('stock.show');
    Route::get('movements', [StockMovementController::class, 'index'])->name('movements.index');
    Route::get('item-requests', [ItemRequestController::class, 'index'])->name('item-requests.index');
    Route::get('item-requests/create', [ItemRequestController::class, 'create'])->name('item-requests.create');
    Route::post('item-requests', [ItemRequestController::class, 'store'])->name('item-requests.store');
    Route::get('item-requests/{itemRequest}', [ItemRequestController::class, 'show'])->name('item-requests.show');
    Route::post('item-requests/{itemRequest}/review', [ItemRequestController::class, 'review'])->name('item-requests.review')->middleware('role:admin,pengelola');
    Route::resource('stock-opnames', StockOpnameController::class)->only(['index', 'create', 'store'])->middleware('role:admin,pengelola');
    Route::get('stock-opnames/{stockOpname}/receipt', [StockOpnameController::class, 'receipt'])->name('stock-opnames.receipt')->middleware('role:admin,pengelola,verifikator');
    Route::get('movements/create', [StockMovementController::class, 'create'])->name('movements.create');
    Route::get('movements/{movement}/receipt', [StockMovementController::class, 'receipt'])->name('movements.receipt');
    Route::post('movements', [StockMovementController::class, 'store'])->name('movements.store');
    Route::post('movements/{movement}/approve', [StockMovementController::class, 'approve'])->name('movements.approve')->middleware('role:admin');
    Route::post('movements/{movement}/reject', [StockMovementController::class, 'reject'])->name('movements.reject')->middleware('role:admin');
    Route::post('movements/{movement}/cancel', [StockMovementController::class, 'cancel'])->name('movements.cancel');
    Route::post('movements/{movement}/correct', [StockMovementController::class, 'correct'])->name('movements.correct')->middleware('role:admin');
    Route::get('verify/scan', [VerificationController::class, 'scanner'])->name('verify.scan')->middleware('role:admin,verifikator');
    Route::post('verify/scan', [VerificationController::class, 'scan'])->name('verify.scan.store')->middleware('role:admin,verifikator');
    Route::post('verify/movement/{movement}', [VerificationController::class, 'verifyMovement'])->name('verify.movement.store')->middleware('role:admin,verifikator');
    Route::post('verify/opname/{opname}', [VerificationController::class, 'verifyOpname'])->name('verify.opname.store')->middleware('role:admin,verifikator');
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index')->middleware('role:admin,pengelola');
    Route::get('reports/preview/{report}', [ReportController::class, 'show'])->name('reports.show')->middleware('role:admin,pengelola');
    Route::get('reports/stock.xlsx', [ReportController::class, 'stockExcel'])->name('reports.stock.excel')->middleware('role:admin,pengelola');
    Route::get('reports/stock.pdf', [ReportController::class, 'stockPdf'])->name('reports.stock.pdf')->middleware('role:admin,pengelola');
    Route::get('reports/movements.xlsx', [ReportController::class, 'movementExcel'])->name('reports.movements.excel')->middleware('role:admin,pengelola');
    Route::get('reports/movements.pdf', [ReportController::class, 'movementPdf'])->name('reports.movements.pdf')->middleware('role:admin,pengelola');
    Route::get('reports/trend.xlsx', [ReportController::class, 'trendExcel'])->name('reports.trend.excel')->middleware('role:admin,pengelola');
    Route::get('reports/trend.pdf', [ReportController::class, 'trendPdf'])->name('reports.trend.pdf')->middleware('role:admin,pengelola');
    Route::get('reports/stock-opnames.xlsx', [ReportController::class, 'stockOpnameExcel'])->name('reports.stock-opnames.excel')->middleware('role:admin,pengelola');
    Route::get('reports/stock-opnames.pdf', [ReportController::class, 'stockOpnamePdf'])->name('reports.stock-opnames.pdf')->middleware('role:admin,pengelola');
    Route::get('reports/item-requests.xlsx', [ReportController::class, 'itemRequestExcel'])->name('reports.item-requests.excel')->middleware('role:admin');
    Route::get('reports/item-requests.pdf', [ReportController::class, 'itemRequestPdf'])->name('reports.item-requests.pdf')->middleware('role:admin');
    Route::get('reports/top-users-out.xlsx', [ReportController::class, 'topUsersOutExcel'])->name('reports.top-users-out.excel')->middleware('role:admin');
    Route::get('reports/top-users-out.pdf', [ReportController::class, 'topUsersOutPdf'])->name('reports.top-users-out.pdf')->middleware('role:admin');
    Route::get('reports/top-users-in.xlsx', [ReportController::class, 'topUsersInExcel'])->name('reports.top-users-in.excel')->middleware('role:admin,pengelola');
    Route::get('reports/top-users-in.pdf', [ReportController::class, 'topUsersInPdf'])->name('reports.top-users-in.pdf')->middleware('role:admin,pengelola');
    Route::get('reports/top-items-out.xlsx', [ReportController::class, 'topItemsOutExcel'])->name('reports.top-items-out.excel')->middleware('role:admin,pengelola');
    Route::get('reports/top-items-out.pdf', [ReportController::class, 'topItemsOutPdf'])->name('reports.top-items-out.pdf')->middleware('role:admin,pengelola');
    Route::get('reports/top-items-in.xlsx', [ReportController::class, 'topItemsInExcel'])->name('reports.top-items-in.excel')->middleware('role:admin,pengelola');
    Route::get('reports/top-items-in.pdf', [ReportController::class, 'topItemsInPdf'])->name('reports.top-items-in.pdf')->middleware('role:admin,pengelola');
    Route::get('reports/low-stock.xlsx', [ReportController::class, 'lowStockExcel'])->name('reports.low-stock.excel')->middleware('role:admin,pengelola');
    Route::get('reports/low-stock.pdf', [ReportController::class, 'lowStockPdf'])->name('reports.low-stock.pdf')->middleware('role:admin,pengelola');
    if (! app()->environment('production')) {
        Route::get('backup/sqlite', [BackupController::class, 'download'])->name('backup.sqlite')->middleware('role:admin');
    }
});
