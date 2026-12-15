/**
 * Suministros Express Palma — Ofertas de la semana, stock en vivo y carrito rápido sin registro
 * Usa Fetch API con rutas relativas (compatible con Laragon demos.test/distribuidora y Hostinger).
 */

(() => {
  'use strict';

  const FRANJA_LABELS = {
    manana_24h:       'Mañana 24h (08:30–13:30)',
    tarde_24h:        'Tarde 24h (15:30–19:30)',
    recogida_almacen: 'Recogida almacén Palma',
  };

  const state = {
    categoria: 'all',
    soloOfertas: false,
    q: '',
    categorias: [],
    ofertasSemana: [],
    productos: [],
    productosById: new Map(),
    cart: [], // [{ producto_id, cantidad }]
    dbConnected: true,
    localFallbackPedidos: [],
    searchTimer: null,
  };

  const el = {
    dbFallbackBanner: document.getElementById('dbFallbackBanner'),
    dbStatusBadge: document.getElementById('dbStatusBadge'),
    weeklyOffersGrid: document.getElementById('weeklyOffersGrid'),
    searchInput: document.getElementById('searchInput'),
    toggleSoloOfertas: document.getElementById('toggleSoloOfertas'),
    categoryTabs: document.getElementById('categoryTabs'),
    resultsCounter: document.getElementById('resultsCounter'),
    productsGrid: document.getElementById('productsGrid'),

    // Pedidos recientes
    recentPedidosList: document.getElementById('recentPedidosList'),
    btnRefreshPedidos: document.getElementById('btnRefreshPedidos'),

    // Carrito y Drawer
    btnOpenCartHeader: document.getElementById('btnOpenCartHeader'),
    btnOpenCartMobile: document.getElementById('btnOpenCartMobile'),
    mobileCartBar: document.getElementById('mobileCartBar'),
    cartCountHeader: document.getElementById('cartCountHeader'),
    cartCountMobile: document.getElementById('cartCountMobile'),
    cartTotalMobile: document.getElementById('cartTotalMobile'),
    cartDrawerOverlay: document.getElementById('cartDrawerOverlay'),
    btnCloseCart: document.getElementById('btnCloseCart'),
    cartMainView: document.getElementById('cartMainView'),
    cartItemsContainer: document.getElementById('cartItemsContainer'),
    cartTotalsBox: document.getElementById('cartTotalsBox'),
    cartSummaryBultos: document.getElementById('cartSummaryBultos'),
    cartSavingsRow: document.getElementById('cartSavingsRow'),
    cartSummarySavings: document.getElementById('cartSummarySavings'),
    freeShippingHint: document.getElementById('freeShippingHint'),
    cartSummaryTotal: document.getElementById('cartSummaryTotal'),

    // Formulario
    orderForm: document.getElementById('orderForm'),
    inputNombre: document.getElementById('inputNombre'),
    inputTelefono: document.getElementById('inputTelefono'),
    inputComercio: document.getElementById('inputComercio'),
    inputZona: document.getElementById('inputZona'),
    inputFranja: document.getElementById('inputFranja'),
    inputDireccion: document.getElementById('inputDireccion'),
    inputNotas: document.getElementById('inputNotas'),
    orderError: document.getElementById('orderError'),
    btnSubmitOrder: document.getElementById('btnSubmitOrder'),

    // Confirmación
    orderSuccessView: document.getElementById('orderSuccessView'),
    confirmOrderCode: document.getElementById('confirmOrderCode'),
    confirmOrderSummary: document.getElementById('confirmOrderSummary'),
    btnSendOrderWhatsapp: document.getElementById('btnSendOrderWhatsapp'),
    btnContinueShopping: document.getElementById('btnContinueShopping'),
    toastNotice: document.getElementById('toastNotice'),
  };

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

  let toastTimer = null;
  function showToast(msg) {
    el.toastNotice.textContent = msg;
    el.toastNotice.classList.remove('hidden');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.toastNotice.classList.add('hidden'), 2100);
  }

  function updateConnectionStatus(connected) {
    state.dbConnected = connected;
    if (connected) {
      el.dbFallbackBanner.classList.add('hidden');
      el.dbStatusBadge.className = 'inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800';
      el.dbStatusBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-600 pulse-orange"></span> Stock conectado a MySQL';
    } else {
      el.dbFallbackBanner.classList.remove('hidden');
      el.dbStatusBadge.className = 'inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800';
      el.dbStatusBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-amber-500"></span> Modo demo sin MySQL';
    }
  }

  function renderStockBadge(stock) {
    if (stock <= 0) {
      return '<span class="inline-flex items-center gap-1 text-[10px] font-extrabold text-rose-700 bg-rose-50 border border-rose-200 px-2 py-0.5 rounded-full"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Agotado</span>';
    }
    if (stock <= 20) {
      return `<span class="inline-flex items-center gap-1 text-[10px] font-extrabold text-amber-800 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Stock bajo (${stock})</span>`;
    }
    return `<span class="inline-flex items-center gap-1 text-[10px] font-extrabold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> En stock (${stock})</span>`;
  }

  // Cargar catálogo + ofertas de la semana desde api/productos.php
  async function loadProducts(initialLoad = false) {
    const params = new URLSearchParams();
    if (state.categoria !== 'all') params.set('categoria', state.categoria);
    if (state.soloOfertas) params.set('solo_ofertas', '1');
    if (state.q.trim() !== '') params.set('q', state.q.trim());

    try {
      const resp = await fetch(`api/productos.php?${params.toString()}`, {
        headers: { Accept: 'application/json' },
      });
      const data = await resp.json();
      if (!data.ok) throw new Error(data.error || 'No se pudo cargar el catálogo.');

      updateConnectionStatus(Boolean(data.db_connected));
      state.productos = data.productos || [];
      state.ofertasSemana = data.ofertas_semana || [];

      [...state.ofertasSemana, ...state.productos].forEach((p) => state.productosById.set(p.id, p));

      if (initialLoad) {
        state.categorias = data.categorias || [];
        renderCategoryTabs();
      }

      renderWeeklyOffers();
      renderProductsGrid();
    } catch (err) {
      el.productsGrid.innerHTML = `<p class="sm:col-span-2 lg:col-span-3 text-sm text-rose-700 bg-rose-50 border border-rose-200 p-4 rounded-xl">Error: ${escapeHtml(err.message)}</p>`;
    }
  }

  function renderWeeklyOffers() {
    if (!state.ofertasSemana.length) {
      el.weeklyOffersGrid.innerHTML = '<p class="text-sm text-slate-500 col-span-full">No hay ofertas activas esta semana.</p>';
      return;
    }

    el.weeklyOffersGrid.innerHTML = state.ofertasSemana.map((p) => {
      const dto = Math.round((1 - p.precio_final / p.precio) * 100);
      return `
        <article class="bg-white rounded-2xl border border-action-200 shadow-xs p-3.5 flex flex-col justify-between gap-2.5 hover:shadow-md transition">
          <div>
            <div class="flex items-center justify-between gap-1 mb-2">
              <span class="text-[10px] font-extrabold bg-action-500 text-white px-2 py-0.5 rounded-full">-${dto}%</span>
              ${renderStockBadge(p.stock)}
            </div>
            <h3 class="font-bold text-corp-950 text-xs sm:text-sm leading-snug line-clamp-2">${escapeHtml(p.nombre)}</h3>
            <p class="text-[11px] text-slate-500 mt-0.5">${escapeHtml(p.unidad_pack)}</p>
          </div>
          <div>
            <div class="flex items-baseline gap-2 mb-2.5">
              <span class="font-display text-xl font-extrabold text-action-600">${formatEUR(p.precio_final)}</span>
              <span class="text-xs text-slate-400 line-through">${formatEUR(p.precio)}</span>
            </div>
            <button
              type="button"
              data-add-id="${p.id}"
              ${p.stock <= 0 ? 'disabled' : ''}
              class="add-cart-btn w-full bg-action-500 hover:bg-action-600 disabled:bg-slate-300 text-white font-extrabold text-xs py-2 rounded-xl transition"
            >
              ${p.stock <= 0 ? 'Agotado' : '+ Añadir oferta'}
            </button>
          </div>
        </article>
      `;
    }).join('');

    el.weeklyOffersGrid.querySelectorAll('.add-cart-btn').forEach((btn) => {
      btn.addEventListener('click', () => addToCart(Number(btn.dataset.addId)));
    });
  }

  function renderCategoryTabs() {
    const totalAll = state.categorias.reduce((acc, c) => acc + Number(c.total_productos || 0), 0);
    const tabs = [
      `<button type="button" data-cat="all" class="cat-tab shrink-0 px-3.5 py-2 rounded-xl text-xs font-extrabold transition ${
        state.categoria === 'all' ? 'bg-corp-800 text-white' : 'bg-slate-100 text-slate-700 hover:bg-corp-50'
      }">Todos (${totalAll})</button>`,
      ...state.categorias.map((c) => `
        <button type="button" data-cat="${escapeHtml(c.slug)}" class="cat-tab shrink-0 px-3.5 py-2 rounded-xl text-xs font-extrabold transition ${
          state.categoria === c.slug ? 'bg-corp-800 text-white' : 'bg-slate-100 text-slate-700 hover:bg-corp-50'
        }">
          ${escapeHtml(c.icono || '')} ${escapeHtml(c.nombre)} (${c.total_productos})
        </button>
      `),
    ];

    el.categoryTabs.innerHTML = tabs.join('');
    el.categoryTabs.querySelectorAll('.cat-tab').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.categoria = btn.dataset.cat;
        renderCategoryTabs();
        loadProducts(false);
      });
    });
  }

  function renderProductsGrid() {
    const count = state.productos.length;
    el.resultsCounter.textContent = count === 1 ? '1 referencia disponible' : `${count} referencias disponibles`;

    if (!count) {
      el.productsGrid.innerHTML = `
        <div class="sm:col-span-2 lg:col-span-3 bg-white border border-slate-200 rounded-2xl p-10 text-center">
          <p class="font-display font-bold text-lg text-corp-950">No hay productos con esos filtros</p>
          <p class="text-sm text-slate-500 mt-1">Prueba limpiando el buscador o seleccionando "Todos".</p>
        </div>
      `;
      return;
    }

    el.productsGrid.innerHTML = state.productos.map((p) => {
      const enOferta = p.oferta_semana && p.precio_oferta !== null;
      const dto = enOferta ? Math.round((1 - p.precio_final / p.precio) * 100) : 0;

      return `
        <article class="bg-white rounded-2xl border ${enOferta ? 'border-action-300' : 'border-slate-200'} shadow-xs hover:shadow-md transition overflow-hidden flex flex-col justify-between animate-pop">
          <div>
            <div class="relative h-36 bg-corp-50 bg-cover bg-center" style="background-image: url('${escapeHtml(p.imagen_url || '')}')">
              <div class="absolute inset-0 bg-gradient-to-t from-corp-950/60 via-transparent to-transparent"></div>
              <div class="absolute top-2.5 left-2.5 flex items-center gap-1.5">
                ${enOferta ? `<span class="text-[10px] font-extrabold bg-action-500 text-white px-2.5 py-0.5 rounded-full shadow-xs">🔥 OFERTA -${dto}%</span>` : ''}
                <span class="text-[10px] font-bold bg-white/95 text-corp-900 px-2.5 py-0.5 rounded-full">${escapeHtml(p.categoria_nombre)}</span>
              </div>
              <span class="absolute bottom-2 right-2.5 text-[10px] font-mono bg-corp-950/75 text-blue-100 px-2 py-0.5 rounded">${escapeHtml(p.sku)}</span>
            </div>

            <div class="p-4">
              <div class="flex items-center justify-between gap-2 mb-1">
                <span class="text-[11px] font-extrabold text-corp-700 uppercase tracking-wide">${escapeHtml(p.marca)}</span>
                ${renderStockBadge(p.stock)}
              </div>
              <h3 class="font-bold text-slate-900 text-sm sm:text-base leading-snug min-h-[2.5rem]">${escapeHtml(p.nombre)}</h3>
              <p class="text-xs text-slate-500 mt-1">Formato: <strong>${escapeHtml(p.unidad_pack)}</strong></p>
            </div>
          </div>

          <div class="px-4 pb-4 flex items-center justify-between gap-3 pt-2 border-t border-slate-100">
            <div>
              ${enOferta ? `<span class="block text-[11px] text-slate-400 line-through leading-none">${formatEUR(p.precio)}</span>` : ''}
              <span class="font-display text-2xl font-extrabold ${enOferta ? 'text-action-600' : 'text-corp-900'}">${formatEUR(p.precio_final)}</span>
            </div>
            <button
              type="button"
              data-add-id="${p.id}"
              ${p.stock <= 0 ? 'disabled' : ''}
              class="add-cart-btn ${enOferta ? 'bg-action-500 hover:bg-action-600' : 'bg-corp-800 hover:bg-corp-900'} disabled:bg-slate-300 text-white font-extrabold text-xs px-4 py-2.5 rounded-xl transition shadow-xs"
            >
              ${p.stock <= 0 ? 'Agotado' : '+ Añadir'}
            </button>
          </div>
        </article>
      `;
    }).join('');

    el.productsGrid.querySelectorAll('.add-cart-btn').forEach((btn) => {
      btn.addEventListener('click', () => addToCart(Number(btn.dataset.addId)));
    });
  }

  // ==================== CARRITO RÁPIDO ====================
  function addToCart(productoId) {
    const p = state.productosById.get(productoId);
    if (!p || p.stock <= 0) return;

    const existing = state.cart.find((i) => i.producto_id === productoId);
    if (existing) {
      if (existing.cantidad < p.stock) existing.cantidad += 1;
    } else {
      state.cart.push({ producto_id: productoId, cantidad: 1 });
    }

    renderCart();
    showToast(`Añadido: ${p.marca} (${p.unidad_pack})`);
  }

  function updateCartQty(idx, delta) {
    if (!state.cart[idx]) return;
    const p = state.productosById.get(state.cart[idx].producto_id);
    const nextQty = state.cart[idx].cantidad + delta;
    if (nextQty <= 0) {
      state.cart.splice(idx, 1);
    } else if (!p || nextQty <= p.stock) {
      state.cart[idx].cantidad = nextQty;
    }
    renderCart();
  }

  function renderCart() {
    let bultos = 0;
    let total = 0;
    let ahorro = 0;

    state.cart.forEach((item) => {
      const p = state.productosById.get(item.producto_id);
      if (!p) return;
      bultos += item.cantidad;
      total += p.precio_final * item.cantidad;
      if (p.oferta_semana && p.precio_oferta !== null) {
        ahorro += (p.precio - p.precio_oferta) * item.cantidad;
      }
    });

    el.cartCountHeader.textContent = String(bultos);
    el.cartCountMobile.textContent = String(bultos);
    el.cartTotalMobile.textContent = formatEUR(total);
    el.mobileCartBar.classList.toggle('hidden', bultos === 0);

    if (state.cart.length === 0) {
      el.cartItemsContainer.innerHTML = `
        <div class="text-center py-8 bg-slate-50 rounded-2xl border border-slate-200">
          <p class="text-sm font-bold text-slate-700">Tu pedido rápido está vacío</p>
          <p class="text-xs text-slate-500 mt-1">Añade suministros o aprovecha las Ofertas de la Semana.</p>
        </div>
      `;
      el.cartTotalsBox.classList.add('hidden');
      el.orderForm.classList.add('hidden');
      return;
    }

    el.cartTotalsBox.classList.remove('hidden');
    el.orderForm.classList.remove('hidden');

    el.cartSummaryBultos.textContent = String(bultos);
    el.cartSummaryTotal.textContent = formatEUR(total);

    if (ahorro > 0.01) {
      el.cartSavingsRow.classList.remove('hidden');
      el.cartSummarySavings.textContent = `-${formatEUR(ahorro)}`;
    } else {
      el.cartSavingsRow.classList.add('hidden');
    }

    if (total >= 60) {
      el.freeShippingHint.textContent = '✓ ¡Reparto 24h GRATIS desbloqueado en toda Mallorca!';
      el.freeShippingHint.className = 'text-[11px] font-bold text-emerald-700 pt-1';
    } else {
      el.freeShippingHint.textContent = `Te faltan ${formatEUR(60 - total)} para reparto 24h gratis (o recogida gratis en Palma).`;
      el.freeShippingHint.className = 'text-[11px] font-semibold text-corp-700 pt-1';
    }

    el.cartItemsContainer.innerHTML = state.cart.map((item, idx) => {
      const p = state.productosById.get(item.producto_id);
      if (!p) return '';
      const subtotal = p.precio_final * item.cantidad;
      return `
        <div class="rounded-2xl border border-slate-200 p-3 bg-white flex items-center justify-between gap-3">
          <div class="min-w-0">
            <p class="text-xs font-bold text-slate-900 leading-snug">${escapeHtml(p.nombre)}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">${escapeHtml(p.unidad_pack)} · ${formatEUR(p.precio_final)}/pack</p>
          </div>
          <div class="flex flex-col items-end gap-1.5 shrink-0">
            <strong class="font-display text-sm font-extrabold text-corp-800">${formatEUR(subtotal)}</strong>
            <div class="inline-flex items-center gap-1 bg-slate-100 rounded-lg p-0.5">
              <button type="button" data-qty-idx="${idx}" data-delta="-1" class="cart-qty-btn w-6 h-6 rounded-md bg-white text-slate-900 font-bold text-sm hover:bg-slate-200">−</button>
              <span class="w-6 text-center text-xs font-extrabold">${item.cantidad}</span>
              <button type="button" data-qty-idx="${idx}" data-delta="1" class="cart-qty-btn w-6 h-6 rounded-md bg-white text-slate-900 font-bold text-sm hover:bg-slate-200">+</button>
            </div>
          </div>
        </div>
      `;
    }).join('');

    el.cartItemsContainer.querySelectorAll('.cart-qty-btn').forEach((btn) => {
      btn.addEventListener('click', () => updateCartQty(Number(btn.dataset.qtyIdx), Number(btn.dataset.delta)));
    });
  }

  function openCartDrawer() {
    el.cartMainView.classList.remove('hidden');
    el.orderSuccessView.classList.add('hidden');
    el.orderError.classList.add('hidden');
    renderCart();
    el.cartDrawerOverlay.classList.remove('hidden');
    el.cartDrawerOverlay.classList.add('flex');
    document.body.classList.add('overflow-hidden');
  }

  function closeCartDrawer() {
    el.cartDrawerOverlay.classList.add('hidden');
    el.cartDrawerOverlay.classList.remove('flex');
    document.body.classList.remove('overflow-hidden');
  }

  // Envío de pedido rápido a api/pedidos.php
  async function handleOrderSubmit(e) {
    e.preventDefault();
    if (!state.cart.length) return;

    const payload = {
      cliente_nombre: el.inputNombre.value.trim(),
      comercio_nombre: el.inputComercio.value.trim(),
      telefono: el.inputTelefono.value.trim(),
      zona_mallorca: el.inputZona.value,
      direccion: el.inputDireccion.value.trim(),
      franja_reparto: el.inputFranja.value,
      notas: el.inputNotas.value.trim(),
      items: state.cart,
    };

    el.orderError.classList.add('hidden');
    el.btnSubmitOrder.disabled = true;
    el.btnSubmitOrder.textContent = 'Registrando pedido en almacén...';

    try {
      const resp = await fetch('api/pedidos.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(payload),
      });
      const data = await resp.json();

      if (!resp.ok || !data.ok) {
        throw new Error(data.error || 'No se pudo registrar el pedido.');
      }

      const pedido = data.pedido;

      if (data.fallback) {
        // Descontar stock localmente en sesión demo
        (pedido.lineas || []).forEach((l) => {
          const p = state.productosById.get(l.producto_id);
          if (p) p.stock = Math.max(0, p.stock - l.cantidad);
        });
        state.localFallbackPedidos.unshift({ ...pedido, fecha_hora: 'Ahora' });
        renderWeeklyOffers();
        renderProductsGrid();
      } else {
        // Recargar stock actualizado desde MySQL
        loadProducts(false);
      }

      state.cart = [];
      el.orderForm.reset();
      renderCart();
      showOrderConfirmation(pedido, Boolean(data.fallback));
      loadRecentPedidos();
    } catch (err) {
      el.orderError.textContent = err.message;
      el.orderError.classList.remove('hidden');
    } finally {
      el.btnSubmitOrder.disabled = false;
      el.btnSubmitOrder.textContent = 'Confirmar pedido 24h sin registro';
    }
  }

  function showOrderConfirmation(pedido, isFallback) {
    el.cartMainView.classList.add('hidden');
    el.orderSuccessView.classList.remove('hidden');

    el.confirmOrderCode.textContent = pedido.codigo_pedido;
    const franjaTxt = FRANJA_LABELS[pedido.franja_reparto] || pedido.franja_reparto;

    const lineasHtml = (pedido.lineas || []).map((l) => `
      <div class="flex justify-between gap-2 py-1 border-b border-slate-200 last:border-0">
        <span class="text-slate-700">${l.cantidad}× ${escapeHtml(l.producto_nombre)}</span>
        <strong class="text-corp-900 shrink-0">${formatEUR(l.subtotal)}</strong>
      </div>
    `).join('');

    el.confirmOrderSummary.innerHTML = `
      <div class="flex justify-between gap-2"><span class="text-slate-500">Cliente:</span><strong class="text-slate-900">${escapeHtml(pedido.cliente_nombre)}${pedido.comercio_nombre ? ` (${escapeHtml(pedido.comercio_nombre)})` : ''}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-slate-500">Reparto 24h:</span><strong class="text-corp-800">${escapeHtml(franjaTxt)}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-slate-500">Zona:</span><strong class="text-slate-900">${escapeHtml(pedido.zona_mallorca)}${pedido.direccion ? ` · ${escapeHtml(pedido.direccion)}` : ''}</strong></div>
      <div class="pt-2 border-t border-slate-200 space-y-1">${lineasHtml}</div>
      ${Number(pedido.ahorro_ofertas) > 0 ? `<div class="flex justify-between text-action-700 font-bold"><span>Ahorro ofertas:</span><span>-${formatEUR(pedido.ahorro_ofertas)}</span></div>` : ''}
      <div class="flex justify-between items-baseline pt-2 border-t border-slate-200 text-sm">
        <span class="font-bold text-corp-950">Total pedido:</span>
        <strong class="font-display text-xl text-corp-800">${formatEUR(pedido.total_pedido)}</strong>
      </div>
      ${isFallback ? '<p class="text-[11px] text-amber-800 pt-1">Nota: Guardado en sesión local (importa database/schema.sql para persistencia en MySQL).</p>' : ''}
    `;

    const lineasWa = (pedido.lineas || [])
      .map((l) => `• ${l.cantidad}× ${l.producto_nombre} (${l.unidad_pack}) — ${formatEUR(l.subtotal)}`)
      .join('\n');

    const waText = `📦 *Pedido Rápido 24h — Suministros Express Palma*\n` +
      `🎟️ Código: ${pedido.codigo_pedido}\n` +
      `👤 Cliente: ${pedido.cliente_nombre}` +
      (pedido.comercio_nombre ? ` (${pedido.comercio_nombre})` : '') + `\n` +
      `🚚 Entrega: ${franjaTxt}\n` +
      `📍 Zona: ${pedido.zona_mallorca}${pedido.direccion ? ' · ' + pedido.direccion : ''}\n\n` +
      `${lineasWa}\n\n` +
      `💶 *Total: ${formatEUR(pedido.total_pedido)}*` +
      (Number(pedido.ahorro_ofertas) > 0 ? ` (Ahorro ofertas: ${formatEUR(pedido.ahorro_ofertas)})` : '') +
      (pedido.notas ? `\n📝 Notas: ${pedido.notas}` : '');

    el.btnSendOrderWhatsapp.href = `https://wa.me/34600000000?text=${encodeURIComponent(waText)}`;
  }

  async function loadRecentPedidos() {
    try {
      const resp = await fetch('api/pedidos.php', { headers: { Accept: 'application/json' } });
      const data = await resp.json();

      const list = data.db_connected ? (data.pedidos || []) : state.localFallbackPedidos;
      if (!list.length) {
        el.recentPedidosList.innerHTML = `
          <p class="p-5 text-sm text-slate-500">
            ${data.db_connected ? 'Aún no hay pedidos registrados.' : 'Envía un pedido rápido desde el carrito para verlo aparecer aquí al instante (o importa database/schema.sql para cargar pedidos de ejemplo).'}
          </p>
        `;
        return;
      }

      el.recentPedidosList.innerHTML = list.map((p) => `
        <div class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 text-sm hover:bg-corp-50/40 transition">
          <div class="flex items-center gap-3">
            <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-lg bg-corp-900 text-action-400">${escapeHtml(p.codigo_pedido)}</span>
            <div>
              <p class="font-bold text-slate-900">${escapeHtml(p.comercio_nombre || p.cliente_nombre)} <span class="text-xs font-semibold text-corp-700">· ${p.total_bultos} bultos</span></p>
              <p class="text-xs text-slate-500">📍 ${escapeHtml(p.zona_mallorca)} · ${escapeHtml(FRANJA_LABELS[p.franja_reparto] || p.franja_reparto)} · ${escapeHtml(p.fecha_hora || 'Hoy')}</p>
            </div>
          </div>
          <div class="flex items-center gap-2.5">
            <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-corp-50 text-corp-800 border border-blue-200 capitalize">${escapeHtml(String(p.estado || 'recibido').replace('_', ' '))}</span>
            <span class="font-display text-base font-extrabold text-corp-900">${formatEUR(p.total_pedido)}</span>
          </div>
        </div>
      `).join('');
    } catch {
      el.recentPedidosList.innerHTML = '<p class="p-5 text-sm text-slate-500">No se pudieron cargar los pedidos recientes.</p>';
    }
  }

  function init() {
    el.searchInput.addEventListener('input', (e) => {
      state.q = e.target.value;
      clearTimeout(state.searchTimer);
      state.searchTimer = setTimeout(() => loadProducts(false), 200);
    });

    el.toggleSoloOfertas.addEventListener('click', () => {
      state.soloOfertas = !state.soloOfertas;
      el.toggleSoloOfertas.className = state.soloOfertas
        ? 'shrink-0 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl border border-action-600 bg-action-500 text-white font-extrabold text-xs sm:text-sm transition'
        : 'shrink-0 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl border border-action-400 bg-action-50 text-action-700 hover:bg-action-100 font-bold text-xs sm:text-sm transition';
      loadProducts(false);
    });

    el.btnOpenCartHeader.addEventListener('click', openCartDrawer);
    el.btnOpenCartMobile.addEventListener('click', openCartDrawer);
    el.btnCloseCart.addEventListener('click', closeCartDrawer);
    el.btnContinueShopping.addEventListener('click', closeCartDrawer);
    el.orderForm.addEventListener('submit', handleOrderSubmit);
    el.btnRefreshPedidos.addEventListener('click', loadRecentPedidos);

    el.cartDrawerOverlay.addEventListener('click', (e) => {
      if (e.target === el.cartDrawerOverlay) closeCartDrawer();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !el.cartDrawerOverlay.classList.contains('hidden')) closeCartDrawer();
    });

    loadProducts(true);
    loadRecentPedidos();
  }

  document.addEventListener('DOMContentLoaded', init);
})();
