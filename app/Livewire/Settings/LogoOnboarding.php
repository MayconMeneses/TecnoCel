<?php

namespace App\Livewire\Settings;

use App\Domain\Identity\Models\User;
use App\Domain\Settings\Actions\DismissLogoPrompt;
use App\Domain\Settings\StoreLogo;
use App\Domain\Settings\StoreLogoWatermark;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Tela "Logo da sua loja" no primeiro acesso do administrador (D-87): envio do logotipo pelo mesmo formulario de
 * "Dados da loja" e uma previa do termo de garantia (cabecalho e marca d'agua). "Agora nao" ou "Continuar" marcam que a
 * pessoa ja passou por aqui e levam ao painel; a tela continua aberta a quem a chamar de novo.
 */
#[Layout('layouts.app')]
#[Title('Logo da sua loja')]
final class LogoOnboarding extends Component
{
    /** O formulario filho salvou ou removeu: a pagina so precisa se redesenhar com a previa nova. */
    #[On('logo-alterado')]
    public function logoAlterado(DismissLogoPrompt $marcar): void
    {
        $marcar->handle($this->ator());
    }

    public function continuar(DismissLogoPrompt $marcar): void
    {
        $marcar->handle($this->ator());
        $this->redirectRoute('painel');
    }

    public function render(): View
    {
        $loja = $this->ator()->store_id;

        return view('livewire.settings.logo-onboarding', [
            'temLogo' => StoreLogo::exists($loja),
            'logoDoTermo' => StoreLogo::termDataUri($loja),
            'marcaDagua' => StoreLogoWatermark::for($loja),
        ]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
