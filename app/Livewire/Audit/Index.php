<?php

namespace App\Livewire\Audit;

use App\Domain\AuditTrail\Actions\ListAuditTrail;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Tela Auditoria (D-55): quem fez o que e quando, so leitura e so para o administrador. Uma fonte por vez, paginada, no
 * periodo escolhido (padrao: ultimos 30 dias, ate 366 dias) e, se quiser, de um usuario. A Action reautoriza.
 */
#[Layout('layouts.app')]
#[Title('Auditoria')]
final class Index extends Component
{
    public const FONTES = [
        'alteracoes' => 'Alterações de cadastro', 'acessos' => 'Acessos e segurança', 'ordens' => 'Ordens de serviço',
        'pagamentos' => 'Pagamentos', 'fiado' => 'Fiado recebido', 'fiado-estornos' => 'Fiado estornado', 'fiado-abatimentos' => 'Fiado abatido', 'vendas' => 'Vendas', 'despesas' => 'Despesas', 'estoque' => 'Estoque',
    ];

    #[Url]
    public string $fonte = 'alteracoes';

    #[Url]
    public string $de = '';

    #[Url]
    public string $ate = '';

    #[Url]
    public string $usuario = '';

    #[Url]
    public int $pagina = 1;

    public function mount(): void
    {
        abort_unless($this->ator()->hasPermission(Permission::SecurityEventView), 403);
        $hoje = CarbonImmutable::now('America/Fortaleza');
        $this->ate = $this->data($this->ate) === null ? $hoje->format('Y-m-d') : $this->ate;
        $this->de = $this->data($this->de) === null ? $hoje->subDays(29)->format('Y-m-d') : $this->de;
    }

    public function updated(string $campo): void
    {
        if ($campo !== 'pagina') {
            $this->pagina = 1;
        }
    }

    public function irPara(int $pagina): void
    {
        $this->pagina = max(1, $pagina);
    }

    public function render(ListAuditTrail $listar): View
    {
        $hoje = CarbonImmutable::now('America/Fortaleza');
        $ate = $this->data($this->ate) ?? $hoje;
        $de = $this->data($this->de) ?? $ate->subDays(29);
        if ($de->greaterThan($ate) || $de->diffInDays($ate) > 366) {
            $de = $ate->subDays(29);
        }
        $usuario = ctype_digit($this->usuario) ? (int) $this->usuario : null;

        return view('livewire.audit.index', [
            'rows' => $listar->handle($this->ator(), $this->fonte, $de, $ate, $usuario, max(1, $this->pagina)),
            'fontes' => self::FONTES,
            'users' => User::query()->orderBy('name')->limit(200)->get(['id', 'name']),
            'periodo' => [$de, $ate],
        ]);
    }

    private function data(string $texto): ?CarbonImmutable
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $texto) === 1 ? CarbonImmutable::createFromFormat('Y-m-d', $texto, 'America/Fortaleza') ?: null : null;
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
