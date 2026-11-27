<?php

namespace App\Domain\Devices\Catalog;

use App\Domain\Devices\Enums\DeviceType;
use App\Domain\Devices\Models\DeviceModel;
use Illuminate\Support\Str;

/**
 * Catalogo de aparelhos da loja (D-61): a lista pronta junto com o que a loja acrescentou (device_models, so da loja
 * da sessao pelo escopo e pela RLS). So sugere: venda, estoque e OS gravam o texto escolhido ou digitado.
 * Marca e modelo sao comparados sem diferenca de maiusculas, acentos e espacos.
 */
final class DeviceCatalog
{
    /** @var array<string, array<string, array<string, list<string>>>> tipo => marca => modelo => capacidades */
    private array $porTipo = [];

    /** @return list<string> marcas do tipo, em ordem alfabetica */
    public function brands(DeviceType $tipo): array
    {
        $marcas = array_keys($this->lista($tipo));
        natcasesort($marcas);

        return array_values($marcas);
    }

    /** @return list<string> modelos da marca, na ordem da lista (do mais antigo ao mais novo) e os da loja no fim */
    public function models(DeviceType $tipo, string $marca): array
    {
        return array_keys($this->lista($tipo)[$this->marcaDaLista($tipo, $marca) ?? ''] ?? []);
    }

    /** @return list<string> capacidades conhecidas do modelo, da menor para a maior */
    public function storages(DeviceType $tipo, string $marca, string $modelo): array
    {
        $marcaDaLista = $this->marcaDaLista($tipo, $marca);
        $modelos = $marcaDaLista === null ? [] : $this->lista($tipo)[$marcaDaLista];
        foreach ($modelos as $nome => $capacidades) {
            if (self::chave($nome) === self::chave($modelo)) {
                return $capacidades;
            }
        }

        return [];
    }

    public function knows(DeviceType $tipo, string $marca, string $modelo, ?string $capacidade = null): bool
    {
        $marcaDaLista = $this->marcaDaLista($tipo, $marca);
        if ($marcaDaLista === null) {
            return false;
        }
        foreach ($this->lista($tipo)[$marcaDaLista] as $nome => $capacidades) {
            if (self::chave($nome) === self::chave($modelo)) {
                return $capacidade === null || in_array(self::chave($capacidade), array_map(self::chave(...), $capacidades), true);
            }
        }

        return false;
    }

    /**
     * Pesquisa por pedacos de marca e modelo ("a15 sam", "iphone 13 pro"): todas as palavras precisam aparecer.
     *
     * @return list<array{brand: string, model: string}>
     */
    public function search(DeviceType $tipo, string $texto, int $limite = 8): array
    {
        $palavras = array_values(array_filter(explode(' ', self::chave($texto)), fn (string $p): bool => $p !== ''));
        if ($palavras === []) {
            return [];
        }
        $achados = [];
        foreach ($this->lista($tipo) as $marca => $modelos) {
            foreach (array_keys($modelos) as $modelo) {
                $alvo = self::chave($marca.' '.$modelo);
                if (array_filter($palavras, fn (string $p): bool => ! str_contains($alvo, $p)) === []) {
                    $achados[] = ['brand' => $marca, 'model' => $modelo];
                    if (count($achados) >= $limite) {
                        return $achados;
                    }
                }
            }
        }

        return $achados;
    }

    /**
     * Texto corrigido para a pesquisa que nao achou nada ("samsumg galxy" vira "Samsung Galaxy"), so se o texto
     * corrigido acha modelos. Null quando a pesquisa ja acha algo ou nao ha correcao.
     */
    public function suggest(DeviceType $tipo, string $texto): ?string
    {
        if ($this->search($tipo, $texto, 1) !== []) {
            return null;
        }
        $nomes = [];
        foreach ($this->lista($tipo) as $marca => $modelos) {
            foreach (array_keys($modelos) as $modelo) {
                $nomes[] = $marca.' '.$modelo;
            }
        }
        $corrigido = SpellingSuggestion::for($nomes, $texto);

        return $corrigido !== null && $this->search($tipo, $corrigido, 1) !== [] ? $corrigido : null;
    }

    /** Forma de comparar: minusculas, sem acento e com um espaco entre palavras. */
    public static function chave(string $valor): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', Str::lower(Str::ascii($valor))));
    }

    private function marcaDaLista(DeviceType $tipo, string $marca): ?string
    {
        return self::nomeEm(array_keys($this->lista($tipo)), $marca);
    }

    /** @param  list<string>  $nomes */
    private static function nomeEm(array $nomes, string $procurado): ?string
    {
        foreach ($nomes as $nome) {
            if (self::chave($nome) === self::chave($procurado)) {
                return $nome;
            }
        }

        return null;
    }

    /** @return array<string, array<string, list<string>>> */
    private function lista(DeviceType $tipo): array
    {
        if (isset($this->porTipo[$tipo->value])) {
            return $this->porTipo[$tipo->value];
        }
        $lista = BuiltInCatalog::of($tipo);
        foreach (DeviceModel::query()->where('type', $tipo->value)->orderBy('id')->get() as $linha) {
            $marca = self::nomeEm(array_keys($lista), $linha->brand) ?? $linha->brand;
            $modelo = self::nomeEm(array_keys($lista[$marca] ?? []), $linha->model) ?? $linha->model;
            $lista[$marca][$modelo] = self::ordenar([...($lista[$marca][$modelo] ?? []), ...$linha->storages]);
        }

        return $this->porTipo[$tipo->value] = $lista;
    }

    /**
     * Capacidades sem repeticao, da menor para a maior (TB depois de GB; o que nao for numero fica no fim).
     *
     * @param  list<string>  $capacidades
     * @return list<string>
     */
    private static function ordenar(array $capacidades): array
    {
        $unicas = [];
        foreach ($capacidades as $c) {
            $unicas[self::chave($c)] ??= $c;
        }
        $gb = fn (string $c): int => preg_match('/^(\d+)\s*(gb|tb)$/i', trim($c), $m) === 1
            ? (int) $m[1] * (strtolower($m[2]) === 'tb' ? 1024 : 1) : PHP_INT_MAX;
        $lista = array_values($unicas);
        usort($lista, fn (string $a, string $b): int => $gb($a) <=> $gb($b));

        return $lista;
    }
}
