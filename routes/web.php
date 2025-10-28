<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PromptVersionController;
use App\Http\Controllers\PromptLineController;
use App\Http\Controllers\PromptSectionController;

/*
|--------------------------------------------------------------------------
| Web Routes (Laravel Admin Interface)
|--------------------------------------------------------------------------
|
| These routes handle the web-based admin interface for managing prompts
|
*/

// Dashboard / Home
Route::get('/', function () {
    return redirect()->route('prompts.index');
});

// Prompt Version Management
Route::prefix('prompts')->name('prompts.')->group(function () {
    // List all versions
    Route::get('/', [PromptVersionController::class, 'index'])->name('index');

    // Create new version
    Route::get('/create', [PromptVersionController::class, 'create'])->name('create');
    Route::post('/', [PromptVersionController::class, 'store'])->name('store');

    // View/Edit specific version
    Route::get('/{id}', [PromptVersionController::class, 'show'])->name('show');
    Route::get('/{id}/edit', [PromptVersionController::class, 'edit'])->name('edit');
    Route::put('/{id}', [PromptVersionController::class, 'update'])->name('update');
    Route::delete('/{id}', [PromptVersionController::class, 'destroy'])->name('destroy');

    // Version actions
    Route::post('/{id}/clone', [PromptVersionController::class, 'clone'])->name('clone');
    Route::post('/{id}/activate', [PromptVersionController::class, 'activate'])->name('activate');
    Route::get('/{id}/render', [PromptVersionController::class, 'render'])->name('render');
    Route::get('/{id}/stats', [PromptVersionController::class, 'stats'])->name('stats');
});

// Prompt Line Management (AJAX endpoints)
Route::prefix('lines')->name('lines.')->group(function () {
    Route::get('/', [PromptLineController::class, 'index'])->name('index');
    Route::post('/', [PromptLineController::class, 'store'])->name('store');
    Route::get('/{id}', [PromptLineController::class, 'show'])->name('show');
    Route::put('/{id}', [PromptLineController::class, 'update'])->name('update');
    Route::delete('/{id}', [PromptLineController::class, 'destroy'])->name('destroy');

    // Line actions
    Route::post('/reorder', [PromptLineController::class, 'reorder'])->name('reorder');
    Route::post('/{id}/move', [PromptLineController::class, 'moveToSection'])->name('moveToSection');
    Route::get('/version/{versionId}/grouped', [PromptLineController::class, 'grouped'])->name('grouped');
});

// Section Management (AJAX endpoints)
Route::prefix('sections')->name('sections.')->group(function () {
    Route::get('/', [PromptSectionController::class, 'index'])->name('index');
    Route::post('/', [PromptSectionController::class, 'store'])->name('store');
    Route::get('/{id}', [PromptSectionController::class, 'show'])->name('show');
    Route::put('/{id}', [PromptSectionController::class, 'update'])->name('update');
    Route::delete('/{id}', [PromptSectionController::class, 'destroy'])->name('destroy');

    // Section actions
    Route::post('/reorder', [PromptSectionController::class, 'reorder'])->name('reorder');
});
