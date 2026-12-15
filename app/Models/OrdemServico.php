<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrdemServico extends Model
{
    use HasFactory;

    protected $table = 'ordem_servicos';
    protected $primaryKey = 'id_ordem_servico';

    protected $fillable = [
        'id_chamado',
        'id_tipo_manutencao',
        'id_maquina',
        'id_usuario',
        'id_status_prioridade',
        'id_parecer',
        'status',
        'descricao_falha',
        'parou_producao',
        'data_abertura',
        'data_previsao',
        'data_inicio_atendimento',
        'data_fechamento',
        'tempo_parada_minutos',
        'data_programada',
        'observacoes_pcm',
    ];

    protected $casts = [
        'id_chamado'              => 'integer',
        'parou_producao'          => 'boolean',
        'data_abertura'           => 'datetime',
        'data_previsao'           => 'datetime',
        'data_inicio_atendimento' => 'datetime',
        'data_fechamento'         => 'datetime',
        'data_programada'         => 'datetime',
    ];

    // Relacionamento com o Solicitante
    public function solicitante()
    {
        return $this->belongsTo(User::class, 'id_usuario', 'id_usuario');
    }

    // Relacionamento com a Máquina
    public function maquina()
    {
        return $this->belongsTo(Maquina::class, 'id_maquina', 'id_maquina');
    }

    // Relacionamento com o Tipo de Manutenção
    public function tipoManutencao()
    {
        return $this->belongsTo(TipoManutencao::class, 'id_tipo_manutencao', 'id_tipo_manutencao');
    }

    // Relacionamento com a Prioridade
    public function prioridade()
    {
        return $this->belongsTo(StatusPrioridade::class, 'id_status_prioridade', 'id_status_prioridade');
    }

    // Relacionamento N:N com os Técnicos Alocados (RF08)
    public function tecnicos()
    {
        return $this->belongsToMany(
            User::class,
            'ordem_servico_tecnico',
            'id_ordem_servico',
            'id_usuario',
            'id_ordem_servico',
            'id_usuario'
        )->withTimestamps();
    }

      // funcao nova adicionada para peças
      public function pecas()
      {
      return $this->belongsToMany(Peca::class, 'utilizas', 'id_ordem_servico', 'id_peca', 'id_ordem_servico', 'id_peca')
          ->withPivot(['id_utiliza', 'quantidade_utilizada'])
          ->withTimestamps();
      }
  

    public function parecer()
    {
        return $this->belongsTo(ParecerTecnico::class, 'id_parecer', 'id_parecer');
    }

    public function chamado()
    {
        return $this->belongsTo(Chamado::class, 'id_chamado', 'id_chamado');
    }
}