<?php

use App\Domain\AuditTrail\Models\AuditEntry;
use App\Domain\Stock\Actions\UpdateStockPhoto;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\StockPhoto;
use App\Livewire\Finance\Cart;
use App\Livewire\Stock\Create;
use App\Livewire\Stock\PhotoForm;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\ImageFixture as I;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-89: foto opcional do item do estoque; aparece na lista, no item, na venda e no carrinho; so da loja da sessao.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

function fotoDoItem(StockItem $item, int $w = 1600, int $h = 800): StockItem
{
    $ator = X::admin($item->store_id);
    F::em($item->store_id, fn () => app(UpdateStockPhoto::class)->handle($ator, $item->id, I::arquivo(I::jpeg($w, $h))));

    return F::em($item->store_id, fn () => $item->refresh());
}

it('atendente poe a foto pela tela do item: reduzida a 800 px, versao gravada, auditada e servida so com cache privado', function () {
    $atd = S::atendente();
    $item = K::item(X::admin(), 2);

    F::em(F::LOJA_A, function () use ($atd, $item): void {
        $this->actingAs($atd);
        Livewire::test(PhotoForm::class, ['itemId' => $item->id])
            ->set('photo', UploadedFile::fake()->createWithContent('foto.jpg', I::jpeg(1600, 800)))
            ->call('save')->assertHasNoErrors()->assertSee('Foto salva.')->assertSee('data-foto-atual', false);
    });
    $item = F::em(F::LOJA_A, fn () => $item->refresh());
    $bytes = Storage::disk(StockPhoto::DISK)->get(StockPhoto::path($item));
    expect($item->photo_version)->toBe(substr(hash('sha256', (string) $bytes), 0, 12))
        ->and(getimagesizefromstring((string) $bytes)[0])->toBe(800)
        ->and(F::em(F::LOJA_A, fn () => AuditEntry::query()->where('action', 'stock_photo_changed')->where('subject_id', $item->id)->count()))->toBe(1);

    C::como($atd);
    $resposta = $this->get((string) StockPhoto::url($item))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    expect($resposta->getContent())->toBe($bytes)
        ->and((string) $resposta->headers->get('Cache-Control'))->toContain('private');
    $this->get((string) StockPhoto::url($item), ['If-None-Match' => (string) $resposta->headers->get('ETag')])->assertStatus(304);
});

it('tirar a foto apaga o arquivo, zera a versao e a rota passa a responder 404', function () {
    $item = fotoDoItem(K::item(X::admin(), 1));
    $admin = X::admin();
    F::em(F::LOJA_A, fn () => app(UpdateStockPhoto::class)->remove($admin, $item->id));
    $item = F::em(F::LOJA_A, fn () => $item->refresh());

    expect($item->photo_version)->toBeNull()
        ->and(Storage::disk(StockPhoto::DISK)->exists(StockPhoto::path($item)))->toBeFalse();
    C::como($admin);
    $this->get(route('estoque.foto', ['item' => $item->public_id]))->assertNotFound();
});

it('outra loja nao ve nem troca a foto (404); tecnico nao pode por foto nem abrir a rota', function () {
    $item = fotoDoItem(K::item(X::admin(), 1));
    $adminB = X::admin(F::LOJA_B);
    $tecnico = X::tecnico();

    expect(fn () => F::em(F::LOJA_B, fn () => app(UpdateStockPhoto::class)->handle($adminB, $item->id, I::arquivo(I::jpeg()))))
        ->toThrow(ModelNotFoundException::class);
    expect(fn () => F::em(F::LOJA_A, fn () => app(UpdateStockPhoto::class)->handle($tecnico, $item->id, I::arquivo(I::jpeg()))))
        ->toThrow(AuthorizationException::class);

    C::como($adminB);
    $this->get((string) StockPhoto::url($item))->assertNotFound();
    C::como($tecnico);
    $this->get((string) StockPhoto::url($item))->assertForbidden();
});

it('arquivo acima de 10 MB e arquivo que nao e imagem sao recusados sem gravar nada', function () {
    $admin = X::admin();
    $item = K::item($admin, 1);
    $grande = tempnam(sys_get_temp_dir(), 'foto');
    file_put_contents($grande, I::jpeg().str_repeat("\0", StockPhoto::MAX_BYTES));

    expect(fn () => F::em(F::LOJA_A, fn () => app(UpdateStockPhoto::class)->handle($admin, $item->id, $grande)))
        ->toThrow(ValidationException::class);
    expect(fn () => F::em(F::LOJA_A, fn () => app(UpdateStockPhoto::class)->handle($admin, $item->id, I::arquivo('isto nao e imagem'))))
        ->toThrow(ValidationException::class);
    expect(F::em(F::LOJA_A, fn () => $item->refresh())->photo_version)->toBeNull();
    @unlink($grande);
});

it('lista do estoque mostra a miniatura so do item com foto; na venda, a foto aparece ao escolher e na linha do carrinho', function () {
    $admin = X::admin();
    $comFoto = fotoDoItem(K::item($admin, 3, barcode: K::ean13()));
    $semFoto = K::item($admin, 3);

    C::como($admin);
    // Cada item pela busca da lista (nome unico): o banco de testes acumula itens e a lista mostra so os 300 primeiros.
    $linhaComFoto = (string) $this->get(route('estoque.index', ['q' => $comFoto->name]))->assertOk()->getContent();
    expect(substr_count($linhaComFoto, 'data-miniatura'))->toBe(1)
        ->and($linhaComFoto)->toContain(e((string) StockPhoto::url($comFoto)))->toContain($comFoto->name);
    $linhaSemFoto = (string) $this->get(route('estoque.index', ['q' => $semFoto->name]))->assertOk()->getContent();
    expect(substr_count($linhaSemFoto, 'data-miniatura'))->toBe(0)->and($linhaSemFoto)->toContain($semFoto->name);

    F::em(F::LOJA_A, function () use ($admin, $comFoto, $semFoto): void {
        $this->actingAs($admin);
        Livewire::test(Cart::class)
            ->set('stockItem', $semFoto->public_id)->assertDontSee('data-foto-escolhida', false)
            ->set('stockItem', $comFoto->public_id)->assertSee('data-foto-escolhida', false)
            ->set('stockItem', '')->set('code', (string) $comFoto->barcode)->call('scan')
            ->assertSee('data-miniatura', false)->assertSee(e((string) StockPhoto::url($comFoto)), false);
    });
});

it('foto ja no cadastro (pedido do dono, 2026-12-20): grava com o item e a busca pelo nome mostra a miniatura; imagem recusada nao impede o cadastro', function () {
    $atd = S::atendente();
    [$com, $sem] = ['Capinha Foto '.bin2hex(random_bytes(3)), 'Capinha Ruim '.bin2hex(random_bytes(3))];

    F::em(F::LOJA_A, function () use ($atd, $com, $sem): void {
        $this->actingAs($atd);
        Livewire::test(Create::class)->set('name', $com)->set('quantity', '3')
            ->set('photo', UploadedFile::fake()->createWithContent('foto.jpg', I::jpeg(1600, 800)))
            ->call('save')->assertHasNoErrors()->assertRedirect();
        expect(session('estoque'))->toContain('Foto salva.');
        Livewire::test(Create::class)->set('name', $sem)->set('quantity', '1')
            ->set('photo', UploadedFile::fake()->createWithContent('foto.jpg', 'isto nao e imagem'))
            ->call('save')->assertHasNoErrors()->assertRedirect();
        expect(session('estoque'))->toContain('A foto não foi salva');
    });
    $itemCom = F::em(F::LOJA_A, fn () => StockItem::query()->where('name', $com)->firstOrFail());
    $itemSem = F::em(F::LOJA_A, fn () => StockItem::query()->where('name', $sem)->firstOrFail());
    expect($itemCom->photo_version)->not->toBeNull()->and(F::em(F::LOJA_A, fn () => $itemCom->balance()))->toBe(3)
        ->and(getimagesizefromstring((string) Storage::disk(StockPhoto::DISK)->get(StockPhoto::path($itemCom)))[0])->toBe(800)
        ->and($itemSem->photo_version)->toBeNull();

    C::como($atd);
    $busca = $this->get(route('estoque.index', ['q' => $com]))->assertOk()->getContent();
    expect(substr_count((string) $busca, 'data-miniatura'))->toBe(1)->and($busca)->toContain(e((string) StockPhoto::url($itemCom)));
});
