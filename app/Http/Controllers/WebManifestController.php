<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * Manifesto do aplicativo (D-69): com ele, o Chrome e o Edge oferecem "Instalar" e o sistema abre numa janela propria,
 * com o icone na area de trabalho. Nome do produto vem da config central (D-12). Sem service worker: instalar nao
 * deixa o sistema funcionar sem internet (PWA offline segue fora do escopo).
 */
final class WebManifestController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $nome = (string) config('tecnocel.name');

        return response()->json([
            'name' => $nome,
            'short_name' => $nome,
            'description' => 'Assistência técnica e vendas da loja.',
            'lang' => 'pt-BR',
            'start_url' => '/painel',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#0a1426',
            'theme_color' => '#0a1426',
            'icons' => [
                ['src' => asset('brand/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('brand/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('brand/icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
