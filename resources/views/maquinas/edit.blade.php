@extends('layouts.app')

@section('title', 'Editar máquina - PITAYA Control')

@section('content')
    <header class="page-header">
        <h1>Editar Máquina</h1>
        <a class="btn-secondary" href="{{ route('maquinas.index') }}">Voltar à Lista de Máquinas</a>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('maquinas.update', $maquina->id_maquina) }}" method="POST" class="card form-card">
        @csrf
        @method('PUT')

        <div class="form-field">
            <label for="codigo_tag">Código TAG *:</label>
            <input type="text" id="codigo_tag" name="codigo_tag" value="{{ old('codigo_tag', $maquina->codigo_tag) }}" required>
        </div>

        <div class="form-field">
            <label for="nome_maquina">Nome da Máquina *:</label>
            <input type="text" id="nome_maquina" name="nome_maquina" value="{{ old('nome_maquina', $maquina->nome_maquina) }}" required>
        </div>

        <div class="form-field">
            <label for="id_modelo">Modelo *:</label>
            <select id="id_modelo" name="id_modelo" required>
                <option value="">Selecione o Modelo</option>
                @foreach($modelos as $modelo)
                    <option value="{{ $modelo->id_modelo }}" {{ old('id_modelo', $maquina->id_modelo) == $modelo->id_modelo ? 'selected' : '' }}>
                        {{ $modelo->nome_modelo }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-field">
            <label for="id_fabricante">Fabricante *:</label>
            <select id="id_fabricante" name="id_fabricante" required>
                <option value="">Selecione o Fabricante</option>
                @foreach($fabricantes as $fabricante)
                    <option value="{{ $fabricante->id_fabricante }}" {{ old('id_fabricante', $maquina->id_fabricante) == $fabricante->id_fabricante ? 'selected' : '' }}>
                        {{ $fabricante->nome_fabricante }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-field">
            <label for="data_aquisicao">Data de Aquisição *:</label>
            <input type="date" id="data_aquisicao" name="data_aquisicao" value="{{ old('data_aquisicao', $maquina->data_aquisicao ? $maquina->data_aquisicao->format('Y-m-d') : '') }}" required>
        </div>

        <div class="form-field">
            <label for="id_setor">Setor *:</label>
            <select id="id_setor" name="id_setor" required>
                <option value="">Selecione o Setor</option>
                @foreach($setores as $setor)
                    <option value="{{ $setor->id_setor }}" {{ old('id_setor', $maquina->id_setor) == $setor->id_setor ? 'selected' : '' }}>
                        {{ $setor->nome_setor }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-field">
            <label for="id_status_maquina">Status Operacional *:</label>
            <select id="id_status_maquina" name="id_status_maquina" required>
                <option value="">Selecione o Status</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->id_status_maquina }}" {{ old('id_status_maquina', $maquina->id_status_maquina) == $status->id_status_maquina ? 'selected' : '' }}>
                        {{ $status->estado_da_maquina }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-field">
            <label for="criticidade">Criticidade *:</label>
            <select id="criticidade" name="criticidade" required>
                @foreach([1 => 'Muito Baixa', 2 => 'Baixa', 3 => 'Moderada', 4 => 'Alta', 5 => 'Crítica'] as $valor => $rotulo)
                    <option value="{{ $valor }}" {{ old('criticidade', $maquina->criticidade ?? 3) == $valor ? 'selected' : '' }}>
                        {{ $valor }} — {{ $rotulo }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-field">
            <label for="status">Situação no Cadastro *:</label>
            <select id="status" name="status" required>
                <option value="1" {{ old('status', $maquina->status ? '1' : '0') == '1' ? 'selected' : '' }}>Ativa (Disponível para OS)</option>
                <option value="0" {{ old('status', $maquina->status ? '1' : '0') == '0' ? 'selected' : '' }}>Inativa (Desativada no Sistema)</option>
            </select>
        </div>

        <div class="form-actions">
            <button type="submit">Atualizar Máquina</button>
            <a class="btn-secondary" href="{{ route('maquinas.index') }}">Cancelar</a>
        </div>
    </form>
@endsection