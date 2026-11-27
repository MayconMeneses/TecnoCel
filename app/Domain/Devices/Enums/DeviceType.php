<?php

namespace App\Domain\Devices\Enums;

/**
 * Tipo do aparelho (D-61): escolhido antes da marca na venda, no estoque e na OS. Celular e tablet tem IMEI e, na
 * venda, termo de garantia (D-56); relogio e fone/caixa de som nao tem IMEI e vendem sem termo (escolha do dono).
 * Linha antiga sem tipo (antes da D-61) conta como celular.
 */
enum DeviceType: string
{
    case Phone = 'phone';
    case Tablet = 'tablet';
    case Watch = 'watch';
    case Audio = 'audio';

    public static function orPhone(?string $valor): self
    {
        return self::tryFrom((string) $valor) ?? self::Phone;
    }

    public function label(): string
    {
        return match ($this) {
            self::Phone => 'Celular',
            self::Tablet => 'Tablet',
            self::Watch => 'Relógio inteligente',
            self::Audio => 'Fone e caixa de som',
        };
    }

    public function hasImei(): bool
    {
        return $this === self::Phone || $this === self::Tablet;
    }

    public function hasWarrantyTerm(): bool
    {
        return $this === self::Phone || $this === self::Tablet;
    }
}
