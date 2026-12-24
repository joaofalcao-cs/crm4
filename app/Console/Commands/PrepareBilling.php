<?php

namespace App\Console\Commands;

use App\Services\FinanceManager;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/** Executa a mesma preparação idempotente da interface, sem emitir faturas no fornecedor. */
class PrepareBilling extends Command
{
    protected $signature = 'billing:prepare {--through= : Data limite no formato AAAA-MM-DD}';

    protected $description = 'Prepara rascunhos locais dos contratos automáticos vencidos';

    /** A execução manual aceita outra data; o agendamento prepara apenas contratos já vencidos. */
    public function handle(FinanceManager $finance): int
    {
        $value = $this->option('through');
        $parsed = $value !== null ? \DateTimeImmutable::createFromFormat('!Y-m-d', $value) : null;
        if ($value !== null && ($parsed === false || $parsed->format('Y-m-d') !== $value)) {
            $this->error('Introduza uma data válida no formato AAAA-MM-DD.');

            return self::FAILURE;
        }
        $count = $finance->prepare($value ? CarbonImmutable::parse($value) : CarbonImmutable::today(), null);
        $this->info($count.' rascunho(s) preparado(s). Nenhuma fatura foi emitida.');

        return self::SUCCESS;
    }
}
