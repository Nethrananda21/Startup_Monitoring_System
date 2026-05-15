<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\GrantAllocationController;
use App\Http\Controllers\IngestionHealthController;
use App\Http\Controllers\InnovationItemController;
use App\Http\Controllers\IprRecordController;
use App\Http\Controllers\MilestoneController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StartupController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:admin,official'])->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/startups', [StartupController::class, 'index'])->name('startups.index');
    Route::get('/startups/{startup}', [StartupController::class, 'show'])->name('startups.show');
    Route::get('/ipr-records', [IprRecordController::class, 'index'])->name('ipr.index');
    Route::get('/ipr-records/{record}', [IprRecordController::class, 'show'])->name('ipr.show');
    Route::get('/innovation', [InnovationItemController::class, 'index'])->name('innovation.index');
    Route::get('/innovation/{item}', [InnovationItemController::class, 'show'])->name('innovation.show');
    Route::get('/milestones', [MilestoneController::class, 'index'])->name('milestones.index');
    Route::post('/milestones', [MilestoneController::class, 'store'])->name('milestones.store');
    Route::get('/milestones/{milestone}', [MilestoneController::class, 'show'])->name('milestones.show');
    Route::get('/grants', [GrantAllocationController::class, 'index'])->name('grants.index');
    Route::post('/grants', [GrantAllocationController::class, 'store'])->name('grants.store');
    Route::get('/grants/{grant}', [GrantAllocationController::class, 'show'])->name('grants.show');
    Route::get('/ingestion', IngestionHealthController::class)->name('ingestion.index');

    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])
        ->name('documents.download');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export.csv', [ReportController::class, 'csv'])->name('reports.csv');
    Route::get('/reports/export.pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
});
