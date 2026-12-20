<?php

namespace App\Livewire\Settings;

use App\Domain\Finance\Pix\PixKey;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\ServiceOrders\Attachments\AttachmentLimits;
use App\Domain\Settings\Actions\UpdatePixQrImage;
use App\Domain\Settings\Actions\UpdatePixSettings;
use App\Domain\Settings\Models\StoreSettings;
use App\Domain\Settings\StorePix;
use App\Support\Money\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** Pix da loja em "Pagamentos" (D-67): chave, nome e cidade do recebedor, previa do QR e a imagem de reserva. */
final class PixForm extends Component
{
    use WithFileUploads;

    public string $pixKeyType = '';

    public string $pixKey = '';

    public string $pixName = '';

    public string $pixCity = '';

    public ?TemporaryUploadedFile $pixImage = null;

    public string $pixMessage = '';

    public function mount(): void
    {
        $s = StoreSettings::query()->first();
        $this->pixKey = (string) $s?->pix_key;
        // Chave antiga fora do formato do Pix (ex.: celular sem +55) fica sem tipo: a tela pede para escolher e salvar de novo.
        $this->pixKeyType = $this->pixKey === '' ? '' : (string) PixKey::typeOf($this->pixKey);
        $this->pixName = (string) $s?->pix_merchant_name;
        $this->pixCity = (string) $s?->pix_merchant_city;
    }

    public function save(UpdatePixSettings $gravar): void
    {
        $this->pixMessage = '';
        $this->resetErrorBag();
        try {
            $s = $gravar->handle($this->ator(), $this->pixKeyType, $this->pixKey, $this->pixName, $this->pixCity);
            $this->pixKey = (string) $s->pix_key;
            $this->pixName = (string) $s->pix_merchant_name;
            $this->pixCity = (string) $s->pix_merchant_city;
            $this->pixMessage = $s->pix_key === null ? 'Pix apagado: as vendas mostram a imagem de reserva, se houver.' : 'Pix salvo. As vendas no Pix já mostram o QR com o valor.';
        } catch (RecentPasswordRequiredException) {
            $this->pedirSenha();
        }
    }

    public function saveImage(UpdatePixQrImage $gravar): void
    {
        $this->pixMessage = '';
        $this->resetErrorBag();
        $this->validate(['pixImage' => ['required', 'file', 'max:'.intdiv(AttachmentLimits::MAX_BYTES, 1024)]], [
            'pixImage.required' => 'Escolha a imagem do QR Code.',
            'pixImage.max' => 'A imagem deve ter até '.AttachmentLimits::MAX_LABEL.'.',
            'pixImage.file' => 'Envie a imagem em JPEG, PNG ou WebP.',
        ]);
        $arquivo = $this->pixImage;
        abort_unless($arquivo instanceof TemporaryUploadedFile, 422);
        try {
            $gravar->handle($this->ator(), (string) $arquivo->getRealPath());
            $this->pixMessage = 'Imagem do QR salva.';
        } catch (RecentPasswordRequiredException) {
            $this->pedirSenha();
        } catch (ValidationException $e) {
            $this->addError('pixImage', collect($e->errors())->flatten()->first() ?? 'Imagem inválida.');
        } finally {
            $arquivo->delete();
            $this->pixImage = null;
        }
    }

    public function removeImage(UpdatePixQrImage $gravar): void
    {
        $this->pixMessage = '';
        $this->resetErrorBag();
        try {
            $gravar->remove($this->ator());
            $this->pixMessage = 'Imagem do QR removida.';
        } catch (RecentPasswordRequiredException) {
            $this->pedirSenha();
        }
    }

    public function render(): View
    {
        $loja = $this->ator()->store_id;

        return view('livewire.settings.pix-form', [
            'example' => StorePix::forPayment($loja, Money::fromDecimalString('1.00')),
            'image' => StorePix::imageDataUri($loja),
            'types' => PixKey::TYPES,
            'savedKeyInvalid' => StorePix::hasInvalidKey(),
        ]);
    }

    private function pedirSenha(): void
    {
        session()->put('url.intended', route('loja.pagamentos'));
        $this->redirectRoute('password.confirm');
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
