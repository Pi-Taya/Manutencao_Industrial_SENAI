@extends('layouts.app')

@section('title', 'Abrir OS - PITAYA Control')

@section('content')
    <header class="page-header">
        <h1>Abrir Nova Ordem de Serviço</h1>
        <a class="btn-secondary" href="{{ route('ordens.index') }}">Voltar para a lista</a>
    </header>

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Corrija os seguintes erros:</strong>
            <ul>
                @foreach($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
        <hr>
    @endif

    <form action="{{ route('ordens.store') }}" method="POST" class="card form-card">
        @csrf

        <!-- Máquina -->
        <div class="form-field">
            <label for="id_maquina"><strong>Máquina / Equipamento *</strong></label>
            <select name="id_maquina" id="id_maquina" required>
                <option value="">Selecione a máquina...</option>
                @foreach($maquinas as $maquina)
                    <option value="{{ $maquina->id_maquina }}" {{ old('id_maquina') == $maquina->id_maquina ? 'selected' : '' }}>
                        {{ $maquina->nome_maquina }} (Código: {{ $maquina->codigo_tag }})
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Tipo de Manutenção -->
        <div class="form-field">
            <label for="id_tipo_manutencao"><strong>Tipo de Manutenção *</strong></label>
            <select name="id_tipo_manutencao" id="id_tipo_manutencao" required>
                <option value="">Selecione...</option>
                @foreach($tiposManutencao as $tipo)
                    <option value="{{ $tipo->id_tipo_manutencao }}" {{ old('id_tipo_manutencao') == $tipo->id_tipo_manutencao ? 'selected' : '' }}>
                        {{ $tipo->nome_manutencao }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Prioridade -->
        <div class="form-field">
            <label for="id_status_prioridade"><strong>Prioridade *</strong></label>
            <select name="id_status_prioridade" id="id_status_prioridade" required>
                <option value="">Selecione...</option>
                @foreach($prioridades as $p)
                    <option value="{{ $p->id_status_prioridade }}" {{ old('id_status_prioridade') == $p->id_status_prioridade ? 'selected' : '' }}>
                        {{ $p->nome_prioridade }} (SLA: {{ substr($p->tempo_limite_atendimento, 0, 5) }}h)
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Descrição da Falha -->
        <div class="form-field">
            <label for="descricao_falha"><strong>Descrição do Problema / Falha *</strong></label>
            <textarea name="descricao_falha" id="descricao_falha" rows="4" cols="50" placeholder="Descreva os sintomas, ruídos ou falhas observadas..." required>{{ old('descricao_falha') }}</textarea>
        </div>

        @if(in_array(auth()->user()->perfil->tipo_perfil ?? '', ['Gestor', 'PCM']))
            <fieldset class="form-field">
                <legend>Planejamento (opcional)</legend>

                <label for="id_chamado">ID do chamado relacionado:</label>
                <input type="number" id="id_chamado" name="id_chamado" min="1" value="{{ old('id_chamado') }}">

                <label for="data_programada">Data programada:</label>
                <input type="datetime-local" id="data_programada" name="data_programada" value="{{ old('data_programada') }}">

                <label for="observacoes_pcm">Observações do PCM:</label>
                <textarea id="observacoes_pcm" name="observacoes_pcm" rows="3" cols="50">{{ old('observacoes_pcm') }}</textarea>
            </fieldset>
        @endif

        <!-- Parou Produção -->
        <div class="form-field checkbox-field">
            <label for="parou_producao">
                <input type="checkbox" name="parou_producao" id="parou_producao" value="1" {{ old('parou_producao') ? 'checked' : '' }}>
                <strong>A falha provocou a parada total da produção nesta máquina?</strong>
            </label>
            <small>Se marcado, o status da máquina será alterado automaticamente para "Em Manutenção".</small>
        </div>

        <hr>

        <div class="form-actions">
            <button type="submit">Registrar e Abrir OS</button>
            <a class="btn-secondary" href="{{ route('ordens.index') }}">Cancelar</a>
        </div>
    </form>
@endsection