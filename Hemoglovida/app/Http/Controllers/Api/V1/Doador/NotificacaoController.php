<?php

namespace App\Http\Controllers\Api\V1\Doador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Doador\ListarNotificacoesRequest;
use App\Http\Resources\Doador\NotificacaoResource;
use App\Models\Notificacao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class NotificacaoController extends Controller
{
    public function index(ListarNotificacoesRequest $request): AnonymousResourceCollection
    {
        $filtros = $request->validated();
        $doador = $request->user('doador');

        $consulta = $this->aplicarFiltros(
            Notificacao::query()->visiveis()->where('doador_id', $doador->getKey()),
            $filtros,
        );

        $metaResumo = [
            'total' => (clone $consulta)->count(),
            'criticos' => (clone $consulta)->where('dados->urgencia', 'critico')->count(),
        ];

        $expressaoCritico = DB::getDriverName() === 'sqlite'
            ? "CASE WHEN json_extract(dados, '$.urgencia') = 'critico' THEN 0 ELSE 1 END"
            : "CASE WHEN JSON_UNQUOTE(JSON_EXTRACT(dados, '$.urgencia')) = 'critico' THEN 0 ELSE 1 END";

        $porPagina = (int) ($filtros['per_page'] ?? config('hemoglovida.notificacoes.per_page_padrao', 10));

        $paginador = $consulta
            ->orderByRaw($expressaoCritico)
            ->latest()
            ->orderByDesc('id')
            ->paginate($porPagina);

        return NotificacaoResource::collection($paginador)->additional(['meta_resumo' => $metaResumo]);
    }

    public function contarNaoLidas(Request $request): JsonResponse
    {
        $quantidade = Notificacao::query()
            ->visiveis()
            ->where('doador_id', $request->user('doador')->getKey())
            ->whereNull('lida_em')
            ->count();

        return response()->json(['data' => ['nao_lidas' => $quantidade]]);
    }

    public function show(Request $request, int $notificacao): NotificacaoResource
    {
        return new NotificacaoResource($this->notificacaoDoDoador($request, $notificacao));
    }

    public function marcarComoLida(Request $request, int $notificacao): NotificacaoResource
    {
        $registro = $this->notificacaoDoDoador($request, $notificacao);
        $registro->update(['lida_em' => $registro->lida_em ?? now()]);

        return new NotificacaoResource($registro->fresh());
    }

    public function marcarTodasComoLidas(Request $request): JsonResponse
    {
        $alteradas = Notificacao::query()
            ->visiveis()
            ->where('doador_id', $request->user('doador')->getKey())
            ->whereNull('lida_em')
            ->update(['lida_em' => now()]);

        return response()->json(['data' => ['alteradas' => $alteradas]]);
    }

    public function destroy(Request $request, int $notificacao): JsonResponse
    {
        $registro = $this->notificacaoDoDoador($request, $notificacao);

        if (($registro->dados['evento_id'] ?? null) === null) {
            $registro->delete();
        } else {
            $registro->update(['dados' => [...$registro->dados, 'removido_pelo_doador' => true]]);
        }

        return response()->json(['message' => 'Notificação removida.']);
    }

    /**
     * @param  Builder<Notificacao>  $consulta
     * @param  array<string, mixed>  $filtros
     * @return Builder<Notificacao>
     */
    private function aplicarFiltros(Builder $consulta, array $filtros): Builder
    {
        if (array_key_exists('lida', $filtros)) {
            if ($filtros['lida']) {
                $consulta->whereNotNull('lida_em');
            } else {
                $consulta->whereNull('lida_em');
            }
        }

        if (array_key_exists('tipo', $filtros)) {
            $consulta->where('tipo', $filtros['tipo']);
        }

        if (array_key_exists('urgencia', $filtros)) {
            $consulta->where('dados->urgencia', $filtros['urgencia']);
        }

        if (array_key_exists('tipo_sanguineo', $filtros)) {
            $consulta->where('dados->tipo_sanguineo', $filtros['tipo_sanguineo']);
        }

        if (array_key_exists('cidade', $filtros) && ! array_key_exists('raio_km', $filtros)) {
            $consulta->where('dados->cidade', $filtros['cidade']);
        }

        if (array_key_exists('raio_km', $filtros)) {
            $cidades = $this->cidadesDentroDoRaio((string) $filtros['cidade'], (int) $filtros['raio_km']);
            $consulta->whereIn('dados->cidade', $cidades);
        }

        return $consulta;
    }

    /**
     * @return array<int, string>
     */
    private function cidadesDentroDoRaio(string $origem, int $raioKm): array
    {
        $cidades = config('hemoglovida.cidades', []);
        $pontoOrigem = $cidades[$origem] ?? null;
        if ($pontoOrigem === null) {
            return [];
        }

        return array_keys(array_filter(
            $cidades,
            fn (array $destino): bool => $this->distanciaKm($pontoOrigem, $destino) <= $raioKm,
        ));
    }

    /**
     * @param  array{lat: float, lng: float, uf?: string}  $origem
     * @param  array{lat: float, lng: float, uf?: string}  $destino
     */
    private function distanciaKm(array $origem, array $destino): float
    {
        $raioTerra = 6371;
        $latOrigem = deg2rad((float) $origem['lat']);
        $latDestino = deg2rad((float) $destino['lat']);
        $deltaLat = $latDestino - $latOrigem;
        $deltaLng = deg2rad((float) $destino['lng'] - (float) $origem['lng']);

        $haversine = sin($deltaLat / 2) ** 2
            + cos($latOrigem) * cos($latDestino) * sin($deltaLng / 2) ** 2;

        return (float) ($raioTerra * 2 * asin(min(1, sqrt($haversine))));
    }

    private function notificacaoDoDoador(Request $request, int $id): Notificacao
    {
        return Notificacao::query()
            ->visiveis()
            ->whereKey($id)
            ->where('doador_id', $request->user('doador')->getKey())
            ->firstOrFail();
    }
}
