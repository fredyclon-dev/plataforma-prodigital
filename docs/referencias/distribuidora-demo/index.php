<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Suministros Express Palma — Distribuidora de Suministros con Reparto 24h en Mallorca</title>
  <meta name="description" content="Catálogo online de suministros para comercios, bares y oficinas en Mallorca. Ofertas de la semana, stock en tiempo real y pedido rápido sin registro." />

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />

  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            corp: {
              950: '#071d44',
              900: '#0b2a63',
              800: '#0f3d8a',
              700: '#164ea8',
              600: '#1d4ed8',
              50:  '#eff6ff',
            },
            action: {
              50:  '#fff7ed',
              100: '#ffedd5',
              400: '#fb923c',
              500: '#f97316',
              600: '#ea580c',
              700: '#c2410c',
            }
          }
        }
      }
    };
  </script>

  <!-- Estilos propios (ruta relativa) -->
  <link rel="stylesheet" href="assets/css/styles.css" />
</head>
<body class="bg-slate-50 text-slate-900 antialiased selection:bg-action-100 selection:text-corp-950 pb-20 lg:pb-0">

  <!-- Barra superior Sello ProDigital Mallorca -->
  <div class="bg-corp-950 text-blue-100 border-b border-white/10">
    <div class="max-w-6xl mx-auto px-4 py-2 flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm">
      <p class="leading-snug">
        Demo interactiva desarrollada por <strong class="text-white font-semibold">ProDigital Mallorca</strong> — ¿Quieres este sistema para tu negocio?
      </p>
      <a
        href="https://wa.me/34600000000?text=Hola%20ProDigital%20Mallorca%2C%20he%20probado%20la%20demo%20de%20suministros%20(Suministros%20Express%20Palma)%20y%20quiero%20informaci%C3%B3n%20para%20mi%20negocio."
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center gap-1.5 bg-action-500 hover:bg-action-400 text-white font-bold px-3 py-1 rounded-full transition text-xs shrink-0"
      >
        Hablar por WhatsApp
      </a>
    </div>
  </div>

  <!-- Navegación -->
  <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200">
    <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between gap-3">
      <a href="#inicio" class="flex items-center gap-2.5">
        <span class="w-10 h-10 rounded-xl bg-corp-800 flex items-center justify-center text-white shadow-md font-display font-extrabold text-base">
          <svg class="w-6 h-6 text-action-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
          </svg>
        </span>
        <div>
          <span class="font-display font-extrabold text-corp-900 text-lg leading-none block tracking-tight">Suministros Express Palma</span>
          <span class="text-[11px] text-action-600 font-bold tracking-wide uppercase">Reparto 24h en Mallorca · Sin registro</span>
        </div>
      </a>

      <nav class="hidden md:flex items-center gap-6 text-sm font-semibold text-slate-600">
        <a href="#ofertas" class="hover:text-action-600 transition">Ofertas Semana</a>
        <a href="#catalogo" class="hover:text-corp-800 transition">Catálogo</a>
        <a href="#pedidos-recientes" class="hover:text-corp-800 transition">Pedidos en ruta</a>
      </nav>

      <!-- Botón abrir carrito rápido -->
      <button
        type="button"
        id="btnOpenCartHeader"
        class="relative inline-flex items-center gap-2 bg-action-500 hover:bg-action-600 text-white font-bold text-sm px-4 py-2.5 rounded-xl transition shadow-md shadow-action-500/20"
      >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
        </svg>
        <span class="hidden sm:inline">Pedido rápido</span>
        <span id="cartCountHeader" class="inline-flex items-center justify-center min-w-[22px] h-[22px] px-1.5 rounded-full bg-corp-950 text-white text-xs font-extrabold">0</span>
      </button>
    </div>
  </header>

  <!-- Hero: Impacto en 3 segundos -->
  <section id="inicio" class="relative overflow-hidden bg-gradient-to-br from-corp-950 via-corp-900 to-corp-800 text-white corp-grid">
    <div class="max-w-6xl mx-auto px-4 py-10 sm:py-14 grid lg:grid-cols-12 gap-8 items-center">
      <div class="lg:col-span-7">
        <div class="inline-flex items-center gap-2 bg-white/10 border border-white/15 rounded-full px-3.5 py-1.5 text-xs sm:text-sm font-bold text-action-400 mb-5">
          <span class="w-2 h-2 rounded-full bg-action-400 pulse-orange"></span>
          Stock real en Palma · Reparto en 24h laborables
        </div>

        <h1 class="font-display text-3xl sm:text-5xl font-extrabold leading-[1.08] tracking-tight mb-4">
          Suministros para tu comercio con <span class="text-action-400">reparto 24h</span> en Mallorca
        </h1>

        <p class="text-blue-100/85 text-base sm:text-lg leading-relaxed max-w-xl mb-7">
          Limpieza profesional, envases take-away, consumibles de oficina y bebidas básicas. Consulta stock al instante, aprovecha las <strong>Ofertas de la semana</strong> y haz tu pedido sin registrarte.
        </p>

        <div class="flex flex-col sm:flex-row gap-3">
          <a
            href="#ofertas"
            class="inline-flex items-center justify-center gap-2 bg-action-500 hover:bg-action-600 text-white font-extrabold text-base px-6 py-3.5 rounded-xl transition shadow-lg shadow-action-500/25"
          >
            🔥 Ver Ofertas de la Semana
          </a>
          <a
            href="#catalogo"
            class="inline-flex items-center justify-center gap-2 bg-white/10 hover:bg-white/15 border border-white/20 text-white font-bold text-base px-6 py-3.5 rounded-xl transition"
          >
            Explorar catálogo completo
          </a>
        </div>

        <div class="grid grid-cols-3 gap-3 mt-8 pt-6 border-t border-white/15 max-w-lg">
          <div>
            <p class="font-display text-2xl font-extrabold text-action-400">24h</p>
            <p class="text-xs text-blue-100/75">Entrega en toda la isla</p>
          </div>
          <div>
            <p class="font-display text-2xl font-extrabold text-white">0 Registros</p>
            <p class="text-xs text-blue-100/75">Pedido en 30 segundos</p>
          </div>
          <div>
            <p class="font-display text-2xl font-extrabold text-action-400">Gratis &gt;60€</p>
            <p class="text-xs text-blue-100/75">Portes incluidos Mallorca</p>
          </div>
        </div>
      </div>

      <!-- Tarjeta logística derecha -->
      <div class="lg:col-span-5">
        <div class="bg-white/10 border border-white/15 rounded-3xl p-5 sm:p-6 backdrop-blur-xs space-y-4">
          <div class="flex items-center justify-between border-b border-white/10 pb-3">
            <div>
              <p class="text-[11px] font-bold uppercase tracking-wider text-action-400">Rutas Express Hoy / Mañana</p>
              <p class="font-display font-bold text-lg text-white">Almacén Polígono Son Castelló</p>
            </div>
            <span class="text-xs font-extrabold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 px-2.5 py-1 rounded-full">Activo</span>
          </div>
          <ul class="space-y-2.5 text-sm text-blue-50">
            <li class="flex items-center gap-2.5"><span class="w-6 h-6 rounded-lg bg-action-500/20 text-action-400 flex items-center justify-center text-xs font-bold">1</span> Elige productos y ofertas con stock verificado</li>
            <li class="flex items-center gap-2.5"><span class="w-6 h-6 rounded-lg bg-action-500/20 text-action-400 flex items-center justify-center text-xs font-bold">2</span> Indica franja de entrega 24h (Mañana o Tarde)</li>
            <li class="flex items-center gap-2.5"><span class="w-6 h-6 rounded-lg bg-action-500/20 text-action-400 flex items-center justify-center text-xs font-bold">3</span> Recibe código de pedido y confirmación WhatsApp</li>
          </ul>
        </div>
      </div>
    </div>
  </section>

  <!-- CONTENIDO PRINCIPAL -->
  <main class="max-w-6xl mx-auto px-4 py-10 sm:py-12 space-y-12">

    <!-- Aviso dinámico si MySQL aún no se ha importado -->
    <div id="dbFallbackBanner" class="hidden rounded-2xl border border-amber-300 bg-amber-50 p-4 text-amber-900">
      <div class="flex items-start gap-3">
        <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
        </svg>
        <div class="text-sm">
          <p class="font-bold">Modo demostración sin MySQL activo</p>
          <p class="text-amber-800 mt-0.5">
            La base de datos <code class="bg-amber-100 px-1.5 py-0.5 rounded font-mono text-xs">demo_distribuidora</code> aún no se ha importado. Puedes probar las ofertas, el stock y el carrito rápido en memoria. Importa <code class="bg-amber-100 px-1.5 py-0.5 rounded font-mono text-xs">database/schema.sql</code> para persistencia real.
          </p>
        </div>
      </div>
    </div>

    <!-- SECCIÓN DESTACADA: OFERTAS DE LA SEMANA -->
    <section id="ofertas" class="bg-gradient-to-r from-action-50 via-white to-corp-50 rounded-3xl border-2 border-action-400/50 p-5 sm:p-6 shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div>
          <span class="inline-flex items-center gap-1.5 text-xs font-extrabold uppercase tracking-wider bg-action-500 text-white px-3 py-1 rounded-full">
            🔥 Ofertas de la Semana
          </span>
          <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-corp-950 mt-2">
            Precios especiales para reposición de comercios
          </h2>
        </div>
        <span id="dbStatusBadge" class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-full bg-white border border-slate-200 text-slate-600">
          <span class="w-2 h-2 rounded-full bg-slate-400"></span> Conectando...
        </span>
      </div>

      <div id="weeklyOffersGrid" class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3.5" aria-live="polite">
        <div class="h-60 rounded-2xl bg-white/80 border border-action-100 animate-pulse"></div>
        <div class="h-60 rounded-2xl bg-white/80 border border-action-100 animate-pulse"></div>
        <div class="h-60 rounded-2xl bg-white/80 border border-action-100 animate-pulse"></div>
        <div class="h-60 rounded-2xl bg-white/80 border border-action-100 animate-pulse"></div>
        <div class="h-60 rounded-2xl bg-white/80 border border-action-100 animate-pulse"></div>
      </div>
    </section>

    <!-- CATÁLOGO COMPLETO FILTRABLE -->
    <section id="catalogo">
      <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-5">
        <div>
          <span class="text-xs font-extrabold uppercase tracking-wider text-corp-700">Almacén online en vivo</span>
          <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-corp-950 mt-0.5">
            Catálogo de suministros con stock disponible
          </h2>
        </div>
        <p id="resultsCounter" class="text-xs font-semibold text-slate-500">Cargando referencias...</p>
      </div>

      <!-- Barra de búsqueda y categorías -->
      <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs mb-6 space-y-3.5">
        <div class="flex flex-col sm:flex-row gap-3">
          <div class="flex-1 relative">
            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
            </svg>
            <input
              type="search"
              id="searchInput"
              placeholder="Buscar suministro, marca o SKU (ej. desengrasante, vasos, TPV, café...)"
              class="w-full rounded-xl bg-slate-50 border border-slate-200 pl-10 pr-4 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-corp-600 focus:bg-white"
            />
          </div>
          <button
            type="button"
            id="toggleSoloOfertas"
            class="shrink-0 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl border border-action-400 bg-action-50 text-action-700 hover:bg-action-100 font-bold text-xs sm:text-sm transition"
          >
            🔥 Solo Ofertas
          </button>
        </div>

        <div id="categoryTabs" class="flex gap-2 overflow-x-auto no-scrollbar pb-0.5">
          <button type="button" data-cat="all" class="cat-tab shrink-0 px-3.5 py-2 rounded-xl text-xs font-extrabold bg-corp-800 text-white transition">
            Todos los suministros
          </button>
        </div>
      </div>

      <!-- Parrilla de productos -->
      <div id="productsGrid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5" aria-live="polite">
        <div class="h-72 rounded-2xl bg-white border border-slate-200 animate-pulse"></div>
        <div class="h-72 rounded-2xl bg-white border border-slate-200 animate-pulse"></div>
        <div class="h-72 rounded-2xl bg-white border border-slate-200 animate-pulse"></div>
      </div>
    </section>

    <!-- Últimos pedidos registrados para reparto 24h -->
    <section id="pedidos-recientes" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
      <div class="px-5 py-4 bg-corp-900 text-white flex flex-wrap items-center justify-between gap-2">
        <div>
          <h3 class="font-display font-bold text-base sm:text-lg">Últimos pedidos registrados para reparto 24h</h3>
          <p class="text-xs text-blue-200/80">Logística en vivo conectada a MySQL</p>
        </div>
        <button type="button" id="btnRefreshPedidos" class="text-xs font-bold bg-white/10 hover:bg-white/20 text-white px-3 py-1.5 rounded-lg transition">
          Actualizar pedidos
        </button>
      </div>
      <div id="recentPedidosList" class="divide-y divide-slate-100">
        <p class="p-5 text-sm text-slate-500">Cargando pedidos recientes...</p>
      </div>
    </section>
  </main>

  <!-- Pie de página Sello ProDigital Mallorca -->
  <footer class="bg-corp-950 text-blue-100/80 border-t border-white/10 mt-10">
    <div class="max-w-6xl mx-auto px-4 py-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm">
      <div>
        <p class="font-semibold text-white">
          Demo interactiva desarrollada por <span class="text-action-400">ProDigital Mallorca</span> — ¿Quieres este sistema para tu negocio?
        </p>
        <p class="text-xs text-blue-200/60 mt-1">
          Tiendas B2B de suministros con ofertas semanales, stock en tiempo real y pedidos sin registro en Mallorca.
        </p>
      </div>
      <a
        href="https://wa.me/34600000000?text=Hola%20ProDigital%20Mallorca%2C%20quiero%20una%20tienda%20de%20suministros%20como%20Suministros%20Express%20Palma."
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center gap-2 bg-action-500 hover:bg-action-600 text-white font-extrabold px-4 py-2.5 rounded-xl transition shrink-0"
      >
        Solicitar presupuesto por WhatsApp
      </a>
    </div>
  </footer>

  <!-- Barra fija inferior móvil para carrito -->
  <div id="mobileCartBar" class="fixed bottom-0 inset-x-0 z-30 lg:hidden bg-white border-t border-slate-200 px-4 py-3 shadow-2xl hidden">
    <button
      type="button"
      id="btnOpenCartMobile"
      class="w-full bg-action-500 hover:bg-action-600 text-white font-extrabold py-3 px-4 rounded-xl flex items-center justify-between shadow-md"
    >
      <span class="inline-flex items-center gap-2 text-sm">
        <span id="cartCountMobile" class="bg-corp-950 text-white font-extrabold text-xs px-2 py-0.5 rounded-full">0</span>
        Ver pedido rápido
      </span>
      <span id="cartTotalMobile" class="font-display text-lg font-extrabold">0,00€</span>
    </button>
  </div>

  <!-- Drawer Carrito de Pedido Rápido Sin Registro -->
  <div id="cartDrawerOverlay" class="fixed inset-0 z-50 hidden bg-corp-950/75 backdrop-blur-xs justify-end" role="dialog" aria-modal="true" aria-labelledby="cartDrawerTitle">
    <div class="bg-white w-full max-w-md h-full flex flex-col shadow-2xl animate-pop">

      <div class="bg-corp-900 text-white px-5 py-4 flex items-center justify-between">
        <div>
          <p class="text-[11px] font-bold uppercase tracking-wider text-action-400">Sin registro obligatorio</p>
          <h3 id="cartDrawerTitle" class="font-display text-lg font-bold">Pedido rápido 24h</h3>
        </div>
        <button type="button" id="btnCloseCart" class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition" aria-label="Cerrar carrito">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <div class="flex-1 overflow-y-auto p-5 space-y-5">

        <!-- Vista 1: Carrito + Formulario Exprés -->
        <div id="cartMainView" class="space-y-5">
          <div id="cartItemsContainer" class="space-y-2.5">
            <p class="text-sm text-slate-500 text-center py-8">Añade suministros para tramitar tu pedido 24h.</p>
          </div>

          <div id="cartTotalsBox" class="hidden rounded-2xl bg-corp-50 border border-blue-200 p-4 space-y-1.5 text-sm">
            <div class="flex justify-between text-slate-700">
              <span>Total packs / bultos:</span>
              <strong id="cartSummaryBultos">0</strong>
            </div>
            <div id="cartSavingsRow" class="hidden flex justify-between text-action-700 text-xs font-extrabold">
              <span>🔥 Ahorro Ofertas de la Semana:</span>
              <span id="cartSummarySavings">-0,00€</span>
            </div>
            <div id="freeShippingHint" class="text-[11px] font-bold text-corp-800 pt-1"></div>
            <div class="flex justify-between items-baseline pt-2 border-t border-blue-200">
              <span class="font-bold text-corp-950">Total pedido:</span>
              <strong id="cartSummaryTotal" class="font-display text-2xl font-extrabold text-corp-800">0,00€</strong>
            </div>
          </div>

          <!-- Formulario exprés sin cuenta -->
          <form id="orderForm" class="hidden space-y-3 pt-2 border-t border-slate-100">
            <p class="font-display font-bold text-base text-corp-950">Datos para reparto 24h</p>

            <div class="grid sm:grid-cols-2 gap-2.5">
              <div>
                <label for="inputNombre" class="block text-xs font-bold text-slate-700 mb-1">Nombre contacto *</label>
                <input type="text" id="inputNombre" required minlength="2" placeholder="Ej. Joan Mas" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-corp-600" />
              </div>
              <div>
                <label for="inputTelefono" class="block text-xs font-bold text-slate-700 mb-1">Teléfono / WhatsApp *</label>
                <input type="tel" id="inputTelefono" required minlength="6" placeholder="Ej. 611 720 401" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-corp-600" />
              </div>
            </div>

            <div>
              <label for="inputComercio" class="block text-xs font-bold text-slate-700 mb-1">Comercio / Bar / Empresa (opcional)</label>
              <input type="text" id="inputComercio" placeholder="Ej. Cafetería Sa Plaça" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-corp-600" />
            </div>

            <div class="grid sm:grid-cols-2 gap-2.5">
              <div>
                <label for="inputZona" class="block text-xs font-bold text-slate-700 mb-1">Zona Mallorca</label>
                <select id="inputZona" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-corp-600">
                  <option value="Palma">Palma</option>
                  <option value="Marratxí">Marratxí</option>
                  <option value="Calvià">Calvià</option>
                  <option value="Inca">Inca</option>
                  <option value="Manacor">Manacor</option>
                  <option value="Llucmajor">Llucmajor</option>
                  <option value="Alcúdia">Alcúdia</option>
                  <option value="Sóller">Sóller</option>
                </select>
              </div>
              <div>
                <label for="inputFranja" class="block text-xs font-bold text-slate-700 mb-1">Franja reparto 24h</label>
                <select id="inputFranja" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-corp-600">
                  <option value="manana_24h">🚚 Mañana 24h (08:30–13:30)</option>
                  <option value="tarde_24h">🚚 Tarde 24h (15:30–19:30)</option>
                  <option value="recogida_almacen">🏭 Recogida almacén Palma</option>
                </select>
              </div>
            </div>

            <div>
              <label for="inputDireccion" class="block text-xs font-bold text-slate-700 mb-1">Dirección de entrega</label>
              <input type="text" id="inputDireccion" placeholder="Ej. Plaça d'Espanya, 12" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-corp-600" />
            </div>

            <div>
              <label for="inputNotas" class="block text-xs font-bold text-slate-700 mb-1">Notas de entrega / albarán (opcional)</label>
              <input type="text" id="inputNotas" placeholder="Ej. Entregar por puerta lateral, factura con NIF" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-corp-600" />
            </div>

            <div id="orderError" class="hidden rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold p-3"></div>

            <button
              type="submit"
              id="btnSubmitOrder"
              class="w-full bg-action-500 hover:bg-action-600 disabled:opacity-60 text-white font-extrabold py-3.5 rounded-xl transition shadow-md text-sm"
            >
              Confirmar pedido 24h sin registro
            </button>
          </form>
        </div>

        <!-- Vista 2: Confirmación lista para WhatsApp -->
        <div id="orderSuccessView" class="hidden text-center py-4 space-y-4 animate-pop">
          <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto">
            <svg class="w-9 h-9" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
          </div>
          <div>
            <span class="text-xs font-extrabold uppercase tracking-wider text-action-600">¡Pedido registrado en almacén!</span>
            <h4 class="font-display text-2xl font-extrabold text-corp-950 mt-1">Listo para reparto 24h</h4>
            <p class="text-xs text-slate-500 mt-1">Código: <strong id="confirmOrderCode" class="font-mono text-sm text-corp-950 bg-corp-50 border border-blue-200 px-2.5 py-0.5 rounded"></strong></p>
          </div>

          <div id="confirmOrderSummary" class="text-left rounded-2xl bg-slate-50 border border-slate-200 p-4 text-xs space-y-1.5"></div>

          <div class="space-y-2.5 pt-2">
            <a id="btnSendOrderWhatsapp" href="#" target="_blank" rel="noopener noreferrer" class="w-full inline-flex items-center justify-center bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm py-3.5 px-4 rounded-xl transition">
              Enviar pedido por WhatsApp
            </a>
            <button type="button" id="btnContinueShopping" class="w-full bg-corp-900 hover:bg-corp-800 text-white font-bold text-sm py-3 px-4 rounded-xl transition">
              Seguir comprando
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Toast rápido -->
  <div id="toastNotice" class="fixed bottom-20 lg:bottom-6 left-1/2 -translate-x-1/2 z-40 hidden bg-corp-950 text-white text-xs sm:text-sm font-bold px-4 py-2.5 rounded-full shadow-xl border border-action-400/50"></div>

  <!-- Lógica principal ES6+ (ruta relativa) -->
  <script src="assets/js/app.js"></script>
</body>
</html>
