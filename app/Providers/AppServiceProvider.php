<?php

namespace App\Providers;

use App\Enums\CargoFuncionario;
use App\Models\Funcionario;
use App\Models\Gestao\Hemocentro;
use App\Models\Hospital;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    public static function assetVersioned(string $path): string
    {
        $caminho = ltrim($path, '/');
        $absoluto = public_path($caminho);
        $raiz = realpath(public_path());
        $resolvido = realpath($absoluto);
        $versao = time();

        if ($raiz !== false && $resolvido !== false && str_starts_with($resolvido, $raiz.DIRECTORY_SEPARATOR) && is_file($resolvido)) {
            $versao = (int) filemtime($resolvido);
        }

        return asset($caminho).'?v='.$versao;
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('hemoglovida.url.forcar_https', false)) {
            URL::forceScheme('https');
        }

        Blade::directive('assetv', function (string $expression): string {
            return "<?php echo \\App\\Providers\\AppServiceProvider::assetVersioned({$expression}); ?>";
        });

        RateLimiter::for('doador-login', function (Request $request): Limit {
            $identificador = hash('sha256', mb_strtolower((string) $request->input('identificador', '')));

            return Limit::perMinute(5)->by($identificador.'|'.$request->ip());
        });

        RateLimiter::for('doador-codigo', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('doador-cadastro', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('doador-senha', function (Request $request): Limit {
            $email = hash('sha256', mb_strtolower((string) $request->input('email_doador', '')));

            return Limit::perMinute(3)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('doador-foto', function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) ($request->user('doador')?->id ?? $request->ip()));
        });

        RateLimiter::for('doador-api', function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) ($request->user('doador')?->id ?? $request->ip()));
        });

        Gate::define('gerenciar-funcionarios', function (mixed $usuario, string $instituicao): bool {
            if (! in_array($instituicao, ['hemocentro', 'hospital'], true)) {
                return false;
            }

            if (Auth::guard($instituicao)->check()) {
                return true;
            }

            $funcionario = Auth::guard('funcionario')->user();

            if (! $funcionario instanceof Funcionario || $funcionario->tipo_fun !== CargoFuncionario::Responsavel) {
                return false;
            }

            $campo = $instituicao === 'hemocentro' ? 'cnes_hem' : 'cnpj_hosp';

            return filled($funcionario->{$campo});
        });

        Gate::define('cadastrar-funcionario', fn (mixed $usuario, string $instituicao): bool => Gate::allows('gerenciar-funcionarios', $instituicao));

        View::share([
            'hospitalSessao' => fn (): ?Hospital => Hospital::daSessao(),
            'fotoPerfil' => function (): string {
                if (Auth::guard('funcionario')->check()) {
                    return asset('assets/avatar.jpg');
                }

                if (Auth::guard('hospital')->check() || Auth::guard('hemocentro')->check()) {
                    return asset('assets/avatar.jpg');
                }

                return asset('assets/avatar.jpg');
            },
            'nomeExibido' => function (): string {
                if (Auth::guard('funcionario')->check()) {
                    return Auth::guard('funcionario')->user()->nome_fun ?? '';
                }

                if (Auth::guard('hospital')->check()) {
                    return Auth::guard('hospital')->user()->nome_hosp ?? '';
                }

                if (Auth::guard('hemocentro')->check()) {
                    return 'Hemocentro';
                }

                return 'Usuário';
            },
            /**
             * @return array{nome: string, codigo: string, cargo: string, contato: string}
             */
            'dadosConta' => function (): array {
                $funcionario = Auth::guard('funcionario')->user();

                if ($funcionario instanceof Funcionario) {
                    $instituicao = $funcionario->instituicao();
                    $contato = match (true) {
                        $instituicao instanceof Hospital => $instituicao->contato_hosp,
                        $instituicao instanceof Hemocentro => $instituicao->contato_hem,
                        default => null,
                    };

                    return [
                        'nome' => (string) ($funcionario->nome_fun ?? ''),
                        'codigo' => (string) $funcionario->getKey(),
                        'cargo' => $funcionario->tipo_fun?->label() ?? '—',
                        'contato' => filled($contato) ? (string) $contato : '—',
                    ];
                }

                $hemocentro = Auth::guard('hemocentro')->user();

                if ($hemocentro instanceof Hemocentro) {
                    return [
                        'nome' => $hemocentro->rotulo,
                        'codigo' => (string) $hemocentro->getKey(),
                        'cargo' => 'Hemocentro',
                        'contato' => filled($hemocentro->contato_hem) ? (string) $hemocentro->contato_hem : '—',
                    ];
                }

                return [
                    'nome' => 'Usuário',
                    'codigo' => '—',
                    'cargo' => '—',
                    'contato' => '—',
                ];
            },
        ]);
    }
}
