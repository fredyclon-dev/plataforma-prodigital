/**
 * Atelier Nails Palma — Catálogo visual + Agendador paso a paso con ficha de clienta
 * Usa Fetch API con rutas relativas (compatible con Laragon demos.test/nails y Hostinger).
 */

(() => {
  'use strict';

  const state = {
    step: 1,
    categoria: 'ALL',
    tratamientos: [],
    especialistas: [],
    selectedTratamiento: null,
    selectedEspecialista: null,
    fecha: formatDateISO(new Date()),
    selectedSlot: null,
    selectedPrefs: new Set(),
    dbConnected: true,
    // Reservas en memoria cuando MySQL aún no está conectado
    localFallbackBooked: [],
    localFallbackCitas: [],
  };

  const el = {
    dbFallbackBanner: document.getElementById('dbFallbackBanner'),
    dbStatusBadge: document.getElementById('dbStatusBadge'),
    stepPills: document.querySelectorAll('.step-pill'),
    stepPanels: document.querySelectorAll('.step-panel'),
    catButtons: document.querySelectorAll('.cat-filter-btn'),
    treatmentsGrid: document.getElementById('treatmentsGrid'),
    specialistsGrid: document.getElementById('specialistsGrid'),
    step3Subtitle: document.getElementById('step3Subtitle'),
    datePicker: document.getElementById('datePicker'),
    dateStrip: document.getElementById('dateStrip'),
    slotsContainer: document.getElementById('slotsContainer'),

    // Formulario ficha de clienta y confirmación
    clientFormWrapper: document.getElementById('clientFormWrapper'),
    appointmentForm: document.getElementById('appointmentForm'),
    inputNombre: document.getElementById('inputNombre'),
    inputTelefono: document.getElementById('inputTelefono'),
    inputEmail: document.getElementById('inputEmail'),
    inputNotas: document.getElementById('inputNotas'),
    prefChips: document.querySelectorAll('.pref-chip'),
    formError: document.getElementById('formError'),
    btnConfirmCita: document.getElementById('btnConfirmCita'),
    confirmationView: document.getElementById('confirmationView'),
    confirmCode: document.getElementById('confirmCode'),
    confirmClientBadge: document.getElementById('confirmClientBadge'),
    confirmSummary: document.getElementById('confirmSummary'),
    btnWhatsappConfirm: document.getElementById('btnWhatsappConfirm'),
    btnNewBooking: document.getElementById('btnNewBooking'),

    // Ticket resumen
    ticketTratamiento: document.getElementById('ticketTratamiento'),
    ticketDuracion: document.getElementById('ticketDuracion'),
    ticketEspecialista: document.getElementById('ticketEspecialista'),
    ticketFecha: document.getElementById('ticketFecha'),
    ticketHora: document.getElementById('ticketHora'),
    ticketPrecio: document.getElementById('ticketPrecio'),

    // Agenda en vivo
    totalClientasBadge: document.getElementById('totalClientasBadge'),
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
      el.dbStatusBadge.className = 'inline-flex items-center gap-2 text-xs font-semibold px-3.5 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 self-start md:self-auto';
      el.dbStatusBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-500 pulse-champagne"></span> Conectado en vivo a MySQL';
    } else {
      el.dbFallbackBanner.classList.remove('hidden');
      el.dbStatusBadge.className = 'inline-flex items-center gap-2 text-xs font-semibold px-3.5 py-1.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 self-start md:self-auto';
      el.dbStatusBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-amber-500"></span> Modo demo sin MySQL';
    }
  }

  function goToStep(stepNum) {
    if (stepNum === 2 && !state.selectedTratamiento) return;
    if (stepNum === 3 && (!state.selectedTratamiento || !state.selectedEspecialista)) return;
    if (stepNum === 4 && (!state.selectedTratamiento || !state.selectedEspecialista || !state.selectedSlot)) return;

    state.step = stepNum;

    el.stepPanels.forEach((panel, idx) => {
      panel.classList.toggle('hidden', idx + 1 !== stepNum);
    });

    el.stepPills.forEach((pill) => {
      const n = Number(pill.dataset.gotoStep);
      const isCurrent = n === stepNum;
      const isDone = n < stepNum;

      if (isCurrent) {
        pill.className = 'step-pill text-left p-3 rounded-2xl border transition bg-white border-champagne-500 text-espresso-900 shadow-xs';
      } else if (isDone) {
        pill.className = 'step-pill text-left p-3 rounded-2xl border transition bg-nude-50 border-nude-300 text-espresso-900 cursor-pointer';
      } else {
        pill.className = 'step-pill text-left p-3 rounded-2xl border transition bg-cream-100/70 border-nude-200/70 text-espresso-600/70';
      }
    });

    if (stepNum === 3) {
      el.step3Subtitle.textContent = `${state.selectedTratamiento.nombre} (${state.selectedTratamiento.duracion_min} min) con ${state.selectedEspecialista.nombre}`;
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
    el.ticketTratamiento.textContent = state.selectedTratamiento ? state.selectedTratamiento.nombre : 'Sin seleccionar';
    el.ticketDuracion.textContent = state.selectedTratamiento ? `${state.selectedTratamiento.duracion_min} min` : '—';
    el.ticketEspecialista.textContent = state.selectedEspecialista ? state.selectedEspecialista.nombre : 'Sin seleccionar';
    el.ticketFecha.textContent = state.selectedEspecialista ? formatDateHuman(state.fecha) : '—';
    el.ticketHora.textContent = state.selectedSlot ? `${state.selectedSlot.hora_inicio} – ${state.selectedSlot.hora_fin}` : '—';
    el.ticketPrecio.textContent = state.selectedTratamiento ? formatPrice(state.selectedTratamiento.precio) : '0€';
  }

  // Cargar catálogo visual desde api/catalogo.php
  async function loadCatalog() {
    try {
      const resp = await fetch('api/catalogo.php', { headers: { Accept: 'application/json' } });
      const data = await resp.json();
      if (!data.ok) throw new Error(data.error || 'Error cargando tratamientos.');

      updateConnectionStatus(Boolean(data.db_connected));
      state.tratamientos = data.tratamientos || [];
      state.especialistas = data.especialistas || [];

      renderTreatments();
      renderSpecialists();
    } catch (err) {
      el.treatmentsGrid.innerHTML = `<p class="text-sm text-rose-700 col-span-2">Error al cargar el catálogo: ${escapeHtml(err.message)}</p>`;
    }
  }

  function renderTreatments() {
    const filtered = state.categoria === 'ALL'
      ? state.tratamientos
      : state.tratamientos.filter((t) => t.categoria === state.categoria);

    el.treatmentsGrid.innerHTML = filtered.map((t) => {
      const selected = state.selectedTratamiento && state.selectedTratamiento.id === t.id;
      const imgStyle = t.imagen_url
        ? `background-image: url('${escapeHtml(t.imagen_url)}')`
        : '';

      return `
        <article class="rounded-2xl border overflow-hidden flex flex-col justify-between transition bg-cream-50/70 ${
          selected
            ? 'border-champagne-500 ring-2 ring-champagne-500/35 shadow-md'
            : 'border-nude-200/80 hover:border-champagne-500/70 hover:shadow-sm'
        }">
          <div>
            <div class="relative h-36 bg-gradient-to-br from-nude-100 to-champagne-200 bg-cover bg-center" style="${imgStyle}">
              <div class="absolute inset-0 bg-gradient-to-t from-espresso-900/45 via-transparent to-transparent"></div>
              <div class="absolute top-2.5 left-2.5 flex items-center gap-1.5">
                <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-white/90 text-espresso-900">${escapeHtml(t.categoria)}</span>
                ${t.destacado ? '<span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-champagne-500 text-white">★ Top</span>' : ''}
              </div>
              <span class="absolute bottom-2.5 right-2.5 font-editorial text-2xl font-bold text-white drop-shadow">${formatPrice(t.precio)}</span>
            </div>

            <div class="p-4">
              <div class="flex items-center justify-between gap-2 text-[11px] font-semibold text-nude-600 mb-1">
                <span>⏱ ${t.duracion_min} min</span>
                <span>Reserva inmediata</span>
              </div>
              <h4 class="font-bold text-espresso-900 text-sm sm:text-base leading-snug">${escapeHtml(t.nombre)}</h4>
              <p class="text-xs text-espresso-600 mt-1 leading-relaxed">${escapeHtml(t.descripcion)}</p>
            </div>
          </div>

          <div class="px-4 pb-4">
            <button
              type="button"
              data-tratamiento-id="${t.id}"
              class="select-treatment-btn w-full py-2.5 rounded-full text-xs font-bold transition ${
                selected
                  ? 'bg-champagne-500 text-white'
                  : 'bg-espresso-900 hover:bg-espresso-800 text-cream-50'
              }"
            >
              ${selected ? '✓ Seleccionado · Continuar' : 'Elegir tratamiento →'}
            </button>
          </div>
        </article>
      `;
    }).join('');

    el.treatmentsGrid.querySelectorAll('.select-treatment-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const id = Number(btn.dataset.tratamientoId);
        state.selectedTratamiento = state.tratamientos.find((t) => t.id === id) || null;
        state.selectedSlot = null;
        renderTreatments();
        goToStep(2);
      });
    });
  }

  function renderSpecialists() {
    el.specialistsGrid.innerHTML = state.especialistas.map((esp) => {
      const selected = state.selectedEspecialista && state.selectedEspecialista.id === esp.id;
      return `
        <button
          type="button"
          data-especialista-id="${esp.id}"
          class="specialist-card text-left p-4 rounded-2xl border transition flex flex-col justify-between gap-3 ${
            selected
              ? 'bg-nude-50 border-champagne-500 ring-2 ring-champagne-500/30'
              : 'bg-cream-50/70 border-nude-200/80 hover:border-champagne-500/70 hover:bg-nude-50/50'
          }"
        >
          <div>
            <div class="flex items-center justify-between gap-2 mb-3">
              <span class="w-12 h-12 rounded-full bg-gradient-to-br from-nude-200 to-champagne-200 border border-champagne-500/40 text-espresso-900 font-editorial font-bold text-xl flex items-center justify-center">
                ${escapeHtml(esp.iniciales)}
              </span>
              <span class="text-xs font-bold text-champagne-600 bg-white border border-champagne-200 px-2.5 py-0.5 rounded-full">★ ${Number(esp.valoracion).toFixed(1)}</span>
            </div>
            <h4 class="font-bold text-espresso-900 text-base">${escapeHtml(esp.nombre)}</h4>
            <p class="text-xs text-nude-600 font-semibold">${escapeHtml(esp.especialidad)}</p>
            <p class="text-xs text-espresso-600 mt-1.5 leading-relaxed">${escapeHtml(esp.bio)}</p>
          </div>
          <div class="pt-2 border-t border-nude-200/70 flex items-center justify-between text-xs text-espresso-600">
            <span>Exp. ${escapeHtml(esp.experiencia)}</span>
            <span class="text-champagne-600 font-bold">Elegir →</span>
          </div>
        </button>
      `;
    }).join('');

    el.specialistsGrid.querySelectorAll('.specialist-card').forEach((btn) => {
      btn.addEventListener('click', () => {
        const id = Number(btn.dataset.especialistaId);
        state.selectedEspecialista = state.especialistas.find((e) => e.id === id) || null;
        state.selectedSlot = null;
        renderSpecialists();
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
          class="date-chip shrink-0 flex flex-col items-center justify-center min-w-[72px] px-3 py-2 rounded-2xl border transition ${
            selected
              ? 'bg-espresso-900 border-espresso-900 text-cream-50 font-bold shadow-xs'
              : 'bg-cream-50 border-nude-200 text-espresso-900 hover:border-champagne-500'
          }"
        >
          <span class="text-[10px] uppercase tracking-wider ${selected ? 'text-champagne-400' : 'text-espresso-600'}">${label}</span>
          <span class="font-editorial text-xl font-bold leading-tight">${dayNum}</span>
          <span class="text-[10px] capitalize ${selected ? 'text-cream-200' : 'text-espresso-600'}">${month}</span>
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

  // Consultar disponibilidad desde api/disponibilidad.php
  async function loadAvailability() {
    if (!state.selectedTratamiento || !state.selectedEspecialista) return;

    el.slotsContainer.innerHTML = `
      <div class="py-8 text-center">
        <div class="w-7 h-7 border-4 border-champagne-500 border-t-transparent rounded-full animate-spin mx-auto mb-2"></div>
        <p class="text-xs text-espresso-600">Consultando turnos libres de ${escapeHtml(state.selectedEspecialista.nombre)}...</p>
      </div>
    `;

    try {
      const url = `api/disponibilidad.php?fecha=${encodeURIComponent(state.fecha)}&especialista_id=${state.selectedEspecialista.id}&tratamiento_id=${state.selectedTratamiento.id}`;
      const resp = await fetch(url, { headers: { Accept: 'application/json' } });
      const data = await resp.json();
      if (!data.ok) throw new Error(data.error || 'No se pudo consultar la agenda.');

      updateConnectionStatus(Boolean(data.db_connected));
      let slots = data.slots || [];

      if (!data.db_connected && state.localFallbackBooked.length > 0) {
        slots = slots.map((slot) => {
          const sMin = timeToMin(slot.hora_inicio);
          const eMin = timeToMin(slot.hora_fin);
          const conflict = state.localFallbackBooked.some(
            (b) => b.especialista_id === state.selectedEspecialista.id && b.fecha === state.fecha && sMin < b.endMin && eMin > b.startMin
          );
          if (conflict) {
            return { ...slot, estado: 'ocupado', disponible: false };
          }
          return slot;
        });
      }

      renderSlots(slots);
    } catch (err) {
      el.slotsContainer.innerHTML = `<p class="text-sm text-rose-700">Error: ${escapeHtml(err.message)}</p>`;
    }
  }

  function renderSlots(slots) {
    const manana = slots.filter((s) => s.periodo === 'manana');
    const tarde = slots.filter((s) => s.periodo === 'tarde');

    const renderGroup = (title, icon, groupSlots) => {
      if (!groupSlots.length) {
        return `
          <div>
            <p class="text-xs font-bold uppercase tracking-wider text-espresso-600 mb-2">${icon} ${title}</p>
            <p class="text-xs text-espresso-600/70">Sin huecos para esta duración en este bloque.</p>
          </div>
        `;
      }

      const buttons = groupSlots.map((slot) => {
        if (slot.estado === 'ocupado') {
          return `
            <button type="button" disabled class="py-2.5 px-2 rounded-xl border border-rose-200 bg-rose-50 text-rose-400 text-xs font-bold cursor-not-allowed line-through">
              ${slot.hora_inicio}
            </button>
          `;
        }
        if (slot.estado === 'pasada') {
          return `
            <button type="button" disabled class="py-2.5 px-2 rounded-xl border border-cream-200 bg-cream-100/70 text-espresso-600/40 text-xs font-semibold cursor-not-allowed">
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
                ? 'bg-espresso-900 border-espresso-900 text-cream-50'
                : 'bg-nude-50/70 border-nude-200 text-espresso-900 hover:bg-espresso-900 hover:text-cream-50 hover:border-espresso-900'
            }"
          >
            ${slot.hora_inicio}
          </button>
        `;
      }).join('');

      return `
        <div>
          <p class="text-xs font-bold uppercase tracking-wider text-espresso-600 mb-2">${icon} ${title}</p>
          <div class="grid grid-cols-3 sm:grid-cols-5 gap-2">
            ${buttons}
          </div>
        </div>
      `;
    };

    const libresTotal = slots.filter((s) => s.disponible).length;

    el.slotsContainer.innerHTML = `
      <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-espresso-600 pb-2 border-b border-nude-100">
        <span><strong class="text-nude-600">${libresTotal}</strong> ${libresTotal === 1 ? 'turno libre' : 'turnos libres'} para el <span class="capitalize text-espresso-900 font-semibold">${escapeHtml(formatDateHuman(state.fecha))}</span></span>
        <span class="flex items-center gap-3">
          <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-nude-50 border border-nude-300"></span> Libre</span>
          <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-rose-50 border border-rose-200"></span> Ocupado</span>
        </span>
      </div>
      ${renderGroup('Mañana (09:30 – 14:00)', '☀️', manana)}
      ${renderGroup('Tarde (15:30 – 20:00)', '✨', tarde)}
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

  // Envío de cita a api/citas.php
  async function handleConfirmSubmit(e) {
    e.preventDefault();
    if (!state.selectedTratamiento || !state.selectedEspecialista || !state.selectedSlot) return;

    const payload = {
      tratamiento_id: state.selectedTratamiento.id,
      especialista_id: state.selectedEspecialista.id,
      fecha: state.fecha,
      hora_inicio: state.selectedSlot.hora_inicio,
      clienta_nombre: el.inputNombre.value.trim(),
      clienta_telefono: el.inputTelefono.value.trim(),
      clienta_email: el.inputEmail.value.trim(),
      preferencias: Array.from(state.selectedPrefs).join(' · '),
      notas: el.inputNotas.value.trim(),
    };

    el.formError.classList.add('hidden');
    el.btnConfirmCita.disabled = true;
    el.btnConfirmCita.textContent = 'Guardando ficha y bloqueando cita...';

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

      if (data.fallback) {
        state.localFallbackBooked.push({
          especialista_id: cita.especialista_id,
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
      el.btnConfirmCita.textContent = 'Confirmar cita y guardar ficha';
    }
  }

  function showConfirmation(cita, isFallback) {
    el.clientFormWrapper.classList.add('hidden');
    el.confirmationView.classList.remove('hidden');

    el.confirmCode.textContent = cita.codigo_cita;

    el.confirmClientBadge.innerHTML = cita.clienta_nueva
      ? '<span class="inline-flex items-center gap-1 text-[11px] font-bold px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">✓ Ficha de clienta creada automáticamente</span>'
      : `<span class="inline-flex items-center gap-1 text-[11px] font-bold px-3 py-1 rounded-full bg-nude-100 text-nude-600 border border-nude-200">★ Clienta habitual reconocida · Visita #${cita.total_visitas}</span>`;

    el.confirmSummary.innerHTML = `
      <div class="flex justify-between gap-2"><span class="text-espresso-600">Tratamiento:</span><strong class="text-espresso-900 text-right">${escapeHtml(cita.tratamiento_nombre)} (${cita.duracion_min} min)</strong></div>
      <div class="flex justify-between gap-2"><span class="text-espresso-600">Especialista:</span><strong class="text-espresso-900 text-right">${escapeHtml(cita.especialista_nombre)}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-espresso-600">Fecha:</span><strong class="text-espresso-900 capitalize text-right">${escapeHtml(formatDateHuman(cita.fecha))}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-espresso-600">Turno:</span><strong class="text-nude-600 text-right">${escapeHtml(cita.hora_inicio)} – ${escapeHtml(cita.hora_fin)}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-espresso-600">Clienta:</span><strong class="text-espresso-900 text-right">${escapeHtml(cita.clienta_nombre)}</strong></div>
      ${cita.clienta_preferencias ? `<div class="flex justify-between gap-2"><span class="text-espresso-600">Preferencias:</span><span class="text-espresso-900 text-right text-xs">${escapeHtml(cita.clienta_preferencias)}</span></div>` : ''}
      <div class="flex justify-between gap-2 pt-2 border-t border-nude-200"><span class="text-espresso-900 font-bold">Total en salón:</span><strong class="font-editorial text-2xl text-champagne-600">${formatPrice(cita.precio)}</strong></div>
      ${isFallback ? '<p class="text-[11px] text-amber-700 pt-1">Nota: Guardado en sesión local (importa database/schema.sql para persistencia en MySQL).</p>' : ''}
    `;

    const waMsg = `💅 *Confirmación de Cita — Atelier Nails Palma*\n` +
      `✨ Tratamiento: ${cita.tratamiento_nombre} (${cita.duracion_min} min)\n` +
      `👩‍🎨 Especialista: ${cita.especialista_nombre}\n` +
      `📅 ${formatDateHuman(cita.fecha)} · ${cita.hora_inicio} – ${cita.hora_fin}\n` +
      `🎟️ Código: ${cita.codigo_cita}\n` +
      (cita.clienta_preferencias ? `📝 Preferencias: ${cita.clienta_preferencias}\n` : '') +
      `📍 Av. de Jaume III, 19 · Palma de Mallorca`;

    el.btnWhatsappConfirm.href = `https://wa.me/?text=${encodeURIComponent(waMsg)}`;
  }

  // Cargar agenda reciente y total de clientas
  async function loadRecentCitas() {
    try {
      const resp = await fetch('api/citas.php', { headers: { Accept: 'application/json' } });
      const data = await resp.json();

      const totalClientas = data.db_connected
        ? Number(data.total_clientas || 0)
        : 4 + state.localFallbackCitas.length;

      el.totalClientasBadge.textContent = `${totalClientas} clientas registradas`;

      const list = data.db_connected ? (data.citas || []) : state.localFallbackCitas;

      if (!list.length) {
        el.recentCitasList.innerHTML = `
          <p class="p-5 text-sm text-espresso-600">
            ${data.db_connected ? 'Aún no hay citas registradas.' : 'Confirma una cita arriba para verla aparecer aquí al instante (o importa database/schema.sql para cargar las citas de prueba).'}
          </p>
        `;
        return;
      }

      el.recentCitasList.innerHTML = list.map((c) => `
        <div class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 text-sm hover:bg-cream-50/80 transition">
          <div class="flex items-start sm:items-center gap-3">
            <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-full bg-nude-100 border border-nude-200 text-espresso-900 shrink-0">${escapeHtml(c.codigo_cita)}</span>
            <div>
              <p class="font-bold text-espresso-900">${escapeHtml(c.clienta_nombre)} <span class="text-xs font-normal text-espresso-600">· ${escapeHtml(c.tratamiento_nombre)}</span></p>
              <p class="text-xs text-espresso-600">${escapeHtml(c.fecha)} · ${escapeHtml(c.hora_inicio)} – ${escapeHtml(c.hora_fin)} · Con <span class="text-nude-600 font-semibold">${escapeHtml(c.especialista_nombre)}</span></p>
              ${c.clienta_preferencias ? `<p class="text-[11px] text-champagne-600 mt-0.5">Ficha: ${escapeHtml(c.clienta_preferencias)}</p>` : ''}
            </div>
          </div>
          <div class="flex items-center gap-2.5">
            <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-cream-100 border border-nude-200 text-espresso-600">
              ${c.total_visitas ? `${c.total_visitas} ${Number(c.total_visitas) === 1 ? 'visita' : 'visitas'}` : 'Confirmada'}
            </span>
            <span class="font-editorial text-xl font-bold text-champagne-600">${formatPrice(c.precio)}</span>
          </div>
        </div>
      `).join('');
    } catch {
      el.recentCitasList.innerHTML = '<p class="p-5 text-sm text-espresso-600">No se pudo cargar el historial reciente.</p>';
    }
  }

  function resetBookingFlow() {
    state.selectedSlot = null;
    state.selectedPrefs.clear();
    el.prefChips.forEach((chip) => {
      chip.className = 'pref-chip text-xs font-semibold px-3 py-1.5 rounded-full border border-nude-200 bg-cream-50 text-espresso-600 hover:border-champagne-500 transition';
    });
    el.appointmentForm.reset();
    goToStep(1);
  }

  function init() {
    // Filtros de categoría del catálogo visual
    el.catButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        state.categoria = btn.dataset.cat;
        el.catButtons.forEach((b) => {
          const active = b.dataset.cat === state.categoria;
          b.className = active
            ? 'cat-filter-btn px-3 py-1.5 rounded-full font-bold bg-espresso-900 text-cream-50 transition'
            : 'cat-filter-btn px-3 py-1.5 rounded-full font-semibold text-espresso-600 hover:text-espresso-900 transition';
        });
        renderTreatments();
      });
    });

    // Chips interactivos de preferencias
    el.prefChips.forEach((chip) => {
      chip.addEventListener('click', () => {
        const val = chip.dataset.pref;
        if (state.selectedPrefs.has(val)) {
          state.selectedPrefs.delete(val);
          chip.className = 'pref-chip text-xs font-semibold px-3 py-1.5 rounded-full border border-nude-200 bg-cream-50 text-espresso-600 hover:border-champagne-500 transition';
        } else {
          state.selectedPrefs.add(val);
          chip.className = 'pref-chip text-xs font-bold px-3 py-1.5 rounded-full border border-champagne-500 bg-nude-100 text-espresso-900 transition';
        }
      });
    });

    // Navegación barra de pasos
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
