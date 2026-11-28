<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Hemocentro;
use Illuminate\Http\JsonResponse;

class HemocentroController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Hemocentro::query()
                ->orderBy('nome')
                ->get(['id', 'cnes', 'nome', 'endereco']),
        ]);
    }
}
