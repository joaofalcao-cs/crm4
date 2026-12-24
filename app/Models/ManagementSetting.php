<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Configuração interna única; os segredos nunca são enviados para o navegador. */
#[Fillable(['schedule_enabled', 'schedule_time', 'environment', 'api_credential', 'creditor_identifier', 'creditor_iban', 'preparation_day'])]
class ManagementSetting extends Model
{
    /** Protege os campos sensíveis quando o modelo é serializado. */
    protected $hidden = ['api_credential', 'creditor_iban'];

    /** Uniformiza datas, valores monetários e dados cifrados. */
    protected function casts(): array
    {
        return ['schedule_enabled' => 'boolean', 'api_credential' => 'encrypted', 'creditor_iban' => 'encrypted', 'preparation_day' => 'integer'];
    }
}
