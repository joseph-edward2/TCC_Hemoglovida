<?php

use App\Http\Controllers\Api\V1\AgendamentoController;
use App\Http\Controllers\Api\V1\Doador\CadastroController;
use App\Http\Controllers\Api\V1\Doador\CadernetaController;
use App\Http\Controllers\Api\V1\Doador\ContaController;
use App\Http\Controllers\Api\V1\Doador\DashboardController;
use App\Http\Controllers\Api\V1\Doador\FotoController;
use App\Http\Controllers\Api\V1\Doador\LoginController;
use App\Http\Controllers\Api\V1\Doador\NotificacaoController;
use App\Http\Controllers\Api\V1\Doador\PerfilController;
use App\Http\Controllers\Api\V1\Doador\QrController;
use App\Http\Controllers\Api\V1\Doador\SenhaController;
use App\Http\Controllers\Api\V1\HemocentroController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/doador')->middleware(['web', 'security.doador'])->group(function (): void {
    Route::post('/cadastro', [CadastroController::class, 'store'])->middleware('throttle:doador-cadastro');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:doador-login');
    Route::post('/login/codigo', [LoginController::class, 'verificarCodigo'])->middleware('throttle:doador-codigo');
    Route::post('/login/codigo/reenviar', [LoginController::class, 'reenviarCodigo'])->middleware('throttle:doador-codigo');
    Route::post('/senha/esqueci', [SenhaController::class, 'esqueci'])->middleware('throttle:doador-senha');
    Route::post('/senha/redefinir', [SenhaController::class, 'redefinir'])->middleware('throttle:doador-senha');

    Route::middleware(['auth:doador', 'carimbo.doador', 'throttle:doador-api'])->group(function (): void {
        Route::get('/hemocentros', [HemocentroController::class, 'index']);
        Route::get('/agendamentos/disponibilidade', [AgendamentoController::class, 'disponibilidade']);
        Route::apiResource('agendamentos', AgendamentoController::class);

        Route::post('/logout', [LoginController::class, 'logout']);

        Route::get('/perfil', [PerfilController::class, 'show']);
        Route::put('/perfil', [PerfilController::class, 'update']);
        Route::put('/perfil/email', [PerfilController::class, 'alterarEmail'])->middleware('throttle:doador-senha');
        Route::put('/perfil/telefone', [PerfilController::class, 'alterarTelefone'])->middleware('throttle:doador-senha');
        Route::put('/perfil/senha', [PerfilController::class, 'alterarSenha'])->middleware('throttle:doador-senha');
        Route::get('/perfil/exportar', [PerfilController::class, 'exportar']);

        Route::post('/perfil/foto', [FotoController::class, 'store'])->middleware('throttle:doador-foto');
        Route::get('/perfil/foto', [FotoController::class, 'show']);
        Route::delete('/perfil/foto', [FotoController::class, 'destroy']);

        Route::delete('/conta', [ContaController::class, 'destroy'])->middleware('throttle:doador-senha');

        Route::get('/notificacoes/nao-lidas/count', [NotificacaoController::class, 'contarNaoLidas']);
        Route::post('/notificacoes/ler-todas', [NotificacaoController::class, 'marcarTodasComoLidas']);
        Route::get('/notificacoes', [NotificacaoController::class, 'index']);
        Route::get('/notificacoes/{notificacao}', [NotificacaoController::class, 'show'])->whereNumber('notificacao');
        Route::post('/notificacoes/{notificacao}/ler', [NotificacaoController::class, 'marcarComoLida'])->whereNumber('notificacao');
        Route::delete('/notificacoes/{notificacao}', [NotificacaoController::class, 'destroy'])->whereNumber('notificacao');

        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::get('/caderneta', [CadernetaController::class, 'index']);
        Route::get('/caderneta/resumo', [CadernetaController::class, 'resumo']);
        Route::get('/caderneta/{agendamento}/comprovante', [CadernetaController::class, 'comprovante'])->whereNumber('agendamento');
        Route::get('/caderneta/{agendamento}', [CadernetaController::class, 'show'])->whereNumber('agendamento');

        Route::get('/qr', [QrController::class, 'gerar']);
    });
});
