<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Sabores Latinos Mallorca — Distribuidora Mayorista y Minorista de Productos Latinos</title>
  <meta name="description" content="Catálogo online de productos latinos en Mallorca. Harinas, salsas, bebidas, congelados y snacks con tarifa minorista y precios por caja para hostelería." />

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
            terracotta: {
              50: '#fef4f2',
              100: '#fde7e2',
              200: '#fbd2c9',
              500: '#d95338',
              600: '#c84b31',
              700: '#a83820',
              800: '#892d1b',
            },
            sun: {
              50: '#fffbeb',
              100: '#fef3c7',
              300: '#fcd34d',
              400: '#fbbf24',
              500: '#f59e0b',
              600: '#d97706',
            },
            cocoa: {
              900: '#241b18',
              700: '#4a3c37',
              500: '#76655e',
            }
          }
        }
      }
    };
  </script>

  <!-- Estilos propios (ruta relativa) -->
  <link rel="stylesheet" href="assets/css/styles.css" />
</head>
<body class="bg-[#fffdf9] text-cocoa-900 antialiased selection:bg-sun-300 selection:text-cocoa-900 pb-20 lg:pb-0">

  <!-- Barra superior Sello ProDigital Mallorca -->
  <div class="bg-cocoa-900 text-amber-50 border-b border-white/10">
    <div class="max-w-6xl mx-auto px-4 py-2 flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm">
      <p class="leading-snug">
        Demo interactiva desarrollada por <strong class="text-white font-semibold">ProDigital Mallorca</strong> — ¿Quieres este sistema para tu negocio?
      </p>
      <a
        href="https://wa.me/34600000000?text=Hola%20ProDigital%20Mallorca%2C%20he%20probado%20la%20demo%20de%20distribuidora%20latina%20(Sabores%20Latinos%20Mallorca)%20y%20quiero%20informaci%C3%B3n%20para%20mi%20negocio."
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center gap-1.5 bg-sun-400 hover:bg-sun-300 text-cocoa-900 font-bold px-3 py-1 rounded-full transition text-xs shrink-0"
      >
        Hablar por WhatsApp
      </a>
    </div>
  </div>

  <!-- Header -->
  <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-amber-200/70">
    <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between gap-3">
      <a href="#inicio" class="flex items-center gap-2.5">
        <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-terracotta-500 to-sun-500 flex items-center justify-center text-white shadow-md shadow-terracotta-600/20 font-display font-extrabold text-lg">
          SL
        </span>
        <div>
          <span class="font-display font-extrabold text-cocoa-900 text-lg leading-none block tracking-tight">Sabores Latinos Mallorca</span>
          <span class="text-[11px] text-terracotta-600 font-bold tracking-wide uppercase">Minorista & Hostelería · Reparto 24h</span>
        </div>
      </a>

      <nav class="hidden md:flex items-center gap-6 text-sm font-semibold text-cocoa-700">
        <a href="#catalogo" class="hover:text-terracotta-600 transition">Catálogo</a>
        <a href="#pedidos-recientes" class="hover:text-terracotta-600 transition">Últimos pedidos</a>
        <a href="#reparto" class="hover:text-terracotta-600 transition">Reparto Mallorca</a>
      </nav>

      <!-- Botón abrir carrito -->
      <button
        type="button"
        id="btnOpenCartHeader"
        class="relative inline-flex items-center gap-2 bg-terracotta-600 hover:bg-terracotta-700 text-white font-bold text-sm px-4 py-2.5 rounded-xl transition shadow-md shadow-terracotta-600/20"
      >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
        </svg>
        <span class="hidden sm:inline">Mi pedido</span>
        <span id="cartCountHeader" class="inline-flex items-center justify-center min-w-[22px] h-[22px] px-1.5 rounded-full bg-sun-400 text-cocoa-900 text-xs font-extrabold">0</span>
      </button>
    </div>
  </header>

  <!-- Hero: Impacto en 3 segundos -->
  <section id="inicio" class="relative overflow-hidden bg-gradient-to-br from-sun-50 via-white to-terracotta-50/70 border-b border-amber-200/70 warm-pattern">
    <div class="max-w-6xl mx-auto px-4 py-10 sm:py-14 grid lg:grid-cols-12 gap-8 items-center">
      <div class="lg:col-span-7">
        <div class="inline-flex items-center gap-2 bg-white border border-sun-300 rounded-full px-3.5 py-1.5 text-xs sm:text-sm font-bold text-terracotta-700 shadow-xs mb-4">
          <span class="w-2 h-2 rounded-full bg-terracotta-600 pulse-warm"></span>
          Stock en almacén Palma · Reparto a toda Mallorca
        </div>

        <h1 class="font-display text-3xl sm:text-5xl font-extrabold text-cocoa-900 leading-[1.08] tracking-tight mb-4">
          Auténticos <span class="text-terracotta-600">productos latinos</span> al mejor precio por unidad o por caja
        </h1>

        <p class="text-cocoa-700 text-base sm:text-lg leading-relaxed max-w-xl mb-6">
          Harinas, salsas, bebidas, congelados y snacks de Colombia, Venezuela, México, Perú, Argentina y Ecuador. Cambia entre tarifa <strong>Minorista</strong> y <strong>Hostelería</strong> en un toque y envía tu pedido por WhatsApp.
        </p>

        <div class="flex flex-col sm:flex-row gap-3">
          <a
            href="#catalogo"
            class="inline-flex items-center justify-center gap-2 bg-terracotta-600 hover:bg-terracotta-700 text-white font-bold text-base px-6 py-3.5 rounded-xl transition shadow-lg shadow-terracotta-600/20"
          >
            Explorar catálogo y pedir
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
          </a>
          <button
            type="button"
            id="btnHeroHosteleria"
            class="inline-flex items-center justify-center gap-2 bg-sun-400 hover:bg-sun-300 text-cocoa-900 font-extrabold text-base px-6 py-3.5 rounded-xl transition shadow-sm"
          >
            📦 Ver precios Hostelería (Cajas)
          </button>
        </div>

        <div class="grid grid-cols-3 gap-3 mt-8 pt-6 border-t border-amber-200/80 max-w-lg">
          <div>
            <p class="font-display text-2xl font-extrabold text-terracotta-600">24h</p>
            <p class="text-xs text-cocoa-500">Entrega en Palma e isla</p>
          </div>
          <div>
            <p class="font-display text-2xl font-extrabold text-cocoa-900">-16%</p>
            <p class="text-xs text-cocoa-500">Ahorro medio por caja</p>
          </div>
          <div>
            <p class="font-display text-2xl font-extrabold text-terracotta-600">6 Países</p>
            <p class="text-xs text-cocoa-500">Importación directa</p>
          </div>
        </div>
      </div>

      <!-- Tarjeta destacada derecha -->
      <div class="lg:col-span-5">
        <div class="bg-white rounded-3xl border border-amber-200 shadow-xl overflow-hidden">
          <div class="relative h-48 sm:h-56 bg-terracotta-100">
            <img
              src="https://images.unsplash.com/photo-1565299585323-38d6b0865b47?auto=format&fit=crop&w=1000&q=80"
              alt="Productos gastronómicos latinos en Sabores Latinos Mallorca"
              class="w-full h-full object-cover"
              loading="eager"
            />
            <div class="absolute inset-0 bg-gradient-to-t from-cocoa-900/75 via-transparent to-transparent"></div>
            <div class="absolute bottom-3 left-4 right-4 text-white">
              <span class="inline-block text-[10px] font-extrabold uppercase tracking-wider bg-sun-400 text-cocoa-900 px-2.5 py-0.5 rounded-full mb-1">Distribución B2B & B2C</span>
              <p class="font-display font-bold text-lg leading-tight">Abastecemos bares, areperas, restaurantes y hogares en Mallorca</p>
            </div>
          </div>
          <div class="p-4 grid grid-cols-2 gap-3 bg-sun-50/50 text-xs">
            <div class="bg-white rounded-xl p-3 border border-amber-200/70">
              <p class="font-bold text-cocoa-900">🛒 Tarifa Minorista</p>
              <p class="text-cocoa-500 mt-0.5">Compra desde 1 unidad sin pedido mínimo.</p>
            </div>
            <div class="bg-white rounded-xl p-3 border border-terracotta-200">
              <p class="font-bold text-terracotta-700">📦 Tarifa Hostelería</p>
              <p class="text-cocoa-500 mt-0.5">Cajas cerradas con albarán y factura.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Catálogo Dinámico -->
  <main id="catalogo" class="max-w-6xl mx-auto px-4 py-10 sm:py-12">

    <!-- Aviso dinámico si MySQL aún no está importado -->
    <div id="dbFallbackBanner" class="hidden mb-6 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-amber-900">
      <div class="flex items-start gap-3">
        <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
        </svg>
        <div class="text-sm">
          <p class="font-bold">Modo demostración sin MySQL activo</p>
          <p class="text-amber-800 mt-0.5">
            La base de datos <code class="bg-amber-100 px-1.5 py-0.5 rounded font-mono text-xs">demo_latinos</code> aún no se ha importado. Puedes filtrar, buscar y crear pedidos completos en memoria. Importa <code class="bg-amber-100 px-1.5 py-0.5 rounded font-mono text-xs">database/schema.sql</code> para persistencia real.
          </p>
        </div>
      </div>
    </div>

    <!-- Encabezado catálogo + Selector de tarifa Minorista / Hostelería -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 mb-6">
      <div>
        <div class="flex items-center gap-2.5 flex-wrap">
          <span class="text-xs font-extrabold uppercase tracking-wider text-terracotta-600">Catálogo en tiempo real</span>
          <span id="dbStatusBadge" class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-amber-100 text-cocoa-700">
            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Conectando...
          </span>
        </div>
        <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-cocoa-900 mt-1">
          Elige tu tarifa y añade productos al pedido
        </h2>
      </div>

      <!-- Toggle Tarifa Minorista vs Hostelería (Caja) -->
      <div class="bg-white border-2 border-amber-300 p-1.5 rounded-2xl inline-flex shadow-xs self-start lg:self-auto w-full sm:w-auto" role="group" aria-label="Selector de tarifa">
        <button
          type="button"
          data-tarifa="unidad"
          class="tarifa-btn flex-1 sm:flex-none px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition bg-terracotta-600 text-white shadow-xs"
        >
          🛒 Minorista (Unidad)
        </button>
        <button
          type="button"
          data-tarifa="caja"
          class="tarifa-btn flex-1 sm:flex-none px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition text-cocoa-700 hover:bg-sun-50"
        >
          📦 Hostelería (Por Caja)
        </button>
      </div>
    </div>

    <!-- Barra de búsqueda, país de origen y categorías -->
    <section class="bg-white rounded-2xl border border-amber-200/80 p-4 shadow-xs mb-6 space-y-3.5">
      <div class="grid sm:grid-cols-12 gap-3">
        <!-- Buscador en tiempo real -->
        <div class="sm:col-span-8 relative">
          <svg class="w-4 h-4 text-cocoa-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
          </svg>
          <input
            type="search"
            id="searchInput"
            placeholder="Buscar producto, marca o país (ej. P.A.N., Ají, Inca Kola, Tequeños, México...)"
            class="w-full rounded-xl bg-sun-50/40 border border-amber-200 pl-10 pr-4 py-2.5 text-sm text-cocoa-900 placeholder-cocoa-500/75 focus:outline-none focus:ring-2 focus:ring-terracotta-500 focus:bg-white"
          />
        </div>

        <!-- Filtro País de origen -->
        <div class="sm:col-span-4">
          <select
            id="originSelect"
            aria-label="Filtrar por país de origen"
            class="w-full rounded-xl bg-sun-50/40 border border-amber-200 px-3.5 py-2.5 text-sm font-semibold text-cocoa-900 focus:outline-none focus:ring-2 focus:ring-terracotta-500 cursor-pointer"
          >
            <option value="all">🌎 Todos los países</option>
          </select>
        </div>
      </div>

      <!-- Chips de categoría -->
      <div id="categoryChips" class="flex gap-2 overflow-x-auto no-scrollbar pb-0.5">
        <button type="button" data-cat="all" class="cat-chip shrink-0 px-3.5 py-2 rounded-xl text-xs font-extrabold bg-cocoa-900 text-white transition">
          Todas las categorías
        </button>
      </div>
    </section>

    <!-- Contador de resultados -->
    <div class="flex items-center justify-between text-xs text-cocoa-500 mb-4 px-1">
      <p id="resultsCounter">Cargando productos...</p>
      <p id="activeTariffHint" class="font-bold text-terracotta-700">Mostrando precio unitario (Minorista)</p>
    </div>

    <!-- Parrilla de Productos -->
    <section id="productsGrid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5" aria-live="polite">
      <div class="h-80 rounded-2xl bg-amber-50/70 border border-amber-100 animate-pulse"></div>
      <div class="h-80 rounded-2xl bg-amber-50/70 border border-amber-100 animate-pulse"></div>
      <div class="h-80 rounded-2xl bg-amber-50/70 border border-amber-100 animate-pulse"></div>
    </section>

    <!-- Últimos pedidos registrados (persistencia real) -->
    <section id="pedidos-recientes" class="mt-14 bg-white rounded-2xl border border-amber-200/80 shadow-xs overflow-hidden">
      <div class="px-5 py-4 bg-cocoa-900 text-white flex flex-wrap items-center justify-between gap-2">
        <div>
          <h3 class="font-display font-bold text-base sm:text-lg">Últimas solicitudes de pedido registradas</h3>
          <p class="text-xs text-amber-200/80">Pedidos en vivo desde la base de datos de almacén en Palma</p>
        </div>
        <button
          type="button"
          id="btnRefreshPedidos"
          class="text-xs font-bold bg-white/10 hover:bg-white/20 text-white px-3 py-1.5 rounded-lg transition"
        >
          Actualizar lista
        </button>
      </div>
      <div id="recentPedidosList" class="divide-y divide-amber-100">
        <p class="p-5 text-sm text-cocoa-500">Cargando pedidos recientes...</p>
      </div>
    </section>

    <!-- Información de reparto en Mallorca -->
    <section id="reparto" class="mt-12 bg-gradient-to-br from-terracotta-600 to-terracotta-800 text-white rounded-3xl p-6 sm:p-10">
      <div class="grid md:grid-cols-3 gap-6 items-center">
        <div class="md:col-span-2">
          <span class="text-xs font-extrabold uppercase tracking-widest text-sun-300">Logística propia en la isla</span>
          <h2 class="font-display text-2xl sm:text-3xl font-extrabold mt-1">Reparto refrigerado y seco en toda Mallorca</h2>
          <p class="text-terracotta-100 text-sm sm:text-base mt-2 max-w-xl">
            Desde nuestra nave en Polígono Son Castelló repartimos a Palma, Calvià, Marratxí, Inca, Manacor, Alcúdia y Llucmajor en menos de 24 horas laborables.
          </p>
          <div class="grid sm:grid-cols-3 gap-3 mt-6 text-sm">
            <div class="bg-black/20 rounded-xl p-3.5 border border-white/10">
              <p class="font-bold text-sun-300">🚚 Envío Gratis</p>
              <p class="text-xs text-terracotta-100 mt-1">Pedidos hostelería desde 90€ o minorista desde 45€.</p>
            </div>
            <div class="bg-black/20 rounded-xl p-3.5 border border-white/10">
              <p class="font-bold text-sun-300">❄️ Cadena de Frío</p>
              <p class="text-xs text-terracotta-100 mt-1">Furgonetas isotermo para tequeños, yuca y quesos.</p>
            </div>
            <div class="bg-black/20 rounded-xl p-3.5 border border-white/10">
              <p class="font-bold text-sun-300">🧾 Facturación B2B</p>
              <p class="text-xs text-terracotta-100 mt-1">Albarán inmediato y precios pactados por volumen.</p>
            </div>
          </div>
        </div>
        <div class="bg-black/25 border border-white/15 rounded-2xl p-5 backdrop-blur-xs">
          <p class="text-xs uppercase tracking-widest text-sun-300 font-bold">Almacén y Atención</p>
          <p class="font-display font-bold text-xl mt-1">Sabores Latinos Mallorca</p>
          <ul class="text-sm text-amber-50 space-y-2 mt-3">
            <li>📍 C/ Gremi Fusters, 18 · Son Castelló, Palma</li>
            <li>🕒 Lun–Sáb: 08:00 – 19:00</li>
            <li>📞 Pedidos: 971 00 00 04</li>
          </ul>
          <a href="#catalogo" class="mt-4 w-full inline-flex items-center justify-center bg-sun-400 hover:bg-sun-300 text-cocoa-900 font-extrabold text-sm py-2.5 rounded-xl transition">
            Hacer pedido ahora
          </a>
        </div>
      </div>
    </section>
  </main>

  <!-- Pie de página Sello ProDigital Mallorca -->
  <footer class="bg-cocoa-900 text-amber-100/80 border-t border-white/10 mt-12">
    <div class="max-w-6xl mx-auto px-4 py-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm">
      <div>
        <p class="font-semibold text-white">
          Demo interactiva desarrollada por <span class="text-sun-400">ProDigital Mallorca</span> — ¿Quieres este sistema para tu negocio?
        </p>
        <p class="text-xs text-amber-100/60 mt-1">
          Catálogo B2B/B2C con tarifas por caja, stock y pedidos por WhatsApp para distribuidoras en Mallorca.
        </p>
      </div>
      <a
        href="https://wa.me/34600000000?text=Hola%20ProDigital%20Mallorca%2C%20quiero%20un%20cat%C3%A1logo%20con%20pedidos%20como%20Sabores%20Latinos%20Mallorca."
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center gap-2 bg-sun-400 hover:bg-sun-300 text-cocoa-900 font-extrabold px-4 py-2.5 rounded-xl transition shrink-0"
      >
        Solicitar presupuesto por WhatsApp
      </a>
    </div>
  </footer>

  <!-- Barra flotante inferior en móvil para ver el carrito -->
  <div id="mobileCartBar" class="fixed bottom-0 inset-x-0 z-30 lg:hidden bg-white border-t border-amber-200 px-4 py-3 shadow-2xl hidden">
    <button
      type="button"
      id="btnOpenCartMobile"
      class="w-full bg-terracotta-600 hover:bg-terracotta-700 text-white font-bold py-3 px-4 rounded-xl flex items-center justify-between shadow-md"
    >
      <span class="inline-flex items-center gap-2 text-sm">
        <span id="cartCountMobile" class="bg-sun-400 text-cocoa-900 font-extrabold text-xs px-2 py-0.5 rounded-full">0</span>
        Ver mi pedido
      </span>
      <span id="cartTotalMobile" class="font-display text-lg font-extrabold">0,00€</span>
    </button>
  </div>

  <!-- Drawer Lateral del Carrito y Solicitud de Pedido -->
  <div id="cartDrawerOverlay" class="fixed inset-0 z-50 hidden bg-cocoa-900/70 backdrop-blur-xs justify-end" role="dialog" aria-modal="true" aria-labelledby="cartDrawerTitle">
    <div class="bg-white w-full max-w-md h-full flex flex-col shadow-2xl animate-pop">

      <!-- Cabecera Drawer -->
      <div class="bg-cocoa-900 text-white px-5 py-4 flex items-center justify-between">
        <div>
          <p class="text-[11px] font-bold uppercase tracking-wider text-sun-400">Solicitud de pedido</p>
          <h3 id="cartDrawerTitle" class="font-display text-lg font-bold">Tu carrito</h3>
        </div>
        <button type="button" id="btnCloseCart" class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition" aria-label="Cerrar carrito">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Contenido scrollable del Drawer -->
      <div class="flex-1 overflow-y-auto p-5 space-y-5">

        <!-- Vista 1: Carrito + Formulario -->
        <div id="cartMainView" class="space-y-5">
          <!-- Líneas del carrito -->
          <div id="cartItemsContainer" class="space-y-2.5">
            <p class="text-sm text-cocoa-500 text-center py-8">Tu carrito está vacío. Añade productos del catálogo.</p>
          </div>

          <!-- Totales -->
          <div id="cartTotalsBox" class="hidden rounded-2xl bg-sun-50 border border-amber-200 p-4 space-y-1.5 text-sm">
            <div class="flex justify-between text-cocoa-700">
              <span>Artículos / cajas:</span>
              <strong id="cartSummaryItems">0</strong>
            </div>
            <div id="cartSavingsRow" class="hidden flex justify-between text-emerald-700 text-xs font-bold">
              <span>Ahorro tarifa Hostelería (cajas):</span>
              <span id="cartSummarySavings">0,00€</span>
            </div>
            <div class="flex justify-between items-baseline pt-2 border-t border-amber-200">
              <span class="font-bold text-cocoa-900">Total estimado:</span>
              <strong id="cartSummaryTotal" class="font-display text-2xl font-extrabold text-terracotta-600">0,00€</strong>
            </div>
          </div>

          <!-- Formulario de solicitud de pedido -->
          <form id="orderForm" class="hidden space-y-3.5 pt-2 border-t border-amber-100">
            <p class="font-display font-bold text-base text-cocoa-900">Datos para entrega / recogida</p>

            <div class="grid grid-cols-2 gap-2">
              <label class="flex items-center gap-2 p-2.5 rounded-xl border-2 border-terracotta-500 bg-terracotta-50/50 cursor-pointer text-xs font-bold client-type-card">
                <input type="radio" name="tipo_cliente" value="minorista" checked class="accent-terracotta-600" />
                🛒 Particular
              </label>
              <label class="flex items-center gap-2 p-2.5 rounded-xl border-2 border-amber-200 cursor-pointer text-xs font-bold client-type-card">
                <input type="radio" name="tipo_cliente" value="hosteleria" class="accent-terracotta-600" />
                🍽️ Hostelería / Tienda
              </label>
            </div>

            <div id="negocioFieldWrap" class="hidden">
              <label for="inputNegocio" class="block text-xs font-bold text-cocoa-700 mb-1">Nombre del bar, restaurante o tienda</label>
              <input type="text" id="inputNegocio" placeholder="Ej. Arepera El Parc Palma" class="w-full rounded-xl border border-amber-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-terracotta-500" />
            </div>

            <div class="grid sm:grid-cols-2 gap-2.5">
              <div>
                <label for="inputClienteNombre" class="block text-xs font-bold text-cocoa-700 mb-1">Tu nombre *</label>
                <input type="text" id="inputClienteNombre" required minlength="2" placeholder="Ej. Andrés Morales" class="w-full rounded-xl border border-amber-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-terracotta-500" />
              </div>
              <div>
                <label for="inputTelefono" class="block text-xs font-bold text-cocoa-700 mb-1">Teléfono / WhatsApp *</label>
                <input type="tel" id="inputTelefono" required minlength="6" placeholder="Ej. 611 408 219" class="w-full rounded-xl border border-amber-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-terracotta-500" />
              </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-2.5">
              <div>
                <label for="inputMunicipio" class="block text-xs font-bold text-cocoa-700 mb-1">Municipio (Mallorca)</label>
                <select id="inputMunicipio" class="w-full rounded-xl border border-amber-200 px-3 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-terracotta-500">
                  <option value="Palma">Palma</option>
                  <option value="Marratxí">Marratxí</option>
                  <option value="Calvià">Calvià</option>
                  <option value="Inca">Inca</option>
                  <option value="Manacor">Manacor</option>
                  <option value="Llucmajor">Llucmajor</option>
                  <option value="Alcúdia">Alcúdia</option>
                  <option value="Sóller">Sóller</option>
                  <option value="Recogida en almacén">Recogida en almacén Palma</option>
                </select>
              </div>
              <div>
                <label for="inputDireccion" class="block text-xs font-bold text-cocoa-700 mb-1">Dirección de entrega</label>
                <input type="text" id="inputDireccion" placeholder="C/ Blanquerna, 28" class="w-full rounded-xl border border-amber-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-terracotta-500" />
              </div>
            </div>

            <div>
              <label for="inputNotas" class="block text-xs font-bold text-cocoa-700 mb-1">Notas (horario entrega, factura...)</label>
              <input type="text" id="inputNotas" placeholder="Ej. Entregar antes de las 13:00" class="w-full rounded-xl border border-amber-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-terracotta-500" />
            </div>

            <div id="orderError" class="hidden rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold p-3"></div>

            <button
              type="submit"
              id="btnSubmitOrder"
              class="w-full bg-terracotta-600 hover:bg-terracotta-700 disabled:opacity-60 text-white font-extrabold py-3.5 rounded-xl transition shadow-md text-sm"
            >
              Registrar solicitud de pedido
            </button>
          </form>
        </div>

        <!-- Vista 2: Confirmación de pedido lista para WhatsApp -->
        <div id="orderSuccessView" class="hidden text-center py-4 space-y-4 animate-pop">
          <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto">
            <svg class="w-9 h-9" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
          </div>
          <div>
            <span class="text-xs font-extrabold uppercase tracking-wider text-terracotta-600">¡Solicitud registrada!</span>
            <h4 class="font-display text-2xl font-extrabold text-cocoa-900 mt-1">Pedido listo para almacén</h4>
            <p class="text-xs text-cocoa-500 mt-1">Código: <strong id="confirmOrderCode" class="font-mono text-sm text-cocoa-900 bg-sun-100 px-2.5 py-0.5 rounded"></strong></p>
          </div>

          <div id="confirmOrderSummary" class="text-left rounded-2xl bg-sun-50/70 border border-amber-200 p-4 text-xs space-y-2">
            <!-- Rellenado dinámicamente -->
          </div>

          <div class="space-y-2.5 pt-2">
            <a
              id="btnSendOrderWhatsapp"
              href="#"
              target="_blank"
              rel="noopener noreferrer"
              class="w-full inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm py-3.5 px-4 rounded-xl transition shadow-sm"
            >
              Enviar resumen del pedido por WhatsApp
            </a>
            <button
              type="button"
              id="btnContinueShopping"
              class="w-full bg-cocoa-900 hover:bg-cocoa-700 text-white font-bold text-sm py-3 px-4 rounded-xl transition"
            >
              Seguir viendo el catálogo
            </button>
          </div>
        </div>

      </div>
    </div>
  </div>

  <!-- Toast de confirmación rápida al añadir -->
  <div id="toastNotice" class="fixed bottom-20 lg:bottom-6 left-1/2 -translate-x-1/2 z-40 hidden bg-cocoa-900 text-white text-xs sm:text-sm font-bold px-4 py-2.5 rounded-full shadow-xl border border-sun-400/40"></div>

  <!-- Lógica principal ES6+ (ruta relativa) -->
  <script src="assets/js/app.js"></script>
</body>
</html>
