<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAgendamentoRequest;
use App\Http\Requests\UpdateAgendamentoRequest;
use App\Http\Resources\AgendamentoResource;
use App\Models\Agendamento;
use App\Models\Evento;
use App\Models\Gestao\Agendamento as Atendimento;
use App\Models\Gestao\Hemocentro as CentroGestao;
use App\Services\AgendaDoacoes;
use App\Services\ReservaDoacao;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AgendamentoController extends Controller
{
    public function disponibilidade(Request $request, AgendaDoacoes $agenda): JsonResponse
    {
        $dados = $request->validate([
            'mes' => ['sometimes', 'date_format:Y-m'],
            'cnes' => ['sometimes', 'string', 'size:7'],
            'id_evento' => ['sometimes', 'integer', 'min:1'],
        ]);
        $hoje = CarbonImmutable::now(AgendaDoacoes::FUSO);
        $mes = isset($dados['mes'])
            ? CarbonImmutable::createFromFormat('!Y-m', $dados['mes'], AgendaDoacoes::FUSO)
            : $hoje->startOfMonth();
        $inicio = $mes->max($hoje->startOfDay());
        $eventosDoMes = fn ($query) => $query->paraPeriodo($inicio, $mes->endOfMonth())
            ->when(isset($dados['id_evento']), fn ($eventos) => $eventos->whereKey($dados['id_evento']));
        $centro = CentroGestao::query()
            ->when(isset($dados['cnes']), fn ($query) => $query->whereKey($dados['cnes']),
                fn ($query) => $query->whereHas('eventos', $eventosDoMes))
            ->orderBy('cnes_hem')->first();
        if ($centro === null) {
            return response()->json(['data' => null]);
        }

        $eventos = $eventosDoMes($centro->eventos())->orderByDesc('data_hora_evento')->orderByDesc('id_evento')->get();
        $ocupacao = $agenda->ocupacao($centro->cnes_hem, $mes, $mes->addMonth());
        $reservados = Atendimento::where('cpf_doador', $request->user('doador')->cpf_doador)
            ->where('status_agendamento', '<>', 'cancelado')
            ->where('data_hora_agendamento', '>=', $inicio->utc())
            ->where('data_hora_agendamento', '<', $mes->addMonth()->utc())
            ->pluck('data_hora_agendamento')->mapWithKeys(fn ($hora) => [$hora->getTimestamp() => true]);
        $config = $agenda->configuracao($centro);
        $dias = [];
        for ($dia = $inicio; $dia < $mes->addMonth(); $dia = $dia->addDay()) {
            $data = $dia->toDateString();
            foreach ($agenda->horariosLivres($dia, $config, $ocupacao) as $hora) {
                $instante = $dia->setTimeFromTimeString($hora);
                if ($reservados->has($instante->getTimestamp())) {
                    continue;
                }
                $evento = $eventos->first(fn ($evento) => $evento->data_hora_evento <= $instante
                    && ($evento->expiracao_evento === null || $evento->expiracao_evento >= $data));
                if ($evento) {
                    $dias[$data][$hora] = $evento->id_evento;
                }
            }
        }

        return response()->json(['data' => [
            'id_evento' => $eventos->first()?->id_evento,
            'cnes_hem' => $centro->cnes_hem,
            'hemocentro' => $centro->rotulo,
            'endereco' => $centro->endereco_hem,
            'dias' => $dias,
        ]]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $agendamentos = Agendamento::query()
            ->where('cpf_doador', $request->user('doador')->cpf_doador)
            ->with(['atendimento', 'hemocentro'])
            ->latest('data_hora_agendamento')
            ->get();

        return AgendamentoResource::collection($agendamentos);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAgendamentoRequest $request, ReservaDoacao $reservas): AgendamentoResource
    {
        $validated = $request->validated();

        return new AgendamentoResource($reservas->salvar(
            $request->user('doador'),
            $validated['cnes_hem'],
            $validated['id_evento'],
            CarbonImmutable::parse($validated['data_hora_agendamento'], AgendaDoacoes::FUSO),
        ));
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
    public function update(UpdateAgendamentoRequest $request, Agendamento $agendamento, ReservaDoacao $reservas): AgendamentoResource
    {
        $validated = $request->validated();
        $this->agendamentoDoDoador($request, $agendamento);

        if ($registro = $agendamento->atendimento) {
            $horario = isset($validated['data_hora_agendamento'])
                ? CarbonImmutable::parse($validated['data_hora_agendamento'], AgendaDoacoes::FUSO)
                : $registro->data_hora_agendamento->toImmutable()->setTimezone(AgendaDoacoes::FUSO);

            return new AgendamentoResource($reservas->salvar(
                $request->user('doador'),
                $validated['cnes_hem'] ?? $registro->cnes_hem,
                $validated['id_evento'] ?? $registro->id_evento,
                $horario,
                $agendamento,
            ));
        }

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

        DB::transaction(function () use ($agendamento): void {
            $registro = $agendamento->atendimento()->lockForUpdate()->first();
            if ($registro && ! in_array($registro->status_agendamento, ['agendado', 'atrasado', 'cancelado'], true)) {
                throw ValidationException::withMessages(['agendamento' => 'O atendimento já foi iniciado.']);
            }
            $registro?->update(['status_agendamento' => 'cancelado']);
            $agendamento->update(['status' => 'cancelado']);
        }, 3);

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
