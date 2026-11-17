<?php

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Security');

// Nenhuma chamada HTTP real na suite (D-09): requisicao sem Http::fake falha.
pest()->beforeEach(fn () => Http::preventStrayRequests())->in('Feature', 'Security');
