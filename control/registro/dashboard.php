<?php
require_once 'phpbackend/session_check.php';
$titulo_pagina = "Dashboard";
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>POLÍTICA — <?= $titulo_pagina ?></title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><circle cx='50' cy='50' r='45' fill='%232563eb'/><rect x='30' y='18' width='9' height='34' rx='4' fill='white'/><rect x='44' y='14' width='9' height='38' rx='4' fill='white'/><rect x='58' y='18' width='9' height='34' rx='4' fill='white'/><path d='M30 48 Q30 70 50 70 Q70 70 70 48' stroke='%234db8ff' stroke-width='8' fill='none' stroke-linecap='round'/></svg>">
  <link rel="stylesheet" href="css/app.css">
  <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>

<!-- ── SVG SPRITE ─────────────────────────────────────────────────────── -->
<svg xmlns="http://www.w3.org/2000/svg" style="display:none">
  <!-- bars (menú) -->
  <symbol id="ico-bars" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
    <line x1="3" y1="6"  x2="21" y2="6"/>
    <line x1="3" y1="12" x2="21" y2="12"/>
    <line x1="3" y1="18" x2="21" y2="18"/>
  </symbol>
  <!-- gauge (dashboard) -->
  <symbol id="ico-gauge" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M12 2a10 10 0 0 1 7.38 16.75"/><path d="M4.62 18.75A10 10 0 0 1 12 2"/>
    <circle cx="12" cy="12" r="1.5" fill="currentColor"/><line x1="12" y1="10.5" x2="16" y2="7"/>
  </symbol>
  <!-- external-link (TSE) -->
  <symbol id="ico-external" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
    <polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>
  </symbol>
  <!-- search -->
  <symbol id="ico-search" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
  </symbol>
  <!-- users (todos) -->
  <symbol id="ico-users" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
    <circle cx="9" cy="7" r="4"/>
    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
  </symbol>
  <!-- user-tie (líder) -->
  <symbol id="ico-lider" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="7" r="4"/>
    <path d="M5.5 21a8.38 8.38 0 0 1 13 0"/>
    <polyline points="12 14 10 21 12 19 14 21 12 14"/>
  </symbol>
  <!-- user-group (simpatizante) -->
  <symbol id="ico-group" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="9" cy="7" r="4"/>
    <path d="M3 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2"/>
    <path d="M16 3.13a4 4 0 0 1 0 7.75"/><path d="M21 21v-2a4 4 0 0 0-3-3.87"/>
  </symbol>
  <!-- xmark (limpiar) -->
  <symbol id="ico-xmark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
  </symbol>
  <!-- id-card (vacío) -->
  <symbol id="ico-idcard" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
    <rect x="2" y="5" width="20" height="14" rx="2"/>
    <circle cx="8" cy="12" r="2"/><path d="M4 19v-1a4 4 0 0 1 4-4h.5"/>
    <line x1="14" y1="9" x2="19" y2="9"/><line x1="14" y1="13" x2="18" y2="13"/>
  </symbol>
  <!-- circle-dot (footer) -->
  <symbol id="ico-dot" viewBox="0 0 24 24" fill="currentColor">
    <circle cx="12" cy="12" r="4"/>
  </symbol>
</svg>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">
      <svg viewBox="0 0 100 110" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="50" cy="48" r="44" stroke="white" stroke-width="5" fill="none"/>
        <rect x="30" y="14" width="10" height="38" rx="5" fill="white"/>
        <rect x="44" y="10" width="10" height="42" rx="5" fill="white"/>
        <rect x="58" y="14" width="10" height="38" rx="5" fill="white"/>
        <path d="M30 48 Q30 72 50 72 Q70 72 70 48" stroke="#4db8ff" stroke-width="9" fill="none" stroke-linecap="round"/>
      </svg>
    </div>
    <div>
      <span>POLÍTICA</span>
      <small>Sistema de Registro</small>
    </div>
  </div>
  <nav class="sidebar-menu">
    <?php renderMenu(__FILE__); ?>
  </nav>
  <div class="sidebar-footer">
    <svg style="width:8px;height:8px;color:#4db8ff;margin-right:6px"><use href="#ico-dot"/></svg>
    v1.0.0 &mdash; 2025
  </div>
</aside>

<!-- MAIN -->
<div class="main">
  <header class="topbar no-print">
    <button class="topbar-btn" id="btnMenuToggle">
      <svg style="width:18px;height:18px"><use href="#ico-bars"/></svg>
    </button>
    <div class="topbar-title">
      <svg style="width:16px;height:16px;margin-right:6px"><use href="#ico-gauge"/></svg><?= $titulo_pagina ?>
    </div>
    <a href="https://www.tse.org.gt/reg-ciudadanos/sistema-de-estadisticas/consulta-de-afiliacion"
       target="_blank" rel="noopener"
       class="btn btn-tse-dashboard">
      <svg style="width:14px;height:14px"><use href="#ico-external"/></svg>
      Consultar Padrón Electoral (TSE)
    </a>
  </header>

  <div class="content">
    <!-- ── BUSCADOR HERO ── -->
    <div class="search-hero no-print">
      <div class="search-hero-title">
        <svg style="width:18px;height:18px;margin-right:6px"><use href="#ico-search"/></svg>Buscador de Registros
      </div>
      <div class="search-hero-sub">
        Busque por nombre, apellido, DPI, teléfono, comunidad, trabajo, profesión o cualquier otro dato
      </div>
      <div class="tipo-tabs">
        <button class="tipo-tab active" id="tabTodos" onclick="setTipo('todos')">
          <svg style="width:15px;height:15px"><use href="#ico-users"/></svg> Todos
        </button>
        <button class="tipo-tab" id="tabLider" onclick="setTipo('lider')">
          <svg style="width:15px;height:15px"><use href="#ico-lider"/></svg> Líderes
        </button>
        <button class="tipo-tab" id="tabSimpatizante" onclick="setTipo('simpatizante')">
          <svg style="width:15px;height:15px"><use href="#ico-group"/></svg> Simpatizantes
        </button>
      </div>
      <div class="search-main-wrap" id="searchWrap">
        <span class="search-ico" id="searchIco">
          <svg style="width:16px;height:16px"><use href="#ico-search"/></svg>
        </span>
        <input type="text" id="searchInput"
          class="search-main-input"
          placeholder="Escriba nombre, DPI, teléfono, comunidad..."
          autocomplete="off">
        <button class="search-clear" id="btnClearSearch" onclick="limpiarBusqueda()">
          <svg style="width:14px;height:14px"><use href="#ico-xmark"/></svg>
        </button>
        <div class="search-results-drop" id="searchDrop"></div>
      </div>
    </div>

    <!-- ── ÁREA BOLETA ── -->
    <div id="areaBoletaOVacio">
      <div class="boleta-wrap" id="estadoVacio">
        <div class="dash-empty">
          <svg style="width:48px;height:48px;opacity:.35"><use href="#ico-idcard"/></svg>
          <p>Busque un líder o simpatizante</p>
          <small>Los datos completos aparecerán aquí como una boleta imprimible</small>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>
<script src="js/dashboard.js"></script>
</body>
</html>