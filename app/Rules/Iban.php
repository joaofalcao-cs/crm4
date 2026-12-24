<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Verifica o formato internacional e os dígitos de controlo sem contactar serviços bancários. */
class Iban implements ValidationRule
{
    /** O cálculo incremental evita ultrapassar o tamanho máximo dos inteiros do PHP. */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/D', $value)) {
            $fail('Introduza um IBAN válido.');

            return;
        }
        $rearranged = substr($value, 4).substr($value, 0, 4);
        $digits = '';
        foreach (str_split($rearranged) as $character) {
            $digits .= ctype_alpha($character) ? (string) (ord($character) - 55) : $character;
        }
        $remainder = 0;
        foreach (str_split($digits) as $digit) {
            $remainder = ($remainder * 10 + (int) $digit) % 97;
        }
        if ($remainder !== 1 || (str_starts_with($value, 'PT') && strlen($value) !== 25)) {
            $fail('Introduza um IBAN válido.');
        }
    }
}
