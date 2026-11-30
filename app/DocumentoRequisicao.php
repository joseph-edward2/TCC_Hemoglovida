<?php

namespace App;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentoRequisicao
{
    public static function arquivoPrivado(?string $arquivo): bool
    {
        return preg_match('~^(?:requisicoes-pedido/|requisicoes/(?:[0-9]{14}/)?)[a-zA-Z0-9_-]+\.pdf$~D', $arquivo ?? '') === 1;
    }

    public static function url(?string $valor, int $pedido, string $rota): ?string
    {
        $valor = trim($valor ?? '');
        if (Str::startsWith($valor, ['requisicoes-pedido/', 'requisicoes/'])) {
            return self::arquivoPrivado($valor) ? route($rota, $pedido) : null;
        }
        if (Str::isUrl($valor, ['http', 'https'])) {
            return $valor;
        }
        if ($valor === '' || preg_match('~^(?:[a-z][a-z0-9+.-]*:|//)|[[:cntrl:]\\\\]~i', $valor)) {
            return null;
        }

        return url('/'.ltrim($valor, '/'));
    }

    public static function exibir(?string $arquivo, int $pedido): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless(self::arquivoPrivado($arquivo) && $disk->exists($arquivo), 404);

        return $disk->response($arquivo, "requisicao-{$pedido}.pdf", [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }
}
