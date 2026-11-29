<?php

use App\Http\Controllers\Gestao\Jones\HospitalPedidoController as HospitalPedidoLegadoController;
use App\Http\Controllers\HemocentroAgendamentoController;
use App\Http\Controllers\HemocentroAlertaController;
use App\Http\Controllers\HemocentroAtendimentoController;
use App\Http\Controllers\HemocentroDashboardController;
use App\Http\Controllers\HemocentroEstoqueController;
use App\Http\Controllers\HemocentroFuncionarioController;
use App\Http\Controllers\HemocentroPedidoController;
use App\Http\Controllers\HemocentroSessionController;
use App\Http\Controllers\HemocentroTriagemController;
use App\Http\Controllers\HospitalEstoqueController;
use App\Http\Controllers\HospitalFuncionarioController;
use App\Http\Controllers\HospitalPedidoController;
use App\Http\Controllers\HospitalSessionController;
use App\Http\Controllers\TrocarInstituicaoController;
use App\Http\Middleware\GaranteHospitalNaSessao;
use App\Http\Middleware\LimpaSessaoInstituicaoIncorreta;
use App\Models\BolsaSangue;
use App\Models\Hospital;
use App\Models\Pedido;
use Illuminate\Support\Facades\Route;

Route::view('/', 'usuario.index')->name('home')->middleware('security.doador');

Route::post('/trocar-instituicao/{instituicao}', [TrocarInstituicaoController::class, 'store'])
    ->whereIn('instituicao', ['hemocentro', 'hospital'])
    ->name('instituicao.trocar');

Route::view('/usuario/agendamentos.html', 'usuario.agendamentos')->name('usuario.agendamentos');
Route::view('/usuario/cadastro.html', 'usuario.cadastro')->name('usuario.cadastro')->middleware('security.doador');
Route::view('/usuario/caderneta.html', 'usuario.caderneta')->name('usuario.caderneta')->middleware(['security.doador', 'proteger.doador']);
Route::view('/usuario/confirmacao.html', 'usuario.confirmacao')->name('usuario.confirmacao')->middleware(['security.doador', 'proteger.confirmacao']);
Route::view('/usuario/conta.html', 'usuario.conta')->name('usuario.conta')->middleware(['security.doador', 'proteger.doador']);
Route::view('/usuario/dashboard.html', 'usuario.dashboard')->name('usuario.dashboard')->middleware(['security.doador', 'proteger.doador']);
Route::view('/usuario/index.html', 'usuario.index')->name('usuario.index')->middleware('security.doador');
Route::view('/usuario/local.html', 'usuario.local')->name('usuario.local');
Route::view('/usuario/login.html', 'usuario.login')->name('usuario.login')->middleware('security.doador');
Route::view('/usuario/nova-senha.html', 'usuario.nova-senha')->name('usuario.nova-senha')->middleware('security.doador');
Route::view('/usuario/pedidos.html', 'usuario.pedidos')->name('usuario.pedidos')->middleware(['security.doador', 'proteger.doador']);
Route::view('/usuario/recuperar-senha.html', 'usuario.recuperar-senha')->name('usuario.recuperar-senha')->middleware('security.doador');
Route::view('/usuario/termos.html', 'usuario.termos')->name('usuario.termos')->middleware('security.doador');
Route::view('/usuario/privacidade.html', 'usuario.privacidade')->name('usuario.privacidade')->middleware('security.doador');

Route::view('/hemocentro/Hem_Agendamento.html', 'hemocentro.Hem_Agendamento')->name('hemocentro.agendamento');
Route::view('/hemocentro/Hem_Alertas.html', 'hemocentro.Hem_Alertas')->name('hemocentro.alertas');
Route::view('/hemocentro/Hem_Atendimento.html', 'hemocentro.Hem_Atendimento')->name('hemocentro.atendimento');
Route::view('/hemocentro/Hem_Estoque.html', 'hemocentro.Hem_Estoque')->name('hemocentro.estoque');
Route::view('/hemocentro/Hem_Login.html', 'hemocentro.Hem_Login')->name('hemocentro.login');
Route::view('/hemocentro/Hem_Pedidos.html', 'hemocentro.Hem_Pedidos')->name('hemocentro.pedidos');
Route::view('/hemocentro/Hem_Tela_Inicial.html', 'hemocentro.Hem_Tela_Inicial')->name('hemocentro.inicio');
Route::view('/hemocentro/Hem_Triagem.html', 'hemocentro.Hem_Triagem')->name('hemocentro.triagem');
Route::view('/hemocentro/Hem_Usuario.html', 'hemocentro.Hem_Usuario')->name('hemocentro.usuario');

Route::view('/hospital/Hemocentro_cadastro_funcionario.html', 'hospital.Hemocentro_cadastro_funcionario')->name('hospital.cadastro-funcionario');
Route::view('/hospital/Hospital_estoque.html', 'hospital.Hospital_estoque')->name('hospital.estoque');
Route::view('/hospital/Hospital_Login.html', 'hospital.Hospital_Login')->name('hospital.login');
Route::view('/hospital/Hospital_pedidos.html', 'hospital.Hospital_pedidos')->name('hospital.pedidos');

Route::bind('bolsa', function (string $value) {
    if (! request()->is('hospital/*')) {
        return $value;
    }

    $hospital = Hospital::daSessao();
    abort_if($hospital === null, 403);

    return BolsaSangue::doHospital($hospital->cnpj_hosp)->findOrFail($value);
});

Route::bind('pedido', function (string $value) {
    if (! request()->is('hospital/*')) {
        return (int) $value;
    }

    $hospital = Hospital::daSessao();
    abort_if($hospital === null, 403);

    return Pedido::doHospital($hospital->cnpj_hosp)->findOrFail($value);
});

Route::prefix('hemocentro')->name('gestao.hemocentro.')->group(function (): void {
    Route::middleware([LimpaSessaoInstituicaoIncorreta::class.':hemocentro', 'guest:hemocentro,funcionario'])->group(function (): void {
        Route::view('/Hem_Login.blade.php', 'gestao.hemocentro.Hem_Login')->name('login');
        Route::post('/Hem_Login.blade.php', [HemocentroSessionController::class, 'store'])
            ->middleware('throttle:10,1,hemocentro-login')
            ->name('login.store');
    });

    Route::middleware('auth:hemocentro,funcionario')->group(function (): void {
        Route::post('/sair', [HemocentroSessionController::class, 'destroy'])->name('logout');

        Route::get('/Hem_Agendamento.blade.php', [HemocentroAgendamentoController::class, 'index'])->name('agendamento');
        Route::put('/agendamento', [HemocentroAgendamentoController::class, 'update'])->name('agendamento.update');

        Route::get('/Hem_Alertas.blade.php', [HemocentroAlertaController::class, 'index'])->name('alertas');
        Route::get('/eventos/campanha/{evento}/imagem', [HemocentroAlertaController::class, 'imagem'])
            ->whereNumber('evento')
            ->name('eventos.imagem');

        Route::prefix('eventos/{categoria}')
            ->where(['categoria' => 'alerta|campanha'])
            ->name('eventos.')
            ->controller(HemocentroAlertaController::class)
            ->group(function (): void {
                Route::post('/', 'store')->name('store');
                Route::put('/{evento}', 'update')->whereNumber('evento')->name('update');
                Route::patch('/{evento}/status', 'status')->whereNumber('evento')->name('status');
                Route::delete('/{evento}', 'destroy')->whereNumber('evento')->name('destroy');
            });

        Route::get('/Hem_Atendimento.blade.php', [HemocentroAtendimentoController::class, 'index'])->name('atendimento');
        Route::post('/atendimento/{protocolo}/confirmar-chegada', [HemocentroAtendimentoController::class, 'confirmarChegada'])
            ->whereNumber('protocolo')
            ->name('atendimento.chegada');
        Route::post('/atendimento/{protocolo}/doacao-realizada', [HemocentroAtendimentoController::class, 'concluir'])
            ->whereNumber('protocolo')
            ->name('atendimento.concluir');
        Route::post('/atendimento/{protocolo}/nao-compareceu', [HemocentroAtendimentoController::class, 'registrarAusencia'])
            ->whereNumber('protocolo')
            ->name('atendimento.ausencia');

        Route::get('/Hem_Estoque.blade.php', HemocentroEstoqueController::class)->name('estoque');

        Route::get('/Hem_Pedidos.blade.php', [HemocentroPedidoController::class, 'index'])->name('pedidos');
        Route::get('/pedidos/{pedido}/requisicao', [HemocentroPedidoController::class, 'requisicao'])
            ->whereNumber('pedido')
            ->name('pedidos.requisicao');
        Route::get('/pedidos/{pedido}/bolsas', [HemocentroPedidoController::class, 'bolsas'])
            ->whereNumber('pedido')
            ->name('pedidos.bolsas');
        Route::patch('/pedidos/{pedido}/status', [HemocentroPedidoController::class, 'status'])
            ->whereNumber('pedido')
            ->name('pedidos.status');

        Route::get('/Hem_Tela_Inicial.blade.php', HemocentroDashboardController::class)->name('inicio');

        Route::get('/Hem_Triagem.blade.php', [HemocentroTriagemController::class, 'index'])->name('triagem');
        Route::post('/triagem/{isbt}/laudo', [HemocentroTriagemController::class, 'anexar'])->name('triagem.anexar');
        Route::get('/triagem/{isbt}/laudo', [HemocentroTriagemController::class, 'laudo'])->name('triagem.laudo');
        Route::post('/triagem/{isbt}/concluir', [HemocentroTriagemController::class, 'concluir'])->name('triagem.concluir');

        Route::view('/Hem_Usuario.blade.php', 'gestao.hemocentro.Hem_Usuario')->name('usuario');

        Route::get('/Hem_cadastro_funcionario.blade.php', [HemocentroFuncionarioController::class, 'index'])
            ->middleware('cadastro-funcionario:hemocentro')
            ->name('cadastro-funcionario');
        Route::post('/Hem_cadastro_funcionario.blade.php', [HemocentroFuncionarioController::class, 'store'])
            ->middleware(['throttle:20,1', 'cadastro-funcionario:hemocentro'])
            ->name('funcionario.store');

        Route::middleware(['gerenciar-funcionarios:hemocentro', 'throttle:20,1'])->group(function (): void {
            Route::get('/funcionarios', [HemocentroFuncionarioController::class, 'index'])->name('funcionarios');
            Route::post('/funcionarios', [HemocentroFuncionarioController::class, 'store'])->name('funcionarios.store');
            Route::put('/funcionarios/{funcionario}', [HemocentroFuncionarioController::class, 'update'])->name('funcionarios.update');
            Route::delete('/funcionarios/{funcionario}', [HemocentroFuncionarioController::class, 'destroy'])->name('funcionarios.destroy');
        });
    });
});

Route::prefix('hospital')->name('gestao.hospital.')->group(function (): void {
    Route::middleware([LimpaSessaoInstituicaoIncorreta::class.':hospital', 'guest:hospital,funcionario'])->group(function (): void {
        Route::view('/Hospital_Login.blade.php', 'gestao.hospital.Hospital_Login')->name('login');
        Route::post('/Hospital_Login.blade.php', [HospitalSessionController::class, 'store'])
            ->middleware('throttle:10,1,hospital-login')
            ->name('login.store');
    });

    Route::middleware('auth:hospital,funcionario')->group(function (): void {
        Route::post('/sair', [HospitalSessionController::class, 'destroy'])->name('logout');

        Route::middleware([GaranteHospitalNaSessao::class, 'throttle:20,1'])->group(function (): void {
            Route::get('/estoque/resumo', [HospitalEstoqueController::class, 'resumo'])->name('estoque.resumo');
            Route::get('/estoque/consumo', [HospitalEstoqueController::class, 'consumo'])->name('estoque.consumo');
            Route::get('/estoque/bolsas', [HospitalEstoqueController::class, 'bolsas'])->name('estoque.bolsas');
            Route::get('/estoque/bolsas/{bolsa}', [HospitalEstoqueController::class, 'bolsa'])->name('estoque.bolsa');
            Route::patch('/estoque/bolsas/{bolsa}', [HospitalEstoqueController::class, 'atualizar'])->name('estoque.bolsa.update');

            Route::get('/pedidos/resumo', [HospitalPedidoController::class, 'resumo'])->name('pedidos.resumo');
            Route::get('/pedidos', [HospitalPedidoController::class, 'listar'])->name('pedidos.listar');
            Route::get('/pedidos/hemocentros', [HospitalPedidoController::class, 'hemocentros'])->name('pedidos.hemocentros');
            Route::post('/pedidos', [HospitalPedidoController::class, 'store'])->name('pedidos.store');
            Route::get('/pedidos/{pedido}/requisicao', [HospitalPedidoController::class, 'requisicao'])->name('pedidos.requisicao');
            Route::get('/pedidos/{pedido}/bolsas-em-transito', [HospitalPedidoController::class, 'bolsasEmTransito'])->name('pedidos.bolsas-em-transito');
            Route::post('/pedidos/{pedido}/confirmar-chegada', [HospitalPedidoController::class, 'confirmarChegada'])->name('pedidos.confirmar-chegada');
        });

        Route::middleware(GaranteHospitalNaSessao::class)->group(function (): void {
            Route::view('/Hospital_estoque.blade.php', 'gestao.hospital.Hospital_estoque')->name('estoque');
            Route::view('/Hospital_pedidos.blade.php', 'gestao.hospital.Hospital_pedidos')->name('pedidos');
            Route::view('/Hospital_usuario.blade.php', 'gestao.hospital.Hospital_usuario')->name('usuario');

            Route::get('/Hospital_cadastro_funcionario.blade.php', [HospitalFuncionarioController::class, 'index'])
                ->middleware('cadastro-funcionario:hospital')
                ->name('cadastro-funcionario');
            Route::post('/Hospital_cadastro_funcionario.blade.php', [HospitalFuncionarioController::class, 'store'])
                ->middleware(['throttle:20,1', 'cadastro-funcionario:hospital'])
                ->name('funcionario.store');

            Route::middleware(['gerenciar-funcionarios:hospital', 'throttle:20,1'])->group(function (): void {
                Route::get('/funcionarios', [HospitalFuncionarioController::class, 'index'])->name('funcionarios');
                Route::post('/funcionarios', [HospitalFuncionarioController::class, 'store'])->name('funcionarios.store');
                Route::put('/funcionarios/{funcionario}', [HospitalFuncionarioController::class, 'update'])->name('funcionarios.update');
                Route::delete('/funcionarios/{funcionario}', [HospitalFuncionarioController::class, 'destroy'])->name('funcionarios.destroy');
            });
        });

        Route::middleware('auth:hospital')->group(function (): void {
            Route::get('/Hospital_pedidos_jones.blade.php', [HospitalPedidoLegadoController::class, 'index'])
                ->name('legado.pedidos');
            Route::post('/legado/pedidos', [HospitalPedidoLegadoController::class, 'store'])
                ->name('legado.pedidos.store');
            Route::get('/legado/pedidos/{pedido}/requisicao', [HospitalPedidoLegadoController::class, 'requisicao'])
                ->whereNumber('pedido')
                ->name('legado.pedidos.requisicao');

            Route::view('/Hospital_estoque_jones.blade.php', 'gestao.hospital.Hospital_estoque_jones')->name('legado.estoque');
            Route::view('/Hospital_usuario_jones.blade.php', 'gestao.hospital.Hospital_usuario_jones')->name('legado.usuario');
            Route::view('/Hemocentro_cadastro_funcionario_jones.blade.php', 'gestao.hospital.Hemocentro_cadastro_funcionario_jones')
                ->name('legado.cadastro-funcionario');
        });
    });
});
