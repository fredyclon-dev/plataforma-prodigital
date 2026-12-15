/**
 * Palma Fútbol 7 Arena — Lógica interactiva de reservas en tiempo real
 * Usa Fetch API con rutas relativas (compatible con Laragon demos.test/pistas y Hostinger).
 */

(() => {
  'use strict';

  // Estado global de la aplicación
  const state = {
    fecha: formatDateISO(new Date()),
    tipo: 'ALL',
    pistas: [],
    selectedSlot: null,
    dbConnected: true,
    // Reservas realizadas en memoria si MySQL aún no está conectado
    localFallbackBooked: new Set(),
    localFallbackRecent: [],
  };

  // Referencias al DOM
  const el = {
    dateStrip: document.getElementById('dateStrip'),
    datePicker: document.getElementById('datePicker'),
    filterButtons: document.querySelectorAll('.filter-tipo-btn'),
    quickFilterLinks: document.querySelectorAll('.quick-filter-link'),
    availabilityGrid: document.getElementById('availabilityGrid'),
    dbFallbackBanner: document.getElementById('dbFallbackBanner'),
    dbStatusBadge: document.getElementById('dbStatusBadge'),
    recentBookingsList: document.getElementById('recentBookingsList'),
    btnRefreshBookings: document.getElementById('btnRefreshBookings'),

    // Modal
    bookingModal: document.getElementById('bookingModal'),
    btnCloseModal: document.getElementById('btnCloseModal'),
    bookingForm: document.getElementById('bookingForm'),
    bookingSuccess: document.getElementById('bookingSuccess'),
    summaryPista: document.getElementById('summaryPista'),
    summaryFechaHora: document.getElementById('summaryFechaHora'),
    summaryTarifa: document.getElementById('summaryTarifa'),
    summaryPrecio: document.getElementById('summaryPrecio'),
    inputNombre: document.getElementById('inputNombre'),
    inputTelefono: document.getElementById('inputTelefono'),
    inputEmail: document.getElementById('inputEmail'),
    inputNotas: document.getElementById('inputNotas'),
    formError: document.getElementById('formError'),
    btnSubmitBooking: document.getElementById('btnSubmitBooking'),
    btnSubmitText: document.getElementById('btnSubmitText'),
    confirmCode: document.getElementById('confirmCode'),
    confirmDetails: document.getElementById('confirmDetails'),
    btnShareWhatsapp: document.getElementById('btnShareWhatsapp'),
    btnFinishModal: document.getElementById('btnFinishModal'),
  };

  // Utilidades de fecha y formato
  function formatDateISO(dateObj) {
    const y = dateObj.getFullYear();
    const m = String(dateObj.getMonth() + 1).padStart(2, '0');
    const d = String(dateObj.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
  }

  function formatDateHuman(isoDate) {
    const [y, m, d] = isoDate.split('-').map(Number);
    const date = new Date(y, m - 1, d);
    return new Intl.DateTimeFormat('es-ES', {
      weekday: 'long',
      day: 'numeric',
      month: 'long',
    }).format(date);
  }

  function formatPrice(amount) {
    return `${Number(amount).toFixed(0)}€`;
  }

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  // Construye la tira de los próximos 7 días
  function renderDateStrip() {
    const today = new Date();
    el.datePicker.min = formatDateISO(today);
    el.datePicker.value = state.fecha;

    const daysHtml = [];
    for (let i = 0; i < 7; i++) {
      const d = new Date(today);
      d.setDate(today.getDate() + i);
      const iso = formatDateISO(d);
      const isSelected = iso === state.fecha;

      const weekday = i === 0
        ? 'Hoy'
        : i === 1
          ? 'Mañana'
          : new Intl.DateTimeFormat('es-ES', { weekday: 'short' }).format(d).replace('.', '');

      const dayNum = d.getDate();
      const monthShort = new Intl.DateTimeFormat('es-ES', { month: 'short' }).format(d).replace('.', '');

      daysHtml.push(`
        <button
          type="button"
          data-date="${iso}"
          role="tab"
          aria-selected="${isSelected ? 'true' : 'false'}"
          class="date-chip shrink-0 flex flex-col items-center justify-center min-w-[74px] px-3 py-2 rounded-xl border transition ${
            isSelected
              ? 'bg-navy-900 border-navy-900 text-white shadow-sm'
              : 'bg-slate-50 border-slate-200 text-slate-700 hover:border-pitch-500 hover:bg-emerald-50/40'
          }"
        >
          <span class="text-[11px] font-semibold uppercase tracking-wide ${isSelected ? 'text-pitch-400' : 'text-slate-500'}">${weekday}</span>
          <span class="font-display text-lg font-extrabold leading-tight">${dayNum}</span>
          <span class="text-[11px] capitalize ${isSelected ? 'text-slate-300' : 'text-slate-500'}">${monthShort}</span>
        </button>
      `);
    }

    el.dateStrip.innerHTML = daysHtml.join('');

    el.dateStrip.querySelectorAll('.date-chip').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.fecha = btn.dataset.date;
        renderDateStrip();
        loadAvailability();
      });
    });
  }

  // Actualiza el indicador de conexión con MySQL
  function updateConnectionStatus(connected) {
    state.dbConnected = connected;
    if (connected) {
      el.dbFallbackBanner.classList.add('hidden');
      el.dbStatusBadge.className = 'inline-flex items-center gap-2 text-xs font-semibold px-3 py-1.5 rounded-full bg-emerald-100 text-emerald-800 self-start md:self-auto';
      el.dbStatusBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-pitch-600 pulse-dot"></span> Conectado en vivo a MySQL';
    } else {
      el.dbFallbackBanner.classList.remove('hidden');
      el.dbStatusBadge.className = 'inline-flex items-center gap-2 text-xs font-semibold px-3 py-1.5 rounded-full bg-amber-100 text-amber-800 self-start md:self-auto';
      el.dbStatusBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-amber-500"></span> Modo demo sin MySQL';
    }
  }

  // Carga la disponibilidad real desde api/disponibilidad.php
  async function loadAvailability() {
    el.availabilityGrid.innerHTML = `
      <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center">
        <div class="w-8 h-8 border-4 border-pitch-500 border-t-transparent rounded-full animate-spin mx-auto mb-3"></div>
        <p class="text-sm font-semibold text-slate-600">Consultando disponibilidad para el ${escapeHtml(formatDateHuman(state.fecha))}...</p>
      </div>
    `;

    try {
      const url = `api/disponibilidad.php?fecha=${encodeURIComponent(state.fecha)}&tipo=${encodeURIComponent(state.tipo)}`;
      const response = await fetch(url, { headers: { Accept: 'application/json' } });
      const data = await response.json();

      if (!data.ok) {
        throw new Error(data.error || 'No se pudo cargar la disponibilidad.');
      }

      updateConnectionStatus(Boolean(data.db_connected));
      state.pistas = data.pistas || [];

      // Si estamos en modo fallback, aplicamos las reservas hechas durante esta sesión
      if (!data.db_connected && state.localFallbackBooked.size > 0) {
        state.pistas.forEach((pista) => {
          let libres = 0;
          pista.slots.forEach((slot) => {
            const key = `${pista.id}_${state.fecha}_${slot.hora_inicio}`;
            if (state.localFallbackBooked.has(key)) {
              slot.estado = 'ocupado';
              slot.disponible = false;
            }
            if (slot.disponible) libres++;
          });
          pista.libres = libres;
        });
      }

      renderAvailabilityGrid();
    } catch (err) {
      el.availabilityGrid.innerHTML = `
        <div class="bg-rose-50 border border-rose-200 rounded-2xl p-6 text-center text-rose-800">
          <p class="font-bold">Error al consultar la disponibilidad</p>
          <p class="text-sm mt-1">${escapeHtml(err.message)}</p>
          <button type="button" onclick="location.reload()" class="mt-3 bg-rose-600 text-white text-xs font-bold px-4 py-2 rounded-lg">Reintentar</button>
        </div>
      `;
    }
  }

  // Renderiza cada pista con su parrilla horaria interactiva
  function renderAvailabilityGrid() {
    if (!state.pistas.length) {
      el.availabilityGrid.innerHTML = `
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-slate-500">
          No hay pistas disponibles para el filtro seleccionado.
        </div>
      `;
      return;
    }

    const html = state.pistas.map((pista) => {
      const badgeTipo = pista.tipo === 'F7'
        ? 'bg-navy-900 text-white'
        : 'bg-pitch-600 text-white';

      const slotsHtml = pista.slots.map((slot) => {
        const iconTarifa = slot.tarifa_tipo === 'nocturna' ? '🌙' : '☀️';

        if (slot.estado === 'ocupado') {
          return `
            <button
              type="button"
              disabled
              class="flex flex-col items-center justify-center p-2.5 rounded-xl border border-rose-200 bg-rose-50/80 text-rose-500 cursor-not-allowed opacity-85"
              title="Franja horaria ocupada"
            >
              <span class="text-sm font-bold line-through">${slot.hora_inicio}</span>
              <span class="text-[10px] font-bold uppercase tracking-wide mt-0.5">Ocupado</span>
            </button>
          `;
        }

        if (slot.estado === 'pasada') {
          return `
            <button
              type="button"
              disabled
              class="flex flex-col items-center justify-center p-2.5 rounded-xl border border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed"
              title="Horario ya pasado"
            >
              <span class="text-sm font-semibold">${slot.hora_inicio}</span>
              <span class="text-[10px] font-medium mt-0.5">Pasada</span>
            </button>
          `;
        }

        return `
          <button
            type="button"
            data-pista-id="${pista.id}"
            data-hora="${slot.hora_inicio}"
            class="slot-btn group flex flex-col items-center justify-center p-2.5 rounded-xl border border-emerald-300 bg-emerald-50/60 hover:bg-pitch-600 hover:border-pitch-600 text-navy-900 hover:text-white transition shadow-xs active:scale-95"
          >
            <span class="text-sm font-extrabold leading-none">${slot.hora_inicio}</span>
            <span class="text-[11px] font-semibold mt-1 text-pitch-700 group-hover:text-emerald-100">
              ${iconTarifa} ${formatPrice(slot.precio)}
            </span>
          </button>
        `;
      }).join('');

      return `
        <article class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden animate-fade-up">
          <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-extrabold px-2.5 py-0.5 rounded-full ${badgeTipo}">${pista.tipo === 'F7' ? 'FÚTBOL 7' : 'FÚTBOL 5'}</span>
                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700">${pista.cubierta ? '☂️ Cubierta' : '🌤️ Exterior'}</span>
                ${pista.iluminacion_led ? '<span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700">💡 LED Pro</span>' : ''}
              </div>
              <h3 class="font-display text-lg sm:text-xl font-bold text-navy-900 mt-1.5">${escapeHtml(pista.nombre)}</h3>
              <p class="text-xs text-slate-500">${escapeHtml(pista.superficie)}</p>
            </div>

            <div class="flex items-center sm:flex-col sm:items-end justify-between gap-1 shrink-0">
              <span class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1 rounded-full ${
                pista.libres > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700'
              }">
                <span class="w-1.5 h-1.5 rounded-full ${pista.libres > 0 ? 'bg-pitch-600' : 'bg-rose-500'}"></span>
                ${pista.libres} ${pista.libres === 1 ? 'hora libre' : 'horas libres'}
              </span>
              <span class="text-xs text-slate-500">
                ☀️ ${formatPrice(pista.precio_diurno)} · 🌙 ${formatPrice(pista.precio_nocturno)}
              </span>
            </div>
          </div>

          <div class="p-4 sm:p-5">
            <div class="grid grid-cols-3 sm:grid-cols-5 md:grid-cols-7 gap-2.5">
              ${slotsHtml}
            </div>
          </div>
        </article>
      `;
    }).join('');

    el.availabilityGrid.innerHTML = html;

    // Vincular eventos a cada botón de franja libre
    el.availabilityGrid.querySelectorAll('.slot-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const pistaId = Number(btn.dataset.pistaId);
        const hora = btn.dataset.hora;
        const pista = state.pistas.find((p) => p.id === pistaId);
        if (!pista) return;
        const slot = pista.slots.find((s) => s.hora_inicio === hora);
        if (!slot || !slot.disponible) return;
        openBookingModal(pista, slot);
      });
    });
  }

  // Abre el modal de confirmación con los datos de la franja elegida
  function openBookingModal(pista, slot) {
    state.selectedSlot = { pista, slot };

    el.bookingForm.classList.remove('hidden');
    el.bookingSuccess.classList.add('hidden');
    el.formError.classList.add('hidden');
    el.bookingForm.reset();
    updatePaymentCardStyles();

    el.summaryPista.textContent = `${pista.nombre} (${pista.tipo})`;
    el.summaryFechaHora.textContent = `${formatDateHuman(state.fecha)} · ${slot.hora_inicio} – ${slot.hora_fin}`;
    el.summaryPrecio.textContent = formatPrice(slot.precio);

    if (slot.tarifa_tipo === 'nocturna') {
      el.summaryTarifa.textContent = '🌙 Tarifa Nocturna (Iluminación LED incluida)';
      el.summaryTarifa.className = 'inline-block mt-1.5 text-[11px] font-bold px-2 py-0.5 rounded-md bg-indigo-100 text-indigo-800';
    } else {
      el.summaryTarifa.textContent = '☀️ Tarifa Diurna';
      el.summaryTarifa.className = 'inline-block mt-1.5 text-[11px] font-bold px-2 py-0.5 rounded-md bg-amber-100 text-amber-800';
    }

    el.btnSubmitText.textContent = `Confirmar reserva · ${formatPrice(slot.precio)}`;
    el.btnSubmitBooking.disabled = false;

    el.bookingModal.classList.remove('hidden');
    el.bookingModal.classList.add('flex');
    document.body.classList.add('overflow-hidden');
    setTimeout(() => el.inputNombre.focus(), 120);
  }

  function closeBookingModal() {
    el.bookingModal.classList.add('hidden');
    el.bookingModal.classList.remove('flex');
    document.body.classList.remove('overflow-hidden');
  }

  function updatePaymentCardStyles() {
    document.querySelectorAll('.payment-option').forEach((label) => {
      const radio = label.querySelector('input[type="radio"]');
      if (radio && radio.checked) {
        label.classList.remove('border-slate-200');
        label.classList.add('border-pitch-500', 'bg-emerald-50/40');
      } else {
        label.classList.add('border-slate-200');
        label.classList.remove('border-pitch-500', 'bg-emerald-50/40');
      }
    });
  }

  // Envío de reserva a api/reservas.php
  async function handleBookingSubmit(event) {
    event.preventDefault();
    if (!state.selectedSlot) return;

    const { pista, slot } = state.selectedSlot;
    const metodoPago = document.querySelector('input[name="metodo_pago"]:checked')?.value || 'pista';

    const payload = {
      pista_id: pista.id,
      fecha: state.fecha,
      hora_inicio: slot.hora_inicio,
      cliente_nombre: el.inputNombre.value.trim(),
      cliente_telefono: el.inputTelefono.value.trim(),
      cliente_email: el.inputEmail.value.trim(),
      notas: el.inputNotas.value.trim(),
      metodo_pago: metodoPago,
    };

    el.formError.classList.add('hidden');
    el.btnSubmitBooking.disabled = true;
    el.btnSubmitText.textContent = metodoPago === 'online'
      ? 'Procesando pago online (simulado)...'
      : 'Bloqueando horario en el sistema...';

    try {
      // Pequeña pausa realista para simular pasarela de pago online
      if (metodoPago === 'online') {
        await new Promise((r) => setTimeout(r, 650));
      }

      const response = await fetch('api/reservas.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify(payload),
      });

      const data = await response.json();

      if (!response.ok || !data.ok) {
        throw new Error(data.error || 'No se pudo completar la reserva.');
      }

      const res = data.reserva;

      // Si estamos en modo fallback, bloqueamos la hora localmente en memoria
      if (data.fallback) {
        state.localFallbackBooked.add(`${res.pista_id}_${res.fecha}_${res.hora_inicio}`);
        state.localFallbackRecent.unshift(res);
      }

      showBookingConfirmation(res, Boolean(data.fallback));
      await Promise.all([loadAvailability(), loadRecentBookings()]);
    } catch (err) {
      el.formError.textContent = err.message;
      el.formError.classList.remove('hidden');
      el.btnSubmitBooking.disabled = false;
      el.btnSubmitText.textContent = `Confirmar reserva · ${formatPrice(slot.precio)}`;
    }
  }

  function showBookingConfirmation(res, isFallback) {
    el.bookingForm.classList.add('hidden');
    el.bookingSuccess.classList.remove('hidden');

    el.confirmCode.textContent = res.codigo_reserva;

    const pagoTexto = res.metodo_pago === 'online'
      ? '<span class="text-pitch-700 font-bold">Pagado online (Simulación)</span>'
      : '<span class="text-amber-700 font-bold">Pendiente · Pago en pista</span>';

    el.confirmDetails.innerHTML = `
      <div class="flex justify-between gap-2"><span class="text-slate-500">Pista:</span><strong class="text-navy-900">${escapeHtml(res.pista_nombre)} (${escapeHtml(res.pista_tipo)})</strong></div>
      <div class="flex justify-between gap-2"><span class="text-slate-500">Fecha:</span><strong class="text-navy-900 capitalize">${escapeHtml(formatDateHuman(res.fecha))}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-slate-500">Horario:</span><strong class="text-navy-900">${escapeHtml(res.hora_inicio)} – ${escapeHtml(res.hora_fin)}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-slate-500">Titular:</span><strong class="text-navy-900">${escapeHtml(res.cliente_nombre)}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-slate-500">Estado pago:</span>${pagoTexto}</div>
      <div class="flex justify-between gap-2 pt-2 border-t border-slate-200"><span class="text-slate-700 font-bold">Importe total:</span><strong class="text-lg text-pitch-600">${formatPrice(res.precio_total)}</strong></div>
      ${isFallback ? '<p class="text-[11px] text-amber-700 pt-1">Nota: Guardado en sesión local (importa database/schema.sql para persistencia en MySQL).</p>' : ''}
    `;

    const waMsg = `⚽ ¡Pista reservada en Palma Fútbol 7 Arena!\n` +
      `🏟️ ${res.pista_nombre} (${res.pista_tipo})\n` +
      `📅 ${formatDateHuman(res.fecha)} de ${res.hora_inicio} a ${res.hora_fin}\n` +
      `🎟️ Código: ${res.codigo_reserva}\n` +
      `📍 Polígono Son Castelló, Palma`;

    el.btnShareWhatsapp.href = `https://wa.me/?text=${encodeURIComponent(waMsg)}`;
  }

  // Carga las últimas reservas confirmadas
  async function loadRecentBookings() {
    try {
      const response = await fetch('api/reservas.php', { headers: { Accept: 'application/json' } });
      const data = await response.json();

      const list = data.db_connected
        ? (data.reservas || [])
        : state.localFallbackRecent;

      if (!list.length) {
        el.recentBookingsList.innerHTML = `
          <p class="p-5 text-sm text-slate-500">
            ${data.db_connected ? 'Aún no hay reservas registradas.' : 'Realiza una reserva arriba para verla aparecer aquí al instante (o importa database/schema.sql para cargar las reservas de prueba).'}
          </p>
        `;
        return;
      }

      el.recentBookingsList.innerHTML = list.map((r) => `
        <div class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 text-sm hover:bg-slate-50 transition">
          <div class="flex items-center gap-3">
            <span class="font-mono text-xs font-bold px-2 py-1 rounded-lg bg-navy-900 text-white">${escapeHtml(r.codigo_reserva)}</span>
            <div>
              <p class="font-bold text-navy-900">${escapeHtml(r.pista_nombre)} <span class="text-xs font-semibold text-pitch-600">(${escapeHtml(r.pista_tipo)})</span></p>
              <p class="text-xs text-slate-500">${escapeHtml(r.fecha)} · ${escapeHtml(r.hora_inicio)} – ${escapeHtml(r.hora_fin)} · ${escapeHtml(r.cliente_nombre)}</p>
            </div>
          </div>
          <div class="flex items-center gap-2">
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full ${
              r.estado_pago === 'pagado' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'
            }">
              ${r.estado_pago === 'pagado' ? 'Pagado online' : 'Pago en pista'}
            </span>
            <span class="font-display font-bold text-navy-900">${formatPrice(r.precio_total)}</span>
          </div>
        </div>
      `).join('');
    } catch {
      el.recentBookingsList.innerHTML = '<p class="p-5 text-sm text-slate-500">No se pudo cargar el historial reciente.</p>';
    }
  }

  // Cambio de filtro F5/F7
  function setTipoFilter(tipo) {
    state.tipo = tipo;
    el.filterButtons.forEach((btn) => {
      const active = btn.dataset.filterTipo === tipo;
      btn.className = active
        ? 'filter-tipo-btn flex-1 sm:flex-none px-4 py-2 rounded-lg text-sm font-bold transition bg-navy-900 text-white shadow-sm'
        : 'filter-tipo-btn flex-1 sm:flex-none px-4 py-2 rounded-lg text-sm font-bold transition text-slate-600 hover:text-navy-900';
    });
    loadAvailability();
  }

  // Inicialización de eventos
  function init() {
    renderDateStrip();

    el.datePicker.addEventListener('change', (e) => {
      if (e.target.value) {
        state.fecha = e.target.value;
        renderDateStrip();
        loadAvailability();
      }
    });

    el.filterButtons.forEach((btn) => {
      btn.addEventListener('click', () => setTipoFilter(btn.dataset.filterTipo));
    });

    el.quickFilterLinks.forEach((link) => {
      link.addEventListener('click', () => {
        const tipo = link.dataset.quickFilter;
        if (tipo) setTipoFilter(tipo);
      });
    });

    document.querySelectorAll('input[name="metodo_pago"]').forEach((radio) => {
      radio.addEventListener('change', updatePaymentCardStyles);
    });

    el.bookingForm.addEventListener('submit', handleBookingSubmit);
    el.btnCloseModal.addEventListener('click', closeBookingModal);
    el.btnFinishModal.addEventListener('click', closeBookingModal);
    el.btnRefreshBookings.addEventListener('click', loadRecentBookings);

    // Cerrar modal al pulsar fuera o con Escape
    el.bookingModal.addEventListener('click', (e) => {
      if (e.target === el.bookingModal) closeBookingModal();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !el.bookingModal.classList.contains('hidden')) {
        closeBookingModal();
      }
    });

    loadAvailability();
    loadRecentBookings();
  }

  document.addEventListener('DOMContentLoaded', init);
})();
