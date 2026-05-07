<?php

use App\Http\Controllers\Internal\IngestionController;
use Illuminate\Support\Facades\Route;

Route::get('/ingestion/sources', [IngestionController::class, 'sources']);
Route::post('/ingestion/runs', [IngestionController::class, 'startRun']);
Route::post('/ingestion/records', [IngestionController::class, 'storeRecord']);
Route::post('/ingestion/runs/{run}/complete', [IngestionController::class, 'completeRun']);
