<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Valida nomes DNS por segmento, permitindo também nomes internos sem domínio público. */
class HostName implements ValidationRule
{
    /** Não aceita protocolos, caminhos, espaços ou segmentos DNS com hífen nas extremidades. */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $pattern = '/^(?=.{1,253}$)[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*$/i';

        if (! is_string($value) || preg_match($pattern, $value) !== 1) {
            $fail('Introduza um domínio ou hostname válido, sem protocolo nem caminho.');
        }
    }
}
