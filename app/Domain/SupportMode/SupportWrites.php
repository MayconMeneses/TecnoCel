<?php

namespace App\Domain\SupportMode;

/**
 * Lista fechada do que o suporte pode chamar (T-21, D-85). Escrita: so o cadastro de produto e o ajuste de quantidade,
 * cada uma com o procedurePath do logWrite. Sem escrita: navegacao e telas (paginar, trocar mes, abrir formulario). O
 * resto e recusado antes de chegar ao componente. Um teste confere que toda acao publica de todo componente esta aqui.
 */
final class SupportWrites
{
    /** componente::metodo => procedurePath do support.logWrite */
    public const WRITES = [
        'stock.create::save' => 'stock.item.create',
        'stock.show::update' => 'stock.item.update',
        'stock.show::adjust' => 'stock.movement.adjust',
    ];

    /** Chamadas sem escrita, por componente (o Livewire tira o ".index" do nome); paginacao e especiais valem para todos. */
    public const READS = [
        'audit' => ['irPara'],
        'credit' => ['startReceive', 'startWriteOff', 'startReversal', 'cancel', 'showAll'],
        'finance.expenses' => ['mountPicksMonth', 'mudarMes', 'irPara'],
        'finance.sales' => ['mountPicksMonth', 'mudarMes', 'irPara'],
        'reports.summary-detail' => ['mountPicksMonth', 'mudarMes', 'irPara'],
        'finance.cart' => ['scan', 'pickDevice', 'useDeviceSuggestion', 'pickBuyer', 'clearBuyer', 'pickStockItem', 'pickFirstStockItem', 'clearStockItem', 'showShelf'],
        'service-orders.counter-quote-form' => ['toData'],
        'service-orders.form' => ['pickDevice', 'useDeviceSuggestion'],
        'settings.card-machines' => ['create', 'edit', 'cancel'],
        'stock.create' => ['pickDevice', 'useDeviceSuggestion'],
        'stock' => ['scan'],
    ];

    /** Nome de campo aceito no resumo: o mesmo KEY do supportWriteSummarySchema do Master (sem ponto, ate 41). */
    private const CAMPO = '/^[A-Za-z][A-Za-z0-9_]{0,40}$/';

    public const READS_ANY = ['queryStringHandlesPagination', 'getPage', 'previousPage', 'nextPage', 'gotoPage', 'resetPage',
        'setPage', '$refresh', '$set', '$toggle', '$commit'];

    /**
     * Classifica uma requisicao que muda estado (nome da rota e o "components" do corpo do Livewire). null = recusada;
     * lista vazia = sem escrita; senao, as escritas.
     *
     * @return list<array{path: string, component: string, method: string, fields: list<string>}>|null
     */
    public static function classify(string $rota, mixed $componentes): ?array
    {
        if (in_array($rota, ['csp.report'], true)) {
            return [];
        }
        if (! str_ends_with($rota, 'livewire.update')) {
            return null;
        }
        if (! is_array($componentes) || $componentes === []) {
            return null;
        }
        $escritas = [];
        foreach ($componentes as $c) {
            $memo = is_array($c) && is_string($c['snapshot'] ?? null) ? json_decode($c['snapshot'], true) : null;
            $nome = is_array($memo) ? ($memo['memo']['name'] ?? null) : null;
            if (! is_string($nome)) {
                return null;
            }
            $campos = array_values(array_filter(array_keys(is_array($c['updates'] ?? null) ? $c['updates'] : []),
                fn ($k) => is_string($k) && preg_match(self::CAMPO, $k) === 1));
            foreach (is_array($c['calls'] ?? null) ? $c['calls'] : [] as $chamada) {
                $metodo = is_array($chamada) ? ($chamada['method'] ?? null) : null;
                if (! is_string($metodo)) {
                    return null;
                }
                if (isset(self::WRITES[$nome.'::'.$metodo])) {
                    $escritas[] = ['path' => self::WRITES[$nome.'::'.$metodo], 'component' => $nome, 'method' => $metodo, 'fields' => array_slice($campos, 0, 40)];
                } elseif (! in_array($metodo, self::READS_ANY, true) && ! in_array($metodo, self::READS[$nome] ?? [], true)) {
                    return null;
                }
            }
        }

        return $escritas;
    }

    /**
     * Resumo do support.logWrite no formato exato do supportWriteSummarySchema do Master (objeto estrito com fields,
     * ids, codes e flags; ids e flags vao como objeto vazio). Faltar uma chave faz o Master recusar a escrita inteira.
     *
     * @param  array{path: string, component: string, method: string, fields: list<string>}  $escrita
     * @return array{fields: list<string>, ids: object, codes: array{componente: string, metodo: string}, flags: object}
     */
    public static function summary(array $escrita): array
    {
        return [
            'fields' => $escrita['fields'],
            'ids' => new \stdClass,
            'codes' => ['componente' => substr(str_replace('.', '_', $escrita['component']), 0, 32), 'metodo' => substr($escrita['method'], 0, 32)],
            'flags' => new \stdClass,
        ];
    }
}
