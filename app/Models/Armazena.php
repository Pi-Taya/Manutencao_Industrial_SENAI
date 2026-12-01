<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Armazena extends Model
{
    protected $table = 'armazenas';
    protected $primaryKey = 'id_armazena';

    protected $fillable = [
        'id_ordem_servico',
        'id_historico',
        'id_maquina',
    ];

    public function ordemServico(): BelongsTo
    {
        return $this->belongsTo(OrdemServico::class, 'id_ordem_servico', 'id_ordem_servico');
    }

    public function historico(): BelongsTo
    {
        return $this->belongsTo(HistoricoMaquina::class, 'id_historico', 'id_historico');
    }

    public function maquina(): BelongsTo
    {
        return $this->belongsTo(Maquina::class, 'id_maquina', 'id_maquina');
    }
}