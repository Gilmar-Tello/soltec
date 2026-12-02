<?php
// votacion_comparar.php — Comparación votos vs simpatizantes (solo admin)
require_once 'phpbackend/session_check.php';
require_once 'phpbackend/votacion_lib.php';
requerirRolPagina(['administrador']);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Comparación | POLÍTICA</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='22' fill='%230d1b2a'/><text x='50' y='72' font-family='Arial,Helvetica,sans-serif' font-size='68' font-weight='bold' text-anchor='middle' fill='%234db8ff'>S</text></svg>">
  <link rel="stylesheet" href="css/app.css?v=<?= @filemtime(__DIR__ . '/css/app.css') ?>" />
  <link rel="stylesheet" href="css/votacion.css?v=<?= @filemtime(__DIR__ . '/css/votacion.css') ?>" />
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
  <symbol id="ico-map" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M3 7l6-3 6 3 6-3v13l-6 3-6-3-6 3V7z"/>
    <line x1="9" y1="4" x2="9" y2="17"/>
    <line x1="15" y1="7" x2="15" y2="20"/>
  </symbol>
  <symbol id="ico-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
    <line x1="12" y1="5" x2="12" y2="19"/>
    <line x1="5" y1="12" x2="19" y2="12"/>
  </symbol>
  <symbol id="ico-search" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
  </symbol>
  <symbol id="ico-xmark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
  </symbol>
  <symbol id="ico-save" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
    <polyline points="17 21 17 13 7 13 7 21"/>
    <polyline points="7 3 7 8 15 8"/>
  </symbol>
  <symbol id="ico-pen" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
  </symbol>
  <symbol id="ico-trash" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <polyline points="3 6 5 6 21 6"/>
    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
    <path d="M10 11v6"/><path d="M14 11v6"/>
    <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
  </symbol>
  <symbol id="ico-toggle-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <rect x="1" y="6" width="22" height="12" rx="6"/>
    <circle cx="17" cy="12" r="4" fill="currentColor" stroke="none"/>
  </symbol>
  <symbol id="ico-toggle-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <rect x="1" y="6" width="22" height="12" rx="6"/>
    <circle cx="7" cy="12" r="4" fill="currentColor" stroke="none"/>
  </symbol>
  <symbol id="ico-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
    <polyline points="20 6 9 17 4 12"/>
  </symbol>
  <symbol id="ico-warning" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
    <line x1="12" y1="9" x2="12" y2="13"/>
    <circle cx="12" cy="17" r=".5" fill="currentColor"/>
  </symbol>
  <symbol id="ico-info" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="12" r="10"/>
    <line x1="12" y1="16" x2="12" y2="12"/>
    <line x1="12" y1="8" x2="12.01" y2="8"/>
  </symbol>
  <symbol id="ico-exclamation" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="12" r="10"/>
    <line x1="12" y1="8" x2="12" y2="12"/>
    <circle cx="12" cy="16" r=".5" fill="currentColor"/>
  </symbol>
</svg>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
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
<main class="main">
  <header class="topbar">
    <button class="topbar-btn" id="btnMenuToggle"><svg style="width:18px;height:18px"><use href="#ico-bars"/></svg></button>
    <div class="topbar-title"><span>Votos vs simpatizantes</span></div>
    <button class="btn btn-outline" id="btnCsv">Exportar CSV</button>
  </header>
  <div class="content">
    <div class="alert-box" id="alertBox" style="display:none;"></div>
    <div class="v-panel">
      <div style="color:var(--muted);font-size:13px;line-height:1.6">
        Compara los votos de <b id="nomNuestro">nuestro candidato</b> en las <b>actas verificadas</b> con los simpatizantes asignados a esas mesas.
        Solo se usan cifras agregadas: no se sabe ni se registra quién votó. Uso interno, no se muestra en la pantalla pública.
      </div>
      <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:center;margin-top:12px">
        <label style="display:flex;gap:8px;align-items:center;font-size:14px;cursor:pointer"><input type="checkbox" id="chkEmp" style="width:18px;height:18px"> Contar solo simpatizantes empadronados</label>
        <div class="v-tabs"><button class="vtab activo" id="tabCom">Por comunidad</button><button class="vtab" id="tabMesa">Por mesa</button></div>
        <select class="fsel" id="filtroCom" style="display:none"><option value="">— Todas las comunidades —</option></select>
      </div>
    </div>
    <div class="v-stats" id="stats"></div>
    <div id="avisoSinMesa"></div>
    <div class="v-panel"><div class="v-scroll"><table class="v-tabla" id="tabla"></table></div>
      <div class="field-hint" style="margin-top:10px">Cumplimiento = votos nuestros ÷ simpatizantes en mesas verificadas. Más de 100% significa más votos que simpatizantes registrados. Las mesas sin acta verificada no cuentan todavía.</div>
    </div>
  </div>
</main>
<div class="toast" id="toast"></div>
<script src="js/votacion_comun.js?v=<?= @filemtime(__DIR__ . '/js/votacion_comun.js') ?>"></script>
<script src="js/votacion_comparar.js?v=<?= @filemtime(__DIR__ . '/js/votacion_comparar.js') ?>"></script>
</body>
</html>
