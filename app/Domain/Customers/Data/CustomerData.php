<?php

namespace App\Domain\Customers\Data;

use App\Domain\Customers\PhoneNumber;
use Illuminate\Validation\ValidationException;

/** Dados validados e normalizados do cliente. CPF nao existe aqui de proposito (minimizacao, REQ-025); endereco opcional (D-73). */
final readonly class CustomerData
{
    private function __construct(
        public string $name,
        public string $phone,
        public string $phoneDigits,
        public ?string $whatsappPhone,
        public ?string $notes,
        public ?string $address = null,
    ) {}

    public static function make(string $nome, string $telefone, string $whatsapp, string $observacoes, string $endereco = ''): self
    {
        $erros = [];
        $nome = trim((string) preg_replace('/\s+/u', ' ', $nome));
        if (mb_strlen($nome) < 2 || mb_strlen($nome) > 120) {
            $erros['name'] = 'O nome deve ter de 2 a 120 caracteres.';
        }
        $telefone = trim($telefone);
        $digitos = PhoneNumber::digits($telefone);
        if ($digitos === null || mb_strlen($telefone) > 20) {
            $erros['phone'] = 'Informe um telefone válido com DDD, por exemplo (85) 99999-0000.';
        }
        $wa = null;
        if (trim($whatsapp) !== '') {
            $waDigitos = PhoneNumber::digits($whatsapp);
            if ($waDigitos === null) {
                $erros['whatsapp'] = 'Informe um WhatsApp válido com DDD ou deixe em branco.';
            } else {
                $wa = PhoneNumber::e164($waDigitos);
            }
        }
        $observacoes = trim($observacoes);
        if (mb_strlen($observacoes) > 1000) {
            $erros['notes'] = 'As observações aceitam até 1000 caracteres.';
        }
        $endereco = trim((string) preg_replace('/\s+/u', ' ', $endereco));
        if ($endereco !== '' && (mb_strlen($endereco) < 3 || mb_strlen($endereco) > 300)) {
            $erros['address'] = 'O endereço deve ter de 3 a 300 caracteres ou ficar em branco.';
        }
        if ($erros !== []) {
            throw ValidationException::withMessages($erros);
        }

        return new self($nome, $telefone, (string) $digitos, $wa, $observacoes === '' ? null : $observacoes, $endereco === '' ? null : $endereco);
    }
}
