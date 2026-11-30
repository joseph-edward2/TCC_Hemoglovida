(() => {
  const byId = (id) => document.getElementById(id);
  const params = new URLSearchParams(window.location.search);
  const today = new Intl.DateTimeFormat('sv-SE', { timeZone: 'America/Sao_Paulo' }).format(new Date());
  const month = new Date(today.slice(0, 7) + '-01T12:00:00');
  const confirmButton = byId('confirmBtn');
  let center = params.get('cnes');
  let availability = null;
  let selectedDate = null;
  let selectedTime = null;
  let loading = false;
  let submitting = false;

  function monthKey() {
    return month.getFullYear() + '-' + String(month.getMonth() + 1).padStart(2, '0');
  }

  function cell(label, className, onClick) {
    const element = document.createElement(onClick ? 'button' : 'span');
    element.className = className;
    element.textContent = label;
    if (onClick) {
      element.type = 'button';
      element.addEventListener('click', onClick);
    }
    return element;
  }

  function render() {
    const days = availability?.dias ?? {};
    byId('calTitle').textContent = month.toLocaleDateString('pt-BR', { month: 'long', year: 'numeric' });
    const calendar = byId('calGrid');
    calendar.replaceChildren(...['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'].map(day => cell(day, 'dow')));
    for (let i = 0; i < month.getDay(); i++) {
      calendar.append(cell('', 'day-cell muted'));
    }
    const lastDay = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate();
    for (let day = 1; day <= lastDay; day++) {
      const date = monthKey() + '-' + String(day).padStart(2, '0');
      if (!days[date]) {
        calendar.append(cell(day, 'day-cell'));
        continue;
      }
      const button = cell(day, 'day-cell available', () => {
        selectedDate = date;
        selectedTime = null;
        render();
      });
      button.classList.toggle('selected', date === selectedDate);
      button.append(cell('', 'dot'));
      calendar.append(button);
    }

    const slots = byId('slotsGrid');
    slots.replaceChildren();
    for (const time of Object.keys(days[selectedDate] ?? {})) {
      const button = cell(time, 'slot', () => {
        selectedTime = time;
        render();
      });
      button.classList.toggle('selected', time === selectedTime);
      slots.append(button);
    }
    if (!slots.childElementCount) {
      slots.textContent = loading ? 'Carregando horários…' : 'Nenhum horário disponível neste mês.';
    }

    document.querySelector('.location-info h3').textContent = availability?.hemocentro ?? (loading ? 'Carregando hemocentro…' : 'Nenhuma agenda disponível');
    document.querySelector('.location-info p').textContent = availability?.endereco ?? '';
    byId('summaryCenter').textContent = availability?.hemocentro ?? '—';
    byId('summaryDate').textContent = selectedDate
      ? new Date(selectedDate + 'T12:00:00').toLocaleDateString('pt-BR', { dateStyle: 'long' }) : '—';
    byId('summaryTime').textContent = selectedTime ?? '—';
    confirmButton.disabled = loading || submitting || !days[selectedDate]?.[selectedTime];
    byId('prevMonth').disabled = loading || submitting || monthKey() <= today.slice(0, 7);
    byId('nextMonth').disabled = loading || submitting;
  }

  function showResult(success, message) {
    const icon = byId('modalIcon');
    icon.className = success ? 'modal-icon success' : 'modal-icon';
    icon.innerHTML = success ? '<i class="ph-fill ph-check-circle"></i>' : '<i class="ph ph-warning-circle"></i>';
    byId('modalTitle').textContent = success ? 'Agendamento feito' : 'Não foi possível concluir';
    byId('modalText').textContent = message;
    byId('overlay').classList.add('show');
  }

  async function loadMonth() {
    const query = new URLSearchParams({ mes: monthKey() });
    if (center) query.set('cnes', center);
    if (params.has('id_evento')) query.set('id_evento', params.get('id_evento'));
    loading = true;
    availability = null;
    selectedDate = null;
    selectedTime = null;
    render();
    try {
      const response = await ApiDoador.request('agendamentos/disponibilidade?' + query);
      availability = response.data;
      center = availability?.cnes_hem ?? center;
      selectedDate = Object.keys(availability?.dias ?? {})[0] ?? null;
    } catch (error) {
      showResult(false, error.message);
    } finally {
      loading = false;
      render();
    }
  }

  function changeMonth(offset) {
    month.setMonth(month.getMonth() + offset);
    loadMonth();
  }
  byId('prevMonth').addEventListener('click', () => changeMonth(-1));
  byId('nextMonth').addEventListener('click', () => changeMonth(1));
  confirmButton.addEventListener('click', async () => {
    if (confirmButton.disabled) return;
    const date = selectedDate;
    const time = selectedTime;
    submitting = true;
    render();
    try {
      await ApiDoador.request('agendamentos', {
        metodo: 'POST',
        dados: {
          id_evento: availability.dias[date][time],
          cnes_hem: availability.cnes_hem,
          data_hora_agendamento: date + ' ' + time + ':00',
        },
      });
      showResult(true, 'Agendamento confirmado para ' + date.split('-').reverse().join('/') + ' às ' + time + '.');
    } catch (error) {
      showResult(false, Object.values(error.errors ?? {}).flat()[0] ?? error.message);
    } finally {
      submitting = false;
      await loadMonth();
    }
  });

  const overlay = byId('overlay');
  const close = () => overlay.classList.remove('show');
  byId('modalClose').addEventListener('click', close);
  byId('modalOk').addEventListener('click', close);
  overlay.addEventListener('click', event => { if (event.target === overlay) close(); });
  document.querySelector('.trocar-btn').addEventListener('click', () => { window.location.href = 'local.html'; });
  loadMonth();
})();
