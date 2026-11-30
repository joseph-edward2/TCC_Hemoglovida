<?php

namespace App\Http\Controllers\Api\V1\Doador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Doador\LoginRequest;
use App\Http\Requests\Doador\VerificarCodigoRequest;
use App\Http\Resources\Doador\PerfilBasicoResource;
use App\Models\Doador;
use App\Services\AuditoriaSegurancaDoador;
use App\Services\CodigoAcessoDoadorMail;
use App\Services\MensagensDoador;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class LoginController extends Controller
{
    private const HASH_FICTICIO = '$2y$12$mUjuSeiU52Nv7b.cGB6y2OVqjfTpVfXP6Ki7vexqvNnQ70edztp0e';

    public function login(LoginRequest $request): JsonResponse
    {
        $identificador = preg_replace('/\D+/', '', (string) $request->input('identificador', '')) ?? '';
        $senha = (string) $request->input('senha_doador', '');

        $resultados = Doador::query()
            ->where('cpf_doador', $identificador)
            ->orWhere('fone_doador', $identificador)
            ->limit(2)
            ->get();

        $doador = $resultados->count() === 1 ? $resultados->first() : null;

        if ($doador === null || ! Hash::check($senha, $doador->getAuthPassword())) {
            Hash::check($senha, self::HASH_FICTICIO);
            AuditoriaSegurancaDoador::registrarIdentificador(
                'doador.login.credenciais_invalidas',
                $identificador,
                $request,
            );

            throw MensagensDoador::erroValidacao('credenciais', MensagensDoador::CREDENCIAIS_INVALIDAS);
        }

        AuditoriaSegurancaDoador::registrar('doador.login.senha_verificada', 'ok', $doador, $request);

        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $request->session()->put('doador_login_desafio', [
            'doador_id' => $doador->id,
            'hash' => Hash::make($codigo),
            'expira_em' => now()->addSeconds(config('hemoglovida.codigo_login.validade_segundos'))->timestamp,
            'tentativas' => 0,
            'enviado_em' => now()->timestamp,
            'reenvios' => 0,
        ]);

        if (app()->isLocal()) {
            return response()->json(['data' => ['validade_segundos' => config('hemoglovida.codigo_login.validade_segundos')]]);
        }

        Mail::to($doador->email_doador)->send(new CodigoAcessoDoadorMail($codigo, $doador->nome_doador));

        return response()->json([
            'data' => [
                'destino' => $this->mascararEmail($doador->email_doador),
                'validade_segundos' => config('hemoglovida.codigo_login.validade_segundos'),
            ],
        ]);
    }

    public function verificarCodigo(VerificarCodigoRequest $request): JsonResponse
    {
        $desafio = $this->desafioAtivo($request);

        if ($desafio === null || now()->timestamp >= $desafio['expira_em']) {
            $request->session()->forget('doador_login_desafio');
            AuditoriaSegurancaDoador::registrar('doador.login.codigo_invalido', 'falha', null, $request);

            throw MensagensDoador::erroValidacao('codigo', MensagensDoador::CODIGO_INVALIDO);
        }

        $confirmacaoLocal = app()->isLocal();
        if (! $confirmacaoLocal && ! Hash::check((string) $request->input('codigo'), $desafio['hash'])) {
            $desafio['tentativas']++;
            $request->session()->put('doador_login_desafio', $desafio);

            if ($desafio['tentativas'] >= config('hemoglovida.codigo_login.tentativas_maximas')) {
                $request->session()->forget('doador_login_desafio');
            }

            AuditoriaSegurancaDoador::registrar('doador.login.codigo_invalido', 'falha', null, $request, [
                'tentativas' => $desafio['tentativas'],
            ]);

            throw MensagensDoador::erroValidacao('codigo', MensagensDoador::CODIGO_INVALIDO);
        }

        $doador = Doador::query()->findOrFail($desafio['doador_id']);
        $evento = $confirmacaoLocal ? 'doador.login.confirmacao_local' : 'doador.login.codigo_verificado';
        AuditoriaSegurancaDoador::registrar($evento, 'ok', $doador, $request);
        Auth::guard('doador')->login($doador);
        $request->session()->put('doador_senha_carimbo', $doador->getAuthPassword());
        $request->session()->forget('doador_login_desafio');
        $request->session()->regenerate();

        return (new PerfilBasicoResource($doador))->response();
    }

    public function reenviarCodigo(Request $request): JsonResponse
    {
        abort_if(app()->isLocal(), 404);

        $desafio = $this->desafioAtivo($request);

        if ($desafio === null) {
            throw MensagensDoador::erroValidacao('codigo', MensagensDoador::CODIGO_INVALIDO);
        }

        if ($desafio['reenvios'] >= config('hemoglovida.codigo_login.reenvio_maximo')) {
            throw MensagensDoador::erroValidacao('codigo', 'Limite de reenvios atingido. Faça login novamente.');
        }

        $intervalo = config('hemoglovida.codigo_login.reenvio_intervalo_segundos');
        if (now()->timestamp - $desafio['enviado_em'] < $intervalo) {
            throw MensagensDoador::erroValidacao('codigo', 'Aguarde '.$intervalo.' segundos para reenviar o código.');
        }

        $doador = Doador::query()->findOrFail($desafio['doador_id']);
        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $desafio['hash'] = Hash::make($codigo);
        $desafio['enviado_em'] = now()->timestamp;
        $desafio['reenvios']++;
        $request->session()->put('doador_login_desafio', $desafio);

        AuditoriaSegurancaDoador::registrar('doador.login.codigo_reenviado', 'ok', $doador, $request, [
            'reenvios' => $desafio['reenvios'],
        ]);
        Mail::to($doador->email_doador)->send(new CodigoAcessoDoadorMail($codigo, $doador->nome_doador));

        return response()->json([
            'data' => [
                'destino' => $this->mascararEmail($doador->email_doador),
                'validade_segundos' => config('hemoglovida.codigo_login.validade_segundos'),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        AuditoriaSegurancaDoador::registrar('doador.logout', 'ok', $request->user('doador'), $request);
        Auth::guard('doador')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Sessão encerrada.']);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function desafioAtivo(Request $request): ?array
    {
        $desafio = $request->session()->get('doador_login_desafio');

        if (! is_array($desafio) || ! isset($desafio['doador_id'], $desafio['hash'], $desafio['expira_em'], $desafio['reenvios'], $desafio['enviado_em'], $desafio['tentativas'])) {
            return null;
        }

        return $desafio;
    }

    private function mascararEmail(string $email): string
    {
        $posicao = strpos($email, '@');

        return $posicao === false ? '***' : '***'.substr($email, $posicao);
    }
}
