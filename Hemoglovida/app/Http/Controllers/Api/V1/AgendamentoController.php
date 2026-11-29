<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAgendamentoRequest;
use App\Http\Requests\UpdateAgendamentoRequest;
use App\Http\Resources\AgendamentoResource;
use App\Models\Agendamento;
use App\Models\Evento;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AgendamentoController extends Controller
{
    public function disponibilidade(): JsonResponse
    {
        $evento = Evento::query()
            ->with('hemocentro')
            ->latest('data_hora')
            ->firstOrFail();

        return response()->json([
            'data' => [
                'id_evento' => $evento->id,
                'cnes_hem' => $evento->hemocentro->cnes,
                'hemocentro' => $evento->hemocentro->nome,
            ],
        ]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $agendamentos = Agendamento::query()
            ->where('cpf_doador', $request->user('doador')->cpf_doador)
            ->with(['evento', 'hemocentro'])
            ->latest('data_hora_agendamento')
            ->get();

        return AgendamentoResource::collection($agendamentos);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAgendamentoRequest $request): AgendamentoResource
    {
        $validated = $request->validated();
        $doador = $request->user('doador');
        $evento = $this->eventoDoHemocentro($validated['id_evento'], $validated['cnes_hem']);

        $agendamento = DB::transaction(function () use ($validated, $doador, $evento): Agendamento {
            $this->garantirHorarioDisponivel($evento->hemocentro_id, $validated['data_hora_agendamento']);

            return Agendamento::create([
                'cpf_doador' => $doador->cpf_doador,
                'hemocentro_id' => $evento->hemocentro_id,
                'evento_id' => $evento->id,
                'data_hora_agendamento' => $validated['data_hora_agendamento'],
            ]);
        });

        $agendamento->refresh();

        return new AgendamentoResource($agendamento->load(['evento', 'hemocentro']));
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Agendamento $agendamento): AgendamentoResource
    {
        $this->agendamentoDoDoador($request, $agendamento);

        return new AgendamentoResource($agendamento->load(['evento', 'hemocentro']));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAgendamentoRequest $request, Agendamento $agendamento): AgendamentoResource
    {
        $validated = $request->validated();
        $this->agendamentoDoDoador($request, $agendamento);

        if ($agendamento->status === 'cancelado') {
            throw ValidationException::withMessages([
                'agendamento' => 'Agendamentos cancelados não podem ser alterados.',
            ]);
        }

        $evento = isset($validated['id_evento'])
            ? $this->eventoDoHemocentro($validated['id_evento'], $validated['cnes_hem'])
            : $agendamento->evento;
        $dataHora = $validated['data_hora_agendamento'] ?? $agendamento->data_hora_agendamento;

        DB::transaction(function () use ($agendamento, $evento, $dataHora): void {
            $this->garantirHorarioDisponivel($evento->hemocentro_id, $dataHora, $agendamento->id);

            $agendamento->update([
                'hemocentro_id' => $evento->hemocentro_id,
                'evento_id' => $evento->id,
                'data_hora_agendamento' => $dataHora,
            ]);
        });

        return new AgendamentoResource($agendamento->fresh()->load(['evento', 'hemocentro']));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Agendamento $agendamento): AgendamentoResource
    {
        $this->agendamentoDoDoador($request, $agendamento);

        $agendamento->update(['status' => 'cancelado']);

        return new AgendamentoResource($agendamento->fresh()->load(['evento', 'hemocentro']));
    }

    private function agendamentoDoDoador(Request $request, Agendamento $agendamento): void
    {
        abort_unless($agendamento->cpf_doador === $request->user('doador')->cpf_doador, 404);
    }

    private function eventoDoHemocentro(int $eventoId, string $cnesHemocentro): Evento
    {
        $evento = Evento::query()
            ->with('hemocentro')
            ->findOrFail($eventoId);

        if ($evento->hemocentro->cnes !== $cnesHemocentro) {
            throw ValidationException::withMessages([
                'id_evento' => 'O evento não pertence ao hemocentro informado.',
            ]);
        }

        return $evento;
    }

    private function garantirHorarioDisponivel(int $hemocentroId, mixed $dataHora, ?int $agendamentoId = null): void
    {
        $existeConflito = Agendamento::query()
            ->where('hemocentro_id', $hemocentroId)
            ->where('data_hora_agendamento', $dataHora)
            ->where('status', '!=', 'cancelado')
            ->when($agendamentoId, fn ($query) => $query->where('id', '!=', $agendamentoId))
            ->lockForUpdate()
            ->exists();

        if ($existeConflito) {
            throw ValidationException::withMessages([
                'data_hora_agendamento' => 'Este horário não está mais disponível.',
            ]);
        }
    }
}
