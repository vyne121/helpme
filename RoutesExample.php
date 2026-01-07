<?php

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Route;

// Items
Route::get('/items', [ApiController::class, 'indexItems']);
Route::get('/items/{id}', [ApiController::class, 'showItem']);
Route::get('/items/{id}/raw', [ApiController::class, 'showItemRaw']);
Route::post('/items', [ApiController::class, 'storeItem']);
Route::post('/items/bulk', [ApiController::class, 'bulkStoreItems']); // Fontos: az {id} elé kerüljön a specifikusabb route miatt!
Route::put('/items/{id}', [ApiController::class, 'updateItem']);

// Users
Route::get('/users', [ApiController::class, 'indexUsers']);
Route::post('/users', [ApiController::class, 'storeUser']);
Route::delete('/users/{id}', [ApiController::class, 'destroyUser']);

// Relációk (N-N)
Route::get('/users/{id}/items', [ApiController::class, 'getUserItems']);