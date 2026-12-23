<?php

namespace App\Domain\ServiceOrders\Labels;

/** Tamanhos de etiqueta aceitos (D-104), largura x altura em milimetros; os mesmos do CHECK de store_settings. */
enum LabelSize: string
{
    case Small = '40x25';
    case Medium = '50x30';
    case Large = '60x40';

    public function width(): int
    {
        return (int) explode('x', $this->value)[0];
    }

    public function height(): int
    {
        return (int) explode('x', $this->value)[1];
    }

    public function label(): string
    {
        return $this->width().' x '.$this->height().' mm';
    }
}
