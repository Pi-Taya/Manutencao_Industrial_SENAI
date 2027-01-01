<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MaquinaController;
use App\Http\Controllers\SetorController;
use App\Http\Controllers\FabricanteController;
use App\Http\Controllers\ModeloController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\OrdemServicoController;
use App\Http\Controllers\TipoManutencaoController;
use App\Http\Controllers\ChamadoController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PecaController;
use App\Http\Controllers\HistoricoMaquinaController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\IndicadorController;
use App\Http\Controllers\RelatorioController;

Route::middleware('guest')->group(function () {
    Route::get('/entrar', [AuthController::class, 'exibirLogin'])->name('login');
    Route::post('/entrar', [AuthController::class, 'autenticar'])->name('login.store');
    Route::get('/recuperar-senha', [AuthController::class, 'exibirRecuperacaoSenha'])->name('password.request');
    Route::post('/recuperar-senha', [AuthController::class, 'solicitarRedefinicaoSenha'])->name('password.email');
    Route::get('/redefinir-senha/{token}', [AuthController::class, 'exibirRedefinicaoSenha'])->name('password.reset');
    Route::post('/redefinir-senha', [AuthController::class, 'redefinirSenha'])->name('password.update');
});

Route::post('/sair', [AuthController::class, 'sair'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::middleware(['perfil:Administrador,Gestor,PCM,Técnico'])->group(function () {
        Route::get('/', fn () => redirect()->route('painel'))->name('dashboard');
        Route::view('/painel', 'dashboard')->name('painel');
    });

    Route::middleware(['perfil:Administrador,Gestor,PCM,Técnico,Operador'])->group(function () {
        Route::view('/perguntas-frequentes', 'faqs.index')->name('ajuda.index');
    });

    Route::middleware(['perfil:Gestor,Administrador'])->group(function () {
        Route::resource('setores', SetorController::class)->except(['show', 'destroy']);
        Route::patch('setores/{id}/status', [SetorController::class, 'alternarStatus'])->name('setores.status');

        Route::resource('fabricantes', FabricanteController::class)->except(['show', 'destroy']);
        Route::patch('fabricantes/{id}/status', [FabricanteController::class, 'alternarStatus'])->name('fabricantes.status');

        Route::resource('modelos', ModeloController::class)->except(['show', 'destroy']);
        Route::patch('modelos/{id}/status', [ModeloController::class, 'alternarStatus'])->name('modelos.status');

        Route::resource('tipos-manutencao', TipoManutencaoController::class)->except(['show', 'destroy']);
        Route::patch('tipos-manutencao/{id}/status', [TipoManutencaoController::class, 'alternarStatus'])->name('tipos-manutencao.status');

        Route::resource('usuarios', UserController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);
        Route::patch('usuarios/{id}/status', [UserController::class, 'alternarStatus'])->name('usuarios.status');

        Route::resource('maquinas', MaquinaController::class)->except(['index', 'show', 'destroy']);
        Route::patch('maquinas/{id}/status', [MaquinaController::class, 'alternarStatus'])->name('maquinas.status');
    });

    Route::middleware(['perfil:Técnico,PCM,Gestor,Administrador'])->group(function () {
        Route::resource('maquinas', MaquinaController::class)->only(['index', 'show']);
    });

    Route::middleware(['perfil:PCM,Gestor,Administrador'])->group(function () {
        Route::get('ordens/abrir', [OrdemServicoController::class, 'create'])->name('ordens.create');
        Route::post('ordens', [OrdemServicoController::class, 'store'])->name('ordens.store');
        Route::get('agenda/novo', [AgendaController::class, 'create'])->name('agenda.create');
        Route::post('agenda', [AgendaController::class, 'store'])->name('agenda.store');
    });

    Route::middleware(['perfil:PCM,Gestor,Administrador,Técnico'])->group(function () {
        Route::get('agenda', [AgendaController::class, 'index'])->name('agenda.index');
        Route::patch('agenda/{agendamento}/status', [AgendaController::class, 'atualizarStatus'])->name('agenda.status');
    });

    Route::middleware(['perfil:PCM,Gestor,Administrador'])->group(function () {
        Route::get('indicadores', [IndicadorController::class, 'index'])->name('indicadores.index');
        Route::get('relatorios', [RelatorioController::class, 'index'])->name('relatorios.index');
        Route::get('relatorios/exportar', [RelatorioController::class, 'exportar'])->name('relatorios.exportar');
    });

    Route::middleware(['perfil:Técnico,Gestor,Administrador,PCM'])->group(function () {
        Route::get('ordens', [OrdemServicoController::class, 'index'])->name('ordens.index');
        Route::get('ordens/{id}', [OrdemServicoController::class, 'show'])->name('ordens.show');
    });

    Route::middleware(['perfil:Técnico,Gestor,Administrador'])->group(function () {
        Route::patch('ordens/{id}/status', [OrdemServicoController::class, 'atualizarStatus'])->name('ordens.status');
        Route::post('ordens/{id}/parecer', [OrdemServicoController::class, 'registrarParecer'])->name('ordens.parecer');
        Route::post('ordens/{id}/pecas', [OrdemServicoController::class, 'adicionarPeca'])->name('ordens.pecas.store');
        Route::delete('ordens/pecas/{id_utiliza}', [OrdemServicoController::class, 'removerPeca'])->name('ordens.pecas.destroy');
    });

    Route::middleware(['perfil:Gestor,Administrador'])->group(function () {
        Route::post('ordens/{id}/alocar-tecnicos', [OrdemServicoController::class, 'alocarTecnicos'])->name('ordens.alocar');
        Route::delete('ordens/{ordem}', [OrdemServicoController::class, 'destroy'])->name('ordens.destroy');
    });

    Route::middleware(['perfil:Administrador,Gestor,PCM'])->group(function () {
        Route::resource('pecas', PecaController::class)->only(['index', 'create', 'store', 'edit', 'update']);
        Route::patch('pecas/{id}/status', [PecaController::class, 'alternarStatus'])->name('pecas.status');
    });

    Route::middleware(['perfil:Administrador,Gestor,PCM,Técnico'])->group(function () {
        Route::get('historico', [HistoricoMaquinaController::class, 'index'])->name('historico.index');
        Route::get('historico/{registro}', [HistoricoMaquinaController::class, 'show'])->name('historico.show');
    });

    Route::middleware(['perfil:Administrador,Gestor,PCM,Técnico,Operador'])->group(function () {
        Route::get('chamados', [ChamadoController::class, 'index'])->name('chamados.index');
        Route::get('chamados/concluidos', [ChamadoController::class, 'concluidos'])->name('chamados.concluidos');
        Route::get('chamados/novo', [ChamadoController::class, 'create'])->name('chamados.create');
        Route::post('chamados', [ChamadoController::class, 'store'])->name('chamados.store');
        Route::get('chamados/{chamado}', [ChamadoController::class, 'show'])->name('chamados.show');
        Route::post('chamados/{chamado}/converter', [ChamadoController::class, 'converter'])->name('chamados.converter');
    });

});
