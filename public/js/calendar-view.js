(() => {
  const keyFor = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
  const monthFor = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
  const dateFor = key => {
    const [year, month, day] = key.split('-').map(Number);
    return new Date(year, month - 1, day);
  };
  const dateLabel = (date, options) => new Intl.DateTimeFormat(undefined, options).format(date);

  document.querySelectorAll('[data-calendar-widget]').forEach(widget => {
    const endpoint = widget.dataset.calendarEndpoint;
    const title = widget.querySelector('[data-calendar-title]');
    const grid = widget.querySelector('[data-calendar-grid]');
    const agendaDate = widget.querySelector('[data-calendar-date]');
    const agendaEvents = widget.querySelector('[data-calendar-events]');
    const emptyMessage = widget.querySelector('[data-calendar-empty]');
    const status = widget.querySelector('[data-calendar-status]');
    const retry = widget.querySelector('[data-calendar-retry]');
    const today = new Date();
    let month = new Date(today.getFullYear(), today.getMonth(), 1);
    let selectedDate = keyFor(today);
    let eventsByDate = new Map();
    let requestController = null;
    let requestNumber = 0;

    function renderAgenda() {
      const selected = dateFor(selectedDate);
      const events = eventsByDate.get(selectedDate) || [];
      widget.dataset.calendarSelectedDate = selectedDate;
      agendaDate.textContent = dateLabel(selected, {weekday:'long', month:'long', day:'numeric', year:'numeric'});
      agendaEvents.replaceChildren();
      emptyMessage.hidden = events.length > 0;
      const closure = events.find(event => event.type === 'closure' || event.type === 'early-closure');
      const editClosure = widget.querySelector('[data-calendar-closure-open]');
      const removeClosure = widget.querySelector('[data-calendar-closure-remove]');
      if (editClosure) editClosure.textContent = closure ? 'Edit school closure' : 'Mark school closure';
      if (removeClosure) removeClosure.hidden = !closure;

      events.forEach(event => {
        const item = document.createElement('li');
        const type = String(event.type || 'event').toLowerCase().replace(/[^a-z0-9-]/g, '');
        item.className = `calendar-event event-${type}`;
        const marker = document.createElement('span');
        marker.className = 'calendar-event-marker';
        marker.setAttribute('aria-hidden', 'true');
        const main = document.createElement('div');
        main.className = 'calendar-event-main';
        const heading = document.createElement(event.url ? 'a' : 'div');
        heading.className = 'calendar-event-title';
        heading.textContent = String(event.title || 'Event');
        if (event.url) heading.href = event.url;
        const detail = document.createElement('div');
        detail.className = 'calendar-event-detail';
        detail.textContent = String(event.detail || '');
        main.append(heading, detail);
        item.append(marker, main);
        agendaEvents.append(item);
      });
    }

    function renderGrid() {
      title.textContent = dateLabel(month, {month:'long', year:'numeric'});
      grid.replaceChildren();
      const firstDay = new Date(month.getFullYear(), month.getMonth(), 1);
      const offset = (firstDay.getDay() + 6) % 7;
      const days = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate();
      const cells = Math.ceil((offset + days) / 7) * 7;

      for (let index = 0; index < cells; index++) {
        const day = index - offset + 1;
        if (day < 1 || day > days) {
          const blank = document.createElement('div');
          blank.className = 'calendar-empty-cell';
          blank.setAttribute('aria-hidden', 'true');
          grid.append(blank);
          continue;
        }

        const date = new Date(month.getFullYear(), month.getMonth(), day);
        const key = keyFor(date);
        const dayEvents = eventsByDate.get(key) || [];
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'calendar-day';
        button.setAttribute('role', 'gridcell');
        button.setAttribute('aria-pressed', String(key === selectedDate));
        button.setAttribute('aria-label', `${dateLabel(date, {weekday:'long', month:'long', day:'numeric', year:'numeric'})}, ${dayEvents.length} event${dayEvents.length === 1 ? '' : 's'}`);
        if (key === keyFor(today)) button.classList.add('is-today');
        const number = document.createElement('span');
        number.className = 'calendar-day-number';
        number.textContent = String(day);
        button.append(number);
        if (dayEvents.length) {
          const count = document.createElement('span');
          count.className = 'calendar-day-count';
          count.textContent = String(dayEvents.length);
          button.append(count);
        }
        button.addEventListener('click', () => {
          selectedDate = key;
          renderGrid();
        });
        grid.append(button);
      }

      renderAgenda();
    }

    async function loadMonth() {
      const currentRequest = ++requestNumber;
      if (requestController) requestController.abort();
      requestController = new AbortController();
      status.textContent = 'Loading calendar…';
      retry.hidden = true;
      const url = new URL(endpoint, window.location.href);
      url.searchParams.set('month', monthFor(month));

      try {
        const response = await fetch(url, {headers:{Accept:'application/json'}, signal:requestController.signal});
        if (!response.ok) throw new Error(`Calendar request failed (${response.status}).`);
        const data = await response.json();
        if (!Array.isArray(data.events)) throw new Error('Calendar response is invalid.');
        if (currentRequest !== requestNumber) return;
        eventsByDate = new Map();
        data.events.forEach(event => {
          if (typeof event.date !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(event.date)) {
            throw new Error('Calendar event has an invalid date.');
          }
          const events = eventsByDate.get(event.date) || [];
          events.push(event);
          eventsByDate.set(event.date, events);
        });
        status.textContent = `${data.events.length} event${data.events.length === 1 ? '' : 's'} this month.`;
        renderGrid();
      } catch (error) {
        if (error.name === 'AbortError') return;
        console.error('Calendar could not load:', error);
        status.textContent = 'Calendar could not load. Check your connection and try again.';
        retry.hidden = false;
        eventsByDate = new Map();
        renderGrid();
      }
    }

    widget.querySelector('[data-calendar-prev]').addEventListener('click', () => {
      month = new Date(month.getFullYear(), month.getMonth() - 1, 1);
      selectedDate = keyFor(month);
      loadMonth();
    });
    widget.querySelector('[data-calendar-next]').addEventListener('click', () => {
      month = new Date(month.getFullYear(), month.getMonth() + 1, 1);
      selectedDate = keyFor(month);
      loadMonth();
    });
    retry.addEventListener('click', loadMonth);
    widget.addEventListener('calendar:refresh', loadMonth);

    const closureDialog = document.querySelector('[data-calendar-closure-dialog]');
    if (closureDialog) {
      const closureDate = closureDialog.querySelector('[data-closure-date]');
      const closureTitle = closureDialog.querySelector('[data-closure-title]');
      const closureDetails = closureDialog.querySelector('[data-closure-details]');
      const closureTime = closureDialog.querySelector('[data-closure-time]');
      const closureTimeWrap = closureDialog.querySelector('[data-closure-time-wrap]');
      const closureHeading = closureDialog.querySelector('[data-closure-heading]');
      const notify = closureDialog.querySelector('[data-closure-notify]');
      const modeInputs = [...closureDialog.querySelectorAll('[name="closure_mode"]')];
      const channelInputs = [...closureDialog.querySelectorAll('[data-closure-channels] input')];
      const setMode = () => {
        const early = closureDialog.querySelector('[name="closure_mode"]:checked').value === 'early_close';
        closureTimeWrap.hidden = !early;
        closureTime.required = early;
      };
      const openClosureDialog = (date, timetableClosure, fromTimetable = false) => {
        const closure = timetableClosure === undefined
          ? (eventsByDate.get(date) || []).find(event => event.type === 'closure' || event.type === 'early-closure')
          : timetableClosure;
        closureDate.value = date;
        closureTitle.value = closure?.title || 'School closure';
        closureDetails.value = closure?.details || '';
        closureTime.value = closure?.close_time || '13:00';
        modeInputs.find(input => input.value === (closure?.close_time ? 'early_close' : 'all_day')).checked = true;
        notify.checked = false;
        channelInputs.forEach(input => input.checked = true);
        closureHeading.textContent = closure ? 'Edit school closure' : 'Mark school closure';
        closureDialog.dataset.refreshTimetable = String(fromTimetable);
        setMode();
        closureDialog.showModal();
      };
      modeInputs.forEach(input => input.addEventListener('change', setMode));
      widget.querySelector('[data-calendar-closure-open]').addEventListener('click', () => openClosureDialog(selectedDate));
      document.querySelectorAll('[data-timetable-closure-open]').forEach(button => button.addEventListener('click', () => {
        const closure = button.dataset.timetableClosureExists === 'true'
          ? {title:button.dataset.timetableClosureTitle, details:button.dataset.timetableClosureDetails, close_time:button.dataset.timetableClosureTime}
          : null;
        openClosureDialog(button.dataset.timetableClosureOpen, closure, true);
      }));
      widget.querySelector('[data-calendar-closure-remove]').addEventListener('click', async () => {
        const when = dateLabel(dateFor(selectedDate), {weekday:'long', month:'long', day:'numeric', year:'numeric'});
        if (!(await confirmAction(`Remove the school closure for ${when}?`))) return;
        post('/school-calendar/closures', {date:selectedDate, mode:'remove'}, () => widget.dispatchEvent(new Event('calendar:refresh')));
      });
      closureDialog.querySelector('[data-closure-save]').addEventListener('click', () => {
        if (!closureDate.reportValidity() || !closureTitle.reportValidity() || (closureTime.required && !closureTime.reportValidity())) return;
        const mode = closureDialog.querySelector('[name="closure_mode"]:checked').value;
        post('/school-calendar/closures', {
          date:closureDate.value,
          mode,
          close_time:mode === 'early_close' ? closureTime.value : '',
          title:closureTitle.value,
          details:closureDetails.value,
          notify:notify.checked ? 1 : 0,
          channels:channelInputs.filter(input => input.checked).map(input => input.value),
        }, () => {
          if (closureDialog.dataset.refreshTimetable === 'true') {
            window.location.reload();
            return;
          }
          widget.dispatchEvent(new Event('calendar:refresh'));
        });
      });
    }

    loadMonth();
  });
})();
