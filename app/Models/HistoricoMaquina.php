<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HistoricoMaquina extends Model
{
    protected $table = 'historico_maquina';
    protected $primaryKey = 'id_historico';

    protected $fillable = [
        'data_modificacao',
        'status_anterior',
        'status_atual',
        'observacao',
    ];

    protected $casts = [
        'data_modificacao' => 'datetime',
    ];

    public function armazenamentos(): HasMany
    {
        return $this->hasMany(Armazena::class, 'id_historico', 'id_historico');
    }
}