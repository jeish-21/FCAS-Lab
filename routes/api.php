<?php

use App\Http\Controllers\PartnerWebhookController;
use App\Http\Controllers\StudentIntegrationController;
use Illuminate\Support\Facades\Route;

Route::post('/students/import', [StudentIntegrationController::class, 'import']);
Route::post('/partner/webhook', [PartnerWebhookController::class, 'handle']);
