<?php

namespace App\Domain\Customers\Actions;

use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;

/** Lista paginada da loja do ator, com pesquisa por trecho do nome ou do telefone. */
class SearchCustomers
{
    /** @return Paginator<int, Customer> */
    public function handle(User $ator, string $busca, int $porPagina = 15): Paginator
    {
        Gate::forUser($ator)->authorize('viewAny', Customer::class);
        $busca = trim($busca);
        // Telefone so quando o texto nao tem letras: "Maria 2" procura o nome, nao todo telefone com o digito 2.
        $digitos = preg_match('/\p{L}/u', $busca) === 1 ? '' : (string) preg_replace('/\D+/', '', $busca);
        $like = '%'.addcslashes($busca, '\\%_').'%';

        return Customer::query()->whereNull('anonymized_at')   // D-54: cliente excluido nao aparece na lista nem na busca
            ->when($busca !== '', function ($q) use ($like, $digitos): void {
                $q->where(function ($w) use ($like, $digitos): void {
                    $w->where('name', 'ilike', $like);
                    if ($digitos !== '') {
                        $w->orWhere('phone_digits', 'like', '%'.$digitos.'%');
                    }
                });
            })
            ->orderBy('name')->orderBy('id')
            ->simplePaginate($porPagina);
    }
}
