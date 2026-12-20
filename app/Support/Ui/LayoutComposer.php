<?php

namespace App\Support\Ui;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Licensing\BillingStatus;
use App\Domain\Settings\StoreLogo;
use App\Domain\Stores\Models\Store;
use App\Domain\SupportMode\Data\SupportSession;
use App\Domain\SupportMode\Queries\OpenSupportSession;
use App\Support\Tenancy\CurrentStore;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;

/** Dados do layout unico: nome do produto (config central, D-12) e nome da loja do usuario autenticado (sessao). */
final class LayoutComposer
{
    public function compose(View $view): void
    {
        $usuario = auth()->user();
        $loja = $usuario instanceof User ? Store::query()->whereKey($usuario->store_id)->value('name') : null;
        // Tema escolhido no botao da barra (D-35): so "claro" ou "escuro"; qualquer outro valor segue o sistema.
        $tema = request()->cookie('tema');
        // D-87: com logotipo da loja, ele substitui a logo do sistema na barra; sem usuario (login), fica a do sistema.
        $versaoDaLogo = $usuario instanceof User ? StoreLogo::version($usuario->store_id) : null;
        $view->with([
            'tema' => in_array($tema, ['claro', 'escuro'], true) ? $tema : null,
            'logo' => $versaoDaLogo !== null ? route('loja.logo', ['v' => $versaoDaLogo]) : self::logo(),
            'logoDaLoja' => $versaoDaLogo !== null,
            'logoAlt' => $versaoDaLogo !== null ? 'Logotipo de '.(is_string($loja) ? $loja : 'sua loja') : (string) config('tecnocel.logo_alt'),
            'produto' => (string) config('tecnocel.name'),
            'versao' => (string) config('tecnocel.version'),
            'nomeDaLoja' => is_string($loja) ? $loja : null,
            'usuarioDoLayout' => $usuario instanceof User ? $usuario : null,
            // Modo Suporte (D-81): faixa em todas as telas, com quem do suporte esta e o modo do painel.
            'suporteDoLayout' => $usuario instanceof User && $usuario->isSupport() && request()->hasSession() ? SupportSession::from(request()->session()) : null,
            // D-85: para o administrador, faixa "O suporte esta conectado" (atualizada a cada 30 s por suporte-admin.js).
            'suporteConectado' => $usuario instanceof User && ! $usuario->isSupport() && $usuario->can(Permission::SupportRelease->value)
                && app(CurrentStore::class)->has() ? app(OpenSupportSession::class)->find() : null,
            'faixaSuporteAdmin' => $usuario instanceof User && ! $usuario->isSupport() && $usuario->can(Permission::SupportRelease->value),
            // D-86: faixa de loja bloqueada (para todos) ou de mensalidade em atraso (para quem paga); so com loja no contexto.
            'cobrancaDoLayout' => $usuario instanceof User && app(CurrentStore::class)->has() ? self::cobranca($usuario) : null,
        ]);
    }

    /** @return array{bloqueada: bool, prazo: ?string, paga: bool}|null */
    private static function cobranca(User $usuario): ?array
    {
        $r = app(BillingStatus::class)->summary($usuario->store_id);
        if ($r === null) {
            return null;
        }
        $paga = $usuario->can(Permission::BillingView->value);
        $prazo = $r->billing_status === 'past_due' && is_string($r->grace_ends_at)
            ? Carbon::parse($r->grace_ends_at)->setTimezone((string) config('app.timezone'))->format('d/m/Y') : null;
        if ($r->billing_blocked !== true && ($prazo === null || ! $paga)) {
            return null;
        }

        return ['bloqueada' => $r->billing_blocked === true, 'prazo' => $prazo, 'paga' => $paga];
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
