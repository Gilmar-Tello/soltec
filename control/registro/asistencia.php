<?php
$titulo_pagina = "Asistencia";
require_once 'phpbackend/session_check.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>POLÍTICA — <?= $titulo_pagina ?></title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><circle cx='50' cy='50' r='45' fill='%232563eb'/><rect x='30' y='18' width='9' height='34' rx='4' fill='white'/><rect x='44' y='14' width='9' height='38' rx='4' fill='white'/><rect x='58' y='18' width='9' height='34' rx='4' fill='white'/><path d='M30 48 Q30 70 50 70 Q70 70 70 48' stroke='%234db8ff' stroke-width='8' fill='none' stroke-linecap='round'/></svg>">
  <link rel="stylesheet" href="css/app.css">
  <link rel="stylesheet" href="css/asistencia.css">
</head>
<body>

<!-- ── SVG SPRITE ──────────────────────────────────────────── -->
<svg xmlns="http://www.w3.org/2000/svg" style="display:none">
  <symbol id="ico-dot" viewBox="0 0 24 24" fill="currentColor">
    <circle cx="12" cy="12" r="4"/>
  </symbol>
  <symbol id="ico-bars" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
    <line x1="3" y1="6"  x2="21" y2="6"/>
    <line x1="3" y1="12" x2="21" y2="12"/>
    <line x1="3" y1="18" x2="21" y2="18"/>
  </symbol>
  <symbol id="ico-clipboard" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
    <rect x="9" y="3" width="6" height="4" rx="1"/>
    <polyline points="9 12 11 14 15 10"/>
  </symbol>
  <symbol id="ico-save" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
    <polyline points="17 21 17 13 7 13 7 21"/>
    <polyline points="7 3 7 8 15 8"/>
  </symbol>
  <symbol id="ico-calendar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <rect x="3" y="4" width="18" height="18" rx="2"/>
    <line x1="16" y1="2" x2="16" y2="6"/>
    <line x1="8" y1="2" x2="8" y2="6"/>
    <line x1="3" y1="10" x2="21" y2="10"/>
    <circle cx="8" cy="15" r="1" fill="currentColor"/>
    <circle cx="12" cy="15" r="1" fill="currentColor"/>
    <circle cx="16" cy="15" r="1" fill="currentColor"/>
  </symbol>
  <symbol id="ico-search" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
  </symbol>
  <symbol id="ico-users" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
    <circle cx="9" cy="7" r="4"/>
    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
  </symbol>
  <symbol id="ico-check-circle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="12" r="10"/>
    <polyline points="9 12 11 14 15 10"/>
  </symbol>
  <symbol id="ico-x-circle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="12" r="10"/>
    <line x1="15" y1="9" x2="9" y2="15"/>
    <line x1="9" y1="9" x2="15" y2="15"/>
  </symbol>
  <symbol id="ico-note" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
    <rect x="9" y="3" width="6" height="4" rx="1"/>
    <line x1="9" y1="12" x2="15" y2="12"/>
    <line x1="9" y1="16" x2="13" y2="16"/>
  </symbol>
  <symbol id="ico-check-all" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <polyline points="20 6 9 17 4 12"/>
  </symbol>
  <symbol id="ico-reset" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
    <path d="M3 3v5h5"/>
  </symbol>
  <symbol id="ico-pdf" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
    <polyline points="14 2 14 8 20 8"/>
    <line x1="9" y1="13" x2="15" y2="13"/>
    <line x1="9" y1="17" x2="13" y2="17"/>
  </symbol>
  <symbol id="ico-excel" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
    <polyline points="14 2 14 8 20 8"/>
    <line x1="8" y1="13" x2="16" y2="13"/>
    <line x1="8" y1="17" x2="16" y2="17"/>
    <line x1="10" y1="9" x2="14" y2="9"/>
  </symbol>
  <symbol id="ico-pin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
    <circle cx="12" cy="10" r="3"/>
  </symbol>
  <symbol id="ico-clock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="12" r="10"/>
    <polyline points="12 6 12 12 16 14"/>
  </symbol>
  <symbol id="ico-exclamation" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="12" r="10"/>
    <line x1="12" y1="8" x2="12" y2="12"/>
    <circle cx="12" cy="16" r=".5" fill="currentColor"/>
  </symbol>
  <symbol id="ico-warning" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
    <line x1="12" y1="9" x2="12" y2="13"/>
    <circle cx="12" cy="17" r=".5" fill="currentColor"/>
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
    <div><span>POLÍTICA</span><small>Sistema de Registro</small></div>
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
  <header class="topbar">
    <button class="topbar-btn" id="btnMenuToggle">
      <svg style="width:18px;height:18px"><use href="#ico-bars"/></svg>
    </button>
    <div class="topbar-title">
      <svg style="width:16px;height:16px;margin-right:6px"><use href="#ico-clipboard"/></svg><?= $titulo_pagina ?>
    </div>
    <button class="btn btn-primary" id="btnGuardarAsistencia" style="display:none">
      <svg style="width:14px;height:14px"><use href="#ico-save"/></svg> Guardar Asistencia
    </button>

    <!-- jsPDF + AutoTable -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    <!-- SheetJS (Excel) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
  </header>

  <div class="content">
    <div id="alertBox" class="alert-box" style="display:none"></div>

    <!-- SELECTOR DE REUNIÓN -->
    <div class="reunion-selector">
      <div class="field">
        <label>
          <svg style="width:12px;height:12px"><use href="#ico-calendar"/></svg>
          Seleccione una Reunión
        </label>
        <select id="selectReunion" class="reunion-select-input">
          <option value="">— Cargando reuniones... —</option>
        </select>
      </div>
      <div class="search-box" id="boxBuscarLider" style="display:none; min-width:220px; flex:0.5; position:relative">
        <svg style="position:absolute;left:12px;top:50%;transform:translateY(-50%);width:13px;height:13px;color:var(--muted)"><use href="#ico-search"/></svg>
        <input type="text" id="inputBuscarLider" placeholder="Buscar líder..." style="padding-left:34px">
      </div>
      <select id="filtroAsistio" class="fsel" style="display:none; min-width:170px">
        <option value="">— Todos —</option>
        <option value="si">✅ Asistieron</option>
        <option value="no">❌ No asistieron</option>
        <option value="justificado">📋 Justificados</option>
        <option value="pendiente">⏳ Sin registrar</option>
      </select>
    </div>

    <!-- BANNER INFO REUNIÓN -->
    <div id="reunionBanner" style="display:none">
      <div class="reunion-info-banner">
        <div class="rib-icon">
          <svg style="width:20px;height:20px"><use href="#ico-calendar"/></svg>
        </div>
        <div class="rib-info">
          <div class="rib-titulo" id="ribTitulo"></div>
          <div class="rib-meta">
            <span id="ribFecha"></span>
            &nbsp;&nbsp;
            <span id="ribLugar"></span>
          </div>
        </div>
        <div class="rib-estado" id="ribEstado"></div>
      </div>

      <!-- STATS -->
      <div class="stats-row">
        <div class="stat-card">
          <div class="stat-icon total">
            <svg style="width:17px;height:17px"><use href="#ico-users"/></svg>
          </div>
          <div><div class="stat-num" id="statTotal">0</div><div class="stat-lbl">Total líderes</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon asistieron">
            <svg style="width:17px;height:17px"><use href="#ico-check-circle"/></svg>
          </div>
          <div><div class="stat-num" id="statSi">0</div><div class="stat-lbl">Asistieron</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon faltaron">
            <svg style="width:17px;height:17px"><use href="#ico-x-circle"/></svg>
          </div>
          <div><div class="stat-num" id="statNo">0</div><div class="stat-lbl">No asistieron</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon justif">
            <svg style="width:17px;height:17px"><use href="#ico-note"/></svg>
          </div>
          <div><div class="stat-num" id="statJust">0</div><div class="stat-lbl">Justificados</div></div>
        </div>
      </div>

      <!-- BARRA PROGRESO -->
      <div class="progress-wrap">
        <div class="progress-lbl">
          <span>Progreso de registro</span>
          <span id="progPct">0%</span>
        </div>
        <div class="progress-bar">
          <div class="progress-fill" id="progFill" style="width:0%"></div>
        </div>
      </div>
    </div>

    <!-- TABLA DE LÍDERES -->
    <div class="table-panel" id="panelTabla" style="display:none">
      <div class="table-header">
        <div class="table-title">
          <svg style="width:15px;height:15px"><use href="#ico-users"/></svg>
          Líderes Registrados &nbsp;<span class="badge-count" id="totalLideres">0</span>
        </div>
        <div class="table-actions">
          <button class="btn btn-outline" id="btnMarcarTodos" title="Marcar todos como asistieron">
            <svg style="width:13px;height:13px"><use href="#ico-check-all"/></svg> Todos asistieron
          </button>
          <button class="btn btn-outline" id="btnLimpiarTodos" title="Limpiar todos">
            <svg style="width:13px;height:13px"><use href="#ico-reset"/></svg> Limpiar
          </button>
          <div class="export-sep"></div>
          <button class="btn btn-export-pdf" id="btnExportPDF" title="Exportar a PDF">
            <svg style="width:13px;height:13px"><use href="#ico-pdf"/></svg> PDF
          </button>
          <button class="btn btn-export-excel" id="btnExportExcel" title="Exportar a Excel">
            <svg style="width:13px;height:13px"><use href="#ico-excel"/></svg> Excel
          </button>
        </div>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Líder</th>
              <th>Comunidad</th>
              <th>Asistencia</th>
              <th>Observación</th>
            </tr>
          </thead>
          <tbody id="tablaBody">
            <tr><td colspan="5" class="loading-row">Cargando...</td></tr>
          </tbody>
        </table>
      </div>
      <div class="pagination">
        <div class="pag-info" id="pagInfo"></div>
        <div class="pag-btns" id="pagBtns"></div>
      </div>
    </div>

    <!-- ESTADO VACÍO -->
    <div class="table-panel" id="panelVacio">
      <div class="empty-state">
        <svg style="width:48px;height:48px;opacity:.25;display:block;margin:0 auto 14px"><use href="#ico-clipboard"/></svg>
        <p>Seleccione una reunión para gestionar la asistencia</p>
        <small>Podrá marcar la asistencia de cada líder registrado</small>
      </div>
    </div>

  </div>
</div>

<div class="toast" id="toast"></div>
<script src="js/asistencia.js"></script>
</body>
</html>