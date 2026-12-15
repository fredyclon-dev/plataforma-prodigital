/**
 * Baleares Barber Club — Lógica paso a paso de agendamiento de turnos
 * Usa Fetch API con rutas relativas (compatible con Laragon demos.test/barberia y Hostinger).
 */

(() => {
  'use strict';

  const state = {
    step: 1,
    categoria: 'ALL',
    servicios: [],
    barberos: [],
    selectedServicio: null,
    selectedBarbero: null,
    fecha: formatDateISO(new Date()),
    selectedSlot: null,
    dbConnected: true,
    // Reservas en memoria cuando MySQL aún no se ha importado
    localFallbackBooked: [], // { barbero_id, fecha, startMin, endMin }
    localFallbackCitas: [],
  };

  const el = {
    dbFallbackBanner: document.getElementById('dbFallbackBanner'),
    dbStatusBadge: document.getElementById('dbStatusBadge'),
    stepPills: document.querySelectorAll('.step-pill'),
    stepPanels: document.querySelectorAll('.step-panel'),
    catButtons: document.querySelectorAll('.cat-filter-btn'),
    servicesList: document.getElementById('servicesList'),
    barbersList: document.getElementById('barbersList'),
    step3Subtitle: document.getElementById('step3Subtitle'),
    datePicker: document.getElementById('datePicker'),
    dateStrip: document.getElementById('dateStrip'),
    slotsContainer: document.getElementById('slotsContainer'),

    // Formulario y confirmación
    clientFormWrapper: document.getElementById('clientFormWrapper'),
    appointmentForm: document.getElementById('appointmentForm'),
    inputNombre: document.getElementById('inputNombre'),
    inputTelefono: document.getElementById('inputTelefono'),
    inputEmail: document.getElementById('inputEmail'),
    inputNotas: document.getElementById('inputNotas'),
    formError: document.getElementById('formError'),
    btnConfirmCita: document.getElementById('btnConfirmCita'),
    confirmationView: document.getElementById('confirmationView'),
    confirmCode: document.getElementById('confirmCode'),
    confirmClientBadge: document.getElementById('confirmClientBadge'),
    confirmSummary: document.getElementById('confirmSummary'),
    btnWhatsappConfirm: document.getElementById('btnWhatsappConfirm'),
    btnNewBooking: document.getElementById('btnNewBooking'),

    // Ticket lateral
    ticketServicio: document.getElementById('ticketServicio'),
    ticketDuracion: document.getElementById('ticketDuracion'),
    ticketBarbero: document.getElementById('ticketBarbero'),
    ticketFecha: document.getElementById('ticketFecha'),
    ticketHora: document.getElementById('ticketHora'),
    ticketPrecio: document.getElementById('ticketPrecio'),

    // Agenda en vivo
    totalClientesBadge: document.getElementById('totalClientesBadge'),
    recentCitasList: document.getElementById('recentCitasList'),
    btnRefreshCitas: document.getElementById('btnRefreshCitas'),
  };

  function formatDateISO(d) {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
  }

  function formatDateHuman(iso) {
    const [y, m, d] = iso.split('-').map(Number);
    return new Intl.DateTimeFormat('es-ES', {
      weekday: 'long',
      day: 'numeric',
      month: 'long',
    }).format(new Date(y, m - 1, d));
  }

  function timeToMin(hhmm) {
    const [h, m] = hhmm.split(':').map(Number);
    return h * 60 + m;
  }

  function formatPrice(n) {
    return `${Number(n).toFixed(0)}€`;
  }

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function updateConnectionStatus(connected) {
    state.dbConnected = connected;
    if (connected) {
      el.dbFallbackBanner.classList.add('hidden');
      el.dbStatusBadge.className = 'inline-flex items-center gap-2 text-xs font-semibold px-3 py-1.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 self-start md:self-auto';
      el.dbStatusBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-400 pulse-gold"></span> Conectado en vivo a MySQL';
    } else {
      el.dbFallbackBanner.classList.remove('hidden');
      el.dbStatusBadge.className = 'inline-flex items-center gap-2 text-xs font-semibold px-3 py-1.5 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-300 self-start md:self-auto';
      el.dbStatusBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-amber-400"></span> Modo demo sin MySQL';
    }
  }

  // Navegación entre pasos
  function goToStep(stepNum) {
    if (stepNum === 2 && !state.selectedServicio) return;
    if (stepNum === 3 && (!state.selectedServicio || !state.selectedBarbero)) return;
    if (stepNum === 4 && (!state.selectedServicio || !state.selectedBarbero || !state.selectedSlot)) return;

    state.step = stepNum;

    el.stepPanels.forEach((panel, idx) => {
      panel.classList.toggle('hidden', idx + 1 !== stepNum);
    });

    el.stepPills.forEach((pill) => {
      const n = Number(pill.dataset.gotoStep);
      const isCurrent = n === stepNum;
      const isDone = n < stepNum;

      if (isCurrent) {
        pill.className = 'step-pill text-left p-3 rounded-xl border transition bg-copper-500/15 border-copper-500 text-white';
      } else if (isDone) {
        pill.className = 'step-pill text-left p-3 rounded-xl border transition bg-matte-800 border-copper-500/40 text-copper-300 cursor-pointer';
      } else {
        pill.className = 'step-pill text-left p-3 rounded-xl border transition bg-matte-900 border-white/10 text-zinc-500';
      }
    });

    if (stepNum === 3) {
      el.step3Subtitle.textContent = `${state.selectedServicio.nombre} (${state.selectedServicio.duracion_min} min) con ${state.selectedBarbero.nombre}`;
      renderDateStrip();
      loadAvailability();
    }

    if (stepNum === 4) {
      el.clientFormWrapper.classList.remove('hidden');
      el.confirmationView.classList.add('hidden');
      el.formError.classList.add('hidden');
      setTimeout(() => el.inputNombre.focus(), 100);
    }

    updateTicket();
  }

  function updateTicket() {
    el.ticketServicio.textContent = state.selectedServicio ? state.selectedServicio.nombre : 'Sin seleccionar';
    el.ticketDuracion.textContent = state.selectedServicio ? `${state.selectedServicio.duracion_min} min` : '—';
    el.ticketBarbero.textContent = state.selectedBarbero ? state.selectedBarbero.nombre : 'Sin seleccionar';
    el.ticketFecha.textContent = state.selectedBarbero ? formatDateHuman(state.fecha) : '—';
    el.ticketHora.textContent = state.selectedSlot ? `${state.selectedSlot.hora_inicio} – ${state.selectedSlot.hora_fin}` : '—';
    el.ticketPrecio.textContent = state.selectedServicio ? formatPrice(state.selectedServicio.precio) : '0€';
  }

  // Cargar servicios y barberos desde api/catalogo.php
  async function loadCatalog() {
    try {
      const resp = await fetch('api/catalogo.php', { headers: { Accept: 'application/json' } });
      const data = await resp.json();
      if (!data.ok) throw new Error(data.error || 'Error cargando catálogo.');

      updateConnectionStatus(Boolean(data.db_connected));
      state.servicios = data.servicios || [];
      state.barberos = data.barberos || [];

      renderServices();
      renderBarbers();
    } catch (err) {
      el.servicesList.innerHTML = `<p class="text-sm text-rose-300 col-span-2">Error al cargar servicios: ${escapeHtml(err.message)}</p>`;
    }
  }

  function renderServices() {
    const filtered = state.categoria === 'ALL'
      ? state.servicios
      : state.servicios.filter((s) => s.categoria === state.categoria);

    el.servicesList.innerHTML = filtered.map((s) => {
      const selected = state.selectedServicio && state.selectedServicio.id === s.id;
      return `
        <button
          type="button"
          data-servicio-id="${s.id}"
          class="service-card text-left p-4 rounded-xl border transition flex flex-col justify-between gap-2 ${
            selected
              ? 'bg-copper-500/15 border-copper-500 ring-1 ring-copper-500'
              : 'bg-matte-800/70 border-white/10 hover:border-copper-500/60 hover:bg-matte-800'
          }"
        >
          <div>
            <div class="flex items-center justify-between gap-2 mb-1">
              <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-white/5 text-copper-300 border border-white/10">${escapeHtml(s.categoria)}</span>
              ${s.destacado ? '<span class="text-[10px] font-bold uppercase tracking-wider text-copper-400">★ Popular</span>' : ''}
            </div>
            <h4 class="font-bold text-white text-sm sm:text-base leading-snug">${escapeHtml(s.nombre)}</h4>
            <p class="text-xs text-zinc-400 mt-1 line-clamp-2">${escapeHtml(s.descripcion)}</p>
          </div>
          <div class="flex items-center justify-between pt-2 mt-1 border-t border-white/10">
            <span class="text-xs font-semibold text-zinc-300">⏱ ${s.duracion_min} min</span>
            <span class="font-serif-display text-lg font-bold text-copper-400">${formatPrice(s.precio)}</span>
          </div>
        </button>
      `;
    }).join('');

    el.servicesList.querySelectorAll('.service-card').forEach((btn) => {
      btn.addEventListener('click', () => {
        const id = Number(btn.dataset.servicioId);
        state.selectedServicio = state.servicios.find((s) => s.id === id) || null;
        state.selectedSlot = null;
        renderServices();
        goToStep(2);
      });
    });
  }

  function renderBarbers() {
    el.barbersList.innerHTML = state.barberos.map((b) => {
      const selected = state.selectedBarbero && state.selectedBarbero.id === b.id;
      return `
        <button
          type="button"
          data-barbero-id="${b.id}"
          class="barber-card text-left p-4 rounded-xl border transition flex flex-col justify-between gap-3 ${
            selected
              ? 'bg-copper-500/15 border-copper-500 ring-1 ring-copper-500'
              : 'bg-matte-800/70 border-white/10 hover:border-copper-500/60 hover:bg-matte-800'
          }"
        >
          <div>
            <div class="flex items-center justify-between gap-2 mb-3">
              <span class="w-12 h-12 rounded-full bg-gradient-to-br from-copper-400 to-copper-700 text-matte-950 font-serif-display font-bold text-lg flex items-center justify-center shadow-md">
                ${escapeHtml(b.iniciales)}
              </span>
              <span class="text-xs font-bold text-copper-300 bg-copper-500/10 border border-copper-500/30 px-2 py-0.5 rounded-full">★ ${Number(b.valoracion).toFixed(1)}</span>
            </div>
            <h4 class="font-bold text-white text-base">${escapeHtml(b.nombre)}</h4>
            <p class="text-xs text-copper-400 font-semibold">${escapeHtml(b.especialidad)}</p>
            <p class="text-xs text-zinc-400 mt-1.5 leading-relaxed">${escapeHtml(b.bio)}</p>
          </div>
          <div class="pt-2 border-t border-white/10 flex items-center justify-between text-xs text-zinc-400">
            <span>Exp. ${escapeHtml(b.experiencia)}</span>
            <span class="text-copper-400 font-bold">Elegir →</span>
          </div>
        </button>
      `;
    }).join('');

    el.barbersList.querySelectorAll('.barber-card').forEach((btn) => {
      btn.addEventListener('click', () => {
        const id = Number(btn.dataset.barberoId);
        state.selectedBarbero = state.barberos.find((b) => b.id === id) || null;
        state.selectedSlot = null;
        renderBarbers();
        goToStep(3);
      });
    });
  }

  function renderDateStrip() {
    const today = new Date();
    el.datePicker.min = formatDateISO(today);
    el.datePicker.value = state.fecha;

    const chips = [];
    for (let i = 0; i < 7; i++) {
      const d = new Date(today);
      d.setDate(today.getDate() + i);
      const iso = formatDateISO(d);
      const selected = iso === state.fecha;

      const label = i === 0
        ? 'Hoy'
        : i === 1
          ? 'Mañana'
          : new Intl.DateTimeFormat('es-ES', { weekday: 'short' }).format(d).replace('.', '');

      const dayNum = d.getDate();
      const month = new Intl.DateTimeFormat('es-ES', { month: 'short' }).format(d).replace('.', '');

      chips.push(`
        <button
          type="button"
          data-date="${iso}"
          class="date-chip shrink-0 flex flex-col items-center justify-center min-w-[72px] px-3 py-2 rounded-xl border transition ${
            selected
              ? 'bg-copper-500 border-copper-400 text-matte-950 font-bold'
              : 'bg-matte-800 border-white/10 text-zinc-300 hover:border-copper-500/60'
          }"
        >
          <span class="text-[10px] uppercase tracking-wider ${selected ? 'text-matte-950/80' : 'text-zinc-400'}">${label}</span>
          <span class="font-serif-display text-lg font-bold leading-tight">${dayNum}</span>
          <span class="text-[10px] capitalize ${selected ? 'text-matte-950/80' : 'text-zinc-400'}">${month}</span>
        </button>
      `);
    }

    el.dateStrip.innerHTML = chips.join('');
    el.dateStrip.querySelectorAll('.date-chip').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.fecha = btn.dataset.date;
        state.selectedSlot = null;
        renderDateStrip();
        updateTicket();
        loadAvailability();
      });
    });
  }

  // Consultar horarios disponibles desde api/disponibilidad.php
  async function loadAvailability() {
    if (!state.selectedServicio || !state.selectedBarbero) return;

    el.slotsContainer.innerHTML = `
      <div class="py-8 text-center">
        <div class="w-7 h-7 border-4 border-copper-500 border-t-transparent rounded-full animate-spin mx-auto mb-2"></div>
        <p class="text-xs text-zinc-400">Consultando turnos libres de ${escapeHtml(state.selectedBarbero.nombre)}...</p>
      </div>
    `;

    try {
      const url = `api/disponibilidad.php?fecha=${encodeURIComponent(state.fecha)}&barbero_id=${state.selectedBarbero.id}&servicio_id=${state.selectedServicio.id}`;
      const resp = await fetch(url, { headers: { Accept: 'application/json' } });
      const data = await resp.json();
      if (!data.ok) throw new Error(data.error || 'No se pudo consultar la agenda.');

      updateConnectionStatus(Boolean(data.db_connected));
      let slots = data.slots || [];

      // En modo respaldo, aplicar bloqueos hechos en esta sesión
      if (!data.db_connected && state.localFallbackBooked.length > 0) {
        slots = slots.map((slot) => {
          const sMin = timeToMin(slot.hora_inicio);
          const eMin = timeToMin(slot.hora_fin);
          const conflict = state.localFallbackBooked.some(
            (b) => b.barbero_id === state.selectedBarbero.id && b.fecha === state.fecha && sMin < b.endMin && eMin > b.startMin
          );
          if (conflict) {
            return { ...slot, estado: 'ocupado', disponible: false };
          }
          return slot;
        });
      }

      renderSlots(slots);
    } catch (err) {
      el.slotsContainer.innerHTML = `<p class="text-sm text-rose-300">Error: ${escapeHtml(err.message)}</p>`;
    }
  }

  function renderSlots(slots) {
    const manana = slots.filter((s) => s.periodo === 'manana');
    const tarde = slots.filter((s) => s.periodo === 'tarde');

    const renderGroup = (title, icon, groupSlots) => {
      const buttons = groupSlots.map((slot) => {
        if (slot.estado === 'ocupado') {
          return `
            <button type="button" disabled class="py-2.5 px-2 rounded-xl border border-rose-500/25 bg-rose-500/10 text-rose-400/70 text-xs font-bold cursor-not-allowed line-through">
              ${slot.hora_inicio}
            </button>
          `;
        }
        if (slot.estado === 'pasada') {
          return `
            <button type="button" disabled class="py-2.5 px-2 rounded-xl border border-white/5 bg-matte-800/40 text-zinc-600 text-xs font-semibold cursor-not-allowed">
              ${slot.hora_inicio}
            </button>
          `;
        }
        const isSelected = state.selectedSlot && state.selectedSlot.hora_inicio === slot.hora_inicio;
        return `
          <button
            type="button"
            data-hora-inicio="${slot.hora_inicio}"
            data-hora-fin="${slot.hora_fin}"
            class="slot-btn py-2.5 px-2 rounded-xl border text-xs sm:text-sm font-bold transition active:scale-95 ${
              isSelected
                ? 'bg-copper-500 border-copper-400 text-matte-950'
                : 'bg-matte-800 border-copper-500/35 text-zinc-100 hover:bg-copper-500 hover:text-matte-950 hover:border-copper-400'
            }"
          >
            ${slot.hora_inicio}
          </button>
        `;
      }).join('');

      return `
        <div>
          <p class="text-xs font-bold uppercase tracking-wider text-zinc-400 mb-2">${icon} ${title}</p>
          <div class="grid grid-cols-3 sm:grid-cols-5 gap-2">
            ${buttons}
          </div>
        </div>
      `;
    };

    const libresTotal = slots.filter((s) => s.disponible).length;

    el.slotsContainer.innerHTML = `
      <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-zinc-400 pb-2 border-b border-white/10">
        <span><strong class="text-copper-400">${libresTotal}</strong> ${libresTotal === 1 ? 'turno libre' : 'turnos libres'} para el <span class="capitalize text-zinc-200">${escapeHtml(formatDateHuman(state.fecha))}</span></span>
        <span class="flex items-center gap-3">
          <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-matte-800 border border-copper-500/60"></span> Libre</span>
          <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-rose-500/20 border border-rose-500/40"></span> Ocupado</span>
        </span>
      </div>
      ${renderGroup('Mañana (09:30 – 14:00)', '☀️', manana)}
      ${renderGroup('Tarde (15:30 – 20:30)', '🌙', tarde)}
    `;

    el.slotsContainer.querySelectorAll('.slot-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.selectedSlot = {
          hora_inicio: btn.dataset.horaInicio,
          hora_fin: btn.dataset.horaFin,
        };
        goToStep(4);
      });
    });
  }

  // Enviar cita a api/citas.php
  async function handleConfirmSubmit(e) {
    e.preventDefault();
    if (!state.selectedServicio || !state.selectedBarbero || !state.selectedSlot) return;

    const payload = {
      servicio_id: state.selectedServicio.id,
      barbero_id: state.selectedBarbero.id,
      fecha: state.fecha,
      hora_inicio: state.selectedSlot.hora_inicio,
      cliente_nombre: el.inputNombre.value.trim(),
      cliente_telefono: el.inputTelefono.value.trim(),
      cliente_email: el.inputEmail.value.trim(),
      notas: el.inputNotas.value.trim(),
    };

    el.formError.classList.add('hidden');
    el.btnConfirmCita.disabled = true;
    el.btnConfirmCita.textContent = 'Registrando cliente y bloqueando turno...';

    try {
      const resp = await fetch('api/citas.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(payload),
      });
      const data = await resp.json();

      if (!resp.ok || !data.ok) {
        throw new Error(data.error || 'No se pudo confirmar la cita.');
      }

      const cita = data.cita;

      // Si estamos en modo fallback, guardamos en memoria para bloquear la hora
      if (data.fallback) {
        state.localFallbackBooked.push({
          barbero_id: cita.barbero_id,
          fecha: cita.fecha,
          startMin: timeToMin(cita.hora_inicio),
          endMin: timeToMin(cita.hora_fin),
        });
        state.localFallbackCitas.unshift(cita);
      }

      showConfirmation(cita, Boolean(data.fallback));
      loadRecentCitas();
    } catch (err) {
      el.formError.textContent = err.message;
      el.formError.classList.remove('hidden');
    } finally {
      el.btnConfirmCita.disabled = false;
      el.btnConfirmCita.textContent = 'Confirmar cita y bloquear turno';
    }
  }

  function showConfirmation(cita, isFallback) {
    el.clientFormWrapper.classList.add('hidden');
    el.confirmationView.classList.remove('hidden');

    el.confirmCode.textContent = cita.codigo_cita;

    el.confirmClientBadge.innerHTML = cita.cliente_nuevo
      ? '<span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">✓ Ficha de cliente creada en base de datos</span>'
      : `<span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-copper-500/15 text-copper-300 border border-copper-500/30">★ Cliente habitual reconocido · Visita #${cita.total_visitas}</span>`;

    el.confirmSummary.innerHTML = `
      <div class="flex justify-between gap-2"><span class="text-zinc-400">Servicio:</span><strong class="text-white text-right">${escapeHtml(cita.servicio_nombre)} (${cita.duracion_min} min)</strong></div>
      <div class="flex justify-between gap-2"><span class="text-zinc-400">Barbero:</span><strong class="text-white text-right">${escapeHtml(cita.barbero_nombre)}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-zinc-400">Fecha:</span><strong class="text-white capitalize text-right">${escapeHtml(formatDateHuman(cita.fecha))}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-zinc-400">Turno:</span><strong class="text-copper-400 text-right">${escapeHtml(cita.hora_inicio)} – ${escapeHtml(cita.hora_fin)}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-zinc-400">Cliente:</span><strong class="text-white text-right">${escapeHtml(cita.cliente_nombre)}</strong></div>
      <div class="flex justify-between gap-2 pt-2 border-t border-white/10"><span class="text-zinc-300 font-bold">Precio en local:</span><strong class="text-lg text-copper-400">${formatPrice(cita.precio)}</strong></div>
      ${isFallback ? '<p class="text-[11px] text-amber-300 pt-1">Nota: Guardado en sesión local (importa database/schema.sql para persistencia en MySQL).</p>' : ''}
    `;

    const waText = `💈 *Confirmación de Cita — Baleares Barber Club*\n` +
      `✂️ Servicio: ${cita.servicio_nombre} (${cita.duracion_min} min)\n` +
      `🧔 Barbero: ${cita.barbero_nombre}\n` +
      `📅 ${formatDateHuman(cita.fecha)} · ${cita.hora_inicio} – ${cita.hora_fin}\n` +
      `🎟️ Código: ${cita.codigo_cita}\n` +
      `📍 C/ Sant Magí, 38 · Santa Catalina, Palma`;

    el.btnWhatsappConfirm.href = `https://wa.me/?text=${encodeURIComponent(waText)}`;
  }

  // Cargar últimas citas y conteo de clientes
  async function loadRecentCitas() {
    try {
      const resp = await fetch('api/citas.php', { headers: { Accept: 'application/json' } });
      const data = await resp.json();

      const totalClientes = data.db_connected
        ? Number(data.total_clientes || 0)
        : 4 + state.localFallbackCitas.length;

      el.totalClientesBadge.textContent = `${totalClientes} clientes registrados`;

      const list = data.db_connected ? (data.citas || []) : state.localFallbackCitas;

      if (!list.length) {
        el.recentCitasList.innerHTML = `
          <p class="p-5 text-sm text-zinc-400">
            ${data.db_connected ? 'Aún no hay citas registradas.' : 'Completa una cita arriba para verla aparecer aquí al instante (o importa database/schema.sql para cargar el historial de prueba).'}
          </p>
        `;
        return;
      }

      el.recentCitasList.innerHTML = list.map((c) => `
        <div class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 text-sm hover:bg-white/[0.02] transition">
          <div class="flex items-center gap-3">
            <span class="font-mono text-xs font-bold px-2 py-1 rounded-lg bg-copper-500/15 border border-copper-500/30 text-copper-300">${escapeHtml(c.codigo_cita)}</span>
            <div>
              <p class="font-bold text-white">${escapeHtml(c.cliente_nombre)} <span class="text-xs font-normal text-zinc-400">· ${escapeHtml(c.servicio_nombre)}</span></p>
              <p class="text-xs text-zinc-400">${escapeHtml(c.fecha)} · ${escapeHtml(c.hora_inicio)} – ${escapeHtml(c.hora_fin)} · Barbero: <span class="text-copper-300">${escapeHtml(c.barbero_nombre)}</span></p>
            </div>
          </div>
          <div class="flex items-center gap-2.5">
            <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-white/5 border border-white/10 text-zinc-300">
              ${c.total_visitas ? `${c.total_visitas} ${Number(c.total_visitas) === 1 ? 'visita' : 'visitas'}` : 'Confirmada'}
            </span>
            <span class="font-serif-display font-bold text-copper-400">${formatPrice(c.precio)}</span>
          </div>
        </div>
      `).join('');
    } catch {
      el.recentCitasList.innerHTML = '<p class="p-5 text-sm text-zinc-400">No se pudo cargar la agenda reciente.</p>';
    }
  }

  function resetBookingFlow() {
    state.selectedSlot = null;
    el.appointmentForm.reset();
    goToStep(1);
  }

  function init() {
    // Filtros de categoría
    el.catButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        state.categoria = btn.dataset.cat;
        el.catButtons.forEach((b) => {
          const active = b.dataset.cat === state.categoria;
          b.className = active
            ? 'cat-filter-btn px-3 py-1.5 rounded-lg font-bold bg-copper-500 text-matte-950 transition'
            : 'cat-filter-btn px-3 py-1.5 rounded-lg font-bold text-zinc-400 hover:text-white transition';
        });
        renderServices();
      });
    });

    // Navegación por barra de pasos
    el.stepPills.forEach((pill) => {
      pill.addEventListener('click', () => {
        const target = Number(pill.dataset.gotoStep);
        if (target < state.step) goToStep(target);
      });
    });

    document.querySelectorAll('[data-prev-step]').forEach((btn) => {
      btn.addEventListener('click', () => goToStep(Number(btn.dataset.prevStep)));
    });

    el.datePicker.addEventListener('change', (e) => {
      if (e.target.value) {
        state.fecha = e.target.value;
        state.selectedSlot = null;
        renderDateStrip();
        updateTicket();
        loadAvailability();
      }
    });

    el.appointmentForm.addEventListener('submit', handleConfirmSubmit);
    el.btnNewBooking.addEventListener('click', resetBookingFlow);
    el.btnRefreshCitas.addEventListener('click', loadRecentCitas);

    loadCatalog();
    loadRecentCitas();
  }

  document.addEventListener('DOMContentLoaded', init);
})();
