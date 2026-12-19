<?php

namespace App\Domain\SupportMode;

use App\Domain\Identity\Enums\Permission;
use App\Support\Tenancy\CurrentStore;
use Illuminate\Support\Facades\DB;

/**
 * Permissoes do usuario Suporte nesta requisicao (T-21). Quem liga e a guarda do Modo Suporte, depois de conferir a
 * sessao no Master; sem isso a lista fica vazia e o Suporte nao pode nada (falha fechada). As areas liberadas pelo
 * administrador sao lidas do banco na primeira consulta, dentro do contexto da loja.
 */
final class SupportAccess
{
    /** @var list<Permission>|null */
    private ?array $permissoes = null;

    private ?int $sessao = null;

    private bool $ativo = false;

    private bool $escrita = false;

    private bool $escritaRegistrada = false;

    /** @var list<string>|null */
    private ?array $areas = null;

    /**
     * Ligada pela guarda depois de conferir a sessao. $alteracao = o Master deixou alterar (telas do estoque com botoes);
     * $registrada = esta requisicao teve o logWrite aceito, o que vale como senha recente para o Suporte.
     */
    public function start(int $supportSessionId, bool $alteracao, bool $registrada = false): void
    {
        $this->sessao = $supportSessionId;
        $this->ativo = true;
        $this->escrita = $alteracao;
        $this->escritaRegistrada = $registrada;
        $this->permissoes = null;
        $this->areas = null;
    }

    /** @param  list<Permission>  $permissoes  lista fixa (entrada e saida, que so precisam da sessao) */
    public function grant(array $permissoes, ?int $supportSessionId = null): void
    {
        $this->permissoes = $permissoes;
        $this->sessao = $supportSessionId;
        $this->ativo = false;
    }

    public function writeLogged(): bool
    {
        return $this->ativo && $this->escritaRegistrada;
    }

    public function sessionId(): ?int
    {
        return $this->sessao;
    }

    /** @return list<Permission> */
    public function permissions(): array
    {
        if (! $this->ativo) {
            return $this->permissoes ?? [];
        }
        if ($this->permissoes === null && $this->areas === null && ! app(CurrentStore::class)->has()) {
            return SupportPermissions::for($this->escrita, []);
        }
        $this->permissoes ??= SupportPermissions::for($this->escrita, $this->releasedAreas());

        return $this->permissoes;
    }

    /** @return list<string> areas liberadas e nao desfeitas nesta sessao de suporte */
    public function releasedAreas(): array
    {
        // Sem contexto de loja nao ha o que ler (e nada fica guardado): fora da transacao da loja, nenhuma area abre.
        if ($this->areas === null && $this->sessao !== null && app(CurrentStore::class)->has()) {
            $this->areas = array_values(array_map('strval', DB::table('support_grants')->where('support_session_id', $this->sessao)->whereNull('revoked_at')->pluck('area')->all()));
        }

        return $this->areas ?? [];
    }
}
