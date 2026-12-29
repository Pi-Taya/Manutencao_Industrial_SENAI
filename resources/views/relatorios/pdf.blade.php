<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $titulo }} — PITAYA Control</title>
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <style>
        body { padding: 2rem; }
        .print-heading { margin-bottom: 1.5rem; padding: 1rem 1.25rem; border-left: 8px solid #FFCC29; background: #27292D; color: #fff; }
        .print-heading h1 { margin: 0 0 .5rem; color: #FFCC29; }
        .print-heading p { margin: 0; }
        .print-actions { margin-bottom: 1rem; }
        @media print {
            body { padding: 0; background: #fff; }
            .print-actions { display: none; }
            .report-print-table th { color: #27292D; background: #FFCC29; }
        }
    </style>
</head>
<body>
    <header class="print-heading">
        <h1>PITAYA CONTROL — {{ mb_strtoupper($titulo) }}</h1>
        <p>Período: {{ \Carbon\CarbonImmutable::parse($filtros['data_inicial'])->format('d/m/Y') }} a {{ \Carbon\CarbonImmutable::parse($filtros['data_final'])->format('d/m/Y') }}</p>
        <p>Gerado em {{ now()->format('d/m/Y H:i') }}</p>
    </header>
    <div class="print-actions">
        <button type="button" onclick="window.print()">Imprimir / Salvar como PDF</button>
        <a class="btn-secondary" href="{{ route('relatorios.index', $filtros) }}">Voltar aos relatórios</a>
    </div>

    @if ($relatorio['linhas'] === [])
        <p class="empty-state">Nenhum registro encontrado para os parâmetros informados.</p>
    @else
        @if ($filtros['tipo_relatorio'] === 'maquinas_indicadores')
            <p>MTTR médio no período: <strong>{{ $relatorio['mttr_horas'] !== null ? number_format($relatorio['mttr_horas'], 2, ',', '.') . ' h' : 'Sem dados' }}</strong></p>
        @endif
        <div class="table-wrap">
            <table class="data-table report-print-table">
                <thead>
                    <tr>
                        <th>ID</th><th>Data</th><th>Equipamento / Fabricante</th><th>Tipo de Manutenção</th>
                        @if ($filtros['tipo_relatorio'] === 'maquinas_indicadores')
                            <th>Horas paradas (30 dias)</th><th>Limite (h)</th><th>MTBF (h)</th>
                        @endif
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($relatorio['linhas'] as $linha)
                        <tr>
                            <td>#{{ $linha['id'] }}</td>
                            <td>{{ $linha['data']?->format('d/m/Y H:i') ?? \Carbon\CarbonImmutable::parse($filtros['data_inicial'])->format('d/m/Y') . ' a ' . \Carbon\CarbonImmutable::parse($filtros['data_final'])->format('d/m/Y') }}</td>
                            <td>{{ $linha['equipamento_fabricante'] }}</td>
                            <td>{{ $linha['tipo_manutencao'] }}</td>
                            @if ($filtros['tipo_relatorio'] === 'maquinas_indicadores')
                                <td>{{ number_format($linha['horas_paradas_30_dias'], 2, ',', '.') }}</td>
                                <td>{{ number_format($linha['limite_inoperacao_horas'], 2, ',', '.') }}</td>
                                <td>{{ $linha['mtbf_horas'] !== null ? number_format($linha['mtbf_horas'], 2, ',', '.') : 'Sem intervalo' }}</td>
                            @endif
                            <td>{{ $linha['status'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</body>
</html>
