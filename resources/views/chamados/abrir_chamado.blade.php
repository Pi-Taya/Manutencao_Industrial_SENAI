<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Chamados — Manutenção Industrial</title>
</head>
<body>

    {{-- Mensagem de erro de validação ou regra de negócio --}}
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

    {{-- Mensagem de sucesso retornada pelo Controller --}}
    @if (session('sucesso'))
        <p><strong>Sucesso:</strong> {{ session('sucesso') }}</p>
    @endif

    {{-- FORMULÁRIO DE ABERTURA DE CHAMADO --}}
    @if ($permissoes['pode_abrir'])
        <h1>Novo Chamado</h1>

        <form method="POST" action="{{ route('chamados.store') }}" enctype="multipart/form-data">
            @csrf

            <p>
                <label for="id_operador">ID do Solicitante (Operador):</label><br>
                <input type="number" id="id_operador" name="id_operador" value="{{ old('id_operador', auth()->id()) }}" required>
            </p>

            <p>
                <label for="setor">Setor / Linha de Produção:</label><br>
                <input type="text" id="setor" name="setor" value="{{ old('setor') }}" required>
            </p>

            <p>
                <label for="id_maquina">Equipamento (Máquina):</label><br>
                <select id="id_maquina" name="id_maquina" required>
                    <option value="">Selecione a máquina...</option>
                    @foreach ($maquinas as $maquina)
                        <option value="{{ $maquina->id }}" {{ old('id_maquina') == $maquina->id ? 'selected' : '' }}>
                            ID {{ $maquina->id }} — {{ $maquina->nome }}
                        </option>
                    @endforeach
                </select>
            </p>

            <p>
                <strong>A máquina está parada?</strong><br>
                @foreach (\App\Services\ChamadoService::SITUACOES_MAQUINA as $valor => $texto)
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
                    @foreach (\App\Services\ChamadoService::SINTOMAS as $valor => $texto)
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
                <label for="anexo">Foto ou anexo (opcional):</label><br>
                <input type="file" id="anexo" name="anexo" accept="image/*,.pdf">
            </p>

            <p>
                <button type="submit">Concluir chamado e enviar para a lista</button>
            </p>
        </form>

        <hr>
    @endif

    {{-- PAINEL DE ALERTAS --}}
    <h2>Painel de Alertas ({{ $painel['total'] }} CHAMADOS)</h2>

    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Chamado</th>
                <th>Máquina</th>
                <th>Operador</th>
                <th>Prioridade</th>
                <th>Alerta</th>
                <th>Ação</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($painel['alertas'] as $alerta)
                <tr>
                    <td>{{ $alerta['numero'] }}</td>
                    <td>{{ $alerta['maquina'] }}</td>
                    <td>{{ $alerta['operador'] }}</td>
                    <td>
                        {{ $alerta['prioridade'] }}
                        @if ($alerta['atrasado'])
                            <strong>(ATRASADO)</strong>
                        @endif
                    </td>
                    <td>{{ strtoupper($alerta['cor']) }}</td>
                    <td><a href="{{ route('chamados.show', $alerta['id']) }}">ENTRAR</a></td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Nenhum chamado aberto visível para este perfil.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

</body>
</html>
