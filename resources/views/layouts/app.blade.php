<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'PITAYA Control')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    @stack('styles')
</head>
<body>
    @php
        $usuario = Auth::user();
        $perfilAtual = $usuario->perfil->tipo_perfil ?? '';
        $cadastroAtivo = request()->routeIs(
            'maquinas.*',
            'usuarios.*',
            'setores.*',
            'fabricantes.*',
            'modelos.*',
            'tipos-manutencao.*'
        );
    @endphp

    <div class="app-shell">
        <aside class="sidebar">
            <a class="sidebar-logo"
                href="{{ route($perfilAtual === 'Operador' ? 'chamados.index' : 'painel') }}"
                aria-label="PITAYA Control - Painel Geral">
                <img src="{{ asset('images/logo_pitaya.png') }}" alt="PITAYA Control">
            </a>

            <nav aria-label="Navegação principal">
                <ul>
                    @if(in_array($perfilAtual, ['Administrador', 'Gestor', 'PCM', 'Técnico']))
                        <li data-nav-item data-nav-label="painel geral">
                            <a href="{{ route('painel') }}" class="{{ request()->routeIs('painel') ? 'active' : '' }}">
                                <span class="nav-icon" aria-hidden="true">⌂</span>
                                <span>Painel Geral</span>
                            </a>
                        </li>
                    @endif

                    @if(in_array($perfilAtual, ['Técnico', 'PCM']))
                        <li data-nav-item data-nav-label="máquinas máquinas cadastradas">
                            <a href="{{ route('maquinas.index') }}" class="{{ request()->routeIs('maquinas.*') ? 'active' : '' }}">
                                <span class="nav-icon" aria-hidden="true">⚙</span>
                                <span>Máquinas</span>
                            </a>
                        </li>
                    @endif

                    @if(in_array($perfilAtual, ['Gestor', 'Administrador']))
                        <li data-nav-item data-nav-label="cadastro máquinas usuários setores fabricantes modelos tipos de manutenção">
                            <button
                                type="button"
                                class="nav-drawer-toggle"
                                id="cadastro-menu-toggle"
                                aria-expanded="{{ $cadastroAtivo ? 'true' : 'false' }}"
                                aria-controls="cadastro-menu"
                            >
                                <span class="hamburger-icon" aria-hidden="true"><span></span><span></span><span></span></span>
                                <span>Cadastro</span>
                                <span class="nav-caret" aria-hidden="true"></span>
                            </button>
                            <ul class="nav-drawer {{ $cadastroAtivo ? 'is-open' : '' }}" id="cadastro-menu">
                                <li data-nav-item data-nav-label="máquinas cadastradas">
                                    <a href="{{ route('maquinas.index') }}" class="{{ request()->routeIs('maquinas.*') ? 'active' : '' }}">Máquinas Cadastradas</a>
                                </li>
                                <li data-nav-item data-nav-label="gerenciamento de usuários usuários">
                                    <a href="{{ route('usuarios.index') }}" class="{{ request()->routeIs('usuarios.*') ? 'active' : '' }}">Gerenciamento de Usuários</a>
                                </li>
                                <li data-nav-item data-nav-label="gerenciar setores setores">
                                    <a href="{{ route('setores.index') }}" class="{{ request()->routeIs('setores.*') ? 'active' : '' }}">Gerenciar Setores</a>
                                </li>
                                <li data-nav-item data-nav-label="gerenciar fabricantes fabricantes">
                                    <a href="{{ route('fabricantes.index') }}" class="{{ request()->routeIs('fabricantes.*') ? 'active' : '' }}">Gerenciar Fabricantes</a>
                                </li>
                                <li data-nav-item data-nav-label="gerenciar modelos modelos">
                                    <a href="{{ route('modelos.index') }}" class="{{ request()->routeIs('modelos.*') ? 'active' : '' }}">Gerenciar Modelos</a>
                                </li>
                                <li data-nav-item data-nav-label="gerenciar tipos de manutenção tipos manutenção">
                                    <a href="{{ route('tipos-manutencao.index') }}" class="{{ request()->routeIs('tipos-manutencao.*') ? 'active' : '' }}">Gerenciar Tipos de Manutenção</a>
                                </li>

                            </ul>

                        </li>
                    @endif
                    @if(in_array($perfilAtual, ['PCM', 'Gestor', 'Administrador', 'Técnico']))
                        <li data-nav-item data-nav-label="agenda manutenção calendário">
                            <a href="{{ route('agenda.index') }}" class="{{ request()->routeIs('agenda.*') ? 'active' : '' }}">
                                <span class="nav-icon" aria-hidden="true">▦</span>
                                <span>Agenda</span>
                            </a>
                        </li>
                    @endif
                    @if(in_array($perfilAtual, ['PCM', 'Gestor', 'Administrador']))
                        <li data-nav-item data-nav-label="indicadores operacionais métricas">
                            <a href="{{ route('indicadores.index') }}" class="{{ request()->routeIs('indicadores.*') ? 'active' : '' }}">
                                <span class="nav-icon" aria-hidden="true">▥</span>
                                <span>Indicadores</span>
                            </a>
                        </li>
                        <li data-nav-item data-nav-label="relatórios exportar csv pdf">
                            <a href="{{ route('relatorios.index') }}" class="{{ request()->routeIs('relatorios.*') ? 'active' : '' }}">
                                <span class="nav-icon" aria-hidden="true">▧</span>
                                <span>Relatórios</span>
                            </a>
                        </li>
                    @endif

                    @if(in_array($perfilAtual, ['Gestor', 'PCM', 'Técnico', 'Administrador']))
                        <li data-nav-item data-nav-label="ordens de serviço">
                            <a href="{{ route('ordens.index') }}" class="{{ request()->routeIs('ordens.*') ? 'active' : '' }}">
                                <span class="nav-icon" aria-hidden="true">▤</span>
                                <span>Ordens de Serviço</span>
                            </a>
                        </li>
                        {{-- Comentário Laravel - Sob análise
                        @if(in_array($perfilAtual, ['Administrador', 'Gestor', 'PCM']))
                            <li data-nav-item data-nav-label="abrir os chamado">
                                <a href="{{ route('ordens.create') }}" class="{{ request()->routeIs('ordens.create') ? 'active' : '' }}">
                                    <span class="nav-icon" aria-hidden="true">＋</span>
                                    <span>Abrir OS a partir de Chamado</span>
                                </a>
                            </li>
                        @endif
                        --}}
                        @if(in_array($perfilAtual, ['Administrador', 'Gestor', 'PCM']))
                            <li data-nav-item data-nav-label="peças estoque">
                                <a href="{{ route('pecas.index') }}" class="{{ request()->routeIs('pecas.*') ? 'active' : '' }}">
                                    <span class="nav-icon" aria-hidden="true">▦</span>
                                    <span>Peças / Estoque</span>
                                </a>
                            </li>
                        @endif
                        <li data-nav-item data-nav-label="histórico de máquinas">
                            <a href="{{ route('historico.index') }}" class="{{ request()->routeIs('historico.*') ? 'active' : '' }}">
                                <span class="nav-icon" aria-hidden="true">◷</span>
                                <span>Histórico de Máquinas</span>
                            </a>
                        </li>
                    @endif
                    
                    <li data-nav-item data-nav-label="chamados">
                        <a href="{{ route('chamados.index') }}" class="{{ request()->routeIs('chamados.*') ? 'active' : '' }}">
                            <span class="nav-icon" aria-hidden="true">&#9086</span>
                            <span>Chamados</span>
                        </a>
                    </li>
                    
                    <li data-nav-item data-nav-label="ajuda perguntas frequentes">
                        <a href="{{ route('ajuda.index') }}" class="{{ request()->routeIs('ajuda.*') ? 'active' : '' }}">
                            <span class="nav-icon" aria-hidden="true">?</span>
                            <span>Ajuda / Perguntas frequentes</span>
                        </a>
                    </li>

                </ul>
            </nav>

            <div class="sidebar-search">
                <input type="search" id="sidebar-search" placeholder="Buscar..." aria-label="Buscar no menu">
            </div>
        </aside>

        <div class="main-wrapper">
            <header class="topbar">
                <div class="topbar-user-info">
                    <span class="topbar-brand">PITAYA CONTROL</span>
                    — {{ \Illuminate\Support\Str::upper($perfilAtual ?: 'USUÁRIO') }}:
                    {{ \Illuminate\Support\Str::upper($usuario->nome_usuario) }} / ID{{ $usuario->id_usuario }}
                </div>
                <div class="topbar-account">
                    <form action="{{ route('logout') }}" method="POST"
                        data-confirm-title="Sair do sistema"
                        data-confirm-message="Deseja realmente sair do sistema?"
                        data-confirm-accept="Sair">
                        @csrf
                        <button type="submit" class="button">Sair</button>
                    </form>
                    <span class="online-indicator" role="img" aria-label="Usuário online"></span>
                    <span class="user-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($usuario->nome_usuario, 0, 1)) }}</span>
                </div>
            </header>

            <main class="content-area">
                @yield('content')
            </main>
        </div>
    </div>

    @include('components.confirm-modal')
    @stack('scripts')
    <script>
        (() => {
            const botaoCadastro = document.getElementById('cadastro-menu-toggle');
            const menuCadastro = document.getElementById('cadastro-menu');
            const busca = document.getElementById('sidebar-search');
            const definirEstadoMenuCadastro = (aberto) => {
                if (!botaoCadastro || !menuCadastro) {
                    return;
                }

                botaoCadastro.setAttribute('aria-expanded', String(aberto));
                menuCadastro.classList.toggle('is-open', aberto);
            };

            if (botaoCadastro && menuCadastro) {
                botaoCadastro.addEventListener('click', () => {
                    definirEstadoMenuCadastro(botaoCadastro.getAttribute('aria-expanded') !== 'true');
                });

                document.addEventListener('click', (evento) => {
                    if (!botaoCadastro.contains(evento.target) && !menuCadastro.contains(evento.target)) {
                        definirEstadoMenuCadastro(false);
                    }
                });

                document.addEventListener('keydown', (evento) => {
                    if (evento.key === 'Escape') {
                        definirEstadoMenuCadastro(false);
                    }
                });
            }

            if (busca) {
                const normalizar = (valor) => valor
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .toLocaleLowerCase('pt-BR')
                    .trim();

                busca.addEventListener('input', () => {
                    const termo = normalizar(busca.value);
                    document.querySelectorAll('[data-nav-item]').forEach((itemNavegacao) => {
                        const rotulo = normalizar(itemNavegacao.dataset.navLabel || itemNavegacao.textContent);
                        itemNavegacao.hidden = termo !== '' && !rotulo.includes(termo);
                    });

                    if (termo !== '') {
                        definirEstadoMenuCadastro(true);
                    }
                });
            }

            document.addEventListener('submit', (evento) => {
                const formulario = evento.target;
                if (!(formulario instanceof HTMLFormElement)
                    || evento.defaultPrevented
                    || formulario.method.toUpperCase() === 'GET') {
                    return;
                }

                const botao = evento.submitter || formulario.querySelector('button[type="submit"], input[type="submit"]');
                if (!botao || botao.disabled) {
                    return;
                }

                botao.disabled = true;
                if (botao instanceof HTMLInputElement) {
                    botao.value = 'Salvando...';
                } else {
                    botao.textContent = 'Salvando...';
                }
            });
        })();
    </script>
</body>
</html>
