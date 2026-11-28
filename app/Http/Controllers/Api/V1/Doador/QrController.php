<?php

namespace App\Http\Controllers\Api\V1\Doador;

use App\Http\Controllers\Controller;
use App\Services\AuditoriaSegurancaDoador;
use App\Services\QrAcessoDoador;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QrController extends Controller
{
    public function gerar(Request $request, QrAcessoDoador $servico): JsonResponse
    {
        $doador = $request->user('doador');
        $qr = $servico->gerar($doador);
        AuditoriaSegurancaDoador::registrar('doador.qr.gerado', 'ok', $doador, $request);

        return response()->json(['data' => $qr]);
    }
}
