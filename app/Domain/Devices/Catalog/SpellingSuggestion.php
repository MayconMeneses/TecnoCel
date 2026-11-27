<?php

namespace App\Domain\Devices\Catalog;

/**
 * "Voce quis dizer" da pesquisa de aparelhos: troca cada palavra que nao aparece em nenhum nome da lista pela palavra
 * mais parecida dos nomes (distancia de edicao), escrita como na lista ("samsumg" vira "Samsung", "iphnoe" vira
 * "iPhone"). Palavras curtas (ate 3 letras, como "a15") nao sao trocadas, para nao virar outro modelo.
 */
final class SpellingSuggestion
{
    /**
     * @param  list<string>  $nomes  "marca modelo" de cada aparelho da lista
     * @return string|null o texto corrigido, ou null se nada mudou
     */
    public static function for(array $nomes, string $texto): ?string
    {
        [$vocabulario, $frequencia] = self::vocabulario($nomes);
        $alvos = array_map(DeviceCatalog::chave(...), $nomes);
        $saida = [];
        $mudou = false;
        foreach (explode(' ', DeviceCatalog::chave($texto)) as $palavra) {
            if ($palavra === '') {
                continue;
            }
            $troca = self::aparece($palavra, $alvos) ? null : self::maisParecida($palavra, $vocabulario, $frequencia);
            $saida[] = $troca ?? $vocabulario[$palavra] ?? $palavra;
            $mudou = $mudou || $troca !== null;
        }

        return $mudou ? implode(' ', $saida) : null;
    }

    /**
     * @param  list<string>  $nomes
     * @return array{0: array<string, string>, 1: array<string, int>} chave da palavra => palavra como na lista, e quantas vezes aparece
     */
    private static function vocabulario(array $nomes): array
    {
        $escrita = [];
        $vezes = [];
        foreach ($nomes as $nome) {
            foreach (explode(' ', (string) preg_replace('/\s+/u', ' ', trim($nome))) as $palavra) {
                $chave = DeviceCatalog::chave($palavra);
                if (mb_strlen($chave) < 2) {
                    continue;
                }
                $escrita[$chave] ??= $palavra;
                $vezes[$chave] = ($vezes[$chave] ?? 0) + 1;
            }
        }

        return [$escrita, $vezes];
    }

    /** @param  list<string>  $alvos */
    private static function aparece(string $palavra, array $alvos): bool
    {
        foreach ($alvos as $alvo) {
            if (str_contains($alvo, $palavra)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Palavra da lista a menos de 1 erro (palavra de 4 ou 5 letras) ou 2 erros (6 ou mais). Compara com a palavra
     * inteira e com o comeco dela do mesmo tamanho ("galxy" acha "Galaxy", "motorol" acha "Motorola"). Empate: a mais usada.
     *
     * @param  array<string, string>  $vocabulario
     * @param  array<string, int>  $frequencia
     */
    private static function maisParecida(string $palavra, array $vocabulario, array $frequencia): ?string
    {
        $tamanho = strlen($palavra);
        if ($tamanho <= 3 || $tamanho > 30) {
            return null;
        }
        $limite = $tamanho <= 5 ? 1 : 2;
        $melhor = null;
        $menor = PHP_INT_MAX;
        foreach ($vocabulario as $chave => $escrita) {
            $distancia = min(levenshtein($palavra, $chave), levenshtein($palavra, substr($chave, 0, $tamanho)));
            if ($distancia > $limite) {
                continue;
            }
            if ($distancia < $menor || ($distancia === $menor && $melhor !== null && $frequencia[$chave] > $frequencia[DeviceCatalog::chave($melhor)])) {
                $melhor = $escrita;
                $menor = $distancia;
            }
        }

        return $melhor;
    }
}
