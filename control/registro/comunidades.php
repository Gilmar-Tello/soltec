<?php
// comunidades.php — Módulo Comunidades
require_once 'phpbackend/session_check.php';
soloAdmin();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Comunidades | POLÍTICA</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><circle cx='50' cy='50' r='45' fill='%232563eb'/><rect x='30' y='18' width='9' height='34' rx='4' fill='white'/><rect x='44' y='14' width='9' height='38' rx='4' fill='white'/><rect x='58' y='18' width='9' height='34' rx='4' fill='white'/><path d='M30 48 Q30 70 50 70 Q70 70 70 48' stroke='%234db8ff' stroke-width='8' fill='none' stroke-linecap='round'/></svg>">
  <link rel="stylesheet" href="css/app.css" />
  <link rel="stylesheet" href="css/comunidades.css" />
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
<main class="main">
  <header class="topbar">
    <button class="topbar-btn" id="btnMenuToggle">
      <svg style="width:18px;height:18px"><use href="#ico-bars"/></svg>
    </button>
    <div class="topbar-title">
      <svg style="width:16px;height:16px;margin-right:6px"><use href="#ico-map"/></svg>
      <span>Comunidades</span>
    </div>
    <button class="btn btn-primary" id="btnNuevaComunidad">
      <svg style="width:14px;height:14px"><use href="#ico-plus"/></svg> Nueva Comunidad
    </button>
  </header>

  <div class="content">
    <div class="alert-box" id="alertBox" style="display:none;"></div>

    <!-- FILTROS -->
    <div class="filter-bar">
      <div class="search-box">
        <svg style="position:absolute;left:12px;top:50%;transform:translateY(-50%);width:13px;height:13px;color:var(--muted)"><use href="#ico-search"/></svg>
        <input type="text" id="inputBuscar" placeholder="Buscar comunidad..." autocomplete="off" style="padding-left:34px">
      </div>
      <select class="fsel" id="filtroEstado">
        <option value="">— Todos los estados —</option>
        <option value="activo">Activo</option>
        <option value="inactivo">Inactivo</option>
      </select>
    </div>

    <!-- TABLA -->
    <div class="table-panel">
      <div class="table-header">
        <div class="table-title">
          <svg style="width:15px;height:15px;margin-right:6px"><use href="#ico-map"/></svg>
          <span>Listado de Comunidades</span>
          <span class="badge-count" id="totalRegistros">0</span>
        </div>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="width:60px">#</th>
              <th>NOMBRE DE LA COMUNIDAD</th>
              <th style="width:160px">ESTADO</th>
              <th style="width:180px">FECHA DE REGISTRO</th>
              <th style="width:160px">ACCIONES</th>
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
  </div>
</main>

<!-- MODAL CREAR / EDITAR -->
<div class="modal-overlay" id="modalOverlay">
  <div class="modal">
    <div class="modal-head">
      <div class="modal-head-icon">
        <svg style="width:20px;height:20px"><use href="#ico-map"/></svg>
      </div>
      <div>
        <div class="modal-title" id="modalTitulo">Nueva Comunidad</div>
        <div class="modal-sub">Complete los campos del formulario</div>
      </div>
      <button class="modal-close" id="btnCerrarModal">
        <svg style="width:16px;height:16px"><use href="#ico-xmark"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="campoId">
      <div class="field">
        <label>
          <svg style="width:12px;height:12px"><use href="#ico-map"/></svg>
          Nombre de la comunidad <span class="req">*</span>
        </label>
        <div class="input-wrap">
          <svg class="ico" style="width:13px;height:13px"><use href="#ico-map"/></svg>
          <input type="text" id="campoNombre" placeholder="Ej: Aldea X, Colonia Y..." maxlength="150">
        </div>
        <div class="field-hint">
          <svg style="width:12px;height:12px;color:var(--cyan)"><use href="#ico-info"/></svg>
          Registre el nombre de la comunidad, cantón o aldea.
        </div>
        <div class="field-error" id="err-nombre">El nombre de la comunidad es obligatorio</div>
      </div>
      <div class="estado-wrap">
        <div class="estado-info">
          <strong>Estado</strong>
          <span id="estadoLabel">Activo — La comunidad está disponible</span>
        </div>
        <label class="toggle">
          <input type="checkbox" id="campoEstado" checked onchange="actualizarEstadoLabel(this)">
          <span class="toggle-slider"></span>
        </label>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" id="btnCancelar">
        <svg style="width:14px;height:14px"><use href="#ico-xmark"/></svg> Cancelar
      </button>
      <button class="btn btn-primary" id="btnGuardar">
        <svg style="width:14px;height:14px"><use href="#ico-save"/></svg> Guardar
      </button>
    </div>
  </div>
</div>

<!-- MODAL ELIMINAR -->
<div class="modal-overlay" id="modalEliminar">
  <div class="modal modal-sm">
    <div class="modal-head modal-head-danger">
      <div class="modal-head-icon">
        <svg style="width:20px;height:20px"><use href="#ico-warning"/></svg>
      </div>
      <div>
        <div class="modal-title">Eliminar Comunidad</div>
        <div class="modal-sub">Esta acción no se puede deshacer</div>
      </div>
      <button class="modal-close" id="btnCerrarEliminar">
        <svg style="width:16px;height:16px"><use href="#ico-xmark"/></svg>
      </button>
    </div>
    <div class="modal-body" style="text-align:center;padding:28px 24px">
      <svg style="width:42px;height:42px;color:#DC2626;margin-bottom:14px;display:block;margin-inline:auto">
        <use href="#ico-map"/>
      </svg>
      <p style="font-size:14px">¿Estás seguro de eliminar la comunidad</p>
      <p style="font-size:16px;font-weight:800;color:var(--purple-d);margin:8px 0" id="nombreEliminar"></p>
      <p style="font-size:12.5px;color:var(--muted)">
        Si existen líderes o simpatizantes asociados, no se podrá eliminar.
      </p>
      <input type="hidden" id="idEliminar">
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" id="btnCancelarEliminar">
        <svg style="width:14px;height:14px"><use href="#ico-xmark"/></svg> Cancelar
      </button>
      <button class="btn btn-danger" id="btnConfirmarEliminar">
        <svg style="width:14px;height:14px"><use href="#ico-trash"/></svg> Sí, Eliminar
      </button>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>
<script src="js/comunidades.js"></script>
</body>
</html>