<?php
// registro/usuarios.php
$titulo_pagina = "Gestión de Usuarios";
require_once 'phpbackend/session_check.php';
soloAdmin();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>POLÍTICA — <?= $titulo_pagina ?></title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='22' fill='%230d1b2a'/><text x='50' y='72' font-family='Arial,Helvetica,sans-serif' font-size='68' font-weight='bold' text-anchor='middle' fill='%234db8ff'>S</text></svg>">
  <link rel="stylesheet" href="css/app.css?v=<?= @filemtime(__DIR__ . '/css/app.css') ?>">
  <link rel="stylesheet" href="css/usuarios.css?v=<?= @filemtime(__DIR__ . '/css/usuarios.css') ?>">
</head>
<body>

<!-- ── SVG SPRITE ─────────────────────────────────────────────────────── -->
<svg xmlns="http://www.w3.org/2000/svg" style="display:none">
  <!-- dot -->
  <symbol id="ico-dot" viewBox="0 0 24 24" fill="currentColor">
    <circle cx="12" cy="12" r="4"/>
  </symbol>
  <!-- bars -->
  <symbol id="ico-bars" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
    <line x1="3" y1="6"  x2="21" y2="6"/>
    <line x1="3" y1="12" x2="21" y2="12"/>
    <line x1="3" y1="18" x2="21" y2="18"/>
  </symbol>
  <!-- user-shield (título + modal head) -->
  <symbol id="ico-user-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
    <circle cx="12" cy="7" r="4"/>
    <path d="M18 8s.5 2-.5 3.5" stroke-width="1.8"/>
    <path d="M22 10c0 3.5-4 6-4 6s-4-2.5-4-6V8l4-1.5L22 8z" stroke-width="1.8"/>
  </symbol>
  <!-- user-plus -->
  <symbol id="ico-user-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
    <circle cx="8.5" cy="7" r="4"/>
    <line x1="20" y1="8" x2="20" y2="14"/><line x1="17" y1="11" x2="23" y2="11"/>
  </symbol>
  <!-- search -->
  <symbol id="ico-search" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
  </symbol>
  <!-- list -->
  <symbol id="ico-list" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
    <line x1="8" y1="6"  x2="21" y2="6"/>
    <line x1="8" y1="12" x2="21" y2="12"/>
    <line x1="8" y1="18" x2="21" y2="18"/>
    <circle cx="3" cy="6"  r="1" fill="currentColor" stroke="none"/>
    <circle cx="3" cy="12" r="1" fill="currentColor" stroke="none"/>
    <circle cx="3" cy="18" r="1" fill="currentColor" stroke="none"/>
  </symbol>
  <!-- spinner (solo se usa desde JS, definimos por si acaso) -->
  <!-- xmark -->
  <symbol id="ico-xmark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
  </symbol>
  <!-- id-badge (rol) -->
  <symbol id="ico-id-badge" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <rect x="4" y="2" width="16" height="20" rx="2"/>
    <line x1="8" y1="7"  x2="16" y2="7"/>
    <circle cx="12" cy="13" r="3"/>
    <path d="M8 20v-.5a4 4 0 0 1 8 0v.5"/>
  </symbol>
  <!-- user-gear (admin) -->
  <symbol id="ico-user-gear" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="9" cy="7" r="4"/>
    <path d="M3 21v-2a4 4 0 0 1 4-4h4"/>
    <circle cx="19" cy="17" r="1.5" fill="currentColor"/>
    <path d="M19 13v1.5m0 5V21m-3.5-6.5 1 1.8m5-1.8-1 1.8M15.5 20.5l1-1.8m5 1.8-1-1.8" stroke-width="1.5"/>
  </symbol>
  <!-- keyboard (digitador) -->
  <symbol id="ico-keyboard" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <rect x="2" y="6" width="20" height="12" rx="2"/>
    <line x1="6"  y1="10" x2="6"  y2="10"/><line x1="10" y1="10" x2="10" y2="10"/>
    <line x1="14" y1="10" x2="14" y2="10"/><line x1="18" y1="10" x2="18" y2="10"/>
    <line x1="6"  y1="14" x2="6"  y2="14"/><line x1="18" y1="14" x2="18" y2="14"/>
    <line x1="10" y1="14" x2="14" y2="14"/>
  </symbol>
  <!-- check -->
  <symbol id="ico-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
    <polyline points="20 6 9 17 4 12"/>
  </symbol>
  <!-- user (nombre) -->
  <symbol id="ico-user" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>
  </symbol>
  <!-- ring (apellido casado) -->
  <symbol id="ico-ring" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="12" r="8"/>
    <path d="M8.5 8.5 Q12 5 15.5 8.5" stroke-width="2.5"/>
  </symbol>
  <!-- phone -->
  <symbol id="ico-phone" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M22 16.92v3a2 2 0 0 1-2.18 2A19.79 19.79 0 0 1 2.09 4.18 2 2 0 0 1 4.07 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>
  </symbol>
  <!-- location-dot -->
  <symbol id="ico-location" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M12 2a7 7 0 0 1 7 7c0 5-7 13-7 13S5 14 5 9a7 7 0 0 1 7-7z"/>
    <circle cx="12" cy="9" r="2.5"/>
  </symbol>
  <!-- at (usuario) -->
  <symbol id="ico-at" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="12" r="4"/>
    <path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-3.92 7.94"/>
  </symbol>
  <!-- circle-info -->
  <symbol id="ico-info" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="12" r="10"/>
    <line x1="12" y1="16" x2="12" y2="12"/>
    <circle cx="12" cy="8" r=".5" fill="currentColor"/>
  </symbol>
  <!-- lock -->
  <symbol id="ico-lock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>
  </symbol>
  <!-- lock-open -->
  <symbol id="ico-lock-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0"/>
  </symbol>
  <!-- eye -->
  <symbol id="ico-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/>
  </symbol>
  <!-- eye-slash -->
  <symbol id="ico-eye-slash" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a18.45 18.45 0 0 1 5.06-5.94"/>
    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 7 11 7a18.5 18.5 0 0 1-2.16 3.19"/>
    <line x1="1" y1="1" x2="23" y2="23"/>
  </symbol>
  <!-- floppy-disk (guardar) -->
  <symbol id="ico-save" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
    <polyline points="17 21 17 13 7 13 7 21"/>
    <polyline points="7 3 7 8 15 8"/>
  </symbol>
  <!-- triangle-exclamation -->
  <symbol id="ico-warning" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
    <line x1="12" y1="9" x2="12" y2="13"/>
    <circle cx="12" cy="17" r=".5" fill="currentColor"/>
  </symbol>
  <!-- user-slash (eliminar) -->
  <symbol id="ico-user-slash" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
    <circle cx="8.5" cy="7" r="4"/>
    <line x1="20" y1="8" x2="14" y2="14"/>
    <line x1="14" y1="8" x2="20" y2="14"/>
  </symbol>
  <!-- trash -->
  <symbol id="ico-trash" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <polyline points="3 6 5 6 21 6"/>
    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
    <path d="M10 11v6"/><path d="M14 11v6"/>
    <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
  </symbol>
  <!-- pen (editar) -->
  <symbol id="ico-pen" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
  </symbol>
  <!-- toggle-on -->
  <symbol id="ico-toggle-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <rect x="1" y="6" width="22" height="12" rx="6"/>
    <circle cx="17" cy="12" r="4" fill="currentColor" stroke="none"/>
  </symbol>
  <!-- toggle-off -->
  <symbol id="ico-toggle-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <rect x="1" y="6" width="22" height="12" rx="6"/>
    <circle cx="7" cy="12" r="4" fill="currentColor" stroke="none"/>
  </symbol>
  <!-- chevron-left -->
  <symbol id="ico-chevron-left" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
    <polyline points="15 18 9 12 15 6"/>
  </symbol>
  <!-- chevron-right -->
  <symbol id="ico-chevron-right" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
    <polyline points="9 18 15 12 9 6"/>
  </symbol>
</svg>

<!-- ══════════════════════════════════════════════
     SIDEBAR
══════════════════════════════════════════════ -->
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

<!-- ══════════════════════════════════════════════
     MAIN
══════════════════════════════════════════════ -->
<div class="main">

  <!-- TOPBAR -->
  <header class="topbar">
    <button class="topbar-btn" id="btnMenuToggle">
      <svg style="width:18px;height:18px"><use href="#ico-bars"/></svg>
    </button>
    <div class="topbar-title">
      <svg style="width:16px;height:16px;margin-right:6px"><use href="#ico-user-shield"/></svg><?= $titulo_pagina ?>
    </div>
    <button class="btn btn-primary" id="btnNuevoUsuario">
      <svg style="width:15px;height:15px"><use href="#ico-user-plus"/></svg> Nuevo Usuario
    </button>
  </header>

  <!-- CONTENT -->
  <div class="content">

    <div id="alertBox" class="alert-box" style="display:none"></div>

    <!-- FILTROS -->
    <div class="filter-bar">
      <div class="search-box">
        <svg style="width:15px;height:15px"><use href="#ico-search"/></svg>
        <input type="text" id="inputBuscar" placeholder="Buscar por nombre o usuario...">
      </div>
      <select id="filtroRol" class="fsel">
        <option value="">— Todos los roles —</option>
        <option value="administrador">Administrador</option>
        <option value="digitador">Digitador</option>
        <option value="fiscal">Fiscal</option>
        <option value="verificador">Verificador</option>
        <option value="pantalla">Pantalla</option>
      </select>
      <select id="filtroEstado" class="fsel">
        <option value="">— Todos los estados —</option>
        <option value="activo">Activo</option>
        <option value="inactivo">Inactivo</option>
      </select>
    </div>

    <!-- TABLA -->
    <div class="table-panel">
      <div class="table-header">
        <div class="table-title">
          <svg style="width:15px;height:15px;margin-right:6px"><use href="#ico-list"/></svg>
          Listado de Usuarios &nbsp;<span class="badge-count" id="totalRegistros">0</span>
        </div>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Nombre Completo</th>
              <th>Usuario</th>
              <th>Teléfono</th>
              <th>Rol</th>
              <th>Estado</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody id="tablaBody">
            <tr>
              <td colspan="7" class="loading-row">
                <div class="spinner" style="display:inline-block;width:16px;height:16px;border:2px solid rgba(37,99,235,.3);border-top-color:var(--purple-l);border-radius:50%;animation:spin .7s linear infinite;vertical-align:middle;margin-right:8px"></div>
                Cargando...
              </td>
            </tr>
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

<!-- ══════════════════════════════════════════════
     MODAL CREAR / EDITAR
══════════════════════════════════════════════ -->
<div class="modal-overlay" id="modalOverlay">
  <div class="modal">

    <div class="modal-head">
      <div class="modal-head-icon">
        <svg style="width:22px;height:22px"><use href="#ico-user-shield"/></svg>
      </div>
      <div>
        <div class="modal-title" id="modalTitulo">Nuevo Usuario</div>
        <div class="modal-sub">Complete todos los campos obligatorios</div>
      </div>
      <button class="modal-close" id="btnCerrarModal">
        <svg style="width:16px;height:16px"><use href="#ico-xmark"/></svg>
      </button>
    </div>

    <div class="modal-body">
      <input type="hidden" id="campoId">

      <!-- ROL -->
      <div class="field">
        <label>
          <svg style="width:13px;height:13px;margin-right:4px"><use href="#ico-id-badge"/></svg>
          Tipo de Usuario <span class="req">*</span>
        </label>
        <div class="rol-group">
          <div class="rol-card selected" id="cardAdmin" onclick="seleccionarRol('administrador')">
            <input type="radio" name="rol" id="rolAdmin" value="administrador" checked>
            <div class="rol-check"><svg style="width:11px;height:11px"><use href="#ico-check"/></svg></div>
            <div class="rol-icon"><svg style="width:22px;height:22px"><use href="#ico-user-gear"/></svg></div>
            <div class="rol-label">Administrador</div>
            <div class="rol-desc">Acceso total al sistema</div>
          </div>
          <div class="rol-card" id="cardDigit" onclick="seleccionarRol('digitador')">
            <input type="radio" name="rol" id="rolDigit" value="digitador">
            <div class="rol-check"><svg style="width:11px;height:11px"><use href="#ico-check"/></svg></div>
            <div class="rol-icon"><svg style="width:22px;height:22px"><use href="#ico-keyboard"/></svg></div>
            <div class="rol-label">Digitador</div>
            <div class="rol-desc">Solo registrar y consultar</div>
          </div>
          <div class="rol-card" id="cardFiscal" onclick="seleccionarRol('fiscal')">
            <input type="radio" name="rol" id="rol_fiscal" value="fiscal">
            <div class="rol-check"><svg style="width:11px;height:11px"><use href="#ico-check"/></svg></div>
            <div class="rol-icon"><svg style="width:22px;height:22px"><use href="#ico-user"/></svg></div>
            <div class="rol-label">Fiscal</div>
            <div class="rol-desc">Digita el acta de su mesa</div>
          </div>
          <div class="rol-card" id="cardVerif" onclick="seleccionarRol('verificador')">
            <input type="radio" name="rol" id="rol_verificador" value="verificador">
            <div class="rol-check"><svg style="width:11px;height:11px"><use href="#ico-check"/></svg></div>
            <div class="rol-icon"><svg style="width:22px;height:22px"><use href="#ico-user"/></svg></div>
            <div class="rol-label">Verificador</div>
            <div class="rol-desc">Revisa y valida actas</div>
          </div>
          <div class="rol-card" id="cardPantalla" onclick="seleccionarRol('pantalla')">
            <input type="radio" name="rol" id="rol_pantalla" value="pantalla">
            <div class="rol-check"><svg style="width:11px;height:11px"><use href="#ico-check"/></svg></div>
            <div class="rol-icon"><svg style="width:22px;height:22px"><use href="#ico-user"/></svg></div>
            <div class="rol-label">Pantalla</div>
            <div class="rol-desc">Solo ve el conteo en vivo</div>
          </div>
        </div>
      </div>

      <!-- NOMBRES -->
      <div class="form-row">
        <div class="field">
          <label><svg style="width:13px;height:13px;margin-right:4px"><use href="#ico-user"/></svg> Primer Nombre <span class="req">*</span></label>
          <div class="input-wrap">
            <span class="ico"><svg style="width:14px;height:14px"><use href="#ico-user"/></svg></span>
            <input type="text" id="campoPrimerNombre" placeholder="Primer nombre">
          </div>
          <div class="field-error" id="err-primerNombre">Campo requerido</div>
        </div>
        <div class="field">
          <label><svg style="width:13px;height:13px;margin-right:4px"><use href="#ico-user"/></svg> Segundo Nombre</label>
          <div class="input-wrap">
            <span class="ico"><svg style="width:14px;height:14px"><use href="#ico-user"/></svg></span>
            <input type="text" id="campoSegundoNombre" placeholder="Segundo nombre">
          </div>
        </div>
      </div>

      <!-- APELLIDOS -->
      <div class="form-row">
        <div class="field">
          <label><svg style="width:13px;height:13px;margin-right:4px"><use href="#ico-user"/></svg> Primer Apellido <span class="req">*</span></label>
          <div class="input-wrap">
            <span class="ico"><svg style="width:14px;height:14px"><use href="#ico-user"/></svg></span>
            <input type="text" id="campoPrimerApellido" placeholder="Primer apellido">
          </div>
          <div class="field-error" id="err-primerApellido">Campo requerido</div>
        </div>
        <div class="field">
          <label><svg style="width:13px;height:13px;margin-right:4px"><use href="#ico-user"/></svg> Segundo Apellido</label>
          <div class="input-wrap">
            <span class="ico"><svg style="width:14px;height:14px"><use href="#ico-user"/></svg></span>
            <input type="text" id="campoSegundoApellido" placeholder="Segundo apellido">
          </div>
        </div>
      </div>

      <!-- APELLIDO CASADO -->
      <div class="field">
        <label><svg style="width:13px;height:13px;margin-right:4px"><use href="#ico-ring"/></svg> Apellido de Casado/a</label>
        <div class="input-wrap">
          <span class="ico"><svg style="width:14px;height:14px"><use href="#ico-ring"/></svg></span>
          <input type="text" id="campoApellidoCasado" placeholder="Apellido de casado/a (opcional)">
        </div>
      </div>

      <!-- TELÉFONO Y DIRECCIÓN -->
      <div class="form-row">
        <div class="field">
          <label><svg style="width:13px;height:13px;margin-right:4px"><use href="#ico-phone"/></svg> Teléfono</label>
          <div class="input-wrap">
            <span class="ico"><svg style="width:14px;height:14px"><use href="#ico-phone"/></svg></span>
            <input type="text" id="campoTelefono" placeholder="Ej: 5555-5555" maxlength="15">
          </div>
        </div>
        <div class="field">
          <label><svg style="width:13px;height:13px;margin-right:4px"><use href="#ico-location"/></svg> Dirección</label>
          <div class="input-wrap">
            <span class="ico"><svg style="width:14px;height:14px"><use href="#ico-location"/></svg></span>
            <input type="text" id="campoDireccion" placeholder="Dirección del usuario">
          </div>
        </div>
      </div>

      <div class="divider">Credenciales de Acceso</div>

      <!-- USUARIO -->
      <div class="field">
        <label><svg style="width:13px;height:13px;margin-right:4px"><use href="#ico-at"/></svg> Nombre de Usuario <span class="req">*</span></label>
        <div class="input-wrap">
          <span class="ico"><svg style="width:14px;height:14px"><use href="#ico-at"/></svg></span>
          <input type="text" id="campoUsuario" placeholder="Ej: jlopez">
        </div>
        <div class="field-hint">
          <svg style="width:12px;height:12px;margin-right:3px"><use href="#ico-info"/></svg>
          Sin espacios ni caracteres especiales
        </div>
        <div class="field-error" id="err-usuario">Ingrese un usuario válido (mín. 3 caracteres)</div>
      </div>

      <!-- CONTRASEÑA -->
      <div class="form-row" id="camposPassword">
        <div class="field">
          <label><svg style="width:13px;height:13px;margin-right:4px"><use href="#ico-lock"/></svg> Contraseña <span class="req">*</span></label>
          <div class="input-wrap">
            <span class="ico"><svg style="width:14px;height:14px"><use href="#ico-lock"/></svg></span>
            <input type="password" id="campoPassword" placeholder="Mínimo 8 caracteres"
                   oninput="medirFuerza(this.value)">
            <button type="button" class="btn-eye" onclick="togglePass('campoPassword',this)">
              <svg style="width:15px;height:15px"><use href="#ico-eye"/></svg>
            </button>
          </div>
          <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
          <div class="strength-label" id="strengthLabel"></div>
          <div class="field-error" id="err-password">Mínimo 8 caracteres</div>
        </div>
        <div class="field">
          <label><svg style="width:13px;height:13px;margin-right:4px"><use href="#ico-lock-open"/></svg> Confirmar Contraseña <span class="req">*</span></label>
          <div class="input-wrap">
            <span class="ico"><svg style="width:14px;height:14px"><use href="#ico-lock-open"/></svg></span>
            <input type="password" id="campoConfirm" placeholder="Repita la contraseña">
            <button type="button" class="btn-eye" onclick="togglePass('campoConfirm',this)">
              <svg style="width:15px;height:15px"><use href="#ico-eye"/></svg>
            </button>
          </div>
          <div class="field-error" id="err-confirm">Las contraseñas no coinciden</div>
        </div>
      </div>

      <!-- NOTA EDICIÓN CONTRASEÑA -->
      <div id="notaPassword" class="field-hint" style="display:none;margin-bottom:12px">
        <svg style="width:12px;height:12px;margin-right:3px;color:var(--cyan)"><use href="#ico-info"/></svg>
        Deja en blanco para mantener la contraseña actual
      </div>

      <!-- ESTADO -->
      <div class="estado-wrap">
        <div class="estado-info">
          <strong>Estado de la Cuenta</strong>
          <span id="estadoLabel">Activo — El usuario podrá iniciar sesión</span>
        </div>
        <label class="toggle">
          <input type="checkbox" id="campoEstado" checked onchange="actualizarEstadoLabel(this)">
          <span class="toggle-slider"></span>
        </label>
      </div>

    </div><!-- /modal-body -->

    <div class="modal-footer">
      <button class="btn btn-outline" id="btnCancelar">
        <svg style="width:14px;height:14px"><use href="#ico-xmark"/></svg> Cancelar
      </button>
      <button class="btn btn-primary" id="btnGuardar">
        <svg style="width:14px;height:14px"><use href="#ico-save"/></svg> Guardar Usuario
      </button>
    </div>

  </div><!-- /modal -->
</div>

<!-- ══════════════════════════════════════════════
     MODAL CONFIRMAR ELIMINAR
══════════════════════════════════════════════ -->
<div class="modal-overlay" id="modalEliminar">
  <div class="modal modal-sm">
    <div class="modal-head" style="background:linear-gradient(135deg,#7f1d1d,#dc2626)">
      <div class="modal-head-icon">
        <svg style="width:22px;height:22px"><use href="#ico-warning"/></svg>
      </div>
      <div>
        <div class="modal-title">Eliminar Usuario</div>
        <div class="modal-sub">Esta acción no se puede deshacer</div>
      </div>
      <button class="modal-close" onclick="cerrarEliminar()">
        <svg style="width:16px;height:16px"><use href="#ico-xmark"/></svg>
      </button>
    </div>
    <div class="modal-body" style="text-align:center;padding:28px">
      <svg style="width:42px;height:42px;color:#dc2626;margin-bottom:14px"><use href="#ico-user-slash"/></svg>
      <p style="font-size:14px;color:var(--text)">¿Estás seguro de eliminar al usuario</p>
      <p style="font-size:16px;font-weight:800;color:var(--purple-d);margin:8px 0" id="nombreEliminar"></p>
      <p style="font-size:12.5px;color:var(--muted)">El usuario perderá acceso inmediatamente al sistema.</p>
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

<!-- TOAST -->
<div class="toast" id="toast"></div>
<style>@keyframes spin{to{transform:rotate(360deg)}}</style>
<script src="js/usuarios.js?v=<?= @filemtime(__DIR__ . '/js/usuarios.js') ?>"></script>
</body>
</html>