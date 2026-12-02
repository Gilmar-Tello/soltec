<?php
$titulo_pagina = "Líderes";

require_once 'phpbackend/session_check.php';

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>POLÍTICA — <?= $titulo_pagina ?></title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='22' fill='%230d1b2a'/><text x='50' y='72' font-family='Arial,Helvetica,sans-serif' font-size='68' font-weight='bold' text-anchor='middle' fill='%234db8ff'>S</text></svg>">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="css/app.css?v=<?= @filemtime(__DIR__ . '/css/app.css') ?>">
  <link rel="stylesheet" href="css/lideres.css?v=<?= @filemtime(__DIR__ . '/css/lideres.css') ?>">
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div><span>POLÍTICA</span><small>Sistema de Registro</small></div>
  </div>
  <nav class="sidebar-menu">
    <?php renderMenu(__FILE__); ?>
  </nav>
  <div class="sidebar-footer">
    <i class="fa fa-circle" style="color:#4db8ff;font-size:8px;margin-right:6px"></i>
    v1.0.0 &mdash; 2025
  </div>
</aside>

<!-- MAIN -->
<div class="main">
  <header class="topbar">
    <button class="topbar-btn" id="btnMenuToggle"><i class="fa fa-bars"></i></button>
    <div class="topbar-title"><i class="fa fa-users"></i> <?= $titulo_pagina ?></div>
    <div style="display:flex;gap:8px;align-items:center">
      <button class="btn btn-outline" id="btnExportarPDF" title="Exportar PDF">
        <i class="fa fa-file-pdf"></i> PDF
      </button>
      <button class="btn btn-outline" id="btnExportarExcel" title="Exportar Excel">
        <i class="fa fa-file-excel"></i> Excel
      </button>
      <button class="btn btn-primary" id="btnNuevoLider">
        <i class="fa fa-plus"></i> Nuevo Líder
      </button>
    </div>
  </header>

  <div class="content">
    <div id="alertBox" class="alert-box" style="display:none"></div>

    <!-- FILTROS -->
    <div class="filter-bar">
      <div class="search-box">
        <i class="fa fa-magnifying-glass"></i>
        <input type="text" id="inputBuscar" placeholder="Buscar por nombre, alias o DPI...">
      </div>
      <select id="filtroComunidad"   class="fsel"><option value="">— Comunidad —</option></select>
      <select id="filtroTipoLider"   class="fsel"><option value="">— Tipo de Líder —</option></select>
      <select id="filtroCampania"    class="fsel"><option value="">— Campaña —</option></select>
      <select id="filtroEmpadronado" class="fsel">
        <option value="">— Empadronado —</option>
        <option value="si">✅ Empadronado</option>
        <option value="no">❌ No empadronado</option>
      </select>
    </div>

    <!-- TABLA -->
    <div class="table-panel">
      <div class="table-header">
        <div class="table-title">
          <i class="fa fa-users"></i>
          Listado de Líderes &nbsp;<span class="badge-count" id="totalRegistros">0</span>
        </div>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Líder</th>
              <th>Teléfono</th>
              <th>Comunidad</th>
              <th>Tipo Líder</th>
              <th>Campaña</th>
              <th>Empadronado</th>
              <th>Fecha Registro</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody id="tablaBody">
            <tr><td colspan="9" class="loading-row">
              <i class="fa fa-spinner fa-spin"></i> Cargando...
            </td></tr>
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

<!-- ══════════════════ MODAL EXPORTAR ══════════════════ -->
<div class="modal-overlay" id="modalExportar">
  <div class="modal modal-sm">
    <div class="modal-head">
      <div class="modal-head-icon" id="exportIconHead"><i class="fa fa-file-pdf"></i></div>
      <div>
        <div class="modal-title" id="exportTitulo">Exportar PDF</div>
        <div class="modal-sub">Exporta el listado completo de líderes</div>
      </div>
      <button class="modal-close" id="btnCerrarExportar"><i class="fa fa-xmark"></i></button>
    </div>
    <div class="modal-body" style="padding:20px 24px">
      <div class="field" style="margin-bottom:0">
        <label><i class="fa fa-filter"></i> Filtrar por campaña (opcional)</label>
        <select id="exportFiltroCampania" class="campo-select">
          <option value="">— Todas las campañas —</option>
        </select>
        <div class="field-hint" style="margin-top:6px">
          <i class="fa fa-circle-info"></i> El reporte se ordena por apellido. Deja en blanco para exportar todos.
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" id="btnCancelarExportar"><i class="fa fa-xmark"></i> Cancelar</button>
      <button class="btn btn-primary" id="btnConfirmarExportar"><i class="fa fa-download"></i> Exportar</button>
    </div>
  </div>
</div>

<!-- ══════════════════ MODAL CREAR / EDITAR ══════════════════ -->
<div class="modal-overlay" id="modalOverlay">
  <div class="modal modal-xl">
    <div class="modal-head">
      <div class="modal-head-icon"><i class="fa fa-user-plus"></i></div>
      <div>
        <div class="modal-title" id="modalTitulo">Nuevo Líder</div>
        <div class="modal-sub">Complete todos los campos obligatorios</div>
      </div>
      <button class="modal-close" id="btnCerrarModal"><i class="fa fa-xmark"></i></button>
    </div>

    <div class="modal-body">
      <input type="hidden" id="campoId">

      <!-- ── SECCIÓN 1: DATOS PERSONALES ── -->
      <div class="form-section">
        <div class="form-section-title"><i class="fa fa-user"></i> Datos Personales</div>

        <!-- ALIAS — fila completa antes de los nombres -->
        <div class="field" style="margin-bottom:14px">
          <label><i class="fa fa-tag"></i> Alias / Apodo</label>
          <div class="input-wrap">
            <i class="ico fa fa-tag"></i>
            <input type="text" id="campoAlias" class="campo-mayus"
              placeholder="ALIAS O APODO (OPCIONAL)" maxlength="100">
          </div>
          <div class="field-hint"><i class="fa fa-circle-info"></i> Se mostrará entre paréntesis antes del nombre. Ej: (CHOCO)</div>
        </div>

        <div class="form-row-3">
          <div class="field" style="margin-bottom:12px">
            <label><i class="fa fa-user"></i> Primer Nombre <span class="req">*</span></label>
            <div class="input-wrap">
              <i class="ico fa fa-user"></i>
              <input type="text" id="campoPrimerNombre" class="campo-mayus" placeholder="PRIMER NOMBRE" maxlength="80">
            </div>
            <div class="field-error" id="err-primer_nombre">Obligatorio</div>
          </div>
          <div class="field" style="margin-bottom:12px">
            <label><i class="fa fa-user"></i> Segundo Nombre</label>
            <div class="input-wrap">
              <i class="ico fa fa-user"></i>
              <input type="text" id="campoSegundoNombre" class="campo-mayus" placeholder="SEGUNDO NOMBRE" maxlength="80">
            </div>
          </div>
          <div class="field" style="margin-bottom:12px">
            <label><i class="fa fa-user"></i> Tercer Nombre</label>
            <div class="input-wrap">
              <i class="ico fa fa-user"></i>
              <input type="text" id="campoTercerNombre" class="campo-mayus" placeholder="TERCER NOMBRE" maxlength="80">
            </div>
          </div>
        </div>

        <div class="form-row-3">
          <div class="field" style="margin-bottom:12px">
            <label><i class="fa fa-user"></i> Primer Apellido <span class="req">*</span></label>
            <div class="input-wrap">
              <i class="ico fa fa-user"></i>
              <input type="text" id="campoPrimerApellido" class="campo-mayus" placeholder="PRIMER APELLIDO" maxlength="80">
            </div>
            <div class="field-error" id="err-primer_apellido">Obligatorio</div>
          </div>
          <div class="field" style="margin-bottom:12px">
            <label><i class="fa fa-user"></i> Segundo Apellido</label>
            <div class="input-wrap">
              <i class="ico fa fa-user"></i>
              <input type="text" id="campoSegundoApellido" class="campo-mayus" placeholder="SEGUNDO APELLIDO" maxlength="80">
            </div>
          </div>
          <div class="field" style="margin-bottom:0">
            <label><i class="fa fa-user"></i> Apellido de Casada</label>
            <div class="input-wrap">
              <i class="ico fa fa-user"></i>
              <input type="text" id="campoApellidoCasado" class="campo-mayus" placeholder="OPCIONAL" maxlength="80">
            </div>
          </div>
        </div>

        <div class="form-row" style="margin-top:12px">
          <div class="field" style="margin-bottom:0">
            <label><i class="fa fa-id-card"></i> DPI <span class="req">*</span></label>
            <div class="input-wrap">
              <i class="ico fa fa-id-card"></i>
              <input type="text" id="campoDpi" placeholder="Solo 13 dígitos" maxlength="13" inputmode="numeric">
            </div>
            <div class="field-hint"><i class="fa fa-circle-info"></i> Exactamente 13 dígitos, sin espacios</div>
            <div class="field-error" id="err-dpi">DPI debe tener exactamente 13 dígitos</div>
          </div>
          <div class="field" style="margin-bottom:0">
            <label><i class="fa fa-calendar"></i> Fecha de Nacimiento <span class="req">*</span></label>
            <div class="input-wrap">
              <i class="ico fa fa-calendar"></i>
              <input type="date" id="campoFechaNac">
            </div>
            <div class="field-error" id="err-fecha_nacimiento">Obligatorio</div>
          </div>
        </div>

        <div class="form-row" style="margin-top:12px">
          <div class="field" style="margin-bottom:0">
            <label><i class="fa fa-phone"></i> Teléfono <span class="req">*</span></label>
            <div class="input-wrap tel-wrap">
              <span class="tel-prefix">+502</span>
              <input type="text" id="campoTelefono" placeholder="55551234" maxlength="8" inputmode="numeric">
            </div>
            <div class="field-hint"><i class="fa fa-circle-info"></i> 8 dígitos — se guardará con +502 para WhatsApp</div>
            <div class="field-error" id="err-telefono">Teléfono debe tener exactamente 8 dígitos</div>
          </div>
          <div class="field" style="margin-bottom:0">
            <label><i class="fa fa-location-dot"></i> Dirección Exacta <span class="req">*</span></label>
            <div class="input-wrap">
              <i class="ico fa fa-location-dot"></i>
              <input type="text" id="campoDireccion" class="campo-mayus" placeholder="BARRIO, SECTOR, REFERENCIA..." maxlength="255">
            </div>
            <div class="field-error" id="err-direccion">Obligatorio</div>
          </div>
        </div>
      </div>

      <!-- ── SECCIÓN 2: UBICACIÓN ── -->
      <div class="form-section">
        <div class="form-section-title"><i class="fa fa-map-location-dot"></i> Ubicación</div>
        <div class="form-row">
          <div class="field" style="margin-bottom:0">
            <label><i class="fa fa-map-location-dot"></i> Comunidad <span class="req">*</span></label>
            <select id="campoComunidad" class="campo-select">
              <option value="">— Seleccione —</option>
            </select>
            <div class="field-error" id="err-idcomunidad">Obligatorio</div>
          </div>
          <div class="field" style="margin-bottom:0">
            <label><i class="fa fa-ballot-check"></i> Vota En <span class="req">*</span></label>
            <select id="campoVotaEn" class="campo-select">
              <option value="">— Seleccione comunidad —</option>
            </select>
            <div class="field-hint"><i class="fa fa-circle-info"></i> Comunidad donde le corresponde votar</div>
            <div class="field-error" id="err-vota_en">Obligatorio</div>
          </div>
          <div class="field" style="margin-bottom:0">
            <label><i class="fa fa-ballot-check"></i> Mesa donde vota</label>
            <select id="campoMesa" class="campo-select">
              <option value="">— Sin asignar —</option>
            </select>
            <div class="field-hint"><i class="fa fa-circle-info"></i> Opcional: centro de votación y mesa</div>
          </div>
        </div>
      </div>

      <!-- ── SECCIÓN 3: TRABAJO Y PROFESIÓN ── -->
      <div class="form-section">
        <div class="form-section-title"><i class="fa fa-briefcase"></i> Trabajo y Profesión</div>
        <div class="form-row">
          <div class="field" style="margin-bottom:12px">
            <label><i class="fa fa-briefcase"></i> Trabajo / Ocupación <span class="req">*</span></label>
            <select id="campoTrabajo" class="campo-select">
              <option value="">— Seleccione —</option>
            </select>
            <div class="field-error" id="err-idtrabajo">Obligatorio</div>
          </div>
          <div class="field" style="margin-bottom:12px">
            <label><i class="fa fa-store"></i> Tipo / Nombre de Comercio</label>
            <div class="input-wrap">
              <i class="ico fa fa-store"></i>
              <input type="text" id="campoTipoComercio" class="campo-mayus" placeholder="SI APLICA..." maxlength="200">
            </div>
          </div>
        </div>
        <div class="form-row">
          <div class="field" style="margin-bottom:0">
            <label><i class="fa fa-graduation-cap"></i> Profesión <span class="req">*</span></label>
            <select id="campoProfesion" class="campo-select">
              <option value="">— Seleccione —</option>
            </select>
            <div class="field-error" id="err-idprofesion">Obligatorio</div>
          </div>
          <div class="field" style="margin-bottom:0">
            <label><i class="fa fa-certificate"></i> Graduado De</label>
            <div class="input-wrap">
              <i class="ico fa fa-certificate"></i>
              <input type="text" id="campoGraduadoDe" class="campo-mayus" placeholder="CARRERA O TÍTULO (SI APLICA)" maxlength="200">
            </div>
          </div>
        </div>
      </div>

      <!-- ── SECCIÓN 4: CLASIFICACIÓN ── -->
      <div class="form-section">
        <div class="form-section-title"><i class="fa fa-star"></i> Clasificación Política</div>
        <div class="form-row">
          <div class="field" style="margin-bottom:12px">
            <label><i class="fa fa-star"></i> Tipo de Líder <span class="req">*</span></label>
            <select id="campoTipoLider" class="campo-select">
              <option value="">— Seleccione —</option>
            </select>
            <div class="field-error" id="err-idtipolider">Obligatorio</div>
          </div>
          <div class="field" style="margin-bottom:12px;display:flex;align-items:flex-end;gap:8px">
            <div style="flex:1">
              <label><i class="fa fa-flag"></i> Campaña <span class="req">*</span></label>
              <select id="campoCampania" class="campo-select">
                <option value="">— Seleccione —</option>
              </select>
              <div class="field-error" id="err-idcampania">Obligatorio</div>
            </div>
          </div>
        </div>

        <!-- Botón TSE + Cards empadronado -->
        <div style="margin-bottom:10px">
          <a href="https://www.tse.org.gt/reg-ciudadanos/sistema-de-estadisticas/consulta-de-afiliacion"
             target="_blank" rel="noopener" class="btn btn-outline btn-tse">
            <i class="fa fa-arrow-up-right-from-square"></i> Consultar Padrón Electoral (TSE)
          </a>
        </div>

        <div class="field" style="margin-bottom:0">
          <label><i class="fa fa-ballot-check"></i> ¿Está empadronado?</label>
          <div class="empad-cards">
            <label class="empad-card sel-si" id="card-empad-si" onclick="selEmpadronado('si')">
              <input type="radio" name="empadronado" value="si" checked>
              <div class="empad-card-icon"><i class="fa fa-circle-check"></i></div>
              <span>Sí, está empadronado</span>
            </label>
            <label class="empad-card" id="card-empad-no" onclick="selEmpadronado('no')">
              <input type="radio" name="empadronado" value="no">
              <div class="empad-card-icon"><i class="fa fa-circle-xmark"></i></div>
              <span>No está empadronado</span>
            </label>
          </div>
        </div>
      </div>

      <!-- ── SECCIÓN 5: OBSERVACIONES ── -->
      <div class="field" style="margin-bottom:0">
        <label><i class="fa fa-note-sticky"></i> Observaciones</label>
        <textarea id="campoObservaciones" class="campo-textarea campo-mayus"
          placeholder="NOTAS ADICIONALES SOBRE EL LÍDER (OPCIONAL)..." maxlength="1000"></textarea>
      </div>
    </div><!-- /modal-body -->

    <div class="modal-footer">
      <button class="btn btn-outline" id="btnCancelar"><i class="fa fa-xmark"></i> Cancelar</button>
      <button class="btn btn-primary" id="btnGuardar"><i class="fa fa-floppy-disk"></i> Guardar</button>
    </div>
  </div>
</div>

<!-- ══════════════════ MODAL ELIMINAR ══════════════════ -->
<div class="modal-overlay" id="modalEliminar">
  <div class="modal modal-sm">
    <div class="modal-head modal-head-danger">
      <div class="modal-head-icon"><i class="fa fa-triangle-exclamation"></i></div>
      <div>
        <div class="modal-title">Eliminar Líder</div>
        <div class="modal-sub">Esta acción no se puede deshacer</div>
      </div>
      <button class="modal-close" id="btnCerrarEliminar"><i class="fa fa-xmark"></i></button>
    </div>
    <div class="modal-body" style="text-align:center;padding:28px 24px">
      <i class="fa fa-user-xmark" style="font-size:42px;color:#DC2626;margin-bottom:14px;display:block"></i>
      <p style="font-size:14px">¿Estás seguro de eliminar al líder</p>
      <p style="font-size:16px;font-weight:800;color:var(--purple-d);margin:8px 0" id="nombreEliminar"></p>
      <p style="font-size:12.5px;color:var(--muted)">
        Si tiene simpatizantes o asistencias registradas, no se podrá eliminar.
      </p>
      <input type="hidden" id="idEliminar">
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" id="btnCancelarEliminar"><i class="fa fa-xmark"></i> Cancelar</button>
      <button class="btn btn-danger"  id="btnConfirmarEliminar"><i class="fa fa-trash"></i> Sí, Eliminar</button>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>
<script>const ROL = <?= rolJson() ?>;</script>
<script src="js/lideres.js?v=20261004"></script>
</body>
</html>