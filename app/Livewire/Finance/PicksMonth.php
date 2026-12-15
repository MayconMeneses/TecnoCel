<?php

namespace App\Livewire\Finance;

use Carbon\CarbonImmutable;

/** Escolha do mes e da pagina em Vendas e Despesas: sem mes valido, o atual; nunca no futuro. Fuso da loja. */
trait PicksMonth
{
    /** AAAA-MM. */
    public string $mes = '';

    public int $pagina = 1;

    public function mountPicksMonth(): void
    {
        $this->mes = (string) request()->query('mes', '');
        $this->mes = $this->mesEscolhido()->format('Y-m');
    }

    public function updatedMes(): void
    {
        $this->pagina = 1;
    }

    public function mudarMes(int $passo): void
    {
        $this->mes = $this->mesEscolhido()->addMonths($passo < 0 ? -1 : 1)->format('Y-m');
        $this->mes = $this->mesEscolhido()->format('Y-m');
        $this->pagina = 1;
    }

    public function irPara(int $pagina): void
    {
        $this->pagina = $pagina;
    }

    protected function mesEscolhido(): CarbonImmutable
    {
        $atual = CarbonImmutable::now('America/Fortaleza')->startOfMonth();
        if (preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $this->mes) !== 1 || $this->mes > $atual->format('Y-m')) {
            return $atual;
        }

        return CarbonImmutable::parse($this->mes.'-01 00:00:00', 'America/Fortaleza');
    }

    protected function paginaEscolhida(): int
    {
        return min(10000, max(1, $this->pagina));
    }
}
