@extends('layouts.app')

@section('title', 'Relatórios - PITAYA Control')

@section('content')
    <header class="report-page-heading">
        <p>GERAR RELATÓRIO</p>
    </header>

    <section class="card report-parameters">
        <h1>PARÂMETROS DO RELATÓRIO</h1>
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>Revise os parâmetros informados:</strong>
                <ul>@foreach ($errors->all() as $erro)<li>{{ $erro }}</li>@endforeach</ul>
            </div>
        @endif

        <form action="{{ route('relatorios.index') }}" method="GET">
            <div class="report-form-grid">
                <div class="form-field">
                    <label for="tipo_relatorio">Tipo de Relatório *</label>
                    <select id="tipo_relatorio" name="tipo_relatorio" required>
                        <option value="">Selecione um tipo</option>
                        @foreach ($tiposRelatorio as $valor => $rotulo)
                            <option value="{{ $valor }}" {{ ($filtros['tipo_relatorio'] ?? '') === $valor ? 'selected' : '' }}>{{ $rotulo }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-field">
                    <label for="formato">Formato de Exportação *</label>
                    <select id="formato" name="formato" required>
                        <option value="tela" {{ ($filtros['formato'] ?? 'tela') === 'tela' ? 'selected' : '' }}>Pré-visualização na Tela</option>
                        <option value="csv" {{ ($filtros['formato'] ?? '') === 'csv' ? 'selected' : '' }}>CSV (.csv)</option>
                        <option value="pdf" {{ ($filtros['formato'] ?? '') === 'pdf' ? 'selected' : '' }}>PDF (.pdf)</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="data_inicial">Data inicial *</label>
                    <input type="date" id="data_inicial" name="data_inicial" value="{{ $filtros['data_inicial'] ?? now()->startOfMonth()->toDateString() }}" required>
                </div>
                <div class="form-field">
                    <label for="data_final">Data final *</label>
                    <input type="date" id="data_final" name="data_final" value="{{ $filtros['data_final'] ?? now()->toDateString() }}" required>
                </div>
                <div class="form-field">
                    <label for="fabricante_equipamento">Fabricante / Equipamento</label>
                    <select id="fabricante_equipamento" name="fabricante_equipamento" {{ ($filtros['tipo_relatorio'] ?? '') === 'pecas' ? 'disabled' : '' }}>
                        <option value="">Todos os Fabricantes</option>
                        @foreach ($fabricantes as $fabricante)
                            <option value="fabricante:{{ $fabricante->id_fabricante }}" {{ ($filtros['fabricante_equipamento'] ?? '') === 'fabricante:' . $fabricante->id_fabricante ? 'selected' : '' }}>
                                Fabricante: {{ $fabricante->nome_fabricante }}
                            </option>
                        @endforeach
                        @foreach ($maquinas as $maquina)
                            <option value="maquina:{{ $maquina->id_maquina }}" {{ ($filtros['fabricante_equipamento'] ?? '') === 'maquina:' . $maquina->id_maquina ? 'selected' : '' }}>
                                Equipamento: {{ $maquina->codigo_tag }} — {{ $maquina->nome_maquina }}
                            </option>
                        @endforeach
                    </select>
                    <small class="field-help" id="fabricante-equipamento-ajuda" {{ ($filtros['tipo_relatorio'] ?? '') === 'pecas' ? '' : 'hidden' }}>
                    Este filtro não se aplica ao relatório de peças.
                    </small>
                </div>
                <div class="form-field">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">Todos os Status</option>
                        @foreach ($statusDisponiveis as $status)
                            <option value="{{ $status }}" {{ ($filtros['status'] ?? '') === $status ? 'selected' : '' }}>{{ $status }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <p class="field-help required-fields-legend">* Campos obrigatórios</p>
            <div class="form-actions">
                <button type="submit">GERAR RELATÓRIO</button>
                <a class="btn-secondary report-clear-button" href="{{ route('relatorios.index') }}">LIMPAR FILTROS</a>
            </div>
        </form>
    </section>

    <section class="report-preview">
        <header class="report-preview-heading">
            <div>
                <p class="page-eyebrow">RESULTADO</p>
                <h2>PRÉ-VISUALIZAÇÃO DO RELATÓRIO</h2>
                @if ($filtros !== null)
                    <p>Período: {{ \Carbon\CarbonImmutable::parse($filtros['data_inicial'])->format('d/m/Y') }} a {{ \Carbon\CarbonImmutable::parse($filtros['data_final'])->format('d/m/Y') }}</p>
                @else
                    <p>Informe os parâmetros acima para visualizar os registros.</p>
                @endif
            </div>
            @if ($relatorio !== null)
                <div class="report-export-actions">
                    <a class="button" href="{{ route('relatorios.exportar', array_merge($filtros, ['formato' => 'csv'])) }}">Exportar CSV</a>
                    <a class="btn-secondary" href="{{ route('relatorios.exportar', array_merge($filtros, ['formato' => 'pdf'])) }}" target="_blank" rel="noopener">Imprimir PDF</a>
                </div>
            @endif
        </header>

        @if ($relatorio === null)
            <div class="report-empty-state">
                <strong>A pré-visualização aparecerá aqui.</strong>
                <span>Escolha o tipo de relatório e o período desejado.</span>
            </div>
        @else
            @if ($filtros['tipo_relatorio'] === 'maquinas_indicadores')
                <p class="report-mttr-summary">
                    MTTR médio no período:
                    <strong>{{ $relatorio['mttr_horas'] !== null ? number_format($relatorio['mttr_horas'], 2, ',', '.') . ' h' : 'Sem dados' }}</strong>
                    <small>— tempo médio entre início do atendimento e conclusão.</small>
                </p>
            @endif
            @if ($relatorio['linhas'] === [])
                <div class="report-empty-state">
                    <strong>Nenhum registro encontrado.</strong>
                    <span>Altere o período ou os filtros e tente novamente.</span>
                </div>
            @else
                <div class="report-table-wrap">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>DATA</th>
                                <th>EQUIPAMENTO / FABRICANTE</th>
                                <th>TIPO DE MANUTENÇÃO</th>
                                @if ($filtros['tipo_relatorio'] === 'maquinas_indicadores')
                                    <th>PARADAS / LIMITE</th>
                                    <th>MTBF</th>
                                @endif
                                <th>STATUS</th>
                                <th>AÇÕES</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($relatorio['linhas'] as $linha)
                                @php
                                    $classeStatus = in_array($linha['status'], ['Concluída', 'Ativo', 'Ativa', 'Disponível'], true)
                                        ? 'report-status-success'
                                        : (in_array($linha['status'], ['Cancelada', 'Inativo', 'Inativa', 'Indisponível', 'Acima do limite de inoperação permitido'], true)
                                            ? 'report-status-danger'
                                            : 'report-status-warning');
                                @endphp
                                <tr>
                                    <td>#{{ $linha['id'] }}</td>
                                    <td>
                                        @if ($linha['data'])
                                            {{ $linha['data']->format('d/m/Y H:i') }}
                                        @else
                                            {{ \Carbon\CarbonImmutable::parse($filtros['data_inicial'])->format('d/m/Y') }}
                                            a {{ \Carbon\CarbonImmutable::parse($filtros['data_final'])->format('d/m/Y') }}
                                        @endif
                                    </td>
                                    <td>{{ $linha['equipamento_fabricante'] }}</td>
                                    <td>{{ $linha['tipo_manutencao'] }}</td>
                                    @if ($filtros['tipo_relatorio'] === 'maquinas_indicadores')
                                        <td>{{ number_format($linha['horas_paradas_30_dias'], 2, ',', '.') }} / {{ number_format($linha['limite_inoperacao_horas'], 2, ',', '.') }} h</td>
                                        <td>{{ $linha['mtbf_horas'] !== null ? number_format($linha['mtbf_horas'], 2, ',', '.') . ' h' : 'Sem intervalo' }}</td>
                                    @endif
                                    <td><span class="report-status {{ $classeStatus }}">{{ $linha['status'] }}</span></td>
                                    <td><a class="report-view-link" href="{{ $linha['url'] }}">VER</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </section>

    <script>
        (() => {
            const tipoRelatorio = document.getElementById('tipo_relatorio');
            const filtroEquipamento = document.getElementById('fabricante_equipamento');
            const ajudaEquipamento = document.getElementById('fabricante-equipamento-ajuda');
            if (!tipoRelatorio || !filtroEquipamento || !ajudaEquipamento) return;

            const atualizarFiltroEquipamento = () => {
                const desabilitado = tipoRelatorio.value === 'pecas';
                filtroEquipamento.disabled = desabilitado;
                ajudaEquipamento.hidden = !desabilitado;
                if (desabilitado) filtroEquipamento.value = '';
            };

            tipoRelatorio.addEventListener('change', atualizarFiltroEquipamento);
        })();
    </script>
@endsection
