@extends('layouts.app')

@section('title', 'Abrir Chamado - PITAYA Control')

@section('content')

    @if ($errors->any())
        <div>
            <strong>Erro:</strong>
            <ul>
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <h1>Novo Chamado</h1>
    <p><a href="{{ route('chamados.index') }}">← Voltar para a lista</a></p>

    <form method="POST" action="{{ route('chamados.store') }}" enctype="multipart/form-data">
        @csrf

        <p>
            <label for="setor">Setor / Linha de Produção (opcional — puxa da máquina se vazio):</label><br>
            <input type="text" id="setor" name="setor" value="{{ old('setor') }}">
        </p>

        <p>
            <label for="id_maquina">Equipamento (Máquina):</label><br>
            <select id="id_maquina" name="id_maquina" required>
                <option value="">Selecione a máquina...</option>
                @foreach ($maquinas as $maquina)
                    <option value="{{ $maquina->id_maquina }}" {{ old('id_maquina') == $maquina->id_maquina ? 'selected' : '' }}>
                        {{ $maquina->codigo_tag }} — {{ $maquina->nome_maquina }}
                    </option>
                @endforeach
            </select>
        </p>

        <p>
            <strong>A máquina está parada?</strong><br>
            @foreach ($situacoes as $valor => $texto)
                <label>
                    <input type="radio" name="situacao_maquina" value="{{ $valor }}" {{ old('situacao_maquina') === $valor ? 'checked' : '' }} required>
                    {{ $texto }}
                </label><br>
            @endforeach
        </p>

        <p>
            <strong>Há risco de segurança ou meio ambiente?</strong><br>
            <label>
                <input type="radio" name="risco_seguranca" value="1" {{ old('risco_seguranca') === '1' ? 'checked' : '' }} required> Sim
            </label>
            <label>
                <input type="radio" name="risco_seguranca" value="0" {{ old('risco_seguranca') === '0' ? 'checked' : '' }} required> Não
            </label>
        </p>

        <p>
            <label for="sintoma">Sintoma observado:</label><br>
            <select id="sintoma" name="sintoma" required>
                <option value="">Selecione o sintoma...</option>
                @foreach ($sintomas as $valor => $texto)
                    <option value="{{ $valor }}" {{ old('sintoma') === $valor ? 'selected' : '' }}>
                        {{ $texto }}
                    </option>
                @endforeach
            </select>
        </p>

        <p>
            <label for="descricao">Descrição detalhada do problema:</label><br>
            <textarea id="descricao" name="descricao" rows="4" cols="50" required>{{ old('descricao') }}</textarea>
        </p>

        <p>
            <label for="anexo">Foto, vídeo ou áudio (opcional):</label><br>
            <input type="file" id="anexo" name="anexo" accept=".jpg,.jpeg,.png,.mp4,.mov,.mp3,.m4a,.wav">
        </p>

        <p>
            <button type="submit">Concluir chamado e enviar para a lista</button>
        </p>
    </form>
@endsection
