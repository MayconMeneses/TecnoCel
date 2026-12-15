<?php

namespace App\Livewire\Settings;

use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\ServiceOrders\Attachments\AttachmentLimits;
use App\Domain\Settings\Actions\UpdateStoreLogo;
use App\Domain\Settings\StoreLogo;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** Logotipo da loja em "Dados da loja" (D-57): previa, envio e remocao. Sai no canto direito do termo de garantia. */
final class StoreLogoForm extends Component
{
    use WithFileUploads;

    public ?TemporaryUploadedFile $logo = null;

    public string $logoMessage = '';

    public function save(UpdateStoreLogo $atualizar): void
    {
        $this->logoMessage = '';
        $this->resetErrorBag();
        $this->validate(['logo' => ['required', 'file', 'max:'.intdiv(AttachmentLimits::MAX_BYTES, 1024)]], [
            'logo.required' => 'Escolha a imagem do logotipo.',
            'logo.max' => 'A imagem deve ter até '.AttachmentLimits::MAX_LABEL.'.',
            'logo.file' => 'Envie a imagem em JPEG, PNG ou WebP.',
        ]);
        $arquivo = $this->logo;
        abort_unless($arquivo instanceof TemporaryUploadedFile, 422);
        try {
            $atualizar->handle($this->ator(), (string) $arquivo->getRealPath());
            $this->logoMessage = 'Logotipo salvo. Ele aparece no termo de garantia.';
        } catch (RecentPasswordRequiredException) {
            $this->pedirSenha();
        } catch (ValidationException $e) {
            $this->addError('logo', collect($e->errors())->flatten()->first() ?? 'Imagem inválida.');
        } finally {
            $arquivo->delete();
            $this->logo = null;
        }
    }

    public function remove(UpdateStoreLogo $atualizar): void
    {
        $this->logoMessage = '';
        $this->resetErrorBag();
        try {
            $atualizar->remove($this->ator());
            $this->logoMessage = 'Logotipo removido.';
        } catch (RecentPasswordRequiredException) {
            $this->pedirSenha();
        }
    }

    public function render(): View
    {
        return view('livewire.settings.store-logo-form', ['preview' => StoreLogo::dataUri($this->ator()->store_id)]);
    }

    private function pedirSenha(): void
    {
        session()->put('url.intended', route('loja.dados'));
        $this->redirectRoute('password.confirm');
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
