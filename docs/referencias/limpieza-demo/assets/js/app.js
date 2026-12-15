/**
 * Hogar Impecable Mallorca — Cotizador interactivo en 3 pasos + MySQL + WhatsApp
 * Usa Fetch API con rutas relativas (compatible con Laragon demos.test/limpieza y Hostinger).
 */

(() => {
  'use strict';

  const FREQ_CONFIG = {
    puntual:   { label: 'Puntual (1 vez)',         dto: 0 },
    quincenal: { label: 'Quincenal (-10 %)',       dto: 10 },
    semanal:   { label: 'Semanal (-15 %)',         dto: 15 },
  };

  const state = {
    step: 1,
    servicios: [],
    extras: [],
    selectedServicioId: 1,
    selectedExtras: new Set(),
    habitaciones: 2,
    banos: 1,
    frecuencia: 'puntual',
    dbConnected: true,
    localFallbackSolicitudes: [],
  };

  const el = {
    dbFallbackBanner: document.getElementById('dbFallbackBanner'),
    dbStatusBadge: document.getElementById('dbStatusBadge'),
    stepPills: document.querySelectorAll('.step-pill'),
    stepPanels: document.querySelectorAll('.step-panel'),

    // Paso 1
    servicesGrid: document.getElementById('servicesGrid'),
    extrasGrid: document.getElementById('extrasGrid'),
    btnNextStep2: document.getElementById('btnNextStep2'),

    // Paso 2
    btnHabMinus: document.getElementById('btnHabMinus'),
    btnHabPlus: document.getElementById('btnHabPlus'),
    valHabitaciones: document.getElementById('valHabitaciones'),
    btnBanoMinus: document.getElementById('btnBanoMinus'),
    btnBanoPlus: document.getElementById('btnBanoPlus'),
    valBanos: document.getElementById('valBanos'),
    freqButtons: document.querySelectorAll('.freq-btn'),
    btnNextStep3: document.getElementById('btnNextStep3'),

    // Paso 3
    quoteFormWrapper: document.getElementById('quoteFormWrapper'),
    cleaningForm: document.getElementById('cleaningForm'),
    inputFecha: document.getElementById('inputFecha'),
    inputFranja: document.getElementById('inputFranja'),
    inputZona: document.getElementById('inputZona'),
    inputDireccion: document.getElementById('inputDireccion'),
    inputNombre: document.getElementById('inputNombre'),
    inputTelefono: document.getElementById('inputTelefono'),
    inputEmail: document.getElementById('inputEmail'),
    inputNotas: document.getElementById('inputNotas'),
    formError: document.getElementById('formError'),
    btnSubmitQuote: document.getElementById('btnSubmitQuote'),

    // Confirmación
    quoteSuccessView: document.getElementById('quoteSuccessView'),
    confirmCode: document.getElementById('confirmCode'),
    confirmDetails: document.getElementById('confirmDetails'),
    btnQuoteWhatsapp: document.getElementById('btnQuoteWhatsapp'),
    btnNewQuote: document.getElementById('btnNewQuote'),

    // Ticket lateral
    ticketHorasBadge: document.getElementById('ticketHorasBadge'),
    ticketServicio: document.getElementById('ticketServicio'),
    ticketTamano: document.getElementById('ticketTamano'),
    ticketFrecuencia: document.getElementById('ticketFrecuencia'),
    ticketExtras: document.getElementById('ticketExtras'),
    ticketDescuentoRow: document.getElementById('ticketDescuentoRow'),
    ticketDescuento: document.getElementById('ticketDescuento'),
    ticketTotal: document.getElementById('ticketTotal'),

    // Solicitudes recientes
    recentSolicitudesList: document.getElementById('recentSolicitudesList'),
    btnRefreshSolicitudes: document.getElementById('btnRefreshSolicitudes'),
  };

  function formatEUR(amount) {
    return `${Number(amount).toFixed(2).replace('.', ',')}€`;
  }

  function formatDateISO(d) {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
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
      el.dbStatusBadge.className = 'inline-flex items-center gap-2 text-xs font-bold px-3.5 py-1.5 rounded-full bg-mint-50 border border-mint-300 text-mint-600 self-start md:self-auto';
      el.dbStatusBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-mint-500 pulse-mint"></span> Conectado en vivo a MySQL';
    } else {
      el.dbFallbackBanner.classList.remove('hidden');
      el.dbStatusBadge.className = 'inline-flex items-center gap-2 text-xs font-bold px-3.5 py-1.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 self-start md:self-auto';
      el.dbStatusBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-amber-500"></span> Modo demo sin MySQL';
    }
  }

  function getSelectedServicio() {
    return state.servicios.find((s) => s.id === state.selectedServicioId) || state.servicios[0] || null;
  }

  // Cálculo instantáneo sincronizado con api/solicitudes.php
  function updateLiveQuote() {
    const srv = getSelectedServicio();
    if (!srv) return;

    let subtotal = Number(srv.precio_base)
      + (state.habitaciones * Number(srv.precio_habitacion))
      + (state.banos * Number(srv.precio_bano));

    let horas = Number(srv.horas_base)
      + (state.habitaciones * 0.5)
      + (state.banos * 0.5);

    const extrasNames = [];
    state.extras.forEach((ex) => {
      if (state.selectedExtras.has(ex.id)) {
        subtotal += Number(ex.precio);
        horas += Number(ex.horas_extra);
        extrasNames.push(ex.nombre);
      }
    });

    const freqInfo = FREQ_CONFIG[state.frecuencia] || FREQ_CONFIG.puntual;
    const total = Math.round(subtotal * (1 - freqInfo.dto / 100) * 100) / 100;

    el.ticketServicio.textContent = srv.nombre;
    el.ticketTamano.textContent = `${state.habitaciones} hab. · ${state.banos} ${state.banos === 1 ? 'baño' : 'baños'}`;
    el.ticketFrecuencia.textContent = freqInfo.label;
    el.ticketExtras.textContent = extrasNames.length ? extrasNames.join(', ') : 'Ninguno';
    el.ticketHorasBadge.textContent = `~${horas.toFixed(1).replace('.', ',')} h`;
    el.ticketTotal.textContent = formatEUR(total);

    if (freqInfo.dto > 0) {
      const ahorro = subtotal - total;
      el.ticketDescuentoRow.classList.remove('hidden');
      el.ticketDescuento.textContent = `-${freqInfo.dto}% (-${formatEUR(ahorro)})`;
    } else {
      el.ticketDescuentoRow.classList.add('hidden');
    }
  }

  function goToStep(stepNum) {
    state.step = stepNum;
    el.stepPanels.forEach((panel, idx) => {
      panel.classList.toggle('hidden', idx + 1 !== stepNum);
    });

    el.stepPills.forEach((pill) => {
      const n = Number(pill.dataset.gotoStep);
      const isCurrent = n === stepNum;
      const isDone = n < stepNum;

      if (isCurrent) {
        pill.className = 'step-pill text-left p-3 sm:p-3.5 rounded-2xl border transition bg-aqua-600 border-aqua-600 text-white shadow-sm';
        pill.querySelector('span:first-child').className = 'block text-[10px] font-bold uppercase tracking-wider text-sky-100';
      } else if (isDone) {
        pill.className = 'step-pill text-left p-3 sm:p-3.5 rounded-2xl border transition bg-mint-50 border-mint-300 text-petrol-900 cursor-pointer';
        pill.querySelector('span:first-child').className = 'block text-[10px] font-bold uppercase tracking-wider text-mint-600';
      } else {
        pill.className = 'step-pill text-left p-3 sm:p-3.5 rounded-2xl border transition bg-aqua-50/70 border-aqua-100 text-petrol-700 cursor-pointer';
        pill.querySelector('span:first-child').className = 'block text-[10px] font-bold uppercase tracking-wider text-petrol-500';
      }
    });

    if (stepNum === 3) {
      el.quoteFormWrapper.classList.remove('hidden');
      el.quoteSuccessView.classList.add('hidden');
      el.formError.classList.add('hidden');
    }
  }

  // Cargar servicios y extras desde api/catalogo.php
  async function loadCatalog() {
    try {
      const resp = await fetch('api/catalogo.php', { headers: { Accept: 'application/json' } });
      const data = await resp.json();
      if (!data.ok) throw new Error(data.error || 'No se pudieron cargar los servicios.');

      updateConnectionStatus(Boolean(data.db_connected));
      state.servicios = data.servicios || [];
      state.extras = data.extras || [];
      if (state.servicios.length) {
        state.selectedServicioId = state.servicios[0].id;
      }

      renderServices();
      renderExtras();
      updateLiveQuote();
    } catch (err) {
      el.servicesGrid.innerHTML = `<p class="text-sm text-rose-700 sm:col-span-2">Error al cargar tarifas: ${escapeHtml(err.message)}</p>`;
    }
  }

  function renderServices() {
    el.servicesGrid.innerHTML = state.servicios.map((s) => {
      const selected = s.id === state.selectedServicioId;
      return `
        <button
          type="button"
          data-srv-id="${s.id}"
          class="srv-card text-left p-4 rounded-2xl border-2 transition flex flex-col justify-between gap-2 ${
            selected
              ? 'border-aqua-500 bg-aqua-50/70 shadow-xs'
              : 'border-aqua-100 bg-white hover:border-aqua-300'
          }"
        >
          <div>
            <div class="flex items-center justify-between gap-2 mb-1">
              <span class="text-2xl">${escapeHtml(s.icono || '✨')}</span>
              ${s.destacado ? '<span class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded-full bg-mint-100 text-mint-600">Más pedido</span>' : ''}
            </div>
            <h4 class="font-bold text-petrol-900 text-sm sm:text-base">${escapeHtml(s.nombre)}</h4>
            <p class="text-xs text-petrol-500 mt-1 leading-relaxed">${escapeHtml(s.descripcion)}</p>
          </div>
          <div class="flex items-center justify-between pt-2 border-t border-aqua-100 text-xs">
            <span class="font-semibold text-petrol-700">Base + hab./baño</span>
            <span class="font-display font-extrabold text-aqua-600 text-sm">desde ${formatEUR(s.precio_base + s.precio_habitacion + s.precio_bano)}</span>
          </div>
        </button>
      `;
    }).join('');

    el.servicesGrid.querySelectorAll('.srv-card').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.selectedServicioId = Number(btn.dataset.srvId);
        renderServices();
        updateLiveQuote();
      });
    });
  }

  function renderExtras() {
    el.extrasGrid.innerHTML = state.extras.map((ex) => {
      const active = state.selectedExtras.has(ex.id);
      return `
        <button
          type="button"
          data-ext-id="${ex.id}"
          class="ext-chip text-left p-3 rounded-xl border transition flex items-center justify-between gap-2 ${
            active
              ? 'border-mint-500 bg-mint-50 text-petrol-900 font-bold'
              : 'border-aqua-100 bg-white text-petrol-700 hover:border-aqua-300'
          }"
        >
          <span class="text-xs flex items-center gap-2">
            <span>${escapeHtml(ex.icono || '➕')}</span>
            <span>${escapeHtml(ex.nombre)}</span>
          </span>
          <span class="text-xs font-extrabold shrink-0 ${active ? 'text-mint-600' : 'text-aqua-600'}">
            ${active ? '✓ ' : '+'}${formatEUR(ex.precio)}
          </span>
        </button>
      `;
    }).join('');

    el.extrasGrid.querySelectorAll('.ext-chip').forEach((btn) => {
      btn.addEventListener('click', () => {
        const id = Number(btn.dataset.extId);
        if (state.selectedExtras.has(id)) state.selectedExtras.delete(id);
        else state.selectedExtras.add(id);
        renderExtras();
        updateLiveQuote();
      });
    });
  }

  function setFrecuencia(freq) {
    state.frecuencia = freq;
    el.freqButtons.forEach((btn) => {
      const active = btn.dataset.freq === freq;
      btn.className = active
        ? 'freq-btn text-left p-4 rounded-2xl border-2 border-aqua-500 bg-aqua-50/70 transition'
        : 'freq-btn text-left p-4 rounded-2xl border-2 border-aqua-100 bg-white hover:border-aqua-300 transition';
    });
    updateLiveQuote();
  }

  // Envío de solicitud a api/solicitudes.php
  async function handleSubmitQuote(e) {
    e.preventDefault();

    const payload = {
      servicio_id: state.selectedServicioId,
      habitaciones: state.habitaciones,
      banos: state.banos,
      frecuencia: state.frecuencia,
      extras_ids: Array.from(state.selectedExtras),
      fecha_preferente: el.inputFecha.value,
      franja_horaria: el.inputFranja.value,
      zona_mallorca: el.inputZona.value,
      direccion: el.inputDireccion.value.trim(),
      cliente_nombre: el.inputNombre.value.trim(),
      cliente_telefono: el.inputTelefono.value.trim(),
      cliente_email: el.inputEmail.value.trim(),
      notas: el.inputNotas.value.trim(),
    };

    el.formError.classList.add('hidden');
    el.btnSubmitQuote.disabled = true;
    el.btnSubmitQuote.textContent = 'Guardando presupuesto...';

    try {
      const resp = await fetch('api/solicitudes.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(payload),
      });
      const data = await resp.json();

      if (!resp.ok || !data.ok) {
        throw new Error(data.error || 'No se pudo guardar la solicitud.');
      }

      const sol = data.solicitud;
      if (data.fallback) {
        state.localFallbackSolicitudes.unshift(sol);
      }

      showConfirmation(sol, Boolean(data.fallback));
      loadRecentSolicitudes();
    } catch (err) {
      el.formError.textContent = err.message;
      el.formError.classList.remove('hidden');
    } finally {
      el.btnSubmitQuote.disabled = false;
      el.btnSubmitQuote.textContent = 'Guardar solicitud y confirmar';
    }
  }

  function showConfirmation(sol, isFallback) {
    el.quoteFormWrapper.classList.add('hidden');
    el.quoteSuccessView.classList.remove('hidden');

    el.confirmCode.textContent = sol.codigo_solicitud;
    const franjaTxt = sol.franja_horaria === 'tarde' ? 'Tarde (15:00–19:00)' : 'Mañana (09:00–13:00)';
    const freqTxt = FREQ_CONFIG[sol.frecuencia]?.label || sol.frecuencia;

    el.confirmDetails.innerHTML = `
      <div class="flex justify-between gap-2"><span class="text-petrol-500">Servicio:</span><strong class="text-petrol-900 text-right">${escapeHtml(sol.servicio_nombre)}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-petrol-500">Vivienda:</span><strong class="text-petrol-900">${sol.habitaciones} hab. · ${sol.banos} baño(s) (~${sol.horas_estimadas} h)</strong></div>
      <div class="flex justify-between gap-2"><span class="text-petrol-500">Frecuencia:</span><strong class="text-mint-600">${escapeHtml(freqTxt)}</strong></div>
      ${sol.extras_seleccionados ? `<div class="flex justify-between gap-2"><span class="text-petrol-500">Extras:</span><span class="text-petrol-900 text-right text-xs">${escapeHtml(sol.extras_seleccionados)}</span></div>` : ''}
      <div class="flex justify-between gap-2"><span class="text-petrol-500">Fecha:</span><strong class="text-petrol-900">${escapeHtml(sol.fecha_preferente)} · ${franjaTxt}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-petrol-500">Zona:</span><strong class="text-petrol-900">${escapeHtml(sol.zona_mallorca)}</strong></div>
      <div class="flex justify-between items-baseline pt-2 border-t border-aqua-200"><span class="font-bold text-petrol-900">Estimación:</span><strong class="font-display text-2xl text-aqua-600">${formatEUR(sol.importe_estimado)}</strong></div>
      ${isFallback ? '<p class="text-[11px] text-amber-800 pt-1">Nota: Guardado en sesión local (importa database/schema.sql para persistencia en MySQL).</p>' : ''}
    `;

    const waText = `✨ *Solicitud de Limpieza — Hogar Impecable Mallorca*\n` +
      `🎟️ Código: ${sol.codigo_solicitud}\n` +
      `🧼 Servicio: ${sol.servicio_nombre}\n` +
      `🏡 Vivienda: ${sol.habitaciones} hab. · ${sol.banos} baño(s) (~${sol.horas_estimadas} h)\n` +
      `🔁 Frecuencia: ${freqTxt}\n` +
      (sol.extras_seleccionados ? `➕ Extras: ${sol.extras_seleccionados}\n` : '') +
      `📅 Fecha preferente: ${sol.fecha_preferente} (${franjaTxt})\n` +
      `📍 Zona: ${sol.zona_mallorca}${sol.direccion ? ' · ' + sol.direccion : ''}\n` +
      `👤 Cliente: ${sol.cliente_nombre}\n` +
      `💶 *Estimación inmediata: ${formatEUR(sol.importe_estimado)}*` +
      (sol.notas ? `\n📝 Notas: ${sol.notas}` : '');

    el.btnQuoteWhatsapp.href = `https://wa.me/34600000000?text=${encodeURIComponent(waText)}`;
  }

  async function loadRecentSolicitudes() {
    try {
      const resp = await fetch('api/solicitudes.php', { headers: { Accept: 'application/json' } });
      const data = await resp.json();

      const list = data.db_connected ? (data.solicitudes || []) : state.localFallbackSolicitudes;
      if (!list.length) {
        el.recentSolicitudesList.innerHTML = `
          <p class="p-5 text-sm text-petrol-500">
            ${data.db_connected ? 'Aún no hay solicitudes registradas.' : 'Completa una cotización arriba para verla aparecer aquí al instante (o importa database/schema.sql para cargar solicitudes de ejemplo).'}
          </p>
        `;
        return;
      }

      el.recentSolicitudesList.innerHTML = list.map((s) => `
        <div class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 text-sm hover:bg-aqua-50/40 transition">
          <div class="flex items-center gap-3">
            <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-lg bg-petrol-900 text-mint-300">${escapeHtml(s.codigo_solicitud)}</span>
            <div>
              <p class="font-bold text-petrol-900">${escapeHtml(s.cliente_nombre)} <span class="text-xs font-semibold text-aqua-600">· ${escapeHtml(s.servicio_nombre)}</span></p>
              <p class="text-xs text-petrol-500">📍 ${escapeHtml(s.zona_mallorca)} · ${s.habitaciones} hab. / ${s.banos} baño(s) · 📅 ${escapeHtml(s.fecha_preferente)} (${escapeHtml(s.frecuencia)})</p>
            </div>
          </div>
          <div class="flex items-center gap-2.5">
            <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-mint-50 text-mint-600 border border-mint-200 capitalize">${escapeHtml(s.estado)}</span>
            <span class="font-display text-base font-extrabold text-aqua-600">${formatEUR(s.importe_estimado)}</span>
          </div>
        </div>
      `).join('');
    } catch {
      el.recentSolicitudesList.innerHTML = '<p class="p-5 text-sm text-petrol-500">No se pudieron cargar las solicitudes recientes.</p>';
    }
  }

  function init() {
    // Fecha preferente por defecto: mañana
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    el.inputFecha.min = formatDateISO(new Date());
    el.inputFecha.value = formatDateISO(tomorrow);

    // Navegación pasos
    el.stepPills.forEach((pill) => {
      pill.addEventListener('click', () => goToStep(Number(pill.dataset.gotoStep)));
    });
    document.querySelectorAll('[data-prev-step]').forEach((btn) => {
      btn.addEventListener('click', () => goToStep(Number(btn.dataset.prevStep)));
    });
    el.btnNextStep2.addEventListener('click', () => goToStep(2));
    el.btnNextStep3.addEventListener('click', () => goToStep(3));

    // Contadores habitaciones/baños
    el.btnHabMinus.addEventListener('click', () => {
      state.habitaciones = Math.max(1, state.habitaciones - 1);
      el.valHabitaciones.textContent = String(state.habitaciones);
      updateLiveQuote();
    });
    el.btnHabPlus.addEventListener('click', () => {
      state.habitaciones = Math.min(8, state.habitaciones + 1);
      el.valHabitaciones.textContent = String(state.habitaciones);
      updateLiveQuote();
    });
    el.btnBanoMinus.addEventListener('click', () => {
      state.banos = Math.max(1, state.banos - 1);
      el.valBanos.textContent = String(state.banos);
      updateLiveQuote();
    });
    el.btnBanoPlus.addEventListener('click', () => {
      state.banos = Math.min(6, state.banos + 1);
      el.valBanos.textContent = String(state.banos);
      updateLiveQuote();
    });

    // Frecuencia
    el.freqButtons.forEach((btn) => {
      btn.addEventListener('click', () => setFrecuencia(btn.dataset.freq));
    });

    el.cleaningForm.addEventListener('submit', handleSubmitQuote);
    el.btnNewQuote.addEventListener('click', () => {
      el.cleaningForm.reset();
      el.inputFecha.value = formatDateISO(tomorrow);
      state.selectedExtras.clear();
      renderExtras();
      updateLiveQuote();
      goToStep(1);
    });
    el.btnRefreshSolicitudes.addEventListener('click', loadRecentSolicitudes);

    loadCatalog();
    loadRecentSolicitudes();
  }

  document.addEventListener('DOMContentLoaded', init);
})();
