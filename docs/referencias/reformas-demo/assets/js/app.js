/**
 * Espacios & Suelos Baleares — Galería Antes/Después interactiva + Calculadora y Leads MySQL
 * Usa Fetch API con rutas relativas (compatible con Laragon demos.test/reformas y Hostinger).
 */

(() => {
  'use strict';

  const TIPO_LABELS = {
    cocina:   'Cocina completa',
    integral: 'Reforma integral',
    suelos:   'Suelos especiales (Porcelánico / Microcemento)',
    bano:     'Baño de diseño',
  };

  const GAMA_LABELS = {
    estandar: 'Estándar',
    premium:  'Premium',
    lujo:     'Lujo / Autor',
  };

  // Mismas tarifas que config/db.php para previsualización exacta en tiempo real
  const TARIFAS = {
    cocina:   { estandar: 620, premium: 890,  lujo: 1280, minBase: 6800,  defaultM2: 20 },
    integral: { estandar: 540, premium: 780,  lujo: 1120, minBase: 18500, defaultM2: 85 },
    suelos:   { estandar: 75,  premium: 115,  lujo: 165,  minBase: 1800,  defaultM2: 75 },
    bano:     { estandar: 760, premium: 1080, lujo: 1490, minBase: 4200,  defaultM2: 9 },
  };

  const state = {
    projCategoria: 'all',
    proyectos: [],
    dbConnected: true,

    // Calculadora
    tipo: 'cocina',
    m2: 20,
    gama: 'premium',
    demolicion: true,
    iluminacion: false,
    localFallbackLeads: [],
  };

  const el = {
    dbFallbackBanner: document.getElementById('dbFallbackBanner'),
    dbStatusBadge: document.getElementById('dbStatusBadge'),
    projFilterBtns: document.querySelectorAll('.proj-filter-btn'),
    projectsGrid: document.getElementById('projectsGrid'),

    // Calculadora
    calcTipoBtns: document.querySelectorAll('.calc-tipo-btn'),
    calcGamaBtns: document.querySelectorAll('.calc-gama-btn'),
    calcM2Range: document.getElementById('calcM2Range'),
    calcM2Input: document.getElementById('calcM2Input'),
    chkDemolicion: document.getElementById('chkDemolicion'),
    chkIluminacion: document.getElementById('chkIluminacion'),
    calcPriceRange: document.getElementById('calcPriceRange'),
    calcPlazoBadge: document.getElementById('calcPlazoBadge'),
    calcBreakdownText: document.getElementById('calcBreakdownText'),

    // Lead / Visita
    leadForm: document.getElementById('leadForm'),
    leadNombre: document.getElementById('leadNombre'),
    leadTelefono: document.getElementById('leadTelefono'),
    leadMunicipio: document.getElementById('leadMunicipio'),
    leadEmail: document.getElementById('leadEmail'),
    leadFechaVisita: document.getElementById('leadFechaVisita'),
    leadFranja: document.getElementById('leadFranja'),
    leadNotas: document.getElementById('leadNotas'),
    leadError: document.getElementById('leadError'),
    btnSubmitLead: document.getElementById('btnSubmitLead'),
    leadSuccessBox: document.getElementById('leadSuccessBox'),
    confirmLeadCode: document.getElementById('confirmLeadCode'),
    confirmLeadDetails: document.getElementById('confirmLeadDetails'),
    btnLeadWhatsapp: document.getElementById('btnLeadWhatsapp'),
    btnNewLead: document.getElementById('btnNewLead'),

    // CRM reciente
    recentLeadsList: document.getElementById('recentLeadsList'),
    btnRefreshLeads: document.getElementById('btnRefreshLeads'),
  };

  function formatEURInt(n) {
    return `${new Intl.NumberFormat('es-ES').format(Math.round(Number(n)))}€`;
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
      el.dbStatusBadge.className = 'inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200';
      el.dbStatusBadge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-600 pulse-sand"></span> Conectado en vivo a MySQL';
    } else {
      el.dbFallbackBanner.classList.remove('hidden');
      el.dbStatusBadge.className = 'inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200';
      el.dbStatusBadge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Modo demo sin MySQL';
    }
  }

  // ==================== GALERÍA ANTES / DESPUÉS ====================
  async function loadProyectos() {
    try {
      const resp = await fetch(`api/proyectos.php?categoria=${encodeURIComponent(state.projCategoria)}`, {
        headers: { Accept: 'application/json' },
      });
      const data = await resp.json();
      if (!data.ok) throw new Error(data.error || 'No se pudieron cargar los proyectos.');

      updateConnectionStatus(Boolean(data.db_connected));
      state.proyectos = data.proyectos || [];

      if (data.conteos) {
        el.projFilterBtns.forEach((btn) => {
          const cat = btn.dataset.projCat;
          const count = data.conteos[cat];
          if (typeof count === 'number') {
            const baseLabel = {
              all: 'Todos',
              cocina: '🍳 Cocinas',
              integral: '🏠 Integrales',
              suelos: '🪨 Suelos Especiales',
            }[cat];
            btn.textContent = `${baseLabel} (${count})`;
          }
        });
      }

      renderProjectsGrid();
    } catch (err) {
      el.projectsGrid.innerHTML = `
        <div class="md:col-span-2 rounded-2xl bg-rose-50 border border-rose-200 p-6 text-center text-rose-700">
          <p class="font-bold">Error al cargar proyectos</p>
          <p class="text-xs mt-1">${escapeHtml(err.message)}</p>
        </div>
      `;
    }
  }

  function renderProjectsGrid() {
    if (!state.proyectos.length) {
      el.projectsGrid.innerHTML = '<p class="md:col-span-2 text-center text-sm text-graphite-500 py-8">No hay proyectos en esta categoría.</p>';
      return;
    }

    const catTag = {
      cocina: 'Cocina',
      integral: 'Reforma Integral',
      suelos: 'Suelos Especiales',
    };

    el.projectsGrid.innerHTML = state.proyectos.map((p) => `
      <article class="bg-white rounded-3xl border border-sand-200/90 shadow-xs overflow-hidden flex flex-col justify-between animate-fade-up">
        <div>
          <!-- Comparador visual Antes y Después -->
          <div class="ba-wrapper aspect-[16/10] bg-graphite-900" data-ba-card="${p.id}" style="--ba-pos: 48%;">
            <img
              src="${escapeHtml(p.imagen_despues || '')}"
              alt="Después — ${escapeHtml(p.titulo)}"
              class="w-full h-full object-cover"
              loading="lazy"
            />
            <div class="ba-before-layer">
              <img
                src="${escapeHtml(p.imagen_antes || '')}"
                alt="Antes — ${escapeHtml(p.titulo)}"
                class="w-full h-full object-cover"
                loading="lazy"
              />
            </div>

            <span class="absolute top-3 left-3 z-10 text-[10px] font-extrabold uppercase tracking-wider bg-graphite-950/80 text-white px-2.5 py-1 rounded-full pointer-events-none">Antes</span>
            <span class="absolute top-3 right-3 z-10 text-[10px] font-extrabold uppercase tracking-wider bg-sand-500 text-graphite-950 px-2.5 py-1 rounded-full pointer-events-none">Después</span>

            <div class="ba-divider">
              <div class="ba-handle">◀▶</div>
            </div>
            <input
              type="range"
              min="0"
              max="100"
              value="48"
              aria-label="Comparar Antes y Después de ${escapeHtml(p.titulo)}"
              class="ba-range-input"
            />
          </div>

          <!-- Botones rápidos de comparativa para móvil -->
          <div class="px-5 py-2.5 bg-sand-50 border-b border-sand-200/70 flex items-center justify-between text-[11px]">
            <span class="font-bold text-graphite-700">📍 ${escapeHtml(p.ubicacion)} · ${p.metros_cuadrados} m²</span>
            <div class="inline-flex gap-1">
              <button type="button" data-ba-jump="100" data-target="${p.id}" class="ba-jump-btn px-2 py-0.5 rounded bg-white border border-sand-200 font-bold text-graphite-700 hover:bg-sand-100">Antes</button>
              <button type="button" data-ba-jump="50" data-target="${p.id}" class="ba-jump-btn px-2 py-0.5 rounded bg-white border border-sand-200 font-bold text-graphite-700 hover:bg-sand-100">50/50</button>
              <button type="button" data-ba-jump="0" data-target="${p.id}" class="ba-jump-btn px-2 py-0.5 rounded bg-graphite-900 text-white font-bold">Después</button>
            </div>
          </div>

          <!-- Detalles del proyecto -->
          <div class="p-5">
            <div class="flex flex-wrap items-center gap-1.5 mb-2">
              <span class="text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-graphite-900 text-white">${catTag[p.categoria] || p.categoria}</span>
              <span class="text-[10px] font-bold uppercase px-2.5 py-0.5 rounded-full bg-sand-100 text-sand-700 border border-sand-200">Gama ${GAMA_LABELS[p.gama] || p.gama}</span>
              <span class="text-[10px] font-semibold text-graphite-500 ml-auto">⏱ ${p.duracion_semanas} sem.</span>
            </div>

            <h3 class="font-arch text-lg font-bold text-graphite-900 leading-snug">${escapeHtml(p.titulo)}</h3>

            <div class="mt-3 grid sm:grid-cols-2 gap-2.5 text-xs">
              <div class="rounded-xl bg-slate-50 border border-slate-200 p-2.5">
                <p class="font-bold text-graphite-700 mb-0.5">Antes</p>
                <p class="text-graphite-500 leading-relaxed">${escapeHtml(p.descripcion_antes)}</p>
              </div>
              <div class="rounded-xl bg-sand-50 border border-sand-200 p-2.5">
                <p class="font-bold text-sand-700 mb-0.5">Después</p>
                <p class="text-graphite-700 leading-relaxed">${escapeHtml(p.descripcion_despues)}</p>
              </div>
            </div>

            ${p.materiales_clave ? `<p class="text-[11px] font-semibold text-sand-700 mt-3">Materiales: ${escapeHtml(p.materiales_clave)}</p>` : ''}
          </div>
        </div>

        <div class="px-5 pb-5">
          <button
            type="button"
            data-preset-tipo="${p.categoria}"
            data-preset-m2="${p.metros_cuadrados}"
            data-preset-gama="${p.gama}"
            class="preset-calc-btn w-full py-2.5 rounded-xl bg-sand-100 hover:bg-graphite-900 hover:text-white text-graphite-900 font-bold text-xs transition"
          >
            Calcular un proyecto similar (${p.metros_cuadrados} m²) →
          </button>
        </div>
      </article>
    `).join('');

    // Enlazar sliders Antes/Después
    el.projectsGrid.querySelectorAll('.ba-wrapper').forEach((wrap) => {
      const range = wrap.querySelector('.ba-range-input');
      if (!range) return;
      range.addEventListener('input', () => {
        wrap.style.setProperty('--ba-pos', `${range.value}%`);
      });
    });

    // Enlazar botones rápidos Antes / 50-50 / Después
    el.projectsGrid.querySelectorAll('.ba-jump-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const cardId = btn.dataset.target;
        const val = btn.dataset.baJump;
        const wrap = el.projectsGrid.querySelector(`.ba-wrapper[data-ba-card="${cardId}"]`);
        if (!wrap) return;
        wrap.style.setProperty('--ba-pos', `${val}%`);
        const range = wrap.querySelector('.ba-range-input');
        if (range) range.value = val;
      });
    });

    // Botón "Calcular proyecto similar"
    el.projectsGrid.querySelectorAll('.preset-calc-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        setCalcTipo(btn.dataset.presetTipo, false);
        setCalcM2(Number(btn.dataset.presetM2));
        setCalcGama(btn.dataset.presetGama);
        document.getElementById('calculadora')?.scrollIntoView({ behavior: 'smooth' });
      });
    });
  }

  // ==================== CALCULADORA EN TIEMPO REAL ====================
  function computeEstimate() {
    const cfg = TARIFAS[state.tipo] || TARIFAS.cocina;
    const precioM2 = cfg[state.gama] || cfg.premium;
    let base = Math.max(cfg.minBase, state.m2 * precioM2);

    if (state.demolicion) base += Math.max(750, state.m2 * 38);
    if (state.iluminacion) base += Math.max(650, state.m2 * 32);

    const min = Math.round((base * 0.92) / 50) * 50;
    const max = Math.round((base * 1.08) / 50) * 50;

    let plazo = '3 – 4 semanas';
    if (state.tipo === 'suelos') plazo = state.m2 > 90 ? '2 – 3 semanas' : '1 – 2 semanas';
    else if (state.tipo === 'bano') plazo = '2 – 3 semanas';
    else if (state.tipo === 'integral') plazo = state.m2 > 110 ? '10 – 14 semanas' : '6 – 10 semanas';

    el.calcPriceRange.textContent = `${formatEURInt(min)} – ${formatEURInt(max)}`;
    el.calcPlazoBadge.textContent = plazo;
    el.calcBreakdownText.textContent = `${TIPO_LABELS[state.tipo]} · ${state.m2} m² · Gama ${GAMA_LABELS[state.gama]} · ~${precioM2} €/m² ref.`;
  }

  function setCalcTipo(tipo, applyDefaultM2 = true) {
    state.tipo = tipo;
    el.calcTipoBtns.forEach((btn) => {
      const active = btn.dataset.tipo === tipo;
      btn.className = active
        ? 'calc-tipo-btn p-3 rounded-xl border text-left transition bg-sand-500 border-sand-300 text-graphite-950 font-bold'
        : 'calc-tipo-btn p-3 rounded-xl border text-left transition bg-graphite-900 border-white/10 text-slate-200 hover:border-sand-500';
    });
    if (applyDefaultM2 && TARIFAS[tipo]) {
      setCalcM2(TARIFAS[tipo].defaultM2);
    } else {
      computeEstimate();
    }
  }

  function setCalcM2(val) {
    const clamped = Math.max(4, Math.min(350, Number(val) || 20));
    state.m2 = clamped;
    el.calcM2Input.value = String(clamped);
    el.calcM2Range.value = String(Math.min(250, clamped));
    computeEstimate();
  }

  function setCalcGama(gama) {
    state.gama = gama;
    el.calcGamaBtns.forEach((btn) => {
      const active = btn.dataset.gama === gama;
      btn.className = active
        ? 'calc-gama-btn p-3.5 rounded-xl border text-left transition bg-sand-500 border-sand-300 text-graphite-950 font-bold'
        : 'calc-gama-btn p-3.5 rounded-xl border text-left transition bg-graphite-900 border-white/10 text-slate-200 hover:border-sand-500';
      const sub = btn.querySelector('span:last-child');
      if (sub) {
        sub.className = active ? 'block text-[11px] text-graphite-900/80 mt-0.5' : 'block text-[11px] text-slate-400 mt-0.5';
      }
    });
    computeEstimate();
  }

  // ==================== ENVÍO DE LEAD Y VISITA TÉCNICA ====================
  async function handleLeadSubmit(e) {
    e.preventDefault();

    const payload = {
      tipo_reforma: state.tipo,
      metros_cuadrados: state.m2,
      gama_acabado: state.gama,
      incluye_demolicion: state.demolicion,
      incluye_iluminacion: state.iluminacion,
      cliente_nombre: el.leadNombre.value.trim(),
      cliente_telefono: el.leadTelefono.value.trim(),
      cliente_email: el.leadEmail.value.trim(),
      municipio: el.leadMunicipio.value,
      fecha_visita: el.leadFechaVisita.value,
      franja_visita: el.leadFranja.value,
      notas: el.leadNotas.value.trim(),
    };

    el.leadError.classList.add('hidden');
    el.btnSubmitLead.disabled = true;
    el.btnSubmitLead.textContent = 'Guardando solicitud...';

    try {
      const resp = await fetch('api/presupuestos.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(payload),
      });
      const data = await resp.json();

      if (!resp.ok || !data.ok) {
        throw new Error(data.error || 'No se pudo registrar la solicitud.');
      }

      const sol = data.solicitud;
      if (data.fallback) {
        state.localFallbackLeads.unshift({ ...sol, creado: 'Ahora' });
      }

      showLeadConfirmation(sol, Boolean(data.fallback));
      loadRecentLeads();
    } catch (err) {
      el.leadError.textContent = err.message;
      el.leadError.classList.remove('hidden');
    } finally {
      el.btnSubmitLead.disabled = false;
      el.btnSubmitLead.textContent = 'Solicitar presupuesto y agendar visita';
    }
  }

  function showLeadConfirmation(sol, isFallback) {
    el.leadForm.classList.add('hidden');
    el.leadSuccessBox.classList.remove('hidden');

    el.confirmLeadCode.textContent = sol.codigo_solicitud;
    const franjaLabel = sol.franja_visita === 'tarde' ? 'Tarde (16:00–19:30)' : 'Mañana (09:30–13:30)';

    el.confirmLeadDetails.innerHTML = `
      <div class="flex justify-between gap-2"><span class="text-graphite-500">Proyecto:</span><strong class="text-graphite-900 text-right">${escapeHtml(TIPO_LABELS[sol.tipo_reforma] || sol.tipo_reforma)} (${sol.metros_cuadrados} m²)</strong></div>
      <div class="flex justify-between gap-2"><span class="text-graphite-500">Acabado:</span><strong class="text-graphite-900">Gama ${escapeHtml(GAMA_LABELS[sol.gama_acabado] || sol.gama_acabado)}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-graphite-500">Estimación:</span><strong class="text-sand-700">${formatEURInt(sol.presupuesto_min)} – ${formatEURInt(sol.presupuesto_max)}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-graphite-500">Ubicación:</span><strong class="text-graphite-900">${escapeHtml(sol.municipio)}</strong></div>
      ${sol.fecha_visita ? `<div class="flex justify-between gap-2"><span class="text-graphite-500">Visita técnica:</span><strong class="text-graphite-900">${escapeHtml(sol.fecha_visita)} · ${franjaLabel}</strong></div>` : ''}
      ${isFallback ? '<p class="text-[11px] text-amber-800 pt-1">Nota: Guardado en sesión local (importa database/schema.sql para persistencia en MySQL).</p>' : ''}
    `;

    const waText = `🏗️ *Solicitud de Presupuesto — Espacios & Suelos Baleares*\n` +
      `🎟️ Ref: ${sol.codigo_solicitud}\n` +
      `📐 Obra: ${TIPO_LABELS[sol.tipo_reforma] || sol.tipo_reforma} · ${sol.metros_cuadrados} m²\n` +
      `✨ Acabado: Gama ${GAMA_LABELS[sol.gama_acabado] || sol.gama_acabado}\n` +
      `💶 Horquilla orientativa: ${formatEURInt(sol.presupuesto_min)} – ${formatEURInt(sol.presupuesto_max)}\n` +
      `👤 Cliente: ${sol.cliente_nombre} (${sol.municipio})\n` +
      (sol.fecha_visita ? `📅 Visita técnica preferente: ${sol.fecha_visita} (${franjaLabel})\n` : '') +
      (sol.notas ? `📝 Detalles: ${sol.notas}` : '');

    el.btnLeadWhatsapp.href = `https://wa.me/34600000000?text=${encodeURIComponent(waText)}`;
  }

  async function loadRecentLeads() {
    try {
      const resp = await fetch('api/presupuestos.php', { headers: { Accept: 'application/json' } });
      const data = await resp.json();

      const list = data.db_connected ? (data.solicitudes || []) : state.localFallbackLeads;
      if (!list.length) {
        el.recentLeadsList.innerHTML = `
          <p class="p-5 text-sm text-graphite-500">
            ${data.db_connected ? 'Aún no hay solicitudes registradas.' : 'Envía un presupuesto desde la calculadora para verlo aparecer aquí al instante (o importa database/schema.sql para ver leads de ejemplo).'}
          </p>
        `;
        return;
      }

      el.recentLeadsList.innerHTML = list.map((s) => `
        <div class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 text-sm hover:bg-sand-50/70 transition">
          <div class="flex items-center gap-3">
            <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-lg bg-graphite-900 text-sand-300">${escapeHtml(s.codigo_solicitud)}</span>
            <div>
              <p class="font-bold text-graphite-900">${escapeHtml(s.cliente_nombre)} <span class="text-xs font-semibold text-sand-700">· ${escapeHtml(TIPO_LABELS[s.tipo_reforma] || s.tipo_reforma)} (${s.metros_cuadrados} m²)</span></p>
              <p class="text-xs text-graphite-500">📍 ${escapeHtml(s.municipio)} · Gama ${escapeHtml(GAMA_LABELS[s.gama_acabado] || s.gama_acabado)}${s.fecha_visita ? ` · Visita: ${escapeHtml(s.fecha_visita)}` : ''}</p>
            </div>
          </div>
          <div class="text-right">
            <span class="font-arch font-extrabold text-graphite-900 block">${formatEURInt(s.presupuesto_min)} – ${formatEURInt(s.presupuesto_max)}</span>
            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">${escapeHtml(s.estado.replace('_', ' '))}</span>
          </div>
        </div>
      `).join('');
    } catch {
      el.recentLeadsList.innerHTML = '<p class="p-5 text-sm text-graphite-500">No se pudieron cargar las solicitudes recientes.</p>';
    }
  }

  function init() {
    // Fecha por defecto de visita: dentro de 2 días
    const defaultDate = new Date();
    defaultDate.setDate(defaultDate.getDate() + 2);
    el.leadFechaVisita.min = formatDateISO(new Date());
    el.leadFechaVisita.value = formatDateISO(defaultDate);

    // Filtros galería
    el.projFilterBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        state.projCategoria = btn.dataset.projCat;
        el.projFilterBtns.forEach((b) => {
          const active = b.dataset.projCat === state.projCategoria;
          b.className = active
            ? 'proj-filter-btn px-3.5 py-2 rounded-xl text-xs font-bold bg-graphite-900 text-white transition'
            : 'proj-filter-btn px-3.5 py-2 rounded-xl text-xs font-bold text-graphite-700 hover:bg-white transition';
        });
        loadProyectos();
      });
    });

    // Controles calculadora
    el.calcTipoBtns.forEach((btn) => {
      btn.addEventListener('click', () => setCalcTipo(btn.dataset.tipo, true));
    });
    el.calcGamaBtns.forEach((btn) => {
      btn.addEventListener('click', () => setCalcGama(btn.dataset.gama));
    });
    el.calcM2Range.addEventListener('input', (e) => setCalcM2(e.target.value));
    el.calcM2Input.addEventListener('input', (e) => setCalcM2(e.target.value));
    el.chkDemolicion.addEventListener('change', (e) => {
      state.demolicion = e.target.checked;
      computeEstimate();
    });
    el.chkIluminacion.addEventListener('change', (e) => {
      state.iluminacion = e.target.checked;
      computeEstimate();
    });

    el.leadForm.addEventListener('submit', handleLeadSubmit);
    el.btnNewLead.addEventListener('click', () => {
      el.leadForm.reset();
      el.leadFechaVisita.value = formatDateISO(defaultDate);
      el.leadSuccessBox.classList.add('hidden');
      el.leadForm.classList.remove('hidden');
    });
    el.btnRefreshLeads.addEventListener('click', loadRecentLeads);

    computeEstimate();
    loadProyectos();
    loadRecentLeads();
  }

  document.addEventListener('DOMContentLoaded', init);
})();
