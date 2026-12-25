<?php

namespace App\Domain\Stores\Data;

use InvalidArgumentException;

/**
 * Corpo do cadastro pelo Master (PLATFORM_API.md 3.1), ja conferido: lista permitida, sem eco do valor nas mensagens.
 * O operador vem no corpo assinado (cabecalho nao entra na assinatura) e nunca e e-mail (SecurityContext).
 */
final readonly class ProvisionRequest
{
    private function __construct(
        public int $clientId,
        public string $storeName,
        public string $adminName,
        public string $adminEmail,
        public string $apiKey,
        public string $operator,
        /** D-96: o Master liberou para esta loja um e-mail de login ja usado em outra. */
        public bool $allowSharedEmail = false,
        /** D-109: em vez de senha temporaria, o Master pede o codigo do link em que o cliente cria a senha. */
        public bool $activation = false,
    ) {}

    /**
     * @param  array<mixed>  $dados
     * @return array{0: ?self, 1: array<string, string>} pedido ou erros por campo
     */
    public static function from(array $dados): array
    {
        $erros = [];
        $cliente = $dados['clientId'] ?? null;
        if (! is_int($cliente) || $cliente < 1) {
            $erros['clientId'] = 'Identificador do cliente invalido.';
        }
        $loja = self::campo(fn () => PlatformInput::name(self::texto($dados['storeName'] ?? null)), 'storeName', $erros);
        $admin = trim((string) preg_replace('/\s+/u', ' ', self::texto($dados['adminName'] ?? null)));
        if (mb_strlen($admin) < 2 || mb_strlen($admin) > 120 || preg_match('/[\x00-\x1F\x7F<>]/u', $admin) === 1) {
            $erros['adminName'] = 'O nome do administrador deve ter de 2 a 120 caracteres.';
        }
        $email = mb_strtolower(trim(self::texto($dados['adminEmail'] ?? null)));
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $erros['adminEmail'] = 'E-mail do administrador invalido.';
        }
        $chave = self::texto($dados['apiKey'] ?? null);
        if (preg_match('/^rk_live_[0-9a-f]{64}$/', $chave) !== 1) {
            $erros['apiKey'] = 'Chave do cliente invalida.';
        }
        $operador = self::campo(fn () => PlatformInput::operator(self::texto($dados['operator'] ?? null)), 'operator', $erros);

        if ($erros !== []) {
            return [null, $erros];
        }

        /** @var int $cliente */
        return [new self($cliente, (string) $loja, $admin, $email, $chave, (string) $operador, ($dados['allowSharedEmail'] ?? false) === true, ($dados['activation'] ?? false) === true), []];
    }

    private static function texto(mixed $valor): string
    {
        return is_string($valor) ? $valor : '';
    }

    /** @param  array<string, string>  $erros */
    private static function campo(callable $validar, string $nome, array &$erros): ?string
    {
        try {
            return $validar();
        } catch (InvalidArgumentException $e) {
            $erros[$nome] = $e->getMessage();

            return null;
        }
    }
}
