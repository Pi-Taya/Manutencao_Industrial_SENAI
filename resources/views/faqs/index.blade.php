@extends('layouts.app')

@section('title', 'Ajuda e perguntas frequentes - PITAYA Control')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/faqs.css') }}">
@endpush

@section('content')
    <header class="page-header faq-page-header">
        <div>
            <p class="faq-eyebrow">CENTRAL DE AJUDA</p>
            <h1>Perguntas Frequentes</h1>
            <p class="text-muted">Orientações rápidas sobre acesso, manutenção, estoque e histórico.</p>
        </div>
    </header>

    <nav class="faq-category-nav" aria-label="Categorias de ajuda">
        <a href="#acesso">Acesso e perfis</a>
        <a href="#cadastros">Cadastros e inativação</a>
        <a href="#os">Chamados e OS</a>
        <a href="#pecas">Controle de peças</a>
        <a href="#historico">Histórico</a>
    </nav>

    <div class="faq-groups">
        <section class="faq-group" id="acesso">
            <h2>Acesso e perfis</h2>
            <details class="faq-item">
                <summary>Esqueci minha senha. Como recupero o acesso?</summary>
                <p>Na tela de acesso, escolha “Esqueci minha senha / Recuperar acesso”, informe o e-mail cadastrado e use o link recebido. Em ambiente local, o link pode ser consultado no arquivo de registros da aplicação: <code>storage/logs/laravel.log</code>. A nova senha precisa ter pelo menos 8 caracteres.</p>
            </details>
            <details class="faq-item">
                <summary>Por que não consigo acessar uma opção do menu?</summary>
                <p>O acesso depende do perfil da conta. Administrador e Gestor administram cadastros; PCM planeja e consulta estoque; Técnico executa OS e consulta o histórico. Todos os perfis podem abrir chamados, e o Operador acompanha somente os próprios na opção “Chamados”. A rota também é protegida no servidor, não apenas escondida no menu.</p>
            </details>
        </section>

        <section class="faq-group" id="cadastros">
            <h2>Cadastros e inativação</h2>
            <details class="faq-item">
                <summary>Como retiro um cadastro de uso sem perder o histórico?</summary>
                <p>Use “Inativar” na listagem. A inativação mantém o registro e suas referências para auditoria; “Reativar” torna o cadastro disponível novamente quando as regras de integridade permitirem.</p>
            </details>
            <details class="faq-item">
                <summary>Por que algumas inativações são bloqueadas?</summary>
                <p>Uma máquina com OS aberta, em andamento ou aguardando peça não pode ser inativada. Setores, fabricantes e modelos também não podem ser inativados enquanto tiverem máquinas ativas vinculadas. Usuários alocados em OS em andamento não podem ser inativados.</p>
            </details>
        </section>

        <section class="faq-group" id="os">
            <h2>Abertura de Chamados e Ordens de Serviço</h2>
            <details class="faq-item">
                <summary>Como abro um chamado como Operador?</summary>
                <p>Todos os perfis podem abrir chamados pela opção “Chamados”. Como Operador, você acompanha nessa mesma área somente os chamados registrados por você. PCM, Gestor e Administrador podem encaminhar um chamado aberto para a criação de uma Ordem de Serviço.</p>
            </details>
            <details class="faq-item">
                <summary>O que acontece ao concluir uma Ordem de Serviço?</summary>
                <p>É obrigatório registrar um parecer técnico. Depois de concluída, a OS não pode ter status, parecer, alocação ou consumo de peças alterados; a confirmação informa que o registro permanecerá imutável para auditoria.</p>
            </details>
        </section>

        <section class="faq-group" id="pecas">
            <h2>Controle de Peças</h2>
            <details class="faq-item">
                <summary>Como o sistema identifica estoque baixo?</summary>
                <p>O saldo é comparado com o ponto de pedido cadastrado: saldo zero aparece como indisponível; saldo positivo até o ponto de pedido é estoque baixo; saldo acima desse limite aparece como disponível.</p>
            </details>
            <details class="faq-item">
                <summary>Posso remover uma peça utilizada em uma OS concluída?</summary>
                <p>Não. A baixa e o vínculo ficam preservados na OS concluída. Em OS ainda aberta, o estorno registra o movimento no histórico de status da peça e devolve a quantidade ao estoque dentro de uma transação.</p>
            </details>
        </section>

        <section class="faq-group" id="historico">
            <h2>Histórico de Máquinas</h2>
            <details class="faq-item">
                <summary>O que aparece na linha do tempo?</summary>
                <p>Eventos de OS ligados à máquina, com status anterior e atual, data, observação e, quando houver, peças consumidas. O histórico é construído a partir das tabelas de auditoria existentes.</p>
            </details>
            <details class="faq-item">
                <summary>Como encontro eventos de um período ou setor?</summary>
                <p>Use os filtros de máquina, setor, tipo de evento e intervalo de datas. Os filtros são mantidos ao navegar pelas páginas de resultados.</p>
            </details>
        </section>
    </div>
@endsection
