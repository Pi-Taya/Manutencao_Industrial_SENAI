@extends('layouts.app')

@section('title', 'Abrir OS a partir de Chamado - PITAYA Control')

@section('content')
    <header class="page-header">
        <div>
            <p class="page-eyebrow">Manutenção industrial</p>
            <h1>Abrir OS a partir de Chamado</h1>
        </div>
        <a class="btn-secondary" href="{{ route('ordens.index') }}">Voltar às Ordens de Serviço</a>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Não foi possível abrir a Ordem de Serviço:</strong>
            <ul>
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($chamados->isEmpty())
        <section class="card">
            <h2>Nenhum chamado disponível</h2>
            <p>Não há chamados abertos aguardando conversão em Ordem de Serviço.</p>
        </section>
    @else
        <section class="card">
            <h2>Chamados abertos</h2>
            <p>Selecione um chamado para revisar os dados e indicar o técnico responsável.</p>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Chamado</th>
                            <th>Máquina / Setor</th>
                            <th>Solicitante</th>
                            <th>Prioridade</th>
                            <th>Abertura</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($chamados as $chamado)
                            <tr>
                                <td>#{{ $chamado->id_chamado }}</td>
                                <td>
                                    {{ $chamado->maquina?->nome_maquina ?? 'Máquina não informada' }}
                                    <br>
                                    <small>{{ $chamado->maquina?->setor?->nome_setor ?? 'Setor não informado' }}</small>
                                </td>
                                <td>{{ $chamado->solicitante?->nome_usuario ?? 'Não informado' }}</td>
                                <td>
                                    <span class="badge {{ $chamado->prioridade === 'Crítica' ? 'badge-danger' : ($chamado->prioridade === 'Alta' ? 'badge-warning' : 'badge-success') }}">
                                        {{ $chamado->prioridade }}
                                    </span>
                                </td>
                                <td>{{ $chamado->data_abertura?->format('d/m/Y H:i') ?? 'Não informado' }}</td>
                                <td>
                                    <a class="table-link" href="{{ route('ordens.create', ['id_chamado' => $chamado->id_chamado]) }}">
                                        Selecionar chamado
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($chamadoSelecionado && $dadosChamadoOs)
        <section class="card details-card">
            <h2>Dados do chamado #{{ $dadosChamadoOs['id_chamado'] }}</h2>
            <dl class="details-list">
                <dt>Máquina</dt>
                <dd>{{ $chamadoSelecionado->maquina?->codigo_tag }} — {{ $chamadoSelecionado->maquina?->nome_maquina }}</dd>
                <dt>Setor</dt>
                <dd>{{ $chamadoSelecionado->maquina?->setor?->nome_setor ?? 'Não informado' }}</dd>
                <dt>Solicitante</dt>
                <dd>{{ $chamadoSelecionado->solicitante?->nome_usuario ?? 'Não informado' }}</dd>
                <dt>Prioridade</dt>
                <dd>{{ $dadosChamadoOs['prioridade'] }}</dd>
                <dt>Sintoma e descrição</dt>
                <dd>{{ \App\Services\ChamadoService::SINTOMAS[$dadosChamadoOs['sintoma']] ?? $dadosChamadoOs['sintoma'] }} — {{ $dadosChamadoOs['descricao_falha'] }}</dd>
                <dt>Risco à segurança</dt>
                <dd>{{ $dadosChamadoOs['risco_seguranca'] ? 'Sim' : 'Não' }}</dd>
                <dt>Risco ao meio ambiente</dt>
                <dd>{{ $dadosChamadoOs['risco_meio_ambiente'] ? 'Sim' : 'Não' }}</dd>
            </dl>
        </section>

        <form action="{{ route('ordens.store') }}" method="POST" class="card form-card">
            @csrf
            <input type="hidden" name="id_chamado" value="{{ $chamadoSelecionado->id_chamado }}">

            <h2>Configuração da Ordem de Serviço</h2>
            <p>Máquina, tipo corretivo, prioridade e descrição serão trazidos do chamado e não podem ser alterados aqui.</p>

            <div class="form-field">
                <label for="id_tecnico">Técnico responsável *</label>
                <select id="id_tecnico" name="id_tecnico" required>
                    <option value="">Selecione o técnico</option>
                    @foreach ($tecnicosDisponiveis as $tecnico)
                        <option value="{{ $tecnico->id_usuario }}" {{ old('id_tecnico') == $tecnico->id_usuario ? 'selected' : '' }}>
                            {{ $tecnico->nome_usuario }}
                        </option>
                    @endforeach
                </select>
                @if ($tecnicosDisponiveis->isEmpty())
                    <small class="field-help">Cadastre ou ative um usuário com perfil Técnico antes de abrir a OS.</small>
                @endif
            </div>

            <div class="form-field">
                <label for="data_programada">Data programada (opcional)</label>
                <input type="datetime-local" id="data_programada" name="data_programada" value="{{ old('data_programada') }}">
            </div>

            <div class="form-field">
                <label for="observacoes_pcm">Observações do PCM (opcional)</label>
                <textarea id="observacoes_pcm" name="observacoes_pcm" rows="3" maxlength="5000">{{ old('observacoes_pcm') }}</textarea>
            </div>

            <div class="form-actions">
                <button type="submit">Criar Ordem de Serviço</button>
                <a class="btn-secondary" href="{{ route('ordens.index') }}">Cancelar</a>
            </div>
        </form>
    @endif
@endsection
