@extends('layouts.app')

@section('title', 'Abrir chamado - PITAYA Control')

@section('content')
    <header class="page-header">
        <div>
            <p class="page-eyebrow">Central de atendimento</p>
            <h1>Novo chamado</h1>
        </div>
        <a class="btn-secondary" href="{{ route('chamados.index') }}">Voltar aos chamados</a>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Não foi possível registrar o chamado:</strong>
            <ul>
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('chamados.store') }}" class="card form-card">
        @csrf

        <div class="form-field">
            <label for="id_maquina">Máquina ou equipamento *</label>
            <select id="id_maquina" name="id_maquina" required>
                <option value="">Selecione a máquina</option>
                @foreach ($maquinas as $maquina)
                    <option value="{{ $maquina->id_maquina }}" {{ old('id_maquina') == $maquina->id_maquina ? 'selected' : '' }}>
                        {{ $maquina->codigo_tag }} — {{ $maquina->nome_maquina }}
                    </option>
                @endforeach
            </select>
            <small class="field-help">Ex.: PRENSA-07 — confira a TAG na identificação do equipamento.</small>
        </div>

        <fieldset class="form-field">
            <legend>A máquina está parada? *</legend>
            @foreach ($situacoes as $valor => $texto)
                <label class="checkbox-field">
                    <input type="radio" name="situacao_maquina" value="{{ $valor }}" {{ old('situacao_maquina') === $valor ? 'checked' : '' }} required>
                    <span>{{ $texto }}</span>
                </label>
            @endforeach
        </fieldset>

        <fieldset class="form-field">
            <legend>Há risco à segurança? *</legend>
            <label class="checkbox-field">
                <input type="radio" name="risco_seguranca" value="1" {{ old('risco_seguranca') === '1' ? 'checked' : '' }} required>
                <span>Sim</span>
            </label>
            <label class="checkbox-field">
                <input type="radio" name="risco_seguranca" value="0" {{ old('risco_seguranca') === '0' ? 'checked' : '' }} required>
                <span>Não</span>
            </label>
            <small class="field-help">Marcar “Sim” define automaticamente a prioridade como Crítica.</small>
        </fieldset>

        <fieldset class="form-field">
            <legend>Há risco ao meio ambiente? *</legend>
            <label class="checkbox-field">
                <input type="radio" name="risco_meio_ambiente" value="1" {{ old('risco_meio_ambiente') === '1' ? 'checked' : '' }} required>
                <span>Sim</span>
            </label>
            <label class="checkbox-field">
                <input type="radio" name="risco_meio_ambiente" value="0" {{ old('risco_meio_ambiente') === '0' ? 'checked' : '' }} required>
                <span>Não</span>
            </label>
            <small class="field-help">Marcar “Sim” define automaticamente a prioridade como Crítica.</small>
        </fieldset>

        <div class="form-field">
            <label for="sintoma">Sintoma observado *</label>
            <select id="sintoma" name="sintoma" required>
                <option value="">Selecione o sintoma</option>
                @foreach ($sintomas as $valor => $texto)
                    <option value="{{ $valor }}" {{ old('sintoma') === $valor ? 'selected' : '' }}>
                        {{ $texto }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-field">
            <label for="descricao">Descrição detalhada do problema *</label>
            <textarea id="descricao" name="descricao" rows="5" required placeholder="Ex.: Vazamento de óleo no pistão durante o ciclo de prensagem.">{{ old('descricao') }}</textarea>
        </div>

        <p class="field-help required-fields-legend">* Campos obrigatórios</p>
        <div class="form-actions">
            <button type="submit">Enviar chamado</button>
            <a class="btn-secondary" href="{{ route('chamados.index') }}">Cancelar</a>
        </div>
    </form>
@endsection
