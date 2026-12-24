<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

/** Converte euros sem aritmética de vírgula flutuante, aceitando vírgula ou ponto decimal. */
class Euro
{
    /** Rejeita negativos, separadores de milhares e mais de duas casas decimais. */
    public static function cents(string $value, string $field = 'amount'): int
    {
        $value = str_replace(',', '.', trim($value));
        if (! preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $value)) {
            throw ValidationException::withMessages([$field => 'Introduza um valor positivo com até duas casas decimais.']);
        }
        $parts = explode('.', $value);
        $cents = ((int) $parts[0] * 100) + (int) str_pad($parts[1] ?? '', 2, '0');
        if ($cents <= 0) {
            throw ValidationException::withMessages([$field => 'O valor tem de ser superior a zero.']);
        }

        return $cents;
    }

    /** Apresenta cêntimos inteiros segundo o formato português. */
    public static function format(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '.').' €';
    }
}
