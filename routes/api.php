<?php

use App\Http\Controllers\WhatsappController;
use Illuminate\Support\Facades\Route;

// Webhook dari server.js WA Gateway
Route::post('/wa/save-group', [WhatsappController::class, 'saveGroupWebhook']);
