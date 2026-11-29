<?php

namespace App\Http\Controllers\Api\V1\Doador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Doador\UploadFotoRequest;
use App\Http\Resources\Doador\PerfilResource;
use App\Services\AuditoriaSegurancaDoador;
use App\Services\SanitizarImagemPerfil;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FotoController extends Controller
{
    public function store(UploadFotoRequest $request): JsonResponse
    {
        $doador = $request->user('doador');
        $disco = config('hemoglovida.foto.disco', 'local');

        if (! extension_loaded('gd') || config('hemoglovida.foto.force_gd_unavailable')) {
            AuditoriaSegurancaDoador::registrar('doador.foto.enviada', 'indisponivel', $doador, $request);
            abort(503, 'O envio de foto está temporariamente indisponível.');
        }

        try {
            $imagem = (new SanitizarImagemPerfil)->sanitizar($request->file('foto'));
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'Processamento de imagem indisponível.') {
                AuditoriaSegurancaDoador::registrar('doador.foto.enviada', 'indisponivel', $doador, $request);
                abort(503, 'O envio de foto está temporariamente indisponível.');
            }

            throw $e;
        }
        $caminho = 'fotos-perfil/'.Str::random(40).'.'.$imagem['extensao'];
        Storage::disk($disco)->put($caminho, $imagem['conteudo'], 'private');

        $caminhoAnterior = $doador->foto_path;

        try {
            $doador->update(['foto_path' => $caminho]);
        } catch (\Throwable $e) {
            Storage::disk($disco)->delete($caminho);
            throw $e;
        }

        if ($caminhoAnterior !== null) {
            Storage::disk($disco)->delete($caminhoAnterior);
        }

        AuditoriaSegurancaDoador::registrar('doador.foto.enviada', 'ok', $doador, $request);

        return (new PerfilResource($doador->fresh()))->response()->setStatusCode(200);
    }

    public function show(Request $request): Response
    {
        $doador = $request->user('doador');
        $disco = config('hemoglovida.foto.disco', 'local');
        $caminho = $doador->foto_path;

        if ($caminho === null || ! Storage::disk($disco)->exists($caminho)) {
            abort(404, 'Foto não encontrada.');
        }

        $conteudo = Storage::disk($disco)->get($caminho);
        $tipo = Storage::disk($disco)->mimeType($caminho) ?: 'application/octet-stream';
        $etag = '"'.hash('sha256', $conteudo).'"';
        $cabecalhos = [
            'Content-Type' => $tipo,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-cache',
            'ETag' => $etag,
            'Content-Disposition' => 'inline; filename="foto-perfil"',
        ];

        if (trim((string) $request->headers->get('If-None-Match')) === $etag) {
            return response('', 304, $cabecalhos);
        }

        return response($conteudo, 200, $cabecalhos);
    }

    public function destroy(Request $request): JsonResponse
    {
        $doador = $request->user('doador');
        $disco = config('hemoglovida.foto.disco', 'local');

        $caminhoAnterior = $doador->foto_path;
        $doador->update(['foto_path' => null]);

        if ($caminhoAnterior !== null) {
            Storage::disk($disco)->delete($caminhoAnterior);
        }

        AuditoriaSegurancaDoador::registrar('doador.foto.removida', 'ok', $doador, $request);

        return (new PerfilResource($doador->fresh()))->response()->setStatusCode(200);
    }
}
