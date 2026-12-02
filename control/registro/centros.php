<?php
// centros.php — Centros de votación y mesas
require_once 'phpbackend/session_check.php';
soloAdmin();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Centros de votación | POLÍTICA</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='22' fill='%230d1b2a'/><text x='50' y='72' font-family='Arial,Helvetica,sans-serif' font-size='68' font-weight='bold' text-anchor='middle' fill='%234db8ff'>S</text></svg>">
  <link rel="stylesheet" href="css/app.css?v=<?= @filemtime(__DIR__ . '/css/app.css') ?>" />
  <link rel="stylesheet" href="css/comunidades.css?v=<?= @filemtime(__DIR__ . '/css/comunidades.css') ?>" />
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
    <div class="topbar-title"><svg style="width:16px;height:16px;margin-right:6px"><use href="#ico-map"/></svg><span>Centros de votación y mesas</span></div>
    <button class="btn btn-primary" id="btnNuevo"><svg style="width:14px;height:14px"><use href="#ico-plus"/></svg> Nuevo centro</button>
  </header>
  <div class="content">
    <div class="alert-box" id="alertBox" style="display:none;"></div>

    <div class="filter-bar">
      <div class="search-box">
        <svg style="position:absolute;left:12px;top:50%;transform:translateY(-50%);width:13px;height:13px;color:var(--muted)"><use href="#ico-search"/></svg>
        <input type="text" id="inputBuscar" placeholder="Buscar centro..." autocomplete="off" style="padding-left:34px">
      </div>
      <select class="fsel" id="filtroTipo"><option value="">— Urbano y rural —</option><option value="urbano">Urbano</option><option value="rural">Rural</option></select>
    </div>
    <div class="table-panel">
      <div class="table-header"><div class="table-title"><span>Centros de votación</span> <span class="badge-count" id="totalRegistros">0</span></div>
        <div style="font-size:12.5px;color:var(--muted)">Mesas: <b id="totMesas">0</b> &nbsp;·&nbsp; Electores: <b id="totElec">0</b></div></div>
      <div class="table-wrap"><table>
        <thead><tr><th style="width:60px">#</th><th>NÚMERO</th><th>CENTRO</th><th>COMUNIDAD</th><th>TIPO</th><th>MESAS</th><th>ELECTORES</th><th>ESTADO</th><th style="width:190px">ACCIONES</th></tr></thead>
        <tbody id="tablaBody"><tr><td colspan="9" class="loading-row">Cargando...</td></tr></tbody>
      </table></div>
      <div class="pagination"><div class="pag-info" id="pagInfo"></div><div class="pag-btns" id="pagBtns"></div></div>
    </div>
  </div>
</main>

<div class="modal-overlay" id="modalCentro">
  <div class="modal ">
    <div class="modal-head">
      <div class="modal-head-icon"><svg style="width:20px;height:20px"><use href="#ico-map"/></svg></div>
      <div><div class="modal-title" id="modalCentroTitulo">Nuevo centro</div><div class="modal-sub">Complete los datos del centro</div></div>
      <button class="modal-close" data-cerrar="modalCentro"><svg style="width:16px;height:16px"><use href="#ico-xmark"/></svg></button>
    </div>
    <div class="modal-body"><input type="hidden" id="campoId"><div class="field"><label>Nombre del centro <span class="req">*</span></label><div class="input-wrap"><input type="text" id="campoNombre" maxlength="150" placeholder="Ej: ESCUELA OFICIAL URBANA MIXTA"></div><div class="field-error" id="err-nombre">Campo obligatorio</div></div><div class="form-row"><div class="field"><label>Número / código</label><div class="input-wrap"><input type="text" id="campoNumero" maxlength="20" placeholder="Opcional"></div></div><div class="field"><label>Tipo</label><select id="campoTipo" class="campo-select"><option value="urbano">Urbano</option><option value="rural">Rural</option></select></div></div><div class="field"><label>Comunidad donde se ubica</label><select id="campoComunidad" class="campo-select"><option value="">— Sin asignar —</option></select></div><div class="field"><label>Dirección / referencia</label><div class="input-wrap"><input type="text" id="campoDireccion" maxlength="200" placeholder="Opcional"></div></div><div class="estado-wrap"><div class="estado-info"><strong>Estado</strong><span id="estadoLabel">Activo</span></div><label class="toggle"><input type="checkbox" id="campoEstado" checked><span class="toggle-slider"></span></label></div></div>
    <div class="modal-footer"><button class="btn btn-outline" data-cerrar="modalCentro">Cancelar</button><button class="btn btn-primary" id="btnGuardar">Guardar</button></div>
  </div>
</div>
<div class="modal-overlay" id="modalMesas">
  <div class="modal modal-lg" style="max-width:820px">
    <div class="modal-head">
      <div class="modal-head-icon"><svg style="width:20px;height:20px"><use href="#ico-map"/></svg></div>
      <div><div class="modal-title" id="modalMesasTitulo">Mesas del centro</div><div class="modal-sub">Cree y asigne fiscales</div></div>
      <button class="modal-close" data-cerrar="modalMesas"><svg style="width:16px;height:16px"><use href="#ico-xmark"/></svg></button>
    </div>
    <div class="modal-body"><input type="hidden" id="mesasIdCentro">
      <div style="background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:12px;margin-bottom:14px">
        <div style="font-weight:700;font-size:13px;margin-bottom:8px">Crear mesas en lote</div>
        <div class="form-row" style="align-items:end">
          <div class="field"><label>Desde la mesa</label><div class="input-wrap"><input type="number" id="loteDesde" min="1" value="1"></div></div>
          <div class="field"><label>Hasta la mesa</label><div class="input-wrap"><input type="number" id="loteHasta" min="1" value="1"></div></div>
          <div class="field"><label>Electores por mesa</label><div class="input-wrap"><input type="number" id="loteElec" min="0" placeholder="Opcional"></div></div>
          <div class="field"><button class="btn btn-primary" id="btnLote">Crear mesas</button></div>
        </div>
      </div>
      <div class="table-wrap"><table>
        <thead><tr><th style="width:80px">MESA</th><th style="width:130px">ELECTORES</th><th>FISCAL ASIGNADO</th><th style="width:110px">ESTADO</th><th style="width:130px">ACCIONES</th></tr></thead>
        <tbody id="mesasBody"><tr><td colspan="5" class="loading-row">Cargando...</td></tr></tbody>
      </table></div>
      <div class="field-hint" style="margin-top:10px">Los fiscales se crean en Usuarios con el rol «Fiscal». Cambie los datos de una mesa y pulse guardar en su fila.</div></div>
    <div class="modal-footer"><button class="btn btn-outline" data-cerrar="modalMesas">Cerrar</button></div>
  </div>
</div>
<div class="modal-overlay" id="modalEliminar">
  <div class="modal modal-sm">
    <div class="modal-head">
      <div class="modal-head-icon"><svg style="width:20px;height:20px"><use href="#ico-map"/></svg></div>
      <div><div class="modal-title" id="modalEliminarTitulo">Eliminar centro</div><div class="modal-sub">Se eliminarán también sus mesas</div></div>
      <button class="modal-close" data-cerrar="modalEliminar"><svg style="width:16px;height:16px"><use href="#ico-xmark"/></svg></button>
    </div>
    <div class="modal-body"><input type="hidden" id="idEliminar"><p style="text-align:center;font-size:14px">¿Eliminar el centro <b id="nombreEliminar"></b> y todas sus mesas?</p></div>
    <div class="modal-footer"><button class="btn btn-outline" data-cerrar="modalEliminar">Cancelar</button><button class="btn btn-danger" id="btnConfirmarEliminar">Sí, eliminar</button></div>
  </div>
</div><div class="toast" id="toast"></div>
<script src="js/centros.js?v=<?= @filemtime(__DIR__ . '/js/centros.js') ?>"></script>
</body>
</html>
