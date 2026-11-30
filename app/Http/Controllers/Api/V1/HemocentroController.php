<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Gestao\Hemocentro;
use Illuminate\Http\JsonResponse;

class HemocentroController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Hemocentro::query()
                ->orderBy('nome_hem')->get(['cnes_hem', 'nome_hem', 'endereco_hem'])
                ->map(fn (Hemocentro $centro): array => [
                    'id' => $centro->cnes_hem, 'cnes' => $centro->cnes_hem,
                    'nome' => $centro->rotulo, 'endereco' => $centro->endereco_hem,
                ]),
        ]);
    }
}
