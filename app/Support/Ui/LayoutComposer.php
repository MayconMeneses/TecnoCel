<?php

namespace App\Support\Ui;

use App\Domain\Identity\Models\User;
use App\Domain\Stores\Models\Store;
use Illuminate\Contracts\View\View;

/** Dados do layout unico: nome do produto (config central, D-12) e nome da loja do usuario autenticado (sessao). */
final class LayoutComposer
{
    public function compose(View $view): void
    {
        $usuario = auth()->user();
        $loja = $usuario instanceof User ? Store::query()->whereKey($usuario->store_id)->value('name') : null;
        // Tema escolhido no botao da barra (D-35): so "claro" ou "escuro"; qualquer outro valor segue o sistema.
        $tema = request()->cookie('tema');
        $view->with([
            'tema' => in_array($tema, ['claro', 'escuro'], true) ? $tema : null,
            'logo' => self::logo(),
            'logoAlt' => (string) config('tecnocel.logo_alt'),
            'produto' => (string) config('tecnocel.name'),
            'versao' => (string) config('tecnocel.version'),
            'nomeDaLoja' => is_string($loja) ? $loja : null,
            'usuarioDoLayout' => $usuario instanceof User ? $usuario : null,
        ]);
    }

    /** Logomarca do produto (D-36): o primeiro de public/brand/logo.{svg,png,webp} que existir; sem arquivo, nada. */
    private static function logo(): ?string
    {
        foreach (['svg', 'png', 'webp'] as $extensao) {
            if (is_file(public_path("brand/logo.$extensao"))) {
                return asset("brand/logo.$extensao");
            }
        }

        return null;
    }
}
