/**
 * Sabores Latinos Mallorca — Catálogo dinámico, selector Minorista/Hostelería y carrito WhatsApp
 * Usa Fetch API con rutas relativas (compatible con Laragon demos.test/latinos y Hostinger).
 */

(() => {
  'use strict';

  const state = {
    tarifa: 'unidad', // 'unidad' (Minorista) | 'caja' (Hostelería)
    categoria: 'all',
    origen: 'all',
    q: '',
    categorias: [],
    origenes: [],
    productos: [],
    productosById: new Map(),
    cart: [], // [{ producto_id, modalidad: 'unidad'|'caja', cantidad }]
    dbConnected: true,
    localFallbackPedidos: [],
    searchTimer: null,
  };

  const el = {
    dbFallbackBanner: document.getElementById('dbFallbackBanner'),
    dbStatusBadge: document.getElementById('dbStatusBadge'),
    tarifaButtons: document.querySelectorAll('.tarifa-btn'),
    btnHeroHosteleria: document.getElementById('btnHeroHosteleria'),
    searchInput: document.getElementById('searchInput'),
    originSelect: document.getElementById('originSelect'),
    categoryChips: document.getElementById('categoryChips'),
    resultsCounter: document.getElementById('resultsCounter'),
    activeTariffHint: document.getElementById('activeTariffHint'),
    productsGrid: document.getElementById('productsGrid'),

    // Pedidos recientes
    recentPedidosList: document.getElementById('recentPedidosList'),
    btnRefreshPedidos: document.getElementById('btnRefreshPedidos'),

    // Carrito & Drawer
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
    cartSummaryItems: document.getElementById('cartSummaryItems'),
    cartSavingsRow: document.getElementById('cartSavingsRow'),
    cartSummarySavings: document.getElementById('cartSummarySavings'),
    cartSummaryTotal: document.getElementById('cartSummaryTotal'),

    // Formulario de pedido
    orderForm: document.getElementById('orderForm'),
    negocioFieldWrap: document.getElementById('negocioFieldWrap'),
    inputNegocio: document.getElementById('inputNegocio'),
    inputClienteNombre: document.getElementById('inputClienteNombre'),
    inputTelefono: document.getElementById('inputTelefono'),
    inputMunicipio: document.getElementById('inputMunicipio'),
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

  let toastTimeout = null;
  function showToast(msg) {
    el.toastNotice.textContent = msg;
    el.toastNotice.classList.remove('hidden');
    clearTimeout(toastTimeout);
    toastTimeout = setTimeout(() => {
      el.toastNotice.classList.add('hidden');
    }, 2200);
  }

  function updateConnectionStatus(connected) {
    state.dbConnected = connected;
    if (connected) {
      el.dbFallbackBanner.classList.add('hidden');
      el.dbStatusBadge.className = 'inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800';
      el.dbStatusBadge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-600 pulse-warm"></span> Conectado en vivo a MySQL';
    } else {
      el.dbFallbackBanner.classList.remove('hidden');
      el.dbStatusBadge.className = 'inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800';
      el.dbStatusBadge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Modo demo sin MySQL';
    }
  }

  // Cargar productos filtrados desde api/productos.php
  async function loadProducts(initialLoad = false) {
    const params = new URLSearchParams();
    if (state.categoria !== 'all') params.set('categoria', state.categoria);
    if (state.origen !== 'all') params.set('origen', state.origen);
    if (state.q.trim() !== '') params.set('q', state.q.trim());

    try {
      const resp = await fetch(`api/productos.php?${params.toString()}`, {
        headers: { Accept: 'application/json' },
      });
      const data = await resp.json();
      if (!data.ok) throw new Error(data.error || 'No se pudo cargar el catálogo.');

      updateConnectionStatus(Boolean(data.db_connected));
      state.productos = data.productos || [];

      // Guardar referencia en mapa para el carrito incluso si se filtra después
      state.productos.forEach((p) => state.productosById.set(p.id, p));

      if (initialLoad) {
        state.categorias = data.categorias || [];
        state.origenes = data.origenes || [];
        renderCategoryChips();
        renderOriginSelect();
      }

      renderProductsGrid();
    } catch (err) {
      el.productsGrid.innerHTML = `
        <div class="sm:col-span-2 lg:col-span-3 bg-rose-50 border border-rose-200 rounded-2xl p-6 text-center text-rose-700">
          <p class="font-bold">Error al cargar los productos</p>
          <p class="text-xs mt-1">${escapeHtml(err.message)}</p>
        </div>
      `;
    }
  }

  function renderCategoryChips() {
    const totalAll = state.categorias.reduce((acc, c) => acc + Number(c.total_productos || 0), 0);
    const chips = [
      `<button type="button" data-cat="all" class="cat-chip shrink-0 px-3.5 py-2 rounded-xl text-xs font-extrabold transition ${
        state.categoria === 'all' ? 'bg-cocoa-900 text-white' : 'bg-sun-50 text-cocoa-700 border border-amber-200 hover:bg-sun-100'
      }">Todas (${totalAll})</button>`,
      ...state.categorias.map((c) => `
        <button type="button" data-cat="${escapeHtml(c.slug)}" class="cat-chip shrink-0 px-3.5 py-2 rounded-xl text-xs font-extrabold transition ${
          state.categoria === c.slug ? 'bg-terracotta-600 text-white' : 'bg-sun-50 text-cocoa-700 border border-amber-200 hover:bg-sun-100'
        }">
          ${escapeHtml(c.icono || '')} ${escapeHtml(c.nombre)} (${c.total_productos})
        </button>
      `),
    ];

    el.categoryChips.innerHTML = chips.join('');
    el.categoryChips.querySelectorAll('.cat-chip').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.categoria = btn.dataset.cat;
        renderCategoryChips();
        loadProducts(false);
      });
    });
  }

  function renderOriginSelect() {
    const options = [
      '<option value="all">🌎 Todos los países</option>',
      ...state.origenes.map(
        (o) => `<option value="${escapeHtml(o.pais_origen)}">${escapeHtml(o.bandera || '')} ${escapeHtml(o.pais_origen)}</option>`
      ),
    ];
    el.originSelect.innerHTML = options.join('');
  }

  function setTarifa(tarifa) {
    state.tarifa = tarifa;
    el.tarifaButtons.forEach((btn) => {
      const active = btn.dataset.tarifa === tarifa;
      btn.className = active
        ? 'tarifa-btn flex-1 sm:flex-none px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition bg-terracotta-600 text-white shadow-xs'
        : 'tarifa-btn flex-1 sm:flex-none px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition text-cocoa-700 hover:bg-sun-50';
    });

    el.activeTariffHint.textContent = tarifa === 'caja'
      ? 'Mostrando tarifa Hostelería (Precio por Caja)'
      : 'Mostrando tarifa Minorista (Precio por Unidad)';

    // Sincronizar radio del formulario de pedido
    const targetRadio = document.querySelector(`input[name="tipo_cliente"][value="${tarifa === 'caja' ? 'hosteleria' : 'minorista'}"]`);
    if (targetRadio) {
      targetRadio.checked = true;
      updateClientTypeUI();
    }

    renderProductsGrid();
  }

  function renderProductsGrid() {
    const total = state.productos.length;
    el.resultsCounter.textContent = total === 1
      ? '1 producto encontrado'
      : `${total} productos encontrados`;

    if (!total) {
      el.productsGrid.innerHTML = `
        <div class="sm:col-span-2 lg:col-span-3 bg-white border border-amber-200 rounded-2xl p-10 text-center">
          <p class="font-display font-bold text-lg text-cocoa-900">No encontramos productos con esos filtros</p>
          <p class="text-sm text-cocoa-500 mt-1">Prueba con otra búsqueda o selecciona "Todas las categorías".</p>
          <button type="button" id="btnResetFilters" class="mt-4 bg-terracotta-600 text-white text-xs font-bold px-4 py-2.5 rounded-xl">Ver todo el catálogo</button>
        </div>
      `;
      document.getElementById('btnResetFilters')?.addEventListener('click', () => {
        state.categoria = 'all';
        state.origen = 'all';
        state.q = '';
        el.searchInput.value = '';
        el.originSelect.value = 'all';
        renderCategoryChips();
        loadProducts(false);
      });
      return;
    }

    const isCaja = state.tarifa === 'caja';

    el.productsGrid.innerHTML = state.productos.map((p) => {
      const precioRegularCaja = p.precio_unitario * p.unidades_por_caja;
      const ahorroPct = precioRegularCaja > 0
        ? Math.max(0, Math.round((1 - p.precio_caja / precioRegularCaja) * 100))
        : 0;

      const precioUnidadEnCaja = p.precio_caja / p.unidades_por_caja;

      const stockBadge = p.stock > 30
        ? '<span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">En stock</span>'
        : '<span class="text-[10px] font-bold text-amber-800 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full">Últimas uds</span>';

      return `
        <article class="bg-white rounded-2xl border border-amber-200/80 shadow-xs hover:shadow-md transition overflow-hidden flex flex-col justify-between animate-pop">
          <div>
            <div class="relative h-40 bg-gradient-to-br from-sun-100 to-terracotta-100 bg-cover bg-center" style="background-image: url('${escapeHtml(p.imagen_url || '')}')">
              <div class="absolute inset-0 bg-gradient-to-t from-cocoa-900/55 via-transparent to-transparent"></div>
              <div class="absolute top-2.5 left-2.5 flex flex-wrap gap-1.5">
                <span class="text-[11px] font-extrabold px-2.5 py-0.5 rounded-full bg-white/95 text-cocoa-900 shadow-xs">
                  ${escapeHtml(p.bandera || '')} ${escapeHtml(p.pais_origen)}
                </span>
                ${ahorroPct > 0 ? `<span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-sun-400 text-cocoa-900">-${ahorroPct}% caja</span>` : ''}
              </div>
              <span class="absolute bottom-2 left-3 text-[11px] font-bold text-white/95 drop-shadow">${escapeHtml(p.categoria_nombre)}</span>
              <span class="absolute bottom-2 right-3 text-[10px] font-mono bg-black/45 text-amber-100 px-1.5 py-0.5 rounded">${escapeHtml(p.sku)}</span>
            </div>

            <div class="p-4">
              <div class="flex items-center justify-between gap-2 mb-1">
                <span class="text-[11px] font-bold text-terracotta-600 uppercase tracking-wide">${escapeHtml(p.marca)}</span>
                ${stockBadge}
              </div>
              <h3 class="font-bold text-cocoa-900 text-sm sm:text-base leading-snug min-h-[2.5rem]">${escapeHtml(p.nombre)}</h3>
              <p class="text-xs text-cocoa-500 mt-1">${escapeHtml(p.formato_unidad)} · Caja de <strong>${p.unidades_por_caja} uds</strong></p>

              <!-- Bloque comparativo de tarifas -->
              <div class="mt-3 grid grid-cols-2 gap-2 text-center">
                <div class="rounded-xl p-2 border ${!isCaja ? 'bg-terracotta-50 border-terracotta-400' : 'bg-slate-50 border-slate-200'}">
                  <span class="block text-[10px] font-bold uppercase ${!isCaja ? 'text-terracotta-700' : 'text-cocoa-500'}">Unidad</span>
                  <span class="font-display text-lg font-extrabold ${!isCaja ? 'text-terracotta-700' : 'text-cocoa-700'}">${formatEUR(p.precio_unitario)}</span>
                </div>
                <div class="rounded-xl p-2 border ${isCaja ? 'bg-sun-100 border-sun-500' : 'bg-slate-50 border-slate-200'}">
                  <span class="block text-[10px] font-bold uppercase ${isCaja ? 'text-cocoa-900' : 'text-cocoa-500'}">Caja (${p.unidades_por_caja}u)</span>
                  <span class="font-display text-lg font-extrabold ${isCaja ? 'text-cocoa-900' : 'text-cocoa-700'}">${formatEUR(p.precio_caja)}</span>
                  <span class="block text-[9px] text-cocoa-500">${formatEUR(precioUnidadEnCaja)}/ud</span>
                </div>
              </div>
            </div>
          </div>

          <div class="px-4 pb-4 flex gap-2">
            <button
              type="button"
              data-add-id="${p.id}"
              data-add-mod="${state.tarifa}"
              class="add-cart-btn flex-1 bg-terracotta-600 hover:bg-terracotta-700 active:scale-[0.98] text-white font-extrabold text-xs py-2.5 px-3 rounded-xl transition shadow-xs"
            >
              + Añadir ${isCaja ? '1 Caja' : '1 Ud'} (${formatEUR(isCaja ? p.precio_caja : p.precio_unitario)})
            </button>
            <button
              type="button"
              data-add-id="${p.id}"
              data-add-mod="${isCaja ? 'unidad' : 'caja'}"
              title="Añadir en la otra modalidad"
              class="add-cart-btn bg-sun-100 hover:bg-sun-300 text-cocoa-900 font-bold text-xs py-2.5 px-3 rounded-xl transition"
            >
              ${isCaja ? '+1 Ud' : '+Caja'}
            </button>
          </div>
        </article>
      `;
    }).join('');

    el.productsGrid.querySelectorAll('.add-cart-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const id = Number(btn.dataset.addId);
        const mod = btn.dataset.addMod;
        addToCart(id, mod);
      });
    });
  }

  // Gestión del carrito
  function addToCart(productoId, modalidad) {
    const prod = state.productosById.get(productoId);
    if (!prod) return;

    const existing = state.cart.find((item) => item.producto_id === productoId && item.modalidad === modalidad);
    if (existing) {
      existing.cantidad += 1;
    } else {
      state.cart.push({ producto_id: productoId, modalidad, cantidad: 1 });
    }

    renderCart();
    showToast(`Añadido: 1 ${modalidad === 'caja' ? 'caja' : 'ud'} de ${prod.marca}`);
  }

  function updateCartQty(index, delta) {
    if (!state.cart[index]) return;
    state.cart[index].cantidad += delta;
    if (state.cart[index].cantidad <= 0) {
      state.cart.splice(index, 1);
    }
    renderCart();
  }

  function toggleCartItemModalidad(index) {
    const item = state.cart[index];
    if (!item) return;
    const nuevaMod = item.modalidad === 'caja' ? 'unidad' : 'caja';

    // Si ya existe otra línea con el mismo producto y la nueva modalidad, fusionar
    const otherIdx = state.cart.findIndex(
      (x, idx) => idx !== index && x.producto_id === item.producto_id && x.modalidad === nuevaMod
    );
    if (otherIdx >= 0) {
      state.cart[otherIdx].cantidad += item.cantidad;
      state.cart.splice(index, 1);
    } else {
      item.modalidad = nuevaMod;
    }
    renderCart();
  }

  function renderCart() {
    let totalItems = 0;
    let totalAmount = 0;
    let totalSavings = 0;

    state.cart.forEach((item) => {
      const p = state.productosById.get(item.producto_id);
      if (!p) return;
      totalItems += item.cantidad;
      const unitPrice = item.modalidad === 'caja' ? p.precio_caja : p.precio_unitario;
      totalAmount += unitPrice * item.cantidad;
      if (item.modalidad === 'caja') {
        const diff = (p.precio_unitario * p.unidades_por_caja) - p.precio_caja;
        if (diff > 0) totalSavings += diff * item.cantidad;
      }
    });

    el.cartCountHeader.textContent = String(totalItems);
    el.cartCountMobile.textContent = String(totalItems);
    el.cartTotalMobile.textContent = formatEUR(totalAmount);
    el.mobileCartBar.classList.toggle('hidden', totalItems === 0);

    if (state.cart.length === 0) {
      el.cartItemsContainer.innerHTML = `
        <div class="text-center py-8 bg-sun-50/50 rounded-2xl border border-amber-100">
          <p class="text-sm font-bold text-cocoa-700">Tu carrito está vacío</p>
          <p class="text-xs text-cocoa-500 mt-1">Añade unidades o cajas del catálogo para generar tu pedido.</p>
        </div>
      `;
      el.cartTotalsBox.classList.add('hidden');
      el.orderForm.classList.add('hidden');
      return;
    }

    el.cartTotalsBox.classList.remove('hidden');
    el.orderForm.classList.remove('hidden');

    el.cartSummaryItems.textContent = String(totalItems);
    el.cartSummaryTotal.textContent = formatEUR(totalAmount);

    if (totalSavings > 0.01) {
      el.cartSavingsRow.classList.remove('hidden');
      el.cartSummarySavings.textContent = `-${formatEUR(totalSavings)}`;
    } else {
      el.cartSavingsRow.classList.add('hidden');
    }

    el.cartItemsContainer.innerHTML = state.cart.map((item, idx) => {
      const p = state.productosById.get(item.producto_id);
      if (!p) return '';
      const isCaja = item.modalidad === 'caja';
      const price = isCaja ? p.precio_caja : p.precio_unitario;
      const subtotal = price * item.cantidad;

      return `
        <div class="rounded-2xl border border-amber-200/80 p-3 bg-white flex flex-col gap-2">
          <div class="flex items-start justify-between gap-2">
            <div>
              <p class="text-xs font-bold text-cocoa-900 leading-snug">${escapeHtml(p.nombre)}</p>
              <p class="text-[11px] text-cocoa-500 mt-0.5">
                ${isCaja ? `📦 Caja (${p.unidades_por_caja} uds) · ${formatEUR(price)}/caja` : `🛒 Unidad · ${formatEUR(price)}/ud`}
              </p>
            </div>
            <strong class="font-display text-sm font-extrabold text-terracotta-600 shrink-0">${formatEUR(subtotal)}</strong>
          </div>

          <div class="flex items-center justify-between gap-2 pt-1 border-t border-amber-100">
            <button type="button" data-toggle-idx="${idx}" class="cart-toggle-mod text-[11px] font-bold text-terracotta-600 hover:underline">
              Cambiar a ${isCaja ? 'Unidad' : 'Caja'}
            </button>
            <div class="inline-flex items-center gap-1.5 bg-sun-50 border border-amber-200 rounded-lg p-0.5">
              <button type="button" data-qty-idx="${idx}" data-delta="-1" class="cart-qty-btn w-6 h-6 rounded-md bg-white text-cocoa-900 font-bold text-sm hover:bg-amber-100">−</button>
              <span class="w-6 text-center text-xs font-extrabold">${item.cantidad}</span>
              <button type="button" data-qty-idx="${idx}" data-delta="1" class="cart-qty-btn w-6 h-6 rounded-md bg-white text-cocoa-900 font-bold text-sm hover:bg-amber-100">+</button>
            </div>
          </div>
        </div>
      `;
    }).join('');

    el.cartItemsContainer.querySelectorAll('.cart-qty-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        updateCartQty(Number(btn.dataset.qtyIdx), Number(btn.dataset.delta));
      });
    });

    el.cartItemsContainer.querySelectorAll('.cart-toggle-mod').forEach((btn) => {
      btn.addEventListener('click', () => {
        toggleCartItemModalidad(Number(btn.dataset.toggleIdx));
      });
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

  function updateClientTypeUI() {
    const selected = document.querySelector('input[name="tipo_cliente"]:checked')?.value || 'minorista';
    el.negocioFieldWrap.classList.toggle('hidden', selected !== 'hosteleria');

    document.querySelectorAll('.client-type-card').forEach((label) => {
      const radio = label.querySelector('input[type="radio"]');
      if (radio && radio.checked) {
        label.classList.add('border-terracotta-500', 'bg-terracotta-50/50');
        label.classList.remove('border-amber-200');
      } else {
        label.classList.remove('border-terracotta-500', 'bg-terracotta-50/50');
        label.classList.add('border-amber-200');
      }
    });
  }

  // Enviar solicitud de pedido a api/pedidos.php
  async function handleOrderSubmit(e) {
    e.preventDefault();
    if (!state.cart.length) return;

    const tipoCliente = document.querySelector('input[name="tipo_cliente"]:checked')?.value || 'minorista';

    const payload = {
      tipo_cliente: tipoCliente,
      cliente_nombre: el.inputClienteNombre.value.trim(),
      negocio_nombre: tipoCliente === 'hosteleria' ? el.inputNegocio.value.trim() : '',
      telefono: el.inputTelefono.value.trim(),
      municipio: el.inputMunicipio.value,
      direccion: el.inputDireccion.value.trim(),
      notas: el.inputNotas.value.trim(),
      items: state.cart,
    };

    el.orderError.classList.add('hidden');
    el.btnSubmitOrder.disabled = true;
    el.btnSubmitOrder.textContent = 'Registrando pedido...';

    try {
      const resp = await fetch('api/pedidos.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(payload),
      });
      const data = await resp.json();

      if (!resp.ok || !data.ok) {
        throw new Error(data.error || 'No se pudo guardar el pedido.');
      }

      const pedido = data.pedido;

      if (data.fallback) {
        state.localFallbackPedidos.unshift({
          ...pedido,
          fecha_hora: 'Ahora',
          num_referencias: pedido.lineas.length,
        });
      }

      // Vaciar carrito y mostrar confirmación lista para WhatsApp
      state.cart = [];
      el.orderForm.reset();
      updateClientTypeUI();
      renderCart();

      showOrderConfirmation(pedido, Boolean(data.fallback));
      loadRecentPedidos();
    } catch (err) {
      el.orderError.textContent = err.message;
      el.orderError.classList.remove('hidden');
    } finally {
      el.btnSubmitOrder.disabled = false;
      el.btnSubmitOrder.textContent = 'Registrar solicitud de pedido';
    }
  }

  function showOrderConfirmation(pedido, isFallback) {
    el.cartMainView.classList.add('hidden');
    el.orderSuccessView.classList.remove('hidden');

    el.confirmOrderCode.textContent = pedido.codigo_pedido;

    const lineasHtml = (pedido.lineas || []).map((l) => `
      <div class="flex justify-between gap-2 py-1 border-b border-amber-100 last:border-0">
        <span class="text-cocoa-700">${l.cantidad} × <strong>${l.modalidad === 'caja' ? 'Caja' : 'Ud'}</strong> ${escapeHtml(l.producto_nombre)}</span>
        <strong class="text-cocoa-900 shrink-0">${formatEUR(l.subtotal)}</strong>
      </div>
    `).join('');

    el.confirmOrderSummary.innerHTML = `
      <div class="flex justify-between gap-2"><span class="text-cocoa-500">Cliente:</span><strong class="text-cocoa-900">${escapeHtml(pedido.cliente_nombre)}${pedido.negocio_nombre ? ` (${escapeHtml(pedido.negocio_nombre)})` : ''}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-cocoa-500">Tarifa:</span><strong class="text-terracotta-700 uppercase">${escapeHtml(pedido.tipo_cliente)}</strong></div>
      <div class="flex justify-between gap-2"><span class="text-cocoa-500">Entrega:</span><strong class="text-cocoa-900">${escapeHtml(pedido.municipio)}${pedido.direccion ? ` · ${escapeHtml(pedido.direccion)}` : ''}</strong></div>
      <div class="pt-2 border-t border-amber-200 space-y-1">${lineasHtml}</div>
      <div class="flex justify-between items-baseline pt-2 border-t border-amber-200 text-sm">
        <span class="font-bold text-cocoa-900">Total estimado:</span>
        <strong class="font-display text-xl text-terracotta-600">${formatEUR(pedido.total_estimado)}</strong>
      </div>
      ${isFallback ? '<p class="text-[11px] text-amber-800 pt-1">Nota: Guardado en sesión local (importa database/schema.sql para persistencia en MySQL).</p>' : ''}
    `;

    const lineasWa = (pedido.lineas || [])
      .map((l) => `• ${l.cantidad} ${l.modalidad === 'caja' ? 'caja(s)' : 'ud(s)'} — ${l.producto_nombre} (${formatEUR(l.subtotal)})`)
      .join('\n');

    const waText = `🛒 *Nuevo Pedido — Sabores Latinos Mallorca*\n` +
      `🎟️ Código: ${pedido.codigo_pedido}\n` +
      `👤 Cliente: ${pedido.cliente_nombre}` +
      (pedido.negocio_nombre ? ` (${pedido.negocio_nombre})` : '') + `\n` +
      `🏷️ Tarifa: ${pedido.tipo_cliente === 'hosteleria' ? 'Hostelería / Mayorista' : 'Minorista'}\n` +
      `📍 Entrega: ${pedido.municipio}${pedido.direccion ? ' · ' + pedido.direccion : ''}\n\n` +
      `${lineasWa}\n\n` +
      `💰 *Total estimado: ${formatEUR(pedido.total_estimado)}*` +
      (pedido.notas ? `\n📝 Notas: ${pedido.notas}` : '');

    el.btnSendOrderWhatsapp.href = `https://wa.me/34600000000?text=${encodeURIComponent(waText)}`;
  }

  // Cargar últimos pedidos registrados
  async function loadRecentPedidos() {
    try {
      const resp = await fetch('api/pedidos.php', { headers: { Accept: 'application/json' } });
      const data = await resp.json();

      const list = data.db_connected ? (data.pedidos || []) : state.localFallbackPedidos;

      if (!list.length) {
        el.recentPedidosList.innerHTML = `
          <p class="p-5 text-sm text-cocoa-500">
            ${data.db_connected ? 'Aún no hay pedidos registrados.' : 'Envía una solicitud de pedido desde el carrito para verla aparecer aquí al instante (o importa database/schema.sql para cargar los pedidos de ejemplo).'}
          </p>
        `;
        return;
      }

      el.recentPedidosList.innerHTML = list.map((p) => `
        <div class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 text-sm hover:bg-sun-50/50 transition">
          <div class="flex items-center gap-3">
            <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-lg bg-cocoa-900 text-sun-300">${escapeHtml(p.codigo_pedido)}</span>
            <div>
              <p class="font-bold text-cocoa-900">
                ${escapeHtml(p.negocio_nombre || p.cliente_nombre)}
                <span class="text-[11px] font-extrabold uppercase px-2 py-0.5 rounded-full ml-1 ${
                  p.tipo_cliente === 'hosteleria' ? 'bg-sun-100 text-cocoa-900' : 'bg-terracotta-100 text-terracotta-700'
                }">${p.tipo_cliente === 'hosteleria' ? 'Hostelería' : 'Minorista'}</span>
              </p>
              <p class="text-xs text-cocoa-500">📍 ${escapeHtml(p.municipio)} · ${p.total_items} bultos/uds · ${escapeHtml(p.fecha_hora || 'Hoy')}</p>
            </div>
          </div>
          <div class="flex items-center gap-2.5">
            <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 capitalize">${escapeHtml(p.estado)}</span>
            <span class="font-display text-base font-extrabold text-terracotta-600">${formatEUR(p.total_estimado)}</span>
          </div>
        </div>
      `).join('');
    } catch {
      el.recentPedidosList.innerHTML = '<p class="p-5 text-sm text-cocoa-500">No se pudo cargar la lista de pedidos.</p>';
    }
  }

  function init() {
    el.tarifaButtons.forEach((btn) => {
      btn.addEventListener('click', () => setTarifa(btn.dataset.tarifa));
    });

    el.btnHeroHosteleria.addEventListener('click', () => {
      setTarifa('caja');
      document.getElementById('catalogo')?.scrollIntoView({ behavior: 'smooth' });
    });

    el.searchInput.addEventListener('input', (e) => {
      state.q = e.target.value;
      clearTimeout(state.searchTimer);
      state.searchTimer = setTimeout(() => loadProducts(false), 220);
    });

    el.originSelect.addEventListener('change', (e) => {
      state.origen = e.target.value;
      loadProducts(false);
    });

    document.querySelectorAll('input[name="tipo_cliente"]').forEach((radio) => {
      radio.addEventListener('change', updateClientTypeUI);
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
      if (e.key === 'Escape' && !el.cartDrawerOverlay.classList.contains('hidden')) {
        closeCartDrawer();
      }
    });

    loadProducts(true);
    loadRecentPedidos();
  }

  document.addEventListener('DOMContentLoaded', init);
})();
