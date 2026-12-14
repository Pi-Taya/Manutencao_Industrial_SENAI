<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Model: só acesso ao banco e relacionamentos. As regras ficam no ChamadoService.
class Chamado extends Model
{
    protected $table      = 'chamados';
    protected $primaryKey = 'id_chamado';
    public $timestamps    = false; // a data de abertura já é um campo próprio

    protected $fillable = [
        'id_operador',
        'id_maquina',
        'setor',
        'situacao_maquina',
        'risco_seguranca',
        'sintoma',
        'descricao',
        'anexo',
        'prioridade',
        'status',
        'data_abertura',
        'prazo_atendimento',
        'id_pcm',
        'data_conversao',
        'id_ordem_servico',
    ];

    protected $casts = [
        'risco_seguranca'   => 'boolean',
        'data_abertura'     => 'datetime',
        'prazo_atendimento' => 'datetime',
        'data_conversao'    => 'datetime',
    ];

    // ---- relacionamentos (ajustar aos nomes dos Models da equipe) ----

    public function operador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_operador', 'id_usuario');
    }

    public function maquina(): BelongsTo
    {
        return $this->belongsTo(Maquina::class, 'id_maquina', 'id_maquina');
    }

    // ---- filtros de consulta ----

    // lista da página inicial
    public function scopeAbertos($query)
    {
        return $query->where('status', 'Aberto');
    }

    // página "chamados concluídos": Convertido ou Cancelado
    public function scopeEncerrados($query)
    {
        return $query->where('status', '!=', 'Aberto');
    }

    // ---- ponte com o Service ----

    // o Service trabalha com arrays e datas em texto ('Y-m-d H:i:s'), por isso usa os valores crus
    public function paraServico(): array
    {
        return $this->getAttributes() + [
            'importancia_maquina' => $this->maquina?->importancia, // coluna a criar em Maquina
        ];
    }
}