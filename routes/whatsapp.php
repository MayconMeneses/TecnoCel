<?php

use App\Http\Controllers\WhatsApp\ReceiveWebhookController;
use App\Http\Controllers\WhatsApp\VerifyWebhookController;
use Illuminate\Support\Facades\Route;

// Webhook do WhatsApp (lote 4.3). Carregado pelo WhatsAppServiceProvider FORA do grupo web: sem sessao, cookie nem CSRF;
// a autenticacao e a assinatura do corpo (POST) e o verify token (GET). Limite de taxa 'whatsapp-webhook' aplicado no provider.
Route::get('/webhooks/whatsapp', VerifyWebhookController::class)->name('whatsapp.webhook.verify');
Route::post('/webhooks/whatsapp', ReceiveWebhookController::class)->name('whatsapp.webhook.receive');
