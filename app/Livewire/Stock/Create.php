<?php

namespace App\Livewire\Stock;

use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Identity\Models\User;
use App\Domain\Stock\Actions\CreateStockItem;
use App\Domain\Stock\Actions\UpdateStockPhoto;
use App\Domain\Stock\Enums\DeviceCondition;
use App\Domain\Stock\KnownStockItems;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\StockPhoto;
use App\Livewire\Finance\SaleDeviceFields;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Cadastro de item no estoque com a entrada inicial (D-50). Peca e acessorio: nome, quantidade e codigo de barras
 * opcional (o leitor preenche o campo). Aparelho: um por cadastro, com tipo, marca, modelo, estado e IMEI (D-61: escolha
 * pela pesquisa ou pelas listas). A Action valida. Foto opcional ja no cadastro (D-89, pedido do dono em 2026-12-20): grava
 * depois do item, pela mesma Action da tela do item; se a imagem for recusada, o item fica cadastrado e a tela do item avisa.
 */
#[Layout('layouts.app')]
#[Title('Cadastrar item no estoque')]
final class Create extends Component
{
    use SaleDeviceFields;
    use WithFileUploads;

    public string $kind = 'accessory';

    public string $name = '';

    public string $barcode = '';

    public string $quantity = '1';

    public string $unitCost = '';

    public string $salePrice = '';

    public string $minQuantity = '';

    public ?TemporaryUploadedFile $photo = null;

    /** D-116: ja existe item com este nome; a tela pergunta antes de gravar outro. */
    public bool $askSame = false;

    public function mount(): void
    {
        Gate::authorize('create', StockItem::class);
    }

    public function updated(string $campo): void
    {
        if (in_array($campo, ['kind', 'name'], true)) {
            $this->askSame = false;
        }
    }

    /** @param bool $outro a pessoa ja respondeu que nao e o mesmo produto */
    public function save(CreateStockItem $cadastrar, UpdateStockPhoto $foto, KnownStockItems $conhecidos, bool $outro = false): void
    {
        $this->resetErrorBag();
        Gate::authorize('create', StockItem::class);
        $this->askSame = ! $outro && $conhecidos->sameName($this->kind, $this->name);
        if ($this->askSame) {
            return;
        }
        $this->validate(['photo' => ['nullable', 'file', 'max:'.intdiv(StockPhoto::MAX_BYTES, 1024)]], [
            'photo.max' => 'A foto deve ter até '.StockPhoto::MAX_LABEL.'.',
            'photo.file' => 'Envie a foto em JPEG, PNG ou WebP.',
        ]);
        $item = $cadastrar->handle($this->ator(), [
            'kind' => $this->kind,
            'name' => $this->name,
            'barcode' => $this->barcode,
            'quantity' => $this->quantity,
            'unitCost' => $this->unitCost,
            'salePrice' => $this->salePrice,
            'minQuantity' => $this->minQuantity,
        ], $this->device());
        session()->flash('estoque', 'Item cadastrado com '.$item->balance().' em estoque.'.$this->gravarFoto($foto, $item));
        $this->redirectRoute('estoque.show', ['item' => $item->public_id]);
    }

    public function render(): View
    {
        return view('livewire.stock.create', [
            'kinds' => SaleKind::cases(),
            'conditions' => DeviceCondition::cases(),
            'picker' => $this->devicePicker(),
            'known' => app(KnownStockItems::class)->handle($this->kind, $this->name, $this->barcode, $this->deviceImei),
        ]);
    }

    /** Grava a foto escolhida, se houver; devolve o complemento do aviso (vazio quando nao ha foto). */
    private function gravarFoto(UpdateStockPhoto $foto, StockItem $item): string
    {
        $arquivo = $this->photo;
        if (! $arquivo instanceof TemporaryUploadedFile) {
            return '';
        }
        try {
            $foto->handle($this->ator(), $item->id, (string) $arquivo->getRealPath());

            return ' Foto salva.';
        } catch (ValidationException $e) {
            return ' A foto não foi salva ('.rtrim((string) (collect($e->errors())->flatten()->first() ?? 'imagem inválida'), '.').'): escolha outra abaixo.';
        } finally {
            $arquivo->delete();
            $this->photo = null;
        }
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
