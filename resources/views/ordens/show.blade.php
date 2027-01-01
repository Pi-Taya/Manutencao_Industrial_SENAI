@extends('layouts.app')

@section('title', 'OS #' . $ordem->id_ordem_servico . ' - PITAYA Control')

@section('content')
    @php
        $usuarioLogado = Auth::user();
        $perfilUsuario = $usuarioLogado->perfil->tipo_perfil ?? '';
        $isGestor = in_array($perfilUsuario, ['Gestor', 'Administrador'], true);
        $isTecnicoAlocado = $ordem->tecnicos->contains('id_usuario', $usuarioLogado->id_usuario);
        $osConcluida = ($ordem->status === 'Concluída');
        $osFinalizada = in_array($ordem->status, ['Concluída', 'Cancelada'], true);
        $podeExecutarOs = !$osFinalizada && ($isGestor || ($perfilUsuario === 'Técnico' && $isTecnicoAlocado));
        $podeGerenciarPecas = !$osFinalizada
            && (in_array($perfilUsuario, ['Gestor', 'Administrador'], true)
                || ($perfilUsuario === 'Técnico' && $isTecnicoAlocado));
    @endphp

    <header class="page-header">
        <h1>Ordem de Serviço #{{ $ordem->id_ordem_servico }}</h1>
        <a class="btn-secondary" href="{{ route('ordens.index') }}">Voltar para a lista</a>
    </header>

    @if($osConcluida)
        <p class="alert alert-warning"><strong>Esta Ordem de Serviço está CONCLUÍDA e bloqueada para alterações.</strong></p>
    @elseif($ordem->status === 'Cancelada')
        <p class="alert alert-warning"><strong>Esta Ordem de Serviço está CANCELADA e bloqueada para alterações.</strong></p>
    @elseif($perfilUsuario === 'Técnico' && !$isTecnicoAlocado)
        <p class="alert alert-warning"><strong>Modo somente leitura:</strong> você não está alocado a esta OS. As ações de execução ficam disponíveis apenas para técnicos alocados e gestores.</p>
    @endif

    @if(session('success'))
        <p class="alert alert-success"><strong>{{ session('success') }}</strong></p>
    @endif

    @if(session('error'))
        <p class="alert alert-danger"><strong>{{ session('error') }}</strong></p>
    @endif

    @if(session('warning'))
        <p class="alert alert-warning"><strong>{{ session('warning') }}</strong></p>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
        <ul>
            @foreach($errors->all() as $erro)
                <li><strong>[Erro]:</strong> {{ $erro }}</li>
            @endforeach
        </ul>
        </div>
    @endif

    <section class="card details-card">
    <h2>Status e Situação</h2>
    <ul class="detail-list">
        <li><strong>Status Atual:</strong> {{ $ordem->status }}</li>
        <li><strong>Parou Produção:</strong> {{ $ordem->parou_producao ? 'SIM (Máquina Parada)' : 'NÃO' }}</li>
        <li><strong>Prioridade:</strong> {{ $ordem->prioridade->nome_prioridade ?? 'Não informado' }}</li>
        <li><strong>Tipo de Manutenção:</strong> {{ $ordem->tipoManutencao->nome_manutencao ?? 'Não informado' }}</li>
        @if($ordem->chamado)
            <li><strong>Chamado relacionado:</strong> <a class="table-link" href="{{ route('chamados.show', $ordem->chamado) }}">#{{ $ordem->chamado->id_chamado }}</a></li>
        @endif
        <li><strong>Data programada:</strong> {{ $ordem->data_programada ? $ordem->data_programada->format('d/m/Y H:i') : 'Não programada' }}</li>
        @if($ordem->observacoes_pcm)
            <li><strong>Observações do PCM:</strong> {{ $ordem->observacoes_pcm }}</li>
        @endif
    </ul>

    <!-- Formulário de Alteração de Status -->
    @if($podeExecutarOs)
        <form action="{{ route('ordens.status', $ordem->id_ordem_servico) }}" method="POST" class="card form-card action-form status-action-form"
            data-confirm-title="Concluir Ordem de Serviço"
            data-confirm-message="Ao concluir, a OS e os vínculos de peças ficarão imutáveis no histórico. Deseja continuar?"
            data-confirm-when-status="status"
            data-confirm-when-value="Concluída"
            data-confirm-accept="Concluir OS">
            @csrf
            @method('PATCH')
            <label for="status"><strong>Alterar Status da OS:</strong></label>
            <select name="status" id="status">
                @foreach(['Aberta', 'Aguardando Aprovação', 'Em Andamento', 'Aguardando Peça', 'Aguardando Validação', 'Concluída', 'Cancelada'] as $st)
                    <option value="{{ $st }}" {{ $ordem->status == $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
            </select>
            <button type="submit">Atualizar Status</button>
        </form>
    @elseif(!$osFinalizada)
        <p><em>Somente técnicos alocados nesta OS ou gestores podem alterar o status.</em></p>
    @endif
    </section>

    <section class="card details-card">
        <h2>Peças utilizadas</h2>
        @if($ordem->pecas->isNotEmpty())
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>SKU</th><th>Peça</th><th>Quantidade</th>@if($podeGerenciarPecas)<th>Ação</th>@endif</tr></thead>
                    <tbody>
                        @foreach($ordem->pecas as $peca)
                            <tr>
                                <td>{{ $peca->codigo_item }}</td>
                                <td>{{ $peca->nome_peca }}</td>
                                <td>{{ $peca->pivot->quantidade_utilizada }} {{ $peca->unidade_medida }}</td>
                                @if($podeGerenciarPecas)
                                    <td>
                                        <form action="{{ route('ordens.pecas.destroy', $peca->pivot->id_utiliza) }}" method="POST" class="inline-form"
                                            data-confirm-title="Estornar peça"
                                            data-confirm-message="Confirma o estorno? A quantidade retornará ao estoque e o movimento será registrado."
                                            data-confirm-tone="danger"
                                            data-confirm-accept="Estornar">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger">Estornar</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-muted">Nenhuma peça vinculada a esta OS.</p>
        @endif

        @if($podeGerenciarPecas)
            <form action="{{ route('ordens.pecas.store', $ordem->id_ordem_servico) }}" method="POST" class="card form-card action-form">
                @csrf
                <div class="form-grid">
                    <div class="form-field">
                        <label for="id_peca">Peça disponível *</label>
                        <select name="id_peca" id="id_peca" required>
                            <option value="">Selecione uma peça</option>
                            @foreach($pecasDisponiveis as $pecaDisponivel)
                                <option value="{{ $pecaDisponivel->id_peca }}">
                                    {{ $pecaDisponivel->codigo_item }} — {{ $pecaDisponivel->nome_peca }} ({{ $pecaDisponivel->quantidade_estoque }} {{ $pecaDisponivel->unidade_medida }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="quantidade_utilizada">Quantidade *</label>
                        <input type="number" name="quantidade_utilizada" id="quantidade_utilizada" min="1" step="1" value="1" required>
                    </div>
                </div>
                <p class="field-help required-fields-legend">* Campos obrigatórios</p>
                @error('quantidade_utilizada')<p class="error-msg" role="alert">{{ $message }}</p>@enderror
                @if($pecasDisponiveis->isEmpty())
                    <p class="alert alert-warning">Não há peças ativas com saldo disponível.</p>
                @else
                    <button type="submit">Registrar consumo e baixar estoque</button>
                @endif
            </form>
        @endif
    </section>

    <section class="card details-card">
    <h2>Dados do Equipamento e Tempos</h2>
    <ul class="detail-list">
        <li><strong>Máquina:</strong> {{ $ordem->maquina->nome_maquina ?? 'Não informado' }} (TAG: {{ $ordem->maquina->codigo_tag ?? 'Não informado' }})</li>
        <li><strong>Setor:</strong> {{ $ordem->maquina->setor->nome_setor ?? 'Não informado' }}</li>
        <li><strong>Solicitante:</strong> {{ $ordem->solicitante->nome_usuario ?? 'Não informado' }}</li>
        <li><strong>Data/Hora Abertura:</strong> {{ $ordem->data_abertura?->format('d/m/Y H:i') ?? 'Não informado' }}</li>
        <li><strong>Previsão Limite (SLA):</strong> {{ $ordem->data_previsao?->format('d/m/Y H:i') ?? 'Não informado' }}</li>
        <li><strong>Início Atendimento:</strong> {{ $ordem->data_inicio_atendimento ? $ordem->data_inicio_atendimento->format('d/m/Y H:i') : 'Não iniciado' }}</li>
        <li><strong>Data Fechamento:</strong> {{ $ordem->data_fechamento ? $ordem->data_fechamento->format('d/m/Y H:i') : 'Em aberto' }}</li>
        @if(!is_null($ordem->tempo_parada_minutos))
            <li><strong>Tempo Total de Atendimento/Parada:</strong> {{ $ordem->tempo_parada_minutos }} minutos</li>
        @endif
    </ul>

    <h3>Descrição da Falha</h3>
    <p>{{ $ordem->descricao_falha }}</p>
    </section>

    <section class="card details-card">
    <h2>Técnicos Alocados</h2>
    @if($ordem->tecnicos->count() > 0)
        <ul class="detail-list">
            @foreach($ordem->tecnicos as $tecnico)
                <li>{{ $tecnico->nome_usuario }} - Especialidade: {{ $tecnico->especialidade ?? 'Geral' }} ({{ $tecnico->turno->nome_turno ?? 'Sem turno' }})</li>
            @endforeach
        </ul>
    @else
        <p>Nenhum técnico alocado nesta OS.</p>
    @endif

    <!-- Formulário para alocar técnicos -->
    @if(!$osFinalizada && $isGestor)
        <form action="{{ route('ordens.alocar', $ordem->id_ordem_servico) }}" method="POST" class="card form-card action-form">
            @csrf
            <p><strong>Selecionar Técnicos Responsáveis:</strong></p>
            @forelse($tecnicosDisponiveis as $tec)
                <div>
                    <label>
                        <input type="checkbox" name="tecnicos[]" value="{{ $tec->id_usuario }}" 
                            {{ $ordem->tecnicos->contains('id_usuario', $tec->id_usuario) ? 'checked' : '' }}>
                        {{ $tec->nome_usuario }} ({{ $tec->especialidade ?? 'Geral' }})
                    </label>
                </div>
            @empty
                <p>Nenhum usuário com perfil "Técnico" ativo cadastrado.</p>
            @endforelse
            <br>
            <button type="submit">Salvar Alocação de Técnicos</button>
        </form>
    @endif
    </section>

    <section class="card details-card">
    <h2>Parecer Técnico (Laudo)</h2>

    @if($ordem->parecer)
        <ul class="detail-list">
            <li><strong>Registrado em:</strong> {{ $ordem->parecer->data_registro?->format('d/m/Y H:i') ?? 'Não informado' }}</li>
            <li><strong>Perfil Responsável:</strong> {{ $ordem->parecer->perfil->tipo_perfil ?? 'Não informado' }}</li>
            <li><strong>Condição Pós-Reparo:</strong> <strong>{{ $ordem->parecer->condicao_pos_reparo }}</strong></li>
            <li><strong>Laudo Técnico:</strong> {{ $ordem->parecer->descricao_laudo }}</li>
        </ul>
    @else
        <p>Nenhum parecer técnico registrado para esta Ordem de Serviço.</p>
    @endif

    <!-- Formulário de Parecer Técnico -->
    @if($podeExecutarOs)
        <form action="{{ route('ordens.parecer', $ordem->id_ordem_servico) }}" method="POST" class="card form-card action-form">
            @csrf
            <div class="form-field">
                <label for="condicao_pos_reparo"><strong>Condição Pós-Reparo *:</strong></label>
                <select name="condicao_pos_reparo" id="condicao_pos_reparo" required>
                    <option value="">Selecione a condição...</option>
                    @foreach([
                        'Operacional / Aprovado',
                        'Operacional com Restrições / Parcial',
                        'Aguardando Peça',
                        'Condenado / Inoperante'
                    ] as $condicao)
                        <option value="{{ $condicao }}" {{ old('condicao_pos_reparo', $ordem->parecer->condicao_pos_reparo ?? '') == $condicao ? 'selected' : '' }}>
                            {{ $condicao }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="descricao_laudo"><strong>Descrição do Laudo / Serviço Executado *:</strong></label>
                <textarea name="descricao_laudo" id="descricao_laudo" rows="4" cols="60" required placeholder="Descreva a causa raiz encontrada, o serviço realizado e observações técnicas...">{{ old('descricao_laudo', $ordem->parecer->descricao_laudo ?? '') }}</textarea>
            </div>
            <button type="submit">{{ $ordem->parecer ? 'Atualizar Parecer Técnico' : 'Salvar Parecer Técnico' }}</button>
            <p class="field-help required-fields-legend">* Campos obrigatórios</p>
        </form>
    @endif
    </section>
@endsection