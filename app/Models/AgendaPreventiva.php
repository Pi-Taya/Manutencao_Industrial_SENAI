<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgendaPreventiva extends Model
{
    protected $table = 'agenda_preventivas';

    protected $primaryKey = 'id_agenda_preventiva';

    protected $fillable = [
        'tipo',
        'id_maquina',
        'data_agendamento',
        'hora_agendamento',
        'id_tecnico_previsto',
        'id_responsavel',
        'status_agendamento',
    ];

    protected function casts(): array
    {
        return [
            'data_agendamento' => 'date',
        ];
    }

    public function maquina(): BelongsTo
    {
        return $this->belongsTo(Maquina::class, 'id_maquina', 'id_maquina');
    }

    public function tecnicoPrevisto(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_tecnico_previsto', 'id_usuario');
    }

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_responsavel', 'id_usuario');
    }
}
