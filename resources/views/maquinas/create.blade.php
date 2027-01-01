@extends('layouts.app')

@section('title', 'Cadastrar máquina - PITAYA Control')

@section('content')
    <header class="page-header">
        <h1>Cadastrar Nova Máquina</h1>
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

    <form action="{{ route('maquinas.store') }}" method="POST" class="card form-card">
        @csrf

        <div class="form-field">
            <label for="codigo_tag">Código TAG *:</label>
            <input type="text" id="codigo_tag" name="codigo_tag" value="{{ old('codigo_tag') }}" required placeholder="Ex.: PRENSA-07">
        </div>

        <div class="form-field">
            <label for="nome_maquina">Nome da Máquina *:</label>
            <input type="text" id="nome_maquina" name="nome_maquina" value="{{ old('nome_maquina') }}" required placeholder="Ex.: Prensa hidráulica da linha 2">
        </div>

        <div class="form-field">
            <label for="id_modelo">Modelo *:</label>
            <div class="field-with-action">
                <select id="id_modelo" name="id_modelo" required>
                    <option value="">Selecione o Modelo</option>
                    @foreach($modelos as $modelo)
                        <option value="{{ $modelo->id_modelo }}" {{ old('id_modelo') == $modelo->id_modelo ? 'selected' : '' }}>
                            {{ $modelo->nome_modelo }}
                        </option>
                    @endforeach
                </select>
                @if(in_array(auth()->user()->perfil->tipo_perfil ?? '', ['Gestor', 'Administrador']))
                    <button class="btn-inline-action" type="button" onclick="abrirModal('modalModelo')">+ Novo Modelo</button>
                @endif
            </div>
        </div>

        <div class="form-field">
            <label for="id_fabricante">Fabricante *:</label>
            <div class="field-with-action">
                <select id="id_fabricante" name="id_fabricante" required>
                    <option value="">Selecione o Fabricante</option>
                    @foreach($fabricantes as $fabricante)
                        <option value="{{ $fabricante->id_fabricante }}" {{ old('id_fabricante') == $fabricante->id_fabricante ? 'selected' : '' }}>
                            {{ $fabricante->nome_fabricante }}
                        </option>
                    @endforeach
                </select>
                @if(in_array(auth()->user()->perfil->tipo_perfil ?? '', ['Gestor', 'Administrador']))
                    <button class="btn-inline-action" type="button" onclick="abrirModal('modalFabricante')">+ Novo Fabricante</button>
                @endif
            </div>
        </div>

        <div class="form-field">
            <label for="data_aquisicao">Data de Aquisição *:</label>
            <input type="date" id="data_aquisicao" name="data_aquisicao" value="{{ old('data_aquisicao') }}" required>
        </div>

        <div class="form-field">
            <label for="id_setor">Setor *:</label>
            <div class="field-with-action">
                <select id="id_setor" name="id_setor" required>
                    <option value="">Selecione o Setor</option>
                    @foreach($setores as $setor)
                        <option value="{{ $setor->id_setor }}" {{ old('id_setor') == $setor->id_setor ? 'selected' : '' }}>
                            {{ $setor->nome_setor }}
                        </option>
                    @endforeach
                </select>
                @if(in_array(auth()->user()->perfil->tipo_perfil ?? '', ['Gestor', 'Administrador']))
                    <button class="btn-inline-action" type="button" onclick="abrirModal('modalSetor')">+ Novo Setor</button>
                @endif
            </div>
        </div>

        <div class="form-field">
            <label for="id_status_maquina">Status Inicial *:</label>
            <select id="id_status_maquina" name="id_status_maquina" required>
                <option value="">Selecione o Status</option>
                @foreach($statusMaquinas as $statusMaquina)
                    <option value="{{ $statusMaquina->id_status_maquina }}" {{ old('id_status_maquina') == $statusMaquina->id_status_maquina ? 'selected' : '' }}>
                        {{ $statusMaquina->estado_da_maquina }}
                    </option>
                @endforeach
            </select>
        </div>

        <p class="field-help required-fields-legend">* Campos obrigatórios</p>
        <div class="form-actions">
            <button type="submit">Salvar Máquina</button>
            <a class="btn-secondary" href="{{ route('maquinas.index') }}">Cancelar</a>
        </div>
    </form>

    @if(in_array(auth()->user()->perfil->tipo_perfil ?? '', ['Gestor', 'Administrador']))
        <!-- MODAL SETOR -->
        <div id="modalSetor" class="modal">
            <div class="modal-content">
                <span class="close" onclick="fecharModal('modalSetor')">&times;</span>
                <h3>Cadastrar Novo Setor</h3>
                <div id="errorSetor" class="error-msg"></div>
                <form id="formSetor">
                    <label for="modal_nome_setor">Nome do Setor *:</label><br>
                    <input type="text" id="modal_nome_setor" name="nome_setor" required style="width: 100%;"><br><br>
                    <label for="modal_descricao_setor">Descrição:</label><br>
                    <textarea id="modal_descricao_setor" name="descricao" style="width: 100%;"></textarea><br><br>
                    <button type="button" onclick="enviarFormularioAjax('{{ route('setores.store') }}', 'formSetor', 'id_setor', 'id_setor', 'nome_setor', 'modalSetor')">Salvar Setor</button>
                </form>
            </div>
        </div>

        <!-- MODAL FABRICANTE -->
        <div id="modalFabricante" class="modal">
            <div class="modal-content">
                <span class="close" onclick="fecharModal('modalFabricante')">&times;</span>
                <h3>Cadastrar Novo Fabricante</h3>
                <div id="errorFabricante" class="error-msg"></div>
                <form id="formFabricante">
                    <label for="modal_nome_fabricante">Nome do Fabricante *:</label><br>
                    <input type="text" id="modal_nome_fabricante" name="nome_fabricante" required style="width: 100%;"><br><br>
                    <label for="modal_telefone">Telefone:</label><br>
                    <input type="text" id="modal_telefone" name="telefone" style="width: 100%;"><br><br>
                    <label for="modal_email">E-mail:</label><br>
                    <input type="email" id="modal_email" name="email" style="width: 100%;"><br><br>
                    <button type="button" onclick="enviarFormularioAjax('{{ route('fabricantes.store') }}', 'formFabricante', 'id_fabricante', 'id_fabricante', 'nome_fabricante', 'modalFabricante')">Salvar Fabricante</button>
                </form>
            </div>
        </div>

        <!-- MODAL MODELO -->
        <div id="modalModelo" class="modal">
            <div class="modal-content">
                <span class="close" onclick="fecharModal('modalModelo')">&times;</span>
                <h3>Cadastrar Novo Modelo</h3>
                <div id="errorModelo" class="error-msg"></div>
                <form id="formModelo">
                    <label for="modal_nome_modelo">Nome do Modelo *:</label><br>
                    <input type="text" id="modal_nome_modelo" name="nome_modelo" required style="width: 100%;"><br><br>
                    <label for="modal_id_fabricante">Fabricante *:</label><br>
                    <select id="modal_id_fabricante" name="id_fabricante" required style="width: 100%;">
                        <option value="">Selecione o Fabricante</option>
                        @foreach($fabricantes as $fabricante)
                            <option value="{{ $fabricante->id_fabricante }}">{{ $fabricante->nome_fabricante }}</option>
                        @endforeach
                    </select><br><br>
                    <label for="modal_especificacoes">Especificações Técnicas:</label><br>
                    <textarea id="modal_especificacoes" name="especificacoes_tecnicas" style="width: 100%;"></textarea><br><br>
                    <button type="button" onclick="enviarFormularioAjax('{{ route('modelos.store') }}', 'formModelo', 'id_modelo', 'id_modelo', 'nome_modelo', 'modalModelo')">Salvar Modelo</button>
                </form>
            </div>
        </div>

        @push('scripts')
        <script>
            function abrirModal(idModal) {
                document.getElementById(idModal).style.display = 'block';
            }

            function fecharModal(idModal) {
                document.getElementById(idModal).style.display = 'none';
            }

            function enviarFormularioAjax(endereco, idFormulario, idSelecao, chaveValor, chaveTexto, idModal) {
                const formulario = document.getElementById(idFormulario);
                const dadosFormulario = new FormData(formulario);

                fetch(endereco, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: dadosFormulario
                })
                .then(resposta => resposta.json().then(dados => ({ status: resposta.status, body: dados })))
                .then(retorno => {
                    if (retorno.status === 200 || retorno.status === 201) {
                        const novoItem = retorno.body.data;
                        const selecao = document.getElementById(idSelecao);

                        const opcao = new Option(novoItem[chaveTexto], novoItem[chaveValor], true, true);
                        selecao.add(opcao);

                        if (idModal === 'modalFabricante') {
                            const selecaoFabricanteModal = document.getElementById('modal_id_fabricante');
                            selecaoFabricanteModal.add(new Option(novoItem[chaveTexto], novoItem[chaveValor]));
                        }

                        formulario.reset();
                        fecharModal(idModal);
                    } else {
                        alert(retorno.body.message || 'Erro ao cadastrar. Verifique os dados inseridos.');
                    }
                })
                .catch(erro => console.error('Erro na requisição:', erro));
            }
        </script>
        @endpush
    @endif
@endsection