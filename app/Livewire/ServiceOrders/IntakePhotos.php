<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\UploadServiceOrderAttachment;
use App\Domain\ServiceOrders\Attachments\AttachmentLimits;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderAttachment;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Fotos do aparelho recebido, opcionais, na abertura da OS (D-98). Entra uma por vez: cada envio cabe no limite do
 * servidor (D-40) e no celular da para tirar a foto na hora. So vao para a OS depois de aberta, pela mesma Action da
 * tela da ordem; se uma for recusada, a ordem continua aberta e o aviso explica.
 */
trait IntakePhotos
{
    use WithFileUploads;

    /** Foto que acabou de ser escolhida; passa para a lista assim que chega. */
    public ?TemporaryUploadedFile $photo = null;

    /** @var array<int, TemporaryUploadedFile> fotos aceitas; trancada: o navegador so acrescenta por $photo */
    #[Locked]
    public array $photos = [];

    /** Muda a cada escolha, para o campo voltar vazio. */
    #[Locked]
    public int $photoField = 0;

    public function updatedPhoto(): void
    {
        $foto = $this->photo;
        if (! $foto instanceof TemporaryUploadedFile) {
            return;
        }
        $this->photoField++;
        try {
            if (count($this->photos) >= AttachmentLimits::MAX_AT_INTAKE) {
                throw ValidationException::withMessages(['photo' => 'São no máximo '.AttachmentLimits::MAX_AT_INTAKE.' fotos na abertura. Retire uma para trocar.']);
            }
            $this->validate(['photo' => ['file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:'.intdiv(AttachmentLimits::MAX_BYTES, 1024)]], [
                'photo.max' => 'A foto deve ter até '.AttachmentLimits::MAX_LABEL.'.',
                'photo.*' => 'Envie a foto em JPEG, PNG ou WebP.',
            ]);
        } catch (ValidationException $e) {
            $foto->delete();
            $this->photo = null;
            throw $e;
        }
        $this->photos[] = $foto;
        $this->photo = null;
    }

    public function removePhoto(int $posicao): void
    {
        $this->resetErrorBag('photo');
        if (isset($this->photos[$posicao])) {
            $this->photos[$posicao]->delete();
            unset($this->photos[$posicao]);
            $this->photos = array_values($this->photos);
        }
    }

    protected function canAddPhotos(User $ator): bool
    {
        // O suporte nao poe foto (D-85); o envio tambem e recusado no servidor.
        return ! $ator->isSupport() && $ator->hasPermission(Permission::AttachmentUpload);
    }

    /** Grava as fotos escolhidas na OS aberta e devolve o complemento do aviso (vazio quando nao ha foto). */
    private function storePhotos(User $ator, ServiceOrder $os): string
    {
        // Envio repetido (duplo clique) devolve a mesma OS: as fotos dela ja foram gravadas.
        if ($this->photos === [] || ServiceOrderAttachment::query()->where('service_order_id', $os->id)->exists()) {
            return '';
        }
        $salvas = 0;
        $recusadas = [];
        foreach ($this->photos as $i => $foto) {
            try {
                app(UploadServiceOrderAttachment::class)->handle($ator, $os->id, (string) $foto->getRealPath());
                $salvas++;
            } catch (ValidationException $e) {
                $recusadas[] = 'A foto '.($i + 1).' não foi salva ('.rtrim((string) (collect($e->errors())->flatten()->first() ?? 'imagem inválida'), '.').').';
            } finally {
                $foto->delete();
            }
        }
        $this->photos = [];
        $aviso = match (true) {
            $salvas === 0 => [],
            $salvas === 1 => ['1 foto salva.'],
            default => [$salvas.' fotos salvas.'],
        };
        if ($recusadas !== []) {
            $recusadas[] = 'Escolha outra em Ver fotos.';
        }

        return ' '.implode(' ', [...$aviso, ...$recusadas]);
    }
}
