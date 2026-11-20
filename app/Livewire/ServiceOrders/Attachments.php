<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\RemoveServiceOrderAttachment;
use App\Domain\ServiceOrders\Actions\UploadServiceOrderAttachment;
use App\Domain\ServiceOrders\Attachments\AttachmentLimits;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderAttachment;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** Fotos da OS (lote 2.3): envio e miniaturas no detalhe. Valida, chama a Action e mostra o resultado; sem regra de negocio. */
final class Attachments extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $orderId;

    public ?TemporaryUploadedFile $photo = null;

    /** @var array<string, string> motivo de remocao por public_id da foto */
    public array $reasons = [];

    public string $feedback = '';

    public function mount(int $orderId): void
    {
        $this->orderId = $orderId;
        Gate::authorize('view', ServiceOrder::query()->findOrFail($orderId));
    }

    public function save(UploadServiceOrderAttachment $upload): void
    {
        $this->feedback = '';
        $this->validate(['photo' => ['required', 'file', 'max:'.intdiv(AttachmentLimits::MAX_BYTES, 1024)]], [
            'photo.required' => 'Escolha uma foto para anexar.',
            'photo.max' => 'A foto deve ter até '.AttachmentLimits::MAX_LABEL.'.',
            'photo.file' => 'Envie uma foto em JPEG, PNG ou WebP.',
        ]);
        $foto = $this->photo;
        abort_unless($foto instanceof TemporaryUploadedFile, 422);

        try {
            $upload->handle(Auth::user(), $this->orderId, (string) $foto->getRealPath());
        } finally {
            $foto->delete();
            $this->photo = null;
        }
        $this->feedback = 'Foto anexada.';
    }

    public function remove(string $publicId, RemoveServiceOrderAttachment $remove): void
    {
        $this->feedback = '';
        $this->validate(["reasons.$publicId" => ['required', 'string', 'max:200']], [
            "reasons.$publicId.required" => 'Informe o motivo da remoção.',
            "reasons.$publicId.max" => 'O motivo deve ter até 200 caracteres.',
        ]);
        $anexo = ServiceOrderAttachment::query()->where('service_order_id', $this->orderId)->where('public_id', $publicId)->firstOrFail();
        $remove->handle(Auth::user(), $anexo->id, $this->reasons[$publicId]);
        unset($this->reasons[$publicId]);
        $this->feedback = 'Foto removida.';
    }

    public function render(): View
    {
        $os = ServiceOrder::query()->findOrFail($this->orderId);
        Gate::authorize('view', $os);
        /** @var User $user */
        $user = Auth::user();

        $fotos = $user->hasPermission(Permission::AttachmentView)
            ? ServiceOrderAttachment::query()->where('service_order_id', $os->id)->whereNull('deleted_at')->orderBy('created_at')->orderBy('id')->get()
            : collect();

        return view('livewire.service-orders.attachments', [
            'photos' => $fotos->map(fn (ServiceOrderAttachment $a): array => [
                'model' => $a,
                'url' => URL::temporarySignedRoute('anexos.baixar', now()->addMinutes(AttachmentLimits::LINK_MINUTES), ['attachment' => $a->public_id]),
            ]),
            'canUpload' => $user->can('create', [ServiceOrderAttachment::class, $os]),
            'canRemove' => $user->can('create', [ServiceOrderAttachment::class, $os]),
            'limit' => AttachmentLimits::MAX_PER_ORDER,
        ]);
    }
}
