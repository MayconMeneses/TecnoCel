<?php

namespace App\Support\Security;

use InvalidArgumentException;

/**
 * Filtro do contexto de eventos e logs de seguranca (SECURITY_BASELINE secao 8, "o que nunca entra em log").
 * Lista de chaves proibidas, valores escalares curtos e rejeicao de e-mail e de sequencias longas de digitos
 * (telefone, CPF, CNPJ). Em caso de violacao lanca excecao: e erro de programacao, nao algo a mascarar.
 */
final class SecurityContext
{
    private const FORBIDDEN_KEYS = '/(pass|senha|secret|segredo|token|cookie|authorization|api[_-]?key|cpf|cnpj|phone|telefone|celular|e[_-]?mail|nome|name|address|endereco|body|payload|session)/i';

    /**
     * @param  array<array-key, mixed>  $context
     * @return array<string, scalar|null>
     */
    public static function clean(array $context): array
    {
        foreach ($context as $chave => $valor) {
            if (! is_string($chave) || preg_match('/^[a-z][a-z0-9_]*$/', $chave) !== 1) {
                throw new InvalidArgumentException('Chave invalida no contexto de seguranca.');
            }
            if (preg_match(self::FORBIDDEN_KEYS, $chave) === 1) {
                throw new InvalidArgumentException('Chave proibida no contexto de seguranca.');
            }
            if ($valor !== null && ! is_scalar($valor)) {
                throw new InvalidArgumentException('Contexto de seguranca aceita so valores escalares.');
            }
            if (is_string($valor)) {
                self::assertSafeString($valor);
            }
        }
        if (strlen((string) json_encode($context)) > 4000) {
            throw new InvalidArgumentException('Contexto de seguranca grande demais.');
        }

        /** @var array<string, scalar|null> $context */
        return $context;
    }

    private static function assertSafeString(string $valor): void
    {
        if (mb_strlen($valor) > 200
            || preg_match('/[^@\s]+@[^@\s]+\.[^@\s]+/', $valor) === 1
            || preg_match('/\d(?:[\s().+-]{0,2}\d){9,}/', $valor) === 1) {
            throw new InvalidArgumentException('Valor proibido no contexto de seguranca.');
        }
    }
}
