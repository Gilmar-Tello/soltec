<?php
/* ============================================================
   POLÍTICA — informes.php
   ============================================================ */
require_once 'phpbackend/session_check.php';
soloAdmin();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>POLÍTICA — Informes</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><circle cx='50' cy='50' r='45' fill='%232563eb'/><rect x='30' y='18' width='9' height='34' rx='4' fill='white'/><rect x='44' y='14' width='9' height='38' rx='4' fill='white'/><rect x='58' y='18' width='9' height='34' rx='4' fill='white'/><path d='M30 48 Q30 70 50 70 Q70 70 70 48' stroke='%234db8ff' stroke-width='8' fill='none' stroke-linecap='round'/></svg>">
  <link rel="stylesheet" href="css/app.css">
  <link rel="stylesheet" href="css/informes.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
</head>
<body>

<!-- ── SVG SPRITE ─────────────────────────────────────────────────────── -->
<svg xmlns="http://www.w3.org/2000/svg" style="display:none">
  <!-- dot -->
  <symbol id="ico-dot" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="4"/></symbol>
  <!-- bars -->
  <symbol id="ico-bars" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
    <line x1="3" y1="6"  x2="21" y2="6"/>
    <line x1="3" y1="12" x2="21" y2="12"/>
    <line x1="3" y1="18" x2="21" y2="18"/>
  </symbol>
  <!-- chart-bar -->
  <symbol id="ico-chart-bar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <rect x="3"  y="12" width="4" height="9"/><rect x="10" y="7" width="4" height="14"/>
    <rect x="17" y="3"  width="4" height="18"/><line x1="1" y1="21" x2="23" y2="21"/>
  </symbol>
  <!-- print -->
  <symbol id="ico-print" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M6 9V2h12v7"/><rect x="6" y="14" width="12" height="8"/>
    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
    <circle cx="18" cy="11" r=".5" fill="currentColor"/>
  </symbol>
  <!-- filter -->
  <symbol id="ico-filter" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
  </symbol>
  <!-- arrows-rotate -->
  <symbol id="ico-refresh" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M23 4v6h-6"/><path d="M1 20v-6h6"/>
    <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10"/><path d="M20.49 15a9 9 0 0 1-14.85 3.36L1 14"/>
  </symbol>
  <!-- users -->
  <symbol id="ico-users" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
  </symbol>
  <!-- user-group -->
  <symbol id="ico-group" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="9" cy="7" r="4"/><path d="M3 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2"/>
    <path d="M16 3.13a4 4 0 0 1 0 7.75"/><path d="M21 21v-2a4 4 0 0 0-3-3.87"/>
  </symbol>
  <!-- calendar-check -->
  <symbol id="ico-calendar-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/>
    <line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
    <polyline points="9 16 11 18 15 14"/>
  </symbol>
  <!-- id-card -->
  <symbol id="ico-idcard" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <rect x="2" y="5" width="20" height="14" rx="2"/>
    <circle cx="8" cy="12" r="2"/><path d="M4 19v-1a4 4 0 0 1 4-4h.5"/>
    <line x1="14" y1="9" x2="19" y2="9"/><line x1="14" y1="13" x2="18" y2="13"/>
  </symbol>
  <!-- map-location-dot -->
  <symbol id="ico-map" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M12 2a7 7 0 0 1 7 7c0 5-7 13-7 13S5 14 5 9a7 7 0 0 1 7-7z"/>
    <circle cx="12" cy="9" r="2.5"/>
  </symbol>
  <!-- map-pin (pequeño, inline) -->
  <symbol id="ico-pin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <line x1="12" y1="22" x2="12" y2="11"/>
    <path d="M5 11a7 7 0 0 1 14 0Z"/>
  </symbol>
  <!-- flag -->
  <symbol id="ico-flag" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/>
    <line x1="4" y1="22" x2="4" y2="15"/>
  </symbol>
  <!-- star -->
  <symbol id="ico-star" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
  </symbol>
  <!-- clipboard-check -->
  <symbol id="ico-clipboard" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
    <rect x="9" y="3" width="6" height="4" rx="1"/>
    <polyline points="9 12 11 14 15 10"/>
  </symbol>
  <!-- trophy -->
  <symbol id="ico-trophy" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M6 9H4a2 2 0 0 1-2-2V5h4"/><path d="M18 9h2a2 2 0 0 0 2-2V5h-4"/>
    <path d="M6 9a6 6 0 0 0 12 0V3H6z"/>
    <path d="M12 15v4"/><path d="M8 21h8"/>
  </symbol>
  <!-- briefcase -->
  <symbol id="ico-briefcase" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <rect x="2" y="7" width="20" height="14" rx="2"/>
    <path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/>
    <line x1="12" y1="12" x2="12" y2="12"/><line x1="2" y1="12" x2="22" y2="12"/>
  </symbol>
  <!-- calendar-days -->
  <symbol id="ico-calendar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <rect x="3" y="4" width="18" height="18" rx="2"/>
    <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/>
    <line x1="3" y1="10" x2="21" y2="10"/>
    <line x1="8"  y1="14" x2="8"  y2="14"/><line x1="12" y1="14" x2="12" y2="14"/>
    <line x1="16" y1="14" x2="16" y2="14"/>
  </symbol>
  <!-- clock-rotate-left (historial) -->
  <symbol id="ico-history" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M3 3v5h5"/><path d="M3.05 13A9 9 0 1 0 6 5.3L3 8"/>
    <path d="M12 7v5l4 2"/>
  </symbol>
  <!-- spinner -->
  <symbol id="ico-spinner" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
    <path d="M12 2a10 10 0 0 1 0 20" opacity=".3"/>
    <path d="M12 2a10 10 0 0 0-7.07 2.93"/>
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
      <svg style="width:16px;height:16px;margin-right:6px"><use href="#ico-chart-bar"/></svg>Informes y Estadísticas
    </div>
    <button class="btn btn-outline" onclick="window.print()">
      <svg style="width:14px;height:14px"><use href="#ico-print"/></svg> Imprimir
    </button>
  </header>

  <div class="content">

    <!-- FILTROS -->
    <div class="date-filter">
      <svg style="width:15px;height:15px;color:var(--purple-l)"><use href="#ico-filter"/></svg>
      <label>Campaña:</label>
      <select id="filCampania"><option value="">Todas</option></select>
      <label>Comunidad:</label>
      <select id="filComunidad"><option value="">Todas</option></select>
      <label>Desde:</label>
      <input type="date" id="filDesde">
      <span style="color:var(--muted)">—</span>
      <label>Hasta:</label>
      <input type="date" id="filHasta">
      <button class="btn btn-primary" id="btnActualizar" style="padding:8px 16px;font-size:12.5px">
        <svg style="width:13px;height:13px"><use href="#ico-refresh"/></svg> Actualizar
      </button>
    </div>

    <!-- TARJETAS RESUMEN -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon si-purple">
          <svg style="width:22px;height:22px"><use href="#ico-users"/></svg>
        </div>
        <div class="stat-info"><h3 id="statLideres">—</h3><p>Total de Líderes</p></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon si-cyan">
          <svg style="width:22px;height:22px"><use href="#ico-group"/></svg>
        </div>
        <div class="stat-info"><h3 id="statSimp">—</h3><p>Simpatizantes</p></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon si-green">
          <svg style="width:22px;height:22px"><use href="#ico-calendar-check"/></svg>
        </div>
        <div class="stat-info"><h3 id="statReuniones">—</h3><p>Reuniones</p></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon si-warn">
          <svg style="width:22px;height:22px"><use href="#ico-idcard"/></svg>
        </div>
        <div class="stat-info"><h3 id="statSinEmp">—</h3><p>Sin Empadronar</p></div>
      </div>
    </div>

    <!-- FILA 1: COMUNIDAD + CAMPAÑA -->
    <div class="charts-grid-2">
      <div class="chart-card">
        <div class="chart-head">
          <div class="chart-title">
            <svg style="width:15px;height:15px"><use href="#ico-map"/></svg> Líderes por Comunidad
          </div>
          <span class="chart-badge" id="badgeComunidad">—</span>
        </div>
        <div class="chart-wrap" style="height:260px"><canvas id="chartComunidad"></canvas></div>
      </div>
      <div class="chart-card">
        <div class="chart-head">
          <div class="chart-title">
            <svg style="width:15px;height:15px"><use href="#ico-flag"/></svg> Líderes por Campaña
          </div>
          <span class="chart-badge" id="badgeCampania">—</span>
        </div>
        <div class="chart-wrap" style="height:260px"><canvas id="chartCampania"></canvas></div>
      </div>
    </div>

    <!-- FILA 2: TIPO + EMPADRONAMIENTO + ASISTENCIA -->
    <div class="charts-grid-3">
      <div class="chart-card">
        <div class="chart-head">
          <div class="chart-title">
            <svg style="width:15px;height:15px"><use href="#ico-star"/></svg> Tipo de Líder
          </div>
        </div>
        <div class="chart-wrap" style="height:220px"><canvas id="chartTipo"></canvas></div>
      </div>
      <div class="chart-card">
        <div class="chart-head">
          <div class="chart-title">
            <svg style="width:15px;height:15px"><use href="#ico-idcard"/></svg> Empadronamiento
          </div>
        </div>
        <div class="chart-wrap" style="height:220px"><canvas id="chartEmp"></canvas></div>
      </div>
      <div class="chart-card">
        <div class="chart-head">
          <div class="chart-title">
            <svg style="width:15px;height:15px"><use href="#ico-clipboard"/></svg> Asistencia a Reuniones
          </div>
        </div>
        <div class="chart-wrap" style="height:220px"><canvas id="chartAsistencia"></canvas></div>
      </div>
    </div>

    <!-- FILA 3: TOP + TRABAJOS -->
    <div class="top-grid">
      <div class="chart-card">
        <div class="chart-head">
          <div class="chart-title">
            <svg style="width:15px;height:15px"><use href="#ico-trophy"/></svg> Top Líderes con más Simpatizantes
          </div>
        </div>
        <div class="rank-list" id="rankList">
          <p style="color:var(--muted);font-size:13px;padding:10px">Cargando...</p>
        </div>
      </div>
      <div class="chart-card">
        <div class="chart-head">
          <div class="chart-title">
            <svg style="width:15px;height:15px"><use href="#ico-briefcase"/></svg> Distribución por Trabajo
          </div>
        </div>
        <div id="trabajosBars">
          <p style="color:var(--muted);font-size:13px">Cargando...</p>
        </div>
      </div>
    </div>

    <!-- FILA 4: ÚLTIMAS REUNIONES -->
    <div class="table-card">
      <div class="table-head-bar">
        <div class="table-head-title">
          <svg style="width:15px;height:15px"><use href="#ico-calendar"/></svg> Últimas Reuniones
        </div>
        <a href="reuniones.php" style="font-size:12.5px;color:var(--purple-l);font-weight:600">Ver todas →</a>
      </div>
      <table>
        <thead>
          <tr><th>#</th><th>Reunión</th><th>Lugar</th><th>Fecha</th><th>Citados</th><th>Asistieron</th><th>Estado</th></tr>
        </thead>
        <tbody id="tablaReuniones">
          <tr><td colspan="7" style="text-align:center;padding:20px;color:var(--muted)">Cargando...</td></tr>
        </tbody>
      </table>
    </div>

    <!-- FILA 5: ÚLTIMOS LÍDERES -->
    <div class="table-card">
      <div class="table-head-bar">
        <div class="table-head-title">
          <svg style="width:15px;height:15px"><use href="#ico-history"/></svg> Últimos Líderes Registrados
        </div>
        <a href="lideres.php" style="font-size:12.5px;color:var(--purple-l);font-weight:600">Ver todos →</a>
      </div>
      <table>
        <thead>
          <tr><th>#</th><th>Nombre</th><th>Comunidad</th><th>Tipo</th><th>Campaña</th><th>Empadronado</th><th>Fecha Reg.</th></tr>
        </thead>
        <tbody id="tablaLideres">
          <tr><td colspan="7" style="text-align:center;padding:20px;color:var(--muted)">Cargando...</td></tr>
        </tbody>
      </table>
    </div>

  </div>
</div>

<script src="js/informes.js"></script>
</body>
</html>