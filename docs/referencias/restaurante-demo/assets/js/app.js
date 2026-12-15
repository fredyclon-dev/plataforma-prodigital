/**
 * Brasa & Mar Palma — Carta digital QR con filtros de alérgenos, generador QR y reservas MySQL
 * Usa Fetch API con rutas relativas (compatible con Laragon demos.test/restaurante y Hostinger).
 */

(() => {
  'use strict';

  const ALERGENO_LABELS = {
    gluten:       '🌾 Gluten',
    lacteos:      '🥛 Lácteos',
    huevos:       '🥚 Huevos',
    pescado:      '🐟 Pescado',
    moluscos:     '🐙 Moluscos',
    crustaceos:   '🦐 Crustáceos',
    frutos_secos: '🥜 Frutos secos',
    sulfitos:     '🍷 Sulfitos',
  };

  const TURNOS_COMIDA = ['13:00', '13:30', '14:00', '14:30', '15:00'];
  const TURNOS_CENA   = ['20:00', '20:30', '21:00', '21:30', '22:00'];

  const state = {
    categoria: 'all',
    vegetariano: false,
    sinGluten: false,
    excluirAlergenos: new Set(),
    q: '',
    categorias: [],
    platos: [],
    dbConnected: true,
    searchTimer: null,

    // Estado de reserva de mesa
    resFecha: formatDateISO(new Date()),
    resComensales: 2,
    resZona: 'terraza',
    resHora: '21:00',
    maxAforo: 36,
    ocupacion: {},
    localFallbackReservas: [],
  };

  const el = {
    dbFallbackBanner: document.getElementById('dbFallbackBanner'),
    dbStatusBadge: document.getElementById('dbStatusBadge'),
    tableNumberBadge: document.getElementById('tableNumberBadge'),

    // Carta
    categoryTabs: document.getElementById('categoryTabs'),
    dishSearch: document.getElementById('dishSearch'),
    toggleVegetariano: document.getElementById('toggleVegetariano'),
    toggleSinGluten: document.getElementById('toggleSinGluten'),
    alergenoButtons: document.querySelectorAll('.alergeno-btn'),
    btnResetFilters: document.getElementById('btnResetFilters'),
    dishesCounter: document.getElementById('dishesCounter'),
    dishesContainer: document.getElementById('dishesContainer'),

    // QR Modal
    qrModalOverlay: document.getElementById('qrModalOverlay'),
    btnOpenQrHeader: document.getElementById('btnOpenQrHeader'),
    btnOpenQrHero: document.getElementById('btnOpenQrHero'),
    btnOpenQrMenu: document.getElementById('btnOpenQrMenu'),
    btnCloseQrModal: document.getElementById('btnCloseQrModal'),
    qrMesaInput: document.getElementById('qrMesaInput'),
    qrCanvas: document.getElementById('qrCanvas'),
    qrFallbackImg: document.getElementById('qrFallbackImg'),
    qrCardMesaLabel: document.getElementById('qrCardMesaLabel'),
    qrUrlPreview: document.getElementById('qrUrlPreview'),
    btnPrintQr: document.getElementById('btnPrintQr'),
    btnDownloadQr: document.getElementById('btnDownloadQr'),

    // Reservas de mesa
    reservationForm: document.getElementById('reservationForm'),
    resDatePicker: document.getElementById('resDatePicker'),
    resDateStrip: document.getElementById('resDateStrip'),
    guestButtons: document.querySelectorAll('.guest-btn'),
    zonaButtons: document.querySelectorAll('.zona-btn'),
    turnosGrid: document.getElementById('turnosGrid'),
    resNombre: document.getElementById('resNombre'),
    resTelefono: document.getElementById('resTelefono'),
    resEmail: document.getElementById('resEmail'),
    resNotas: document.getElementById('resNotas'),
    resError: document.getElementById('resError'),
    btnSubmitRes: document.getElementById('btnSubmitRes'),
    resSuccessBox: document.getElementById('resSuccessBox'),
    confirmResCode: document.getElementById('confirmResCode'),
    confirmResDetails: document.getElementById('confirmResDetails'),
    btnResWhatsapp: document.getElementById('btnResWhatsapp'),
    btnNewRes: document.getElementById('btnNewRes'),
    recentResList: document.getElementById('recentResList'),
    btnRefreshRes: document.getElementById('btnRefreshRes'),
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

  function formatEUR(amount) {
    return `${Number(amount).toFixed(2).replace('.', ',')}€`;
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
      el.dbStatusBadge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-600 pulse-soft"></span> Conectado en vivo a MySQL';
    } else {
      el.dbFallbackBanner.classList.remove('hidden');
      el.dbStatusBadge.className = 'inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200';
      el.dbStatusBadge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Modo demo sin MySQL';
    }
  }

  // Detecta si el comensal escaneó un QR con ?mesa=...
  function detectTableFromQuery() {
    const params = new URLSearchParams(window.location.search);
    const mesa = params.get('mesa');
    if (mesa && mesa.trim() !== '') {
      el.tableNumberBadge.textContent = `📍 ${mesa.trim()}`;
      el.tableNumberBadge.classList.remove('hidden');
    }
  }

  // Cargar carta digital desde api/carta.php
  async function loadCarta(initialLoad = false) {
    const params = new URLSearchParams();
    if (state.categoria !== 'all') params.set('categoria', state.categoria);
    if (state.vegetariano) params.set('vegetariano', '1');
    if (state.sinGluten) params.set('sin_gluten', '1');
    if (state.excluirAlergenos.size > 0) params.set('excluir', Array.from(state.excluirAlergenos).join(','));
    if (state.q.trim() !== '') params.set('q', state.q.trim());

    const hasActiveFilters = state.vegetariano || state.sinGluten || state.excluirAlergenos.size > 0 || state.q.trim() !== '';
    el.btnResetFilters.classList.toggle('hidden', !hasActiveFilters);

    try {
      const resp = await fetch(`api/carta.php?${params.toString()}`, {
        headers: { Accept: 'application/json' },
      });
      const data = await resp.json();
      if (!data.ok) throw new Error(data.error || 'No se pudo cargar la carta.');

      updateConnectionStatus(Boolean(data.db_connected));
      state.platos = data.platos || [];

      if (initialLoad) {
        state.categorias = data.categorias || [];
        renderCategoryTabs();
      }

      renderDishes();
    } catch (err) {
      el.dishesContainer.innerHTML = `
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-6 text-center text-rose-700">
          <p class="font-bold">Error al cargar la carta</p>
          <p class="text-xs mt-1">${escapeHtml(err.message)}</p>
        </div>
      `;
    }
  }

  function renderCategoryTabs() {
    const totalAll = state.categorias.reduce((acc, c) => acc + Number(c.total_platos || 0), 0);
    const tabs = [
      `<button type="button" data-cat="all" role="tab" class="cat-tab shrink-0 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition ${
        state.categoria === 'all' ? 'bg-charcoal-900 text-gold-300 shadow-xs' : 'bg-bone-50 text-charcoal-700 border border-bone-200 hover:bg-bone-100'
      }">Toda la carta (${totalAll})</button>`,
      ...state.categorias.map((c) => `
        <button type="button" data-cat="${escapeHtml(c.slug)}" role="tab" class="cat-tab shrink-0 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition ${
          state.categoria === c.slug ? 'bg-charcoal-900 text-gold-300 shadow-xs' : 'bg-bone-50 text-charcoal-700 border border-bone-200 hover:bg-bone-100'
        }">
          ${escapeHtml(c.icono || '')} ${escapeHtml(c.nombre)}
        </button>
      `),
    ];

    el.categoryTabs.innerHTML = tabs.join('');
    el.categoryTabs.querySelectorAll('.cat-tab').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.categoria = btn.dataset.cat;
        renderCategoryTabs();
        loadCarta(false);
      });
    });
  }

  function renderDishes() {
    const count = state.platos.length;
    el.dishesCounter.textContent = count === 1
      ? '1 plato disponible con tus filtros'
      : `${count} platos disponibles en carta`;

    if (!count) {
      el.dishesContainer.innerHTML = `
        <div class="bg-white border border-bone-200 rounded-3xl p-10 text-center">
          <p class="font-editorial text-2xl font-bold text-charcoal-900">No hay platos con esa combinación de filtros</p>
          <p class="text-sm text-charcoal-700/70 mt-1">Prueba desactivando algún alérgeno o vuelve a ver toda la carta.</p>
        </div>
      `;
      return;
    }

    // Agrupar por categoría para lectura rápida tipo carta real
    const groups = new Map();
    state.platos.forEach((p) => {
      if (!groups.has(p.categoria_nombre)) {
        groups.set(p.categoria_nombre, []);
      }
      groups.get(p.categoria_nombre).push(p);
    });

    const html = [];
    groups.forEach((items, catName) => {
      const cards = items.map((p) => {
        const alergenosBadges = (p.alergenos || []).map((al) => `
          <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-bone-100 text-charcoal-700 border border-bone-200">
            ${escapeHtml(ALERGENO_LABELS[al] || al)}
          </span>
        `).join('');

        return `
          <article class="bg-white rounded-2xl border border-bone-200/90 p-4 sm:p-5 shadow-xs hover:border-gold-500/60 transition flex flex-col justify-between gap-3 animate-fade-soft">
            <div>
              <div class="flex items-start justify-between gap-3">
                <h4 class="font-bold text-charcoal-900 text-base leading-snug">
                  ${escapeHtml(p.nombre)}
                </h4>
                <span class="font-editorial text-2xl font-bold text-gold-600 shrink-0 leading-none">${formatEUR(p.precio)}</span>
              </div>
              <p class="text-xs sm:text-sm text-charcoal-700/80 mt-1.5 leading-relaxed">${escapeHtml(p.descripcion)}</p>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-bone-100">
              ${p.recomendado ? '<span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-charcoal-900 text-gold-300">★ Chef</span>' : ''}
              ${p.vegetariano ? '<span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">🌿 Vegetariano</span>' : ''}
              ${p.sin_gluten ? '<span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200">🌾 Sin Gluten</span>' : ''}
              ${alergenosBadges || '<span class="text-[10px] font-semibold text-emerald-700">Sin alérgenos declarados</span>'}
            </div>
          </article>
        `;
      }).join('');

      html.push(`
        <div>
          <div class="flex items-center gap-3 mb-3.5">
            <h3 class="font-editorial text-2xl sm:text-3xl font-bold text-charcoal-900">${escapeHtml(catName)}</h3>
            <span class="h-px flex-1 bg-bone-200"></span>
            <span class="text-xs font-bold text-gold-600">${items.length}</span>
          </div>
          <div class="grid md:grid-cols-2 gap-4">
            ${cards}
          </div>
        </div>
      `);
    });

    el.dishesContainer.innerHTML = html.join('');
  }

  // ==================== GENERADOR VISUAL DE QR ====================
  function getMenuQrUrl() {
    const base = window.location.href.split('#')[0].split('?')[0];
    const mesa = el.qrMesaInput.value.trim();
    return mesa ? `${base}?mesa=${encodeURIComponent(mesa)}#carta` : `${base}#carta`;
  }

  function renderQrCode() {
    const targetUrl = getMenuQrUrl();
    const mesa = el.qrMesaInput.value.trim();
    el.qrCardMesaLabel.textContent = mesa ? `${mesa} · Escanea la carta` : 'Escanea para ver la carta';
    el.qrUrlPreview.textContent = targetUrl;

    if (typeof window.QRCode !== 'undefined' && typeof window.QRCode.toCanvas === 'function') {
      el.qrCanvas.classList.remove('hidden');
      el.qrFallbackImg.classList.add('hidden');
      window.QRCode.toCanvas(
        el.qrCanvas,
        targetUrl,
        {
          width: 200,
          margin: 1,
          color: { dark: '#141417', light: '#FFFFFF' },
        },
        () => {}
      );
    } else {
      // Fallback visual vía API QR estándar si el CDN no cargó
      el.qrCanvas.classList.add('hidden');
      el.qrFallbackImg.classList.remove('hidden');
      el.qrFallbackImg.src = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(targetUrl)}`;
    }
  }

  function openQrModal() {
    renderQrCode();
    el.qrModalOverlay.classList.remove('hidden');
    el.qrModalOverlay.classList.add('flex');
    document.body.classList.add('overflow-hidden');
  }

  function closeQrModal() {
    el.qrModalOverlay.classList.add('hidden');
    el.qrModalOverlay.classList.remove('flex');
    document.body.classList.remove('overflow-hidden');
  }

  function downloadQrPng() {
    if (!el.qrCanvas.classList.contains('hidden')) {
      const link = document.createElement('a');
      const slugMesa = el.qrMesaInput.value.trim().toLowerCase().replace(/[^a-z0-9]+/g, '-') || 'carta';
      link.download = `qr-brasa-y-mar-${slugMesa}.png`;
      link.href = el.qrCanvas.toDataURL('image/png');
      link.click();
    } else {
      window.open(el.qrFallbackImg.src, '_blank', 'noopener');
    }
  }

  // ==================== RESERVAS DE MESA ====================
  function renderResDateStrip() {
    const today = new Date();
    el.resDatePicker.min = formatDateISO(today);
    el.resDatePicker.value = state.resFecha;

    const chips = [];
    for (let i = 0; i < 7; i++) {
      const d = new Date(today);
      d.setDate(today.getDate() + i);
      const iso = formatDateISO(d);
      const selected = iso === state.resFecha;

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
          data-res-date="${iso}"
          class="res-date-chip shrink-0 flex flex-col items-center justify-center min-w-[68px] px-2.5 py-2 rounded-xl border transition ${
            selected
              ? 'bg-gold-500 border-gold-400 text-charcoal-950 font-bold'
              : 'bg-charcoal-800 border-white/10 text-bone-100 hover:border-gold-500/60'
          }"
        >
          <span class="text-[10px] uppercase ${selected ? 'text-charcoal-950/80' : 'text-bone-200/60'}">${label}</span>
          <span class="font-editorial text-xl font-bold leading-tight">${dayNum}</span>
          <span class="text-[10px] capitalize ${selected ? 'text-charcoal-950/80' : 'text-bone-200/60'}">${month}</span>
        </button>
      `);
    }

    el.resDateStrip.innerHTML = chips.join('');
    el.resDateStrip.querySelectorAll('.res-date-chip').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.resFecha = btn.dataset.resDate;
        renderResDateStrip();
        loadReservas();
      });
    });
  }

  function renderTurnosGrid() {
    const renderBlock = (title, icon, horas) => {
      const btns = horas.map((hora) => {
        const key = `${state.resZona}_${hora}`;
        const ocupados = Number(state.ocupacion[key] || 0);
        const libres = Math.max(0, state.maxAforo - ocupados);
        const lleno = libres < state.resComensales;
        const selected = state.resHora === hora && !lleno;

        if (lleno) {
          return `
            <button type="button" disabled class="py-2 px-2 rounded-xl border border-rose-500/30 bg-rose-500/10 text-rose-300/70 text-xs font-bold cursor-not-allowed line-through">
              ${hora}
            </button>
          `;
        }

        return `
          <button
            type="button"
            data-hora="${hora}"
            class="turno-btn py-2 px-2 rounded-xl border text-xs sm:text-sm font-bold transition ${
              selected
                ? 'bg-gold-500 border-gold-400 text-charcoal-950'
                : 'bg-charcoal-800 border-white/10 text-bone-100 hover:border-gold-500'
            }"
          >
            ${hora}
          </button>
        `;
      }).join('');

      return `
        <div>
          <p class="text-[11px] font-semibold text-bone-200/70 mb-1.5">${icon} ${title}</p>
          <div class="grid grid-cols-5 gap-2">${btns}</div>
        </div>
      `;
    };

    el.turnosGrid.innerHTML =
      renderBlock('Comidas (13:00 – 15:00)', '☀️', TURNOS_COMIDA) +
      renderBlock('Cenas (20:00 – 22:00)', '🌙', TURNOS_CENA);

    el.turnosGrid.querySelectorAll('.turno-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.resHora = btn.dataset.hora;
        renderTurnosGrid();
      });
    });
  }

  async function loadReservas() {
    try {
      const resp = await fetch(`api/reservas.php?fecha=${encodeURIComponent(state.resFecha)}`, {
        headers: { Accept: 'application/json' },
      });
      const data = await resp.json();

      state.maxAforo = Number(data.max_aforo || 36);
      state.ocupacion = data.ocupacion || {};

      // En modo fallback sumar reservas hechas en esta sesión
      if (!data.db_connected && state.localFallbackReservas.length > 0) {
        state.localFallbackReservas.forEach((r) => {
          if (r.fecha === state.resFecha) {
            const k = `${r.zona}_${r.hora}`;
            state.ocupacion[k] = Number(state.ocupacion[k] || 0) + Number(r.comensales);
          }
        });
      }

      renderTurnosGrid();

      const list = data.db_connected ? (data.reservas || []) : state.localFallbackReservas;
      if (!list.length) {
        el.recentResList.innerHTML = `
          <p class="p-5 text-sm text-bone-200/60">
            ${data.db_connected ? 'Aún no hay reservas registradas.' : 'Confirma una mesa a la izquierda para verla aparecer aquí al instante (o importa database/schema.sql para ver reservas de ejemplo).'}
          </p>
        `;
        return;
      }

      el.recentResList.innerHTML = list.map((r) => `
        <div class="px-5 py-3.5 flex items-center justify-between gap-3 text-sm hover:bg-white/[0.03] transition">
          <div>
            <div class="flex items-center gap-2">
              <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-gold-500/20 text-gold-300 border border-gold-500/30">${escapeHtml(r.codigo_reserva)}</span>
              <span class="font-bold text-white">${escapeHtml(r.cliente_nombre)}</span>
            </div>
            <p class="text-xs text-bone-200/70 mt-1">
              📅 ${escapeHtml(r.fecha)} · 🕒 ${escapeHtml(r.hora)} · ${r.zona === 'terraza' ? '🌴 Terraza' : '🕯️ Interior'}
            </p>
            ${r.alergias_notas ? `<p class="text-[11px] text-gold-300/90 mt-0.5">Nota: ${escapeHtml(r.alergias_notas)}</p>` : ''}
          </div>
          <span class="shrink-0 font-editorial text-xl font-bold text-gold-400">${r.comensales} pax</span>
        </div>
      `).join('');
    } catch {
      el.recentResList.innerHTML = '<p class="p-5 text-sm text-bone-200/60">No se pudo cargar el libro de reservas.</p>';
    }
  }

  async function handleReservationSubmit(e) {
    e.preventDefault();

    const payload = {
      fecha: state.resFecha,
      hora: state.resHora,
      comensales: state.resComensales,
      zona: state.resZona,
      cliente_nombre: el.resNombre.value.trim(),
      cliente_telefono: el.resTelefono.value.trim(),
      cliente_email: el.resEmail.value.trim(),
      alergias_notas: el.resNotas.value.trim(),
    };

    el.resError.classList.add('hidden');
    el.btnSubmitRes.disabled = true;
    el.btnSubmitRes.textContent = 'Confirmando mesa...';

    try {
      const resp = await fetch('api/reservas.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(payload),
      });
      const data = await resp.json();

      if (!resp.ok || !data.ok) {
        throw new Error(data.error || 'No se pudo confirmar la reserva.');
      }

      const res = data.reserva;
      if (data.fallback) {
        state.localFallbackReservas.unshift(res);
      }

      showReservationConfirmation(res, Boolean(data.fallback));
      loadReservas();
    } catch (err) {
      el.resError.textContent = err.message;
      el.resError.classList.remove('hidden');
    } finally {
      el.btnSubmitRes.disabled = false;
      el.btnSubmitRes.textContent = 'Confirmar reserva de mesa';
    }
  }

  function showReservationConfirmation(res, isFallback) {
    el.reservationForm.classList.add('hidden');
    el.resSuccessBox.classList.remove('hidden');

    el.confirmResCode.textContent = res.codigo_reserva;
    el.confirmResDetails.innerHTML = `
      <div class="flex justify-between gap-2"><span class="text-bone-200/60">Fecha:</span><strong class="text-white capitalize">${escapeHtml(formatDateHuman(res.fecha))}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-bone-200/60">Turno:</span><strong class="text-gold-400">${escapeHtml(res.hora)} h</strong></div>
      <div class="flex justify-between gap-2"><span class="text-bone-200/60">Mesa:</span><strong class="text-white">${res.comensales} personas · ${res.zona === 'terraza' ? '🌴 Terraza' : '🕯️ Salón Interior'}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-bone-200/60">Titular:</span><strong class="text-white">${escapeHtml(res.cliente_nombre)}</strong></div>
      ${res.alergias_notas ? `<div class="flex justify-between gap-2"><span class="text-bone-200/60">Notas:</span><span class="text-gold-300 text-xs">${escapeHtml(res.alergias_notas)}</span></div>` : ''}
      ${isFallback ? '<p class="text-[11px] text-amber-300 pt-1">Nota: Guardado en sesión local (importa database/schema.sql para persistencia en MySQL).</p>' : ''}
    `;

    const waText = `🍽️ *Reserva Confirmada — Brasa & Mar Palma*\n` +
      `📅 ${formatDateHuman(res.fecha)} a las ${res.hora} h\n` +
      `👥 ${res.comensales} comensales (${res.zona === 'terraza' ? 'Terraza' : 'Salón Interior'})\n` +
      `👤 A nombre de: ${res.cliente_nombre}\n` +
      `🎟️ Código: ${res.codigo_reserva}\n` +
      (res.alergias_notas ? `📝 Notas/Alergias: ${res.alergias_notas}\n` : '') +
      `📍 Plaça de la Drassana, 11 · La Lonja, Palma`;

    el.btnResWhatsapp.href = `https://wa.me/?text=${encodeURIComponent(waText)}`;
  }

  function init() {
    detectTableFromQuery();

    // Buscador de platos
    el.dishSearch.addEventListener('input', (e) => {
      state.q = e.target.value;
      clearTimeout(state.searchTimer);
      state.searchTimer = setTimeout(() => loadCarta(false), 200);
    });

    // Toggles Vegetariano y Sin Gluten
    el.toggleVegetariano.addEventListener('click', () => {
      state.vegetariano = !state.vegetariano;
      el.toggleVegetariano.className = state.vegetariano
        ? 'diet-toggle inline-flex items-center gap-1.5 text-xs font-bold px-3 py-2 rounded-xl border border-emerald-600 bg-emerald-600 text-white transition'
        : 'diet-toggle inline-flex items-center gap-1.5 text-xs font-bold px-3 py-2 rounded-xl border border-bone-200 bg-bone-50 text-charcoal-900 hover:border-emerald-500 transition';
      loadCarta(false);
    });

    el.toggleSinGluten.addEventListener('click', () => {
      state.sinGluten = !state.sinGluten;
      el.toggleSinGluten.className = state.sinGluten
        ? 'diet-toggle inline-flex items-center gap-1.5 text-xs font-bold px-3 py-2 rounded-xl border border-gold-600 bg-gold-500 text-charcoal-950 transition'
        : 'diet-toggle inline-flex items-center gap-1.5 text-xs font-bold px-3 py-2 rounded-xl border border-bone-200 bg-bone-50 text-charcoal-900 hover:border-gold-500 transition';
      loadCarta(false);
    });

    // Exclusión de alérgenos
    el.alergenoButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const al = btn.dataset.alergeno;
        if (state.excluirAlergenos.has(al)) {
          state.excluirAlergenos.delete(al);
          btn.className = 'alergeno-btn px-2.5 py-1 rounded-full border border-bone-200 bg-bone-50 text-charcoal-700 font-semibold hover:border-charcoal-900 transition';
        } else {
          state.excluirAlergenos.add(al);
          btn.className = 'alergeno-btn px-2.5 py-1 rounded-full border border-charcoal-900 bg-charcoal-900 text-gold-300 font-bold transition';
        }
        loadCarta(false);
      });
    });

    el.btnResetFilters.addEventListener('click', () => {
      state.vegetariano = false;
      state.sinGluten = false;
      state.excluirAlergenos.clear();
      state.q = '';
      el.dishSearch.value = '';
      el.toggleVegetariano.className = 'diet-toggle inline-flex items-center gap-1.5 text-xs font-bold px-3 py-2 rounded-xl border border-bone-200 bg-bone-50 text-charcoal-900 hover:border-emerald-500 transition';
      el.toggleSinGluten.className = 'diet-toggle inline-flex items-center gap-1.5 text-xs font-bold px-3 py-2 rounded-xl border border-bone-200 bg-bone-50 text-charcoal-900 hover:border-gold-500 transition';
      el.alergenoButtons.forEach((b) => {
        b.className = 'alergeno-btn px-2.5 py-1 rounded-full border border-bone-200 bg-bone-50 text-charcoal-700 font-semibold hover:border-charcoal-900 transition';
      });
      loadCarta(false);
    });

    // Modal QR
    el.btnOpenQrHeader.addEventListener('click', openQrModal);
    el.btnOpenQrHero.addEventListener('click', openQrModal);
    el.btnOpenQrMenu.addEventListener('click', openQrModal);
    el.btnCloseQrModal.addEventListener('click', closeQrModal);
    el.qrMesaInput.addEventListener('input', renderQrCode);
    el.btnPrintQr.addEventListener('click', () => window.print());
    el.btnDownloadQr.addEventListener('click', downloadQrPng);
    el.qrModalOverlay.addEventListener('click', (e) => {
      if (e.target === el.qrModalOverlay) closeQrModal();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !el.qrModalOverlay.classList.contains('hidden')) closeQrModal();
    });

    // Controles de reserva de mesa
    renderResDateStrip();
    el.resDatePicker.addEventListener('change', (e) => {
      if (e.target.value) {
        state.resFecha = e.target.value;
        renderResDateStrip();
        loadReservas();
      }
    });

    el.guestButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        state.resComensales = Number(btn.dataset.guests);
        el.guestButtons.forEach((b) => {
          const active = Number(b.dataset.guests) === state.resComensales;
          b.className = active
            ? 'guest-btn py-2 rounded-xl text-sm font-bold bg-gold-500 text-charcoal-950 transition'
            : 'guest-btn py-2 rounded-xl text-sm font-bold bg-charcoal-800 border border-white/10 text-bone-100 hover:border-gold-500 transition';
        });
        renderTurnosGrid();
      });
    });

    el.zonaButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        state.resZona = btn.dataset.zona;
        el.zonaButtons.forEach((b) => {
          const active = b.dataset.zona === state.resZona;
          b.className = active
            ? 'zona-btn py-2 px-3 rounded-xl text-xs sm:text-sm font-bold bg-gold-500 text-charcoal-950 transition'
            : 'zona-btn py-2 px-3 rounded-xl text-xs sm:text-sm font-bold bg-charcoal-800 border border-white/10 text-bone-100 hover:border-gold-500 transition';
        });
        renderTurnosGrid();
      });
    });

    el.reservationForm.addEventListener('submit', handleReservationSubmit);
    el.btnNewRes.addEventListener('click', () => {
      el.reservationForm.reset();
      el.resSuccessBox.classList.add('hidden');
      el.reservationForm.classList.remove('hidden');
    });
    el.btnRefreshRes.addEventListener('click', loadReservas);

    loadCarta(true);
    loadReservas();
  }

  document.addEventListener('DOMContentLoaded', init);
})();
