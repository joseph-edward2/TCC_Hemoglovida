<?php

namespace App\Services;

use App\Models\Agendamento;
use App\Models\Doador;
use App\Models\Evento;
use App\Models\Gestao\Agendamento as Atendimento;
use App\Models\Gestao\Doador as DoadorGestao;
use App\Models\Gestao\Evento as EventoGestao;
use App\Models\Gestao\Hemocentro as CentroGestao;
use App\Models\Hemocentro;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReservaDoacao
{
    public function __construct(private AgendaDoacoes $agenda) {}

    public function salvar(Doador $doador, string $cnes, int $eventoId, CarbonImmutable $horario, ?Agendamento $anterior = null): Agendamento
    {
        $horario = $horario->setTimezone(AgendaDoacoes::FUSO);

        return DB::transaction(function () use ($doador, $cnes, $eventoId, $horario, $anterior): Agendamento {
            Doador::whereKey($doador->getKey())->lockForUpdate()->firstOrFail();
            $centro = CentroGestao::whereKey($cnes)->lockForUpdate()->firstOrFail();
            $evento = $centro->eventos()->whereKey($eventoId)->paraPeriodo($horario, $horario)->lockForUpdate()->first();
            if (! $evento) {
                throw ValidationException::withMessages(['id_evento' => 'Não há evento disponível neste hemocentro para a data selecionada.']);
            }

            $registro = $this->registroDisponivel($doador, $horario, $anterior);
            $dia = $horario->startOfDay();
            $ocupacao = $this->agenda->ocupacao($cnes, $dia, $dia->addDay(), $registro?->getKey());
            $horarios = $this->agenda->horariosLivres($dia, $this->agenda->configuracao($centro), $ocupacao);
            if ($horario->second !== 0 || $horario->microsecond !== 0 || ! in_array($horario->format('H:i'), $horarios, true)) {
                throw ValidationException::withMessages(['data_hora_agendamento' => 'Este horário não está mais disponível.']);
            }

            $this->vincularDoador($doador);
            $reserva = $anterior ?? new Agendamento;
            $this->salvarReservaDoDoador($reserva, $doador, $centro, $evento, $horario);

            $registro ??= new Atendimento;
            $registro->agendamento_doador_id = $reserva->id;
            $registro->fill([
                'cpf_doador' => $doador->cpf_doador,
                'cnes_hem' => $cnes,
                'id_evento' => $eventoId,
                'data_hora_agendamento' => $horario->utc(),
                'status_agendamento' => 'agendado',
            ])->save();

            return $reserva->setRelation('atendimento', $registro);
        }, 3);
    }

    private function registroDisponivel(Doador $doador, CarbonImmutable $horario, ?Agendamento $anterior): ?Atendimento
    {
        $registro = $anterior?->atendimento()->lockForUpdate()->first();
        if ($anterior && $registro?->status_agendamento !== 'agendado') {
            throw ValidationException::withMessages(['agendamento' => 'Este agendamento não pode ser alterado.']);
        }

        $mesmoHorario = Atendimento::where('cpf_doador', $doador->cpf_doador)
            ->where('data_hora_agendamento', $horario->utc())->lockForUpdate()->first();
        if (! $mesmoHorario || $mesmoHorario->is($registro)) {
            return $registro;
        }

        if ($anterior || $mesmoHorario->status_agendamento !== 'cancelado' || $mesmoHorario->data_hora_coleta !== null) {
            throw ValidationException::withMessages(['data_hora_agendamento' => 'Já existe um agendamento para este doador neste horário.']);
        }

        return $mesmoHorario;
    }

    private function vincularDoador(Doador $doador): void
    {
        if (DoadorGestao::whereKey($doador->cpf_doador)->exists()) {
            return;
        }
        if (DoadorGestao::where('email_doador', $doador->email_doador)->exists()) {
            throw ValidationException::withMessages(['agendamento' => 'O e-mail já está vinculado a outro CPF no hemocentro.']);
        }

        DoadorGestao::create([
            ...$doador->only(['cpf_doador', 'nome_doador', 'email_doador', 'fone_doador', 'tipo_sanguineo', 'endereco_doador', 'sexo_doador']),
            'data_nasc_doador' => $doador->data_nasc_doador->toDateString(),
            'senha_doador' => Hash::make(Str::random(64)),
        ]);
    }

    private function salvarReservaDoDoador(Agendamento $reserva, Doador $doador, CentroGestao $centro, EventoGestao $evento, CarbonImmutable $horario): void
    {
        $centroDoador = Hemocentro::firstOrCreate(['cnes' => $centro->cnes_hem], [
            'nome' => $centro->rotulo,
            'endereco' => $centro->endereco_hem,
        ]);
        $eventoDoador = Evento::firstOrCreate([
            'hemocentro_id' => $centroDoador->id,
            'tipo' => $evento->tipo_evento,
            'local' => $evento->local_evento,
            'data_hora' => $evento->data_hora_evento,
        ], ['descricao' => $evento->desc_evento]);

        $reserva->fill([
            'cpf_doador' => $doador->cpf_doador,
            'evento_id' => $eventoDoador->id,
            'hemocentro_id' => $centroDoador->id,
            'data_hora_agendamento' => $horario->utc(),
            'status' => 'agendado',
        ])->save();
        $reserva->setRelation('hemocentro', $centroDoador);
    }
}
