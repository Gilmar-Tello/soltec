/* ============================================================
   POLÍTICA — js/lideres.js
   ============================================================ */
'use strict';

const API = 'phpbackend/lideres_crud.php';

const state = {
  lideres     : [],
  filtrados   : [],
  comunidades : [],
  trabajos    : [],
  profesiones : [],
  tiposLider  : [],
  campanias   : [],
  pagina      : 1,
  porPagina   : 10,
  total       : 0,       // total de registros que cumplen el filtro (lo calcula el servidor)
  seq         : 0,       // evita que una respuesta lenta pise a una más nueva
  modoEdicion : false,
  idEditando  : null,
  empadronado : 'si',
  tipoExport  : 'pdf',
};

const $ = id => document.getElementById(id);
const safe = id => $(id) ?? null;

const DOM = {
  tablaBody            : safe('tablaBody'),
  totalRegistros       : safe('totalRegistros'),
  pagInfo              : safe('pagInfo'),
  pagBtns              : safe('pagBtns'),
  alertBox             : safe('alertBox'),
  inputBuscar          : safe('inputBuscar'),
  filtroComunidad      : safe('filtroComunidad'),
  filtroTipoLider      : safe('filtroTipoLider'),
  filtroCampania       : safe('filtroCampania'),
  filtroEmpadronado    : safe('filtroEmpadronado'),
  modalOverlay         : safe('modalOverlay'),
  modalTitulo          : safe('modalTitulo'),
  modalEliminar        : safe('modalEliminar'),
  modalExportar        : safe('modalExportar'),
  exportFiltroCampania : safe('exportFiltroCampania'),
  exportTitulo         : safe('exportTitulo'),
  exportIconHead       : safe('exportIconHead'),
  nombreEliminar       : safe('nombreEliminar'),
  idEliminar           : safe('idEliminar'),
  toast                : safe('toast'),
  // Campos
  campoId              : safe('campoId'),
  campoAlias           : safe('campoAlias'),
  campoPrimerNombre    : safe('campoPrimerNombre'),
  campoSegundoNombre   : safe('campoSegundoNombre'),
  campoTercerNombre    : safe('campoTercerNombre'),
  campoPrimerApellido  : safe('campoPrimerApellido'),
  campoSegundoApellido : safe('campoSegundoApellido'),
  campoApellidoCasado  : safe('campoApellidoCasado'),
  campoDpi             : safe('campoDpi'),
  campoFechaNac        : safe('campoFechaNac'),
  campoTelefono        : safe('campoTelefono'),
  campoDireccion       : safe('campoDireccion'),
  campoComunidad       : safe('campoComunidad'),
  campoVotaEn          : safe('campoVotaEn'),
  campoMesa            : safe('campoMesa'),
  campoTrabajo         : safe('campoTrabajo'),
  campoTipoComercio    : safe('campoTipoComercio'),
  campoProfesion       : safe('campoProfesion'),
  campoGraduadoDe      : safe('campoGraduadoDe'),
  campoTipoLider       : safe('campoTipoLider'),
  campoCampania        : safe('campoCampania'),
  campoObservaciones   : safe('campoObservaciones'),
};

const CAMPOS_REQ = [
  { campo:'campoPrimerNombre',   err:'err-primer_nombre'    },
  { campo:'campoPrimerApellido', err:'err-primer_apellido'  },
  { campo:'campoDpi',            err:'err-dpi'              },
  { campo:'campoFechaNac',       err:'err-fecha_nacimiento' },
  { campo:'campoTelefono',       err:'err-telefono'         },
  { campo:'campoDireccion',      err:'err-direccion'        },
];

const SELECTS_REQ = [
  { campo:'campoComunidad', err:'err-idcomunidad' },
  { campo:'campoVotaEn',    err:'err-vota_en'     },
  { campo:'campoTrabajo',   err:'err-idtrabajo'   },
  { campo:'campoProfesion', err:'err-idprofesion' },
  { campo:'campoTipoLider', err:'err-idtipolider' },
  { campo:'campoCampania',  err:'err-idcampania'  },
];

/* ── MENSAJE CUMPLEAÑOS ────────────────────────────────────── */
const MSG_CUMPLE = encodeURIComponent(
  'Departe del Señor alcalde municipal te desea un Feliz cumpleaños, ' +
  'que Dios te bendiga, guarde y que conceda los deseos de tu corazon.'
);

/* ── INIT ──────────────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
  cargarDatos();
  registrarEventos();
  aplicarMayusculas();
  restringirNumericos();
});

function registrarEventos() {
  // Las exportaciones (DPI, teléfonos) son solo para administradores
  if (typeof ROL !== 'undefined' && ROL !== 'administrador') {
    ['btnExportarPDF', 'btnExportarExcel'].forEach(id => { const b = document.getElementById(id); if (b) b.style.display = 'none'; });
  }
  safe('btnMenuToggle')?.addEventListener('click', () => safe('sidebar')?.classList.toggle('open'));

  safe('btnNuevoLider')?.addEventListener('click', abrirModalNuevo);
  safe('btnCerrarModal')?.addEventListener('click', cerrarModal);
  safe('btnCancelar')?.addEventListener('click', cerrarModal);
  DOM.modalOverlay?.addEventListener('click', e => { if (e.target === DOM.modalOverlay) cerrarModal(); });

  safe('btnGuardar')?.addEventListener('click', guardarLider);
  safe('btnConfirmarEliminar')?.addEventListener('click', confirmarEliminar);
  safe('btnCerrarEliminar')?.addEventListener('click', cerrarEliminar);
  safe('btnCancelarEliminar')?.addEventListener('click', cerrarEliminar);
  DOM.modalEliminar?.addEventListener('click', e => { if (e.target === DOM.modalEliminar) cerrarEliminar(); });

  // Exportar
  safe('btnExportarPDF')?.addEventListener('click', () => abrirModalExportar('pdf'));
  safe('btnExportarExcel')?.addEventListener('click', () => abrirModalExportar('excel'));
  safe('btnCerrarExportar')?.addEventListener('click', cerrarModalExportar);
  safe('btnCancelarExportar')?.addEventListener('click', cerrarModalExportar);
  safe('btnConfirmarExportar')?.addEventListener('click', confirmarExportar);
  DOM.modalExportar?.addEventListener('click', e => { if (e.target === DOM.modalExportar) cerrarModalExportar(); });

  // Filtros
  DOM.inputBuscar?.addEventListener('input', () => {
    clearTimeout(state.timerBuscar);
    state.timerBuscar = setTimeout(aplicarFiltros, 300);   // espera a que termine de escribir
  });
  DOM.filtroComunidad?.addEventListener('change', aplicarFiltros);
  DOM.filtroTipoLider?.addEventListener('change', aplicarFiltros);
  DOM.filtroCampania?.addEventListener('change', aplicarFiltros);
  DOM.filtroEmpadronado?.addEventListener('change', aplicarFiltros);

  // Limpiar errores
  CAMPOS_REQ.forEach(({ campo, err }) => {
    DOM[campo]?.addEventListener('input', () => clearErr(err, DOM[campo]));
  });
  SELECTS_REQ.forEach(({ campo, err }) => {
    DOM[campo]?.addEventListener('change', () => clearErr(err, DOM[campo]));
  });
}

/* ── MAYÚSCULAS automáticas ────────────────────────────────── */
function aplicarMayusculas() {
  document.querySelectorAll('.campo-mayus').forEach(el => {
    el.addEventListener('input', () => {
      const pos = el.selectionStart;
      el.value = el.value.toUpperCase();
      try { el.setSelectionRange(pos, pos); } catch (_) {}
    });
    el.addEventListener('blur', () => { el.value = el.value.toUpperCase(); });
  });
}

/* ── RESTRICCIÓN numérica ──────────────────────────────────── */
function restringirNumericos() {
  DOM.campoDpi?.addEventListener('input', () => {
    DOM.campoDpi.value = DOM.campoDpi.value.replace(/\D/g, '').slice(0, 13);
  });
  DOM.campoTelefono?.addEventListener('input', () => {
    DOM.campoTelefono.value = DOM.campoTelefono.value.replace(/\D/g, '').slice(0, 8);
  });
}

function clearErr(errId, el) {
  const e = safe(errId);
  if (e) e.style.display = 'none';
  el?.classList.remove('invalid');
}

/* ── API ───────────────────────────────────────────────────── */
async function apiFetch(body) {
  try {
    const r = await fetch(API, {
      method : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body   : JSON.stringify(body),
    });
    return await r.json();
  } catch {
    return { ok: false, mensaje: 'Error de conexión.' };
  }
}

/* ── CARGA (paginada en el servidor) ───────────────────────── */
function filtrosActuales() {
  return {
    pagina      : state.pagina,
    por_pagina  : state.porPagina,
    q           : (DOM.inputBuscar?.value ?? '').trim(),
    idcomunidad : DOM.filtroComunidad?.value   ?? '',
    idtipolider : DOM.filtroTipoLider?.value   ?? '',
    idcampania  : DOM.filtroCampania?.value    ?? '',
    empadronado : DOM.filtroEmpadronado?.value ?? '',
  };
}

function errorCarga(msg) {
  mostrarAlerta(msg || 'Error al cargar.', 'error');
  if (DOM.tablaBody) {
    DOM.tablaBody.innerHTML = `<tr><td colspan="9" class="loading-row">
      <i class="fa fa-circle-exclamation"></i> No se pudieron cargar los datos.</td></tr>`;
  }
}

async function cargarDatos() {
  if (DOM.tablaBody) {
    DOM.tablaBody.innerHTML = `<tr><td colspan="9" class="loading-row">
      <i class="fa fa-spinner fa-spin"></i> Cargando líderes...</td></tr>`;
  }

  const [rLid, rAux] = await Promise.all([
    apiFetch({ accion: 'listar', ...filtrosActuales() }),
    apiFetch({ accion: 'auxiliares' }),
  ]);

  if (!rLid.ok) { errorCarga(rLid.mensaje); return; }

  state.comunidades = rAux.ok ? (rAux.datos?.comunidades ?? []) : [];
  state.mesas       = rAux.ok ? (rAux.datos?.mesas ?? []) : [];
  state.trabajos    = rAux.ok ? (rAux.datos?.trabajos    ?? []) : [];
  state.profesiones = rAux.ok ? (rAux.datos?.profesiones ?? []) : [];
  state.tiposLider  = rAux.ok ? (rAux.datos?.tiposLider  ?? []) : [];
  state.campanias   = rAux.ok ? (rAux.datos?.campanias   ?? []) : [];

  llenarSelects();
  aplicarRespuesta(rLid.datos);
}

function aplicarRespuesta(d) {
  state.lideres = d?.filas ?? [];
  state.total   = d?.total ?? 0;
  state.pagina  = d?.pagina ?? 1;
  renderTabla();
}

/** Pide al servidor solo la página que se está viendo. */
async function cargarPagina(p) {
  if (p) state.pagina = p;
  const miSeq = ++state.seq;
  const r = await apiFetch({ accion: 'listar', ...filtrosActuales() });
  if (miSeq !== state.seq) return;           // llegó una respuesta más reciente
  if (!r.ok) { errorCarga(r.mensaje); return; }
  aplicarRespuesta(r.datos);
}

function llenarSelects() {
  llenarSelect(DOM.filtroComunidad,      state.comunidades, 'id', 'nombre', '— Comunidad —');
  llenarSelect(DOM.filtroTipoLider,      state.tiposLider,  'id', 'nombre', '— Tipo de Líder —');
  llenarSelect(DOM.filtroCampania,       state.campanias,   'id', 'nombre', '— Campaña —');
  llenarSelect(DOM.campoComunidad,       state.comunidades, 'id', 'nombre', '— Seleccione —');
  llenarSelect(DOM.campoVotaEn,          state.comunidades, 'id', 'nombre', '— Seleccione —');
  llenarSelect(DOM.campoMesa,            state.mesas ?? [], 'id', 'nombre', '— Sin asignar —');
  llenarSelect(DOM.campoTrabajo,         state.trabajos,    'id', 'nombre', '— Seleccione —');
  llenarSelect(DOM.campoProfesion,       state.profesiones, 'id', 'nombre', '— Seleccione —');
  llenarSelect(DOM.campoTipoLider,       state.tiposLider,  'id', 'nombre', '— Seleccione —');
  llenarSelect(DOM.campoCampania,        state.campanias,   'id', 'nombre', '— Seleccione —');
  llenarSelect(DOM.exportFiltroCampania, state.campanias,   'id', 'nombre', '— Todas las campañas —');
}

function llenarSelect(el, arr, valKey, txtKey, placeholder) {
  if (!el) return;
  el.innerHTML = `<option value="">${placeholder}</option>`;
  arr.forEach(item => {
    el.innerHTML += `<option value="${item[valKey]}">${item[txtKey]}</option>`;
  });
}

/* ── CUMPLEAÑOS: verificar si hoy es el cumple ─────────────── */
function esCumpleanios(fechaNac) {
  if (!fechaNac) return false;
  const hoy   = new Date();
  const parts = fechaNac.split('-'); // YYYY-MM-DD
  return parseInt(parts[1]) === hoy.getMonth() + 1 &&
         parseInt(parts[2]) === hoy.getDate();
}

/* ── FILTROS (los aplica el servidor) ─────────────────────── */
function aplicarFiltros() {
  state.pagina = 1;
  cargarPagina();
}

/* ── RENDER ────────────────────────────────────────────────── */
function renderTabla() {
  if (!DOM.tablaBody || !DOM.totalRegistros || !DOM.pagInfo || !DOM.pagBtns) return;

  const total  = state.total;
  const totPag = Math.max(1, Math.ceil(total / state.porPagina));
  const inicio = (state.pagina - 1) * state.porPagina;
  const data   = state.lideres;
  const fin    = inicio + data.length;

  DOM.totalRegistros.textContent = total;

  if (!data.length) {
    DOM.tablaBody.innerHTML = `<tr><td colspan="9" class="loading-row">
      <i class="fa fa-users"></i>&nbsp; No hay líderes registrados.</td></tr>`;
  } else {
    DOM.tablaBody.innerHTML = data.map((l, i) => {
      const nombre   = nombreCompleto(l);
      const inics    = iniciales(l.primer_nombre, l.primer_apellido);
      const fecha    = new Date(l.fecha_registro).toLocaleDateString('es-GT', {
        day:'2-digit', month:'short', year:'numeric'
      });
      const badgeEmp = l.empadronado === 'si'
        ? `<span class="badge badge-si"><i class="fa fa-check"></i> Sí</span>`
        : `<span class="badge badge-no"><i class="fa fa-xmark"></i> No</span>`;
      const nom      = nombre.replace(/'/g, "\\'");
      const puedeElim = (typeof ROL !== 'undefined' && ROL === 'administrador');

      // Botón cumpleaños: solo aparece si hoy es su cumple
      const cumple = esCumpleanios(l.fecha_nacimiento);
      // Teléfono guardado como +502XXXXXXXX → wa.me necesita solo dígitos: 502XXXXXXXX
      const telWA  = (l.telefono ?? '').replace(/\D/g, '');
      const btnCumple = cumple
        ? `<a class="act-btn cumple" title="¡Hoy es su cumpleaños! Enviar felicitación por WhatsApp"
              href="https://wa.me/${telWA}?text=${MSG_CUMPLE}"
              target="_blank" rel="noopener">
             <i class="fa fa-cake-candles"></i>
           </a>`
        : '';

      return `<tr${cumple ? ' class="row-cumple"' : ''}>
        <td style="color:var(--muted);font-size:12px">${inicio + i + 1}</td>
        <td>
          <div class="lid-cell">
            <div class="lid-avatar${cumple ? ' avatar-cumple' : ''}">${inics}</div>
            <div>
              <div class="lid-name">
                ${l.alias ? `<span class="lid-alias">(${l.alias})</span> ` : ''}${nombre}
              </div>
              <div class="lid-dpi"><i class="fa fa-id-card"></i>${l.dpi}</div>
            </div>
          </div>
        </td>
        <td style="font-size:13px">+502 ${String(l.telefono).replace(/^\+?502/, '')}</td>
        <td style="font-size:13px">${l.comunidad_nombre  ?? '—'}</td>
        <td style="font-size:13px">${l.tipolider_nombre  ?? '—'}</td>
        <td style="font-size:13px">${l.campania_nombre   ?? '—'}</td>
        <td>${badgeEmp}</td>
        <td style="font-size:12px;color:var(--muted)">${fecha}</td>
        <td>
          <div class="action-btns">
            ${btnCumple}
            <button class="act-btn edit" title="Editar" onclick="abrirModalEditar(${l.idlider})">
              <i class="fa fa-pen"></i>
            </button>
            ${puedeElim ? `<button class="act-btn del" title="Eliminar"
              onclick="abrirModalEliminar(${l.idlider})">
              <i class="fa fa-trash"></i>
            </button>` : ''}
          </div>
        </td>
      </tr>`;
    }).join('');
  }

  DOM.pagInfo.textContent = total > 0
    ? `Mostrando ${inicio + 1}–${Math.min(fin, total)} de ${total}`
    : 'Sin resultados';

  let html = `<button class="pag-btn" ${state.pagina === 1 ? 'disabled' : ''}
    onclick="irPagina(${state.pagina - 1})"><i class="fa fa-chevron-left"></i></button>`;
  for (let p = 1; p <= totPag; p++) {
    if (totPag > 6 && Math.abs(p - state.pagina) > 2 && p !== 1 && p !== totPag) {
      if (p === 2 || p === totPag - 1) html += `<button class="pag-btn" disabled>…</button>`;
      continue;
    }
    html += `<button class="pag-btn ${p === state.pagina ? 'active' : ''}"
      onclick="irPagina(${p})">${p}</button>`;
  }
  html += `<button class="pag-btn" ${state.pagina === totPag ? 'disabled' : ''}
    onclick="irPagina(${state.pagina + 1})"><i class="fa fa-chevron-right"></i></button>`;
  DOM.pagBtns.innerHTML = html;
}

function irPagina(p) { cargarPagina(p); }

/* ── MODAL NUEVO / EDITAR ──────────────────────────────────── */
function abrirModalNuevo() {
  state.modoEdicion = false;
  state.idEditando  = null;
  if (DOM.modalTitulo) DOM.modalTitulo.textContent = 'Nuevo Líder';
  limpiarFormulario();
  abrirModal();
}


/* Los textos se guardan escapados (O&#039;BRIEN, &amp;): para editarlos hay que
   mostrarlos como texto real, o cada edición los volvería a escapar. */
function deco(v) {
  if (v === null || v === undefined) return '';
  const t = document.createElement('textarea');
  t.innerHTML = String(v);
  return t.value;
}

function abrirModalEditar(id) {
  const l = state.lideres.find(x => x.idlider == id);
  if (!l) { mostrarAlerta('No se encontró el líder.', 'error'); return; }

  state.modoEdicion = true;
  state.idEditando  = id;
  if (DOM.modalTitulo) DOM.modalTitulo.textContent = 'Editar Líder';
  limpiarFormulario();

  DOM.campoId            && (DOM.campoId.value            = l.idlider);
  DOM.campoAlias         && (DOM.campoAlias.value         = deco(l.alias));
  DOM.campoPrimerNombre  && (DOM.campoPrimerNombre.value  = deco(l.primer_nombre));
  DOM.campoSegundoNombre && (DOM.campoSegundoNombre.value = deco(l.segundo_nombre));
  DOM.campoTercerNombre  && (DOM.campoTercerNombre.value  = deco(l.tercer_nombre));
  DOM.campoPrimerApellido  && (DOM.campoPrimerApellido.value  = deco(l.primer_apellido));
  DOM.campoSegundoApellido && (DOM.campoSegundoApellido.value = deco(l.segundo_apellido));
  DOM.campoApellidoCasado  && (DOM.campoApellidoCasado.value  = deco(l.apellido_casado));
  DOM.campoDpi           && (DOM.campoDpi.value           = l.dpi             ?? '');
  DOM.campoFechaNac      && (DOM.campoFechaNac.value      = l.fecha_nacimiento ?? '');
  // Teléfono: guardar solo los 8 dígitos (sin el +502)
  DOM.campoTelefono      && (DOM.campoTelefono.value      = (l.telefono ?? '').replace(/^\+?502/, ''));
  DOM.campoDireccion     && (DOM.campoDireccion.value     = deco(l.direccion_exacta));
  DOM.campoComunidad     && (DOM.campoComunidad.value     = l.idcomunidad     ?? '');
  DOM.campoVotaEn        && (DOM.campoVotaEn.value        = l.vota_en         ?? '');
  DOM.campoMesa          && (DOM.campoMesa.value          = l.idmesa          ?? '');
  DOM.campoTrabajo       && (DOM.campoTrabajo.value       = l.idtrabajo       ?? '');
  DOM.campoTipoComercio  && (DOM.campoTipoComercio.value  = deco(l.tipo_comercio));
  DOM.campoProfesion     && (DOM.campoProfesion.value     = l.idprofesion     ?? '');
  DOM.campoGraduadoDe    && (DOM.campoGraduadoDe.value    = deco(l.graduado_de));
  DOM.campoTipoLider     && (DOM.campoTipoLider.value     = l.idtipolider     ?? '');
  DOM.campoCampania      && (DOM.campoCampania.value      = l.idcampania      ?? '');
  DOM.campoObservaciones && (DOM.campoObservaciones.value = deco(l.observaciones));

  selEmpadronado(l.empadronado ?? 'no');
  abrirModal();
}

/* ── EMPADRONADO CARDS ─────────────────────────────────────── */
function selEmpadronado(val) {
  state.empadronado = val;
  const si = safe('card-empad-si');
  const no = safe('card-empad-no');
  si && (si.className = `empad-card${val === 'si' ? ' sel-si' : ''}`);
  no && (no.className = `empad-card${val === 'no' ? ' sel-no' : ''}`);
  si?.querySelector('input') && (si.querySelector('input').checked = (val === 'si'));
  no?.querySelector('input') && (no.querySelector('input').checked = (val === 'no'));
}

/* ── GUARDAR ───────────────────────────────────────────────── */
async function guardarLider() {
  if (!validarFormulario()) return;

  const btn = safe('btnGuardar');
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Guardando...'; }

  // Guardar teléfono con +502 siempre
  const telRaw = DOM.campoTelefono?.value.trim() ?? '';
  const telConPrefijo = '+502' + telRaw;

  const payload = {
    accion           : state.modoEdicion ? 'editar' : 'crear',
    idlider          : state.idEditando,
    alias            : DOM.campoAlias?.value.trim().toUpperCase()          || null,
    primer_nombre    : DOM.campoPrimerNombre?.value.trim().toUpperCase()   || '',
    segundo_nombre   : DOM.campoSegundoNombre?.value.trim().toUpperCase()  || null,
    tercer_nombre    : DOM.campoTercerNombre?.value.trim().toUpperCase()   || null,
    primer_apellido  : DOM.campoPrimerApellido?.value.trim().toUpperCase() || '',
    segundo_apellido : DOM.campoSegundoApellido?.value.trim().toUpperCase()|| null,
    apellido_casado  : DOM.campoApellidoCasado?.value.trim().toUpperCase() || null,
    dpi              : DOM.campoDpi?.value.trim()                          || '',
    fecha_nacimiento : DOM.campoFechaNac?.value                            || '',
    telefono         : telConPrefijo,
    direccion_exacta : DOM.campoDireccion?.value.trim().toUpperCase()      || '',
    idcomunidad      : DOM.campoComunidad?.value                           || '',
    vota_en          : DOM.campoVotaEn?.value                              || '',
    idmesa           : DOM.campoMesa?.value                                || '',
    idtrabajo        : DOM.campoTrabajo?.value                             || '',
    tipo_comercio    : DOM.campoTipoComercio?.value.trim().toUpperCase()   || null,
    idprofesion      : DOM.campoProfesion?.value                           || '',
    graduado_de      : DOM.campoGraduadoDe?.value.trim().toUpperCase()     || null,
    idtipolider      : DOM.campoTipoLider?.value                           || '',
    idcampania       : DOM.campoCampania?.value                            || '',
    empadronado      : state.empadronado,
    observaciones    : DOM.campoObservaciones?.value.trim().toUpperCase()  || null,
  };

  const resp = await apiFetch(payload);

  if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-floppy-disk"></i> Guardar'; }

  if (resp.ok) {
    cerrarModal();
    mostrarToast(state.modoEdicion ? '✏️ Líder actualizado correctamente' : '✅ Líder registrado exitosamente');
    await cargarPagina();
  } else {
    mostrarAlerta(resp.mensaje || 'Error al guardar.', 'error');
  }
}

/* ── VALIDACIÓN ────────────────────────────────────────────── */
function validarFormulario() {
  let ok = true;

  // DPI: exactamente 13 dígitos
  const dpiVal = DOM.campoDpi?.value.trim() ?? '';
  if (!/^\d{13}$/.test(dpiVal)) {
    safe('err-dpi') && (safe('err-dpi').style.display = 'flex');
    DOM.campoDpi?.classList.add('invalid');
    if (ok) { DOM.campoDpi?.focus(); ok = false; }
  }

  // Teléfono: exactamente 8 dígitos
  const telVal = DOM.campoTelefono?.value.trim() ?? '';
  if (!/^\d{8}$/.test(telVal)) {
    safe('err-telefono') && (safe('err-telefono').style.display = 'flex');
    DOM.campoTelefono?.classList.add('invalid');
    if (ok) { DOM.campoTelefono?.focus(); ok = false; }
  }

  // Resto de campos de texto
  CAMPOS_REQ
    .filter(c => c.campo !== 'campoDpi' && c.campo !== 'campoTelefono')
    .forEach(({ campo, err }) => {
      const el = DOM[campo];
      if (!el) return;
      if (!el.value.trim() || el.value.trim().length < 2) {
        safe(err) && (safe(err).style.display = 'flex');
        el.classList.add('invalid');
        if (ok) { el.focus(); ok = false; }
      }
    });

  SELECTS_REQ.forEach(({ campo, err }) => {
    const el = DOM[campo];
    if (!el) return;
    if (!el.value) {
      safe(err) && (safe(err).style.display = 'flex');
      el.classList.add('invalid');
      if (ok) { el.focus(); ok = false; }
    }
  });

  return ok;
}

/* ── ELIMINAR ──────────────────────────────────────────────── */
function abrirModalEliminar(id) {
  // El nombre se toma de la fila cargada (no se incrusta en el HTML: un apóstrofo
  // en el nombre rompía el botón de eliminar).
  const l = state.lideres.find(x => x.idlider == id);
  const nombre = l ? deco(nombreCompleto(l)) : '';
  if (DOM.idEliminar)    DOM.idEliminar.value = id;
  if (DOM.nombreEliminar) DOM.nombreEliminar.textContent = nombre;
  DOM.modalEliminar?.classList.add('open');
}
function cerrarEliminar() { DOM.modalEliminar?.classList.remove('open'); }

async function confirmarEliminar() {
  const btn = safe('btnConfirmarEliminar');
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Eliminando...'; }

  const resp = await apiFetch({ accion: 'eliminar', idlider: DOM.idEliminar?.value });

  if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-trash"></i> Sí, Eliminar'; }

  if (resp.ok) {
    cerrarEliminar();
    mostrarToast('🗑️ Líder eliminado correctamente');
    await cargarPagina();
  } else {
    mostrarAlerta(resp.mensaje || 'Error al eliminar.', 'error');
    cerrarEliminar();
  }
}

/* ── EXPORTAR ──────────────────────────────────────────────── */
function abrirModalExportar(tipo) {
  state.tipoExport = tipo;
  if (DOM.exportTitulo)   DOM.exportTitulo.textContent = tipo === 'pdf' ? 'Exportar PDF' : 'Exportar Excel';
  if (DOM.exportIconHead) DOM.exportIconHead.innerHTML = tipo === 'pdf'
    ? '<i class="fa fa-file-pdf"></i>' : '<i class="fa fa-file-excel"></i>';
  DOM.modalExportar?.classList.add('open');
}
function cerrarModalExportar() { DOM.modalExportar?.classList.remove('open'); }

function confirmarExportar() {
  const idCamp = DOM.exportFiltroCampania?.value ?? '';
  const params = new URLSearchParams({ tipo: state.tipoExport });
  if (idCamp) params.append('idcampania', idCamp);
  window.open(`phpbackend/lideres_exportar.php?${params.toString()}`, '_blank');
  cerrarModalExportar();
}

/* ── HELPERS ───────────────────────────────────────────────── */
function nombreCompleto(l) {
  return [l.primer_nombre, l.segundo_nombre, l.tercer_nombre,
          l.primer_apellido, l.segundo_apellido, l.apellido_casado]
    .filter(Boolean).join(' ');
}

function iniciales(nombre, apellido) {
  return ((nombre?.[0] ?? '') + (apellido?.[0] ?? '')).toUpperCase() || '?';
}

function limpiarFormulario() {
  if (DOM.campoId) DOM.campoId.value = '';
  const campos = [
    'campoAlias','campoPrimerNombre','campoSegundoNombre','campoTercerNombre',
    'campoPrimerApellido','campoSegundoApellido','campoApellidoCasado',
    'campoDpi','campoFechaNac','campoTelefono','campoDireccion',
    'campoTipoComercio','campoGraduadoDe','campoObservaciones',
  ];
  campos.forEach(c => {
    if (!DOM[c]) return;
    DOM[c].value = '';
    DOM[c].classList.remove('invalid');
  });
  ['campoComunidad','campoVotaEn','campoMesa','campoTrabajo','campoProfesion','campoTipoLider','campoCampania']
    .forEach(s => {
      if (!DOM[s]) return;
      DOM[s].value = '';
      DOM[s].classList.remove('invalid');
    });
  [...CAMPOS_REQ, ...SELECTS_REQ].forEach(({ err }) => {
    safe(err) && (safe(err).style.display = 'none');
  });
  selEmpadronado('si');
}

function abrirModal() {
  DOM.modalOverlay?.classList.add('open');
  setTimeout(() => DOM.campoPrimerNombre?.focus(), 200);
}
function cerrarModal() {
  DOM.modalOverlay?.classList.remove('open');
  limpiarFormulario();
}

let toastTimer = null;
function mostrarToast(msg) {
  if (!DOM.toast) return;
  DOM.toast.innerHTML = `<i class="fa fa-circle-check"></i> ${msg}`;
  DOM.toast.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => DOM.toast.classList.remove('show'), 3200);
}

function mostrarAlerta(msg, tipo = 'error') {
  if (!DOM.alertBox) return;
  const iconos = { error:'circle-exclamation', success:'circle-check', warn:'triangle-exclamation' };
  DOM.alertBox.className     = `alert-box ${tipo}`;
  DOM.alertBox.innerHTML     = `<i class="fa fa-${iconos[tipo]}"></i> ${msg}`;
  DOM.alertBox.style.display = 'flex';
  setTimeout(() => { if (DOM.alertBox) DOM.alertBox.style.display = 'none'; }, 6000);
}