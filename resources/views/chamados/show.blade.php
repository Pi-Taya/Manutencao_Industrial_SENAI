@extends('layouts.app')

@section('title', 'Ver Chamados - PITAYA Control')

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

    <h1>Chamado {{ $numero }}</h1>
    <p><a href="{{ route('chamados.index') }}">← Voltar para a lista de chamados</a></p>

    <table border="1" cellpadding="6" cellspacing="0">
        <tr>
            <th>Status</th>
            <td>{{ strtoupper((string) $chamado->status) }}</td>
        </tr>
        <tr>
            <th>Data de Abertura</th>
            <td>{{ $chamado->data_abertura ? \Carbon\Carbon::parse($chamado->data_abertura)->format('d/m/Y H:i') : '-' }}</td>
        </tr>
        <tr>
            <th>Máquina</th>
            <td>{{ $chamado->maquina?->codigo_tag }} — {{ $chamado->maquina?->nome_maquina }}</td>
        </tr>
        <tr>
            <th>Setor</th>
            <td>{{ $chamado->setor ?? '-' }}</td>
        </tr>
        <tr>
            <th>Solicitante (Operador)</th>
            <td>{{ $chamado->operador?->nome ?? $chamado->operador?->name ?? 'ID ' . $chamado->id_operador }}</td>
        </tr>
        <tr>
            <th>Situação da Máquina</th>
            <td>{{ $situacoes[$chamado->situacao_maquina] ?? $chamado->situacao_maquina }}</td>
        </tr>
        <tr>
            <th>Risco de Segurança / Meio Ambiente</th>
            <td>{{ $chamado->risco_seguranca ? 'Sim' : 'Não' }}</td>
        </tr>
        <tr>
            <th>Sintoma</th>
            <td>{{ $sintomas[$chamado->sintoma] ?? $chamado->sintoma }}</td>
        </tr>
        <tr>
            <th>Descrição</th>
            <td>{{ $chamado->descricao }}</td>
        </tr>
        @if ($chamado->anexo)
            <tr>
                <th>Anexo</th>
                <td>
                    @php
                        $ext = strtolower(pathinfo($chamado->anexo, PATHINFO_EXTENSION));
                        $url = asset('storage/' . $chamado->anexo);
                    @endphp

                    @if (in_array($ext, ['jpg', 'jpeg', 'png']))
                        <img src="{{ $url }}" alt="Anexo do chamado" style="max-width: 400px;">
                    @elseif (in_array($ext, ['mp4', 'mov']))
                        <video controls style="max-width: 400px;">
                            <source src="{{ $url }}">
                        </video>
                    @elseif (in_array($ext, ['mp3', 'm4a', 'wav']))
                        <audio controls>
                            <source src="{{ $url }}">
                        </audio>
                    @else
                        <a href="{{ $url }}" target="_blank">Abrir arquivo anexo</a>
                    @endif
                </td>
            </tr>
        @endif
    </table>

    <br>

    {{-- Botão Transformar em OS (exibido conforme permissão do ChamadoService) --}}
    @if (!empty($permissoes['pode_converter']))
        <form method="POST" action="{{ route('chamados.converter', $chamado) }}" onsubmit="return confirm('Deseja transformar este chamado em Ordem de Serviço?');">
            @csrf
            <button type="submit">Transformar em OS</button>
        </form>
    @endif

@endsection
