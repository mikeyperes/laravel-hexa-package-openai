<?php

use hexa_package_openai\Http\Controllers\OpenaiSettingController;
use hexa_package_openai\Http\Controllers\PlaygroundController;
use hexa_package_openai\Http\Controllers\TranscriptionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'locked', 'system_lock', 'two_factor', 'role'])->group(function () {

    // Settings
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/openai', [OpenaiSettingController::class, 'index'])->name('openai');
        Route::post('/openai', [OpenaiSettingController::class, 'save'])->name('openai.save');
        Route::post('/openai/test', [OpenaiSettingController::class, 'test'])->name('openai.test');
        Route::post('/openai/models/sync', [OpenaiSettingController::class, 'syncModels'])->name('openai.models.sync');
        Route::post('/openai/models/purge-sync', [OpenaiSettingController::class, 'purgeAndSyncModels'])->name('openai.models.purge-sync');
    });

    // Playground
    Route::hexaRawPage('/raw-openai', [PlaygroundController::class, 'index'], 'openai.index', [
        'package' => 'openai',
        'label' => 'Playground',
        'sortOrder' => 10,
    ]);
    Route::post('/openai/chat', [PlaygroundController::class, 'chat'])->name('openai.chat');

    // Transcription
    Route::post('/api/transcribe', [TranscriptionController::class, 'transcribe'])->name('openai.transcribe');

});
