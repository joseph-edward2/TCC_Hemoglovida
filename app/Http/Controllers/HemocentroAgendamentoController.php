<?php

namespace App\Http\Controllers;

use App\Http\Requests\SalvarAgendaRequest;
use App\Models\Gestao\Hemocentro;
use App\Services\AgendaDoacoes;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HemocentroAgendamentoController extends Controller
{
    public function index(Request $request, AgendaDoacoes $agenda): View|JsonResponse
    {
        $request->validate(['mes' => ['sometimes', 'date_format:Y-m']]);
        $today = CarbonImmutable::now(AgendaDoacoes::FUSO);
        $month = $request->has('mes')
            ? CarbonImmutable::createFromFormat('!Y-m', $request->input('mes'), AgendaDoacoes::FUSO)
            : $today->startOfMonth();
        $cnes = $request->user()->cnes_hem;
        $bookings = $agenda->ocupacao($cnes, $month, $month->addMonth());

        if ($request->expectsJson()) {
            return response()->json(['bookings' => $bookings]);
        }

        $center = Hemocentro::findOrFail($cnes);

        return view('gestao.hemocentro.Hem_Agendamento', ['agenda' => [
            'date' => $today->isSameMonth($month) ? $today->toDateString() : $month->toDateString(),
            'bookings' => $bookings,
            'settings' => $agenda->configuracao($center),
            'revision' => (int) $center->versao_agenda,
        ]]);
    }

    public function update(SalvarAgendaRequest $request): JsonResponse
    {
        $revision = $request->validated('revision');
        $updated = DB::table('hemocentro')
            ->where('cnes_hem', $request->user()->cnes_hem)
            ->where('versao_agenda', $revision)
            ->update([
                'configuracao_agenda' => json_encode($request->safe()->except('revision'), JSON_THROW_ON_ERROR),
                'versao_agenda' => $revision + 1,
            ]);

        abort_if($updated === 0, 409, 'A agenda foi atualizada. Recarregue a página antes de editar novamente.');

        return response()->json(['revision' => $revision + 1]);
    }
}
