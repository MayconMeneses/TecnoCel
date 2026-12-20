<?php

namespace App\Livewire\Stock;

use App\Domain\Identity\Models\User;
use App\Domain\Stock\Actions\UpdateStockPhoto;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\StockPhoto;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Foto do item do estoque (D-89), na tela do item: mostra, poe, troca e tira. Id travado; a Action reautoriza e acha o
 * item pela loja da sessao. Quem so ve o estoque ve a foto, sem os botoes.
 */
final class PhotoForm extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $itemId;

    public ?TemporaryUploadedFile $photo = null;

    public string $photoMessage = '';

    public function save(UpdateStockPhoto $acao): void
    {
        $this->photoMessage = '';
        $this->resetErrorBag();
        $this->validate(['photo' => ['required', 'file', 'max:'.intdiv(StockPhoto::MAX_BYTES, 1024)]], [
            'photo.required' => 'Escolha a foto do item.',
            'photo.max' => 'A foto deve ter até '.StockPhoto::MAX_LABEL.'.',
            'photo.file' => 'Envie a foto em JPEG, PNG ou WebP.',
        ]);
        $arquivo = $this->photo;
        abort_unless($arquivo instanceof TemporaryUploadedFile, 422);
        try {
            $acao->handle($this->ator(), $this->itemId, (string) $arquivo->getRealPath());
            $this->photoMessage = 'Foto salva. Ela aparece na lista do estoque e na venda.';
        } catch (ValidationException $e) {
            $this->addError('photo', collect($e->errors())->flatten()->first() ?? 'Imagem inválida.');
        } finally {
            $arquivo->delete();
            $this->photo = null;
        }
    }

    public function remove(UpdateStockPhoto $acao): void
    {
        $this->photoMessage = '';
        $this->resetErrorBag();
        $acao->remove($this->ator(), $this->itemId);
        $this->photoMessage = 'Foto removida.';
    }

    public function render(): View
    {
        $item = StockItem::query()->findOrFail($this->itemId);
        Gate::authorize('view', $item);

        return view('livewire.stock.photo-form', ['item' => $item, 'url' => StockPhoto::url($item), 'canEdit' => Gate::allows('record', $item)]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
