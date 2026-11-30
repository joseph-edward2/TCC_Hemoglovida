<?php

use App\Http\Middleware\GaranteAcessoCadastroFuncionario;
use App\Http\Middleware\GaranteGerenciarFuncionarios;
use App\Http\Middleware\ProtegerConfirmacaoDoador;
use App\Http\Middleware\ProtegerPaginaDoador;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\VerificarCarimboSenhaDoador;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $hosts = array_values(array_filter(array_map('trim', explode(',', (string) env('APP_TRUSTED_HOSTS', '')))));
        $middleware->trustHosts($hosts, false);

        $proxies = env('APP_TRUSTED_PROXIES', '');
        if (is_string($proxies) && trim($proxies) !== '') {
            $lista = array_values(array_filter(array_map('trim', explode(',', $proxies))));
            $middleware->trustProxies(
                count($lista) === 1 ? $lista[0] : $lista,
                Request::HEADER_X_FORWARDED_FOR
                    | Request::HEADER_X_FORWARDED_HOST
                    | Request::HEADER_X_FORWARDED_PORT
                    | Request::HEADER_X_FORWARDED_PROTO
            );
        }

        $middleware->api(prepend: [SecurityHeaders::class]);

        $middleware->alias([
            'security.doador' => SecurityHeaders::class,
            'carimbo.doador' => VerificarCarimboSenhaDoador::class,
            'proteger.doador' => ProtegerPaginaDoador::class,
            'proteger.confirmacao' => ProtegerConfirmacaoDoador::class,
            'cadastro-funcionario' => GaranteAcessoCadastroFuncionario::class,
            'gerenciar-funcionarios' => GaranteGerenciarFuncionarios::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request): string {
            if ($request->is('hospital*')) {
                return route('gestao.hospital.login');
            }

            return route('gestao.hemocentro.login');
        });

        $middleware->redirectUsersTo(function (Request $request): string {
            if ($request->is('hospital*')) {
                return route('gestao.hospital.estoque');
            }

            return route('gestao.hemocentro.inicio');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            return (new SecurityHeaders)->handle($request, fn (): Response => $response);
        });

        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            if (! $request->is('api/v1/doador/*')) {
                return null;
            }

            $segundos = (int) ($exception->getHeaders()['Retry-After'] ?? 60);

            return response()->json([
                'message' => "Muitas tentativas. Tente novamente em {$segundos} segundos.",
            ], 429)->withHeaders($exception->getHeaders());
        });
    })->create();
