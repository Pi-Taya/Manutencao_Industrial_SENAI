@extends('layouts.app')

@section('title', 'Novo agendamento - PITAYA Control')

@section('content')
    <header class="page-header">
        <div>
            <p class="page-eyebrow">Planejamento de manutenção</p>
            <h1>Novo agendamento</h1>
        </div>
        <a class="btn-secondary" href="{{ route('agenda.index') }}">Voltar à agenda</a>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Revise os dados do agendamento:</strong>
            <ul>
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('agenda.store') }}" method="POST" class="card form-card">
        @csrf

        <div class="form-field">
            <label for="tipo">Tipo de manutenção *</label>
            <select id="tipo" name="tipo" required>
                @foreach (['Preventiva', 'Preditiva'] as $tipo)
                    <option value="{{ $tipo }}" {{ old('tipo', $tipoSelecionado) === $tipo ? 'selected' : '' }}>
                        {{ $tipo }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-field">
            <label for="id_maquina">Máquina *</label>
            <select id="id_maquina" name="id_maquina" required>
                <option value="">Selecione uma máquina</option>
                @foreach ($maquinas as $maquina)
                    <option value="{{ $maquina->id_maquina }}" {{ old('id_maquina', $maquinaSelecionada) == $maquina->id_maquina ? 'selected' : '' }}>
                        {{ $maquina->codigo_tag }} — {{ $maquina->nome_maquina }}
                        ({{ $maquina->setor?->nome_setor ?? 'Sem setor' }})
                    </option>
                @endforeach
            </select>
            <small class="field-help">Ex.: PRENSA-07 — selecione a TAG e o nome da máquina.</small>
        </div>

        <div class="form-grid">
            <div class="form-field">
                <label for="data_agendamento">Data *</label>
                <input type="date" id="data_agendamento" name="data_agendamento" value="{{ old('data_agendamento', now()->toDateString()) }}" required>
            </div>
            <div class="form-field">
                <label for="hora_agendamento">Horário *</label>
                <input type="time" id="hora_agendamento" name="hora_agendamento" value="{{ old('hora_agendamento') }}" required>
            </div>
        </div>

        <div class="form-field">
            <label for="id_tecnico_previsto">Técnico previsto *</label>
            <select id="id_tecnico_previsto" name="id_tecnico_previsto" required>
                <option value="">Selecione um técnico</option>
                @foreach ($tecnicosDisponiveis as $tecnico)
                    <option value="{{ $tecnico->id_usuario }}" {{ old('id_tecnico_previsto') == $tecnico->id_usuario ? 'selected' : '' }}>
                        {{ $tecnico->nome_usuario }}
                    </option>
                @endforeach
            </select>
            @if ($tecnicosDisponiveis->isEmpty())
                <small class="field-help">Cadastre ou ative um usuário com perfil Técnico para continuar.</small>
            @endif
        </div>

        <p class="field-help required-fields-legend">* Campos obrigatórios</p>
        <div class="form-actions">
            <button type="submit" {{ $tecnicosDisponiveis->isEmpty() || $maquinas->isEmpty() ? 'disabled' : '' }}>
                Salvar agendamento
            </button>
            <a class="btn-secondary" href="{{ route('agenda.index') }}">Cancelar</a>
        </div>
    </form>
@endsection
