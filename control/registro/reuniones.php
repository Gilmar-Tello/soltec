<?php
$titulo_pagina = "Reuniones";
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
  <link rel="stylesheet" href="css/reuniones.css">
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
  <symbol id="ico-calendar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <rect x="3" y="4" width="18" height="18" rx="2"/>
    <line x1="16" y1="2" x2="16" y2="6"/>
    <line x1="8"  y1="2" x2="8"  y2="6"/>
    <line x1="3"  y1="10" x2="21" y2="10"/>
    <circle cx="8"  cy="15" r="1" fill="currentColor"/>
    <circle cx="12" cy="15" r="1" fill="currentColor"/>
    <circle cx="16" cy="15" r="1" fill="currentColor"/>
  </symbol>
  <symbol id="ico-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
    <line x1="12" y1="5" x2="12" y2="19"/>
    <line x1="5"  y1="12" x2="19" y2="12"/>
  </symbol>
  <symbol id="ico-search" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
  </symbol>
  <symbol id="ico-xmark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
    <line x1="18" y1="6"  x2="6"  y2="18"/>
    <line x1="6"  y1="6"  x2="18" y2="18"/>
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
  <symbol id="ico-rotate" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M21 2v6h-6"/>
    <path d="M3 12a9 9 0 0 1 15-6.7L21 8"/>
    <path d="M3 22v-6h6"/>
    <path d="M21 12a9 9 0 0 1-15 6.7L3 16"/>
  </symbol>
  <symbol id="ico-pin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
    <circle cx="12" cy="10" r="3"/>
  </symbol>
  <symbol id="ico-text" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <line x1="17" y1="10" x2="3" y2="10"/>
    <line x1="21" y1="6"  x2="3" y2="6"/>
    <line x1="21" y1="14" x2="3" y2="14"/>
    <line x1="17" y1="18" x2="3" y2="18"/>
  </symbol>
  <symbol id="ico-map" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M3 7l6-3 6 3 6-3v13l-6 3-6-3-6 3V7z"/>
    <line x1="9"  y1="4" x2="9"  y2="17"/>
    <line x1="15" y1="7" x2="15" y2="20"/>
  </symbol>
  <symbol id="ico-flag" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/>
    <line x1="4" y1="22" x2="4" y2="15"/>
  </symbol>
  <symbol id="ico-clock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="12" r="10"/>
    <polyline points="12 6 12 12 16 14"/>
  </symbol>
  <symbol id="ico-check-circle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="12" r="10"/>
    <polyline points="9 12 11 14 15 10"/>
  </symbol>
  <symbol id="ico-x-circle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="12" r="10"/>
    <line x1="15" y1="9"  x2="9"  y2="15"/>
    <line x1="9"  y1="9"  x2="15" y2="15"/>
  </symbol>
  <symbol id="ico-warning" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
    <line x1="12" y1="9" x2="12" y2="13"/>
    <circle cx="12" cy="17" r=".5" fill="currentColor"/>
  </symbol>
  <symbol id="ico-exclamation" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="12" r="10"/>
    <line x1="12" y1="8" x2="12" y2="12"/>
    <circle cx="12" cy="16" r=".5" fill="currentColor"/>
  </symbol>
  <symbol id="ico-half" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="12" r="10"/>
    <path d="M12 2a10 10 0 0 1 0 20V2z" fill="currentColor" stroke="none"/>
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
      <svg style="width:16px;height:16px;margin-right:6px"><use href="#ico-calendar"/></svg><?= $titulo_pagina ?>
    </div>
    <button class="btn btn-primary" id="btnNuevaReunion">
      <svg style="width:14px;height:14px"><use href="#ico-plus"/></svg> Nueva Reunión
    </button>
  </header>

  <div class="content">
    <div id="alertBox" class="alert-box" style="display:none"></div>

    <!-- FILTROS -->
    <div class="filter-bar">
      <div class="search-box">
        <svg style="position:absolute;left:12px;top:50%;transform:translateY(-50%);width:13px;height:13px;color:var(--muted)"><use href="#ico-search"/></svg>
        <input type="text" id="inputBuscar" placeholder="Buscar por título o lugar..." style="padding-left:34px">
      </div>
      <select id="filtroEstado" class="fsel">
        <option value="">— Todos los estados —</option>
        <option value="programada">Programada</option>
        <option value="realizada">Realizada</option>
        <option value="cancelada">Cancelada</option>
      </select>
      <select id="filtroComunidad" class="fsel">
        <option value="">— Todas las comunidades —</option>
      </select>
      <select id="filtroCampania" class="fsel">
        <option value="">— Todas las campañas —</option>
      </select>
    </div>

    <!-- TABLA -->
    <div class="table-panel">
      <div class="table-header">
        <div class="table-title">
          <svg style="width:15px;height:15px;margin-right:6px"><use href="#ico-calendar"/></svg>
          Listado de Reuniones &nbsp;<span class="badge-count" id="totalRegistros">0</span>
        </div>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Reunión</th>
              <th>Comunidad</th>
              <th>Campaña</th>
              <th>Fecha y Hora</th>
              <th>Estado</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody id="tablaBody">
            <tr><td colspan="7" class="loading-row">Cargando...</td></tr>
          </tbody>
        </table>
      </div>
      <div class="pagination">
        <div class="pag-info" id="pagInfo"></div>
        <div class="pag-btns" id="pagBtns"></div>
      </div>
    </div>
  </div>
</div>

<!-- ══════ MODAL CREAR / EDITAR ══════ -->
<div class="modal-overlay" id="modalOverlay">
  <div class="modal" style="max-width:680px">
    <div class="modal-head">
      <div class="modal-head-icon">
        <svg style="width:20px;height:20px"><use href="#ico-calendar"/></svg>
      </div>
      <div>
        <div class="modal-title" id="modalTitulo">Nueva Reunión</div>
        <div class="modal-sub">Complete los campos del formulario</div>
      </div>
      <button class="modal-close" id="btnCerrarModal">
        <svg style="width:16px;height:16px"><use href="#ico-xmark"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="campoId">

      <!-- Título -->
      <div class="field">
        <label>
          <svg style="width:12px;height:12px"><use href="#ico-text"/></svg>
          Título de la Reunión <span class="req">*</span>
        </label>
        <div class="input-wrap">
          <svg class="ico" style="width:13px;height:13px"><use href="#ico-calendar"/></svg>
          <input type="text" id="campoTitulo" placeholder="Ej: Asamblea comunitaria, Reunión de trabajo..." maxlength="200">
        </div>
        <div class="field-error" id="err-titulo">El título es obligatorio (mín. 3 caracteres)</div>
      </div>

      <!-- Lugar -->
      <div class="field">
        <label>
          <svg style="width:12px;height:12px"><use href="#ico-pin"/></svg>
          Lugar <span class="req">*</span>
        </label>
        <div class="input-wrap">
          <svg class="ico" style="width:13px;height:13px"><use href="#ico-pin"/></svg>
          <input type="text" id="campoLugar" placeholder="Ej: Salón comunal, Casa del líder..." maxlength="255">
        </div>
        <div class="field-error" id="err-lugar">El lugar es obligatorio (mín. 3 caracteres)</div>
      </div>

      <!-- Descripción -->
      <div class="field">
        <label>
          <svg style="width:12px;height:12px"><use href="#ico-text"/></svg>
          Descripción
        </label>
        <textarea id="campoDescripcion" class="campo-textarea"
          placeholder="Agenda, objetivos o notas de la reunión (opcional)..." maxlength="1000"></textarea>
      </div>

      <!-- Comunidad + Campaña -->
      <div class="form-row">
        <div class="field" style="margin-bottom:0">
          <label>
            <svg style="width:12px;height:12px"><use href="#ico-map"/></svg>
            Comunidad
          </label>
          <select id="campoComunidad" class="campo-select">
            <option value="">— Sin comunidad —</option>
          </select>
        </div>
        <div class="field" style="margin-bottom:0">
          <label>
            <svg style="width:12px;height:12px"><use href="#ico-flag"/></svg>
            Campaña
          </label>
          <select id="campoCampania" class="campo-select">
            <option value="">— Sin campaña —</option>
          </select>
        </div>
      </div>

      <div style="margin-bottom:16px"></div>

      <!-- Fecha + Estado -->
      <div class="form-row">
        <div class="field" style="margin-bottom:0">
          <label>
            <svg style="width:12px;height:12px"><use href="#ico-clock"/></svg>
            Fecha y Hora <span class="req">*</span>
          </label>
          <div class="input-wrap">
            <svg class="ico" style="width:13px;height:13px"><use href="#ico-calendar"/></svg>
            <input type="datetime-local" id="campoFecha">
          </div>
          <div class="field-error" id="err-fecha">La fecha y hora son obligatorias</div>
        </div>
        <div class="field" style="margin-bottom:0">
          <label>
            <svg style="width:12px;height:12px"><use href="#ico-half"/></svg>
            Estado
          </label>
          <select id="campoEstadoForm" class="campo-select">
            <option value="programada">📅 Programada</option>
            <option value="realizada">✅ Realizada</option>
            <option value="cancelada">❌ Cancelada</option>
          </select>
        </div>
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

<!-- ══════ MODAL CAMBIAR ESTADO ══════ -->
<div class="modal-overlay" id="modalEstado">
  <div class="modal modal-sm">
    <div class="modal-head">
      <div class="modal-head-icon">
        <svg style="width:20px;height:20px"><use href="#ico-rotate"/></svg>
      </div>
      <div>
        <div class="modal-title">Cambiar Estado</div>
        <div class="modal-sub">Seleccione el nuevo estado de la reunión</div>
      </div>
      <button class="modal-close" onclick="cerrarModalEstado()">
        <svg style="width:16px;height:16px"><use href="#ico-xmark"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <p style="font-size:13px;color:var(--muted);margin-bottom:4px">
        Estado actual: <span id="estadoActualLabel" style="font-weight:700"></span>
      </p>
      <input type="hidden" id="idEstadoCambiar">
      <div class="estado-cards">
        <label class="estado-card" id="card-programada" onclick="selEstadoCard('programada')">
          <input type="radio" name="nuevoEstado" value="programada">
          <div class="estado-card-icon">
            <svg style="width:18px;height:18px"><use href="#ico-clock"/></svg>
          </div>
          <span>Programada</span>
        </label>
        <label class="estado-card" id="card-realizada" onclick="selEstadoCard('realizada')">
          <input type="radio" name="nuevoEstado" value="realizada">
          <div class="estado-card-icon">
            <svg style="width:18px;height:18px"><use href="#ico-check-circle"/></svg>
          </div>
          <span>Realizada</span>
        </label>
        <label class="estado-card" id="card-cancelada" onclick="selEstadoCard('cancelada')">
          <input type="radio" name="nuevoEstado" value="cancelada">
          <div class="estado-card-icon">
            <svg style="width:18px;height:18px"><use href="#ico-x-circle"/></svg>
          </div>
          <span>Cancelada</span>
        </label>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="cerrarModalEstado()">
        <svg style="width:14px;height:14px"><use href="#ico-xmark"/></svg> Cancelar
      </button>
      <button class="btn btn-primary" id="btnConfirmarEstado">
        <svg style="width:14px;height:14px"><use href="#ico-save"/></svg> Guardar Estado
      </button>
    </div>
  </div>
</div>

<!-- ══════ MODAL ELIMINAR ══════ -->
<div class="modal-overlay" id="modalEliminar">
  <div class="modal modal-sm">
    <div class="modal-head modal-head-danger">
      <div class="modal-head-icon">
        <svg style="width:20px;height:20px"><use href="#ico-warning"/></svg>
      </div>
      <div>
        <div class="modal-title">Eliminar Reunión</div>
        <div class="modal-sub">Esta acción no se puede deshacer</div>
      </div>
      <button class="modal-close" onclick="cerrarEliminar()">
        <svg style="width:16px;height:16px"><use href="#ico-xmark"/></svg>
      </button>
    </div>
    <div class="modal-body" style="text-align:center;padding:28px 24px">
      <svg style="width:42px;height:42px;color:#DC2626;margin-bottom:14px;display:block;margin-inline:auto">
        <use href="#ico-calendar"/>
      </svg>
      <p style="font-size:14px">¿Estás seguro de eliminar la reunión</p>
      <p style="font-size:16px;font-weight:800;color:var(--purple-d);margin:8px 0" id="nombreEliminar"></p>
      <p style="font-size:12.5px;color:var(--muted)">
        Si existen registros de asistencia asociados, no se podrá eliminar.
      </p>
      <input type="hidden" id="idEliminar">
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="cerrarEliminar()">
        <svg style="width:14px;height:14px"><use href="#ico-xmark"/></svg> Cancelar
      </button>
      <button class="btn btn-danger" id="btnConfirmarEliminar">
        <svg style="width:14px;height:14px"><use href="#ico-trash"/></svg> Sí, Eliminar
      </button>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>
<script src="js/reuniones.js"></script>
</body>
</html>