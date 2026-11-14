<?php

use Illuminate\Support\Facades\DB;

// Protecao: a suite nunca roda (nem trunca) o banco de desenvolvimento.
it('a suite usa o banco tecnocel_test como tecnocel_app', function () {
    expect(DB::connection()->getDatabaseName())->toBe('tecnocel_test')
        ->and(DB::selectOne('select current_database() as d')->d)->toBe('tecnocel_test')
        ->and(DB::selectOne('select current_user as u')->u)->toBe('tecnocel_app');
});
