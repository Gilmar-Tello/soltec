/* ============================================================
   POLÍTICA — js/simpatizantes.js
   ============================================================ */
'use strict';

const API = 'phpbackend/simpatizantes_crud.php';

// Caché de auxiliares — se carga una sola vez y se reutiliza
let auxCache = null;

const state = {
  simpatizantes : [],
  filtrados     : [],
  lideres       : [],
  comunidades   : [],
  trabajos      : [],
  profesiones   : [],
  campanias     : [],
  pagina        : 1,
  porPagina     : 10,
  total         : 0,
  seq           : 0,
  idLiderFiltro : '',
  idLiderExport : '',
  modoEdicion   : false,
  idEditando    : null,
  empadronado   : 'si',
  idLiderSel    : null,
  tipoExport    : 'pdf',
};

const $ = id => document.getElementById(id);

const DOM = {
  tablaBody           : $('tablaBody'),
  totalRegistros      : $('totalRegistros'),
  pagInfo             : $('pagInfo'),
  pagBtns             : $('pagBtns'),
  alertBox            : $('alertBox'),
  inputBuscar         : $('inputBuscar'),
  filtroLider         : $('filtroLider'),
  filtroComunidad     : $('filtroComunidad'),
  filtroCampania      : $('filtroCampania'),
  filtroEmpadronado   : $('filtroEmpadronado'),
  modalOverlay        : $('modalOverlay'),
  modalTitulo         : $('modalTitulo'),
  modalEliminar       : $('modalEliminar'),
  modalExportar       : $('modalExportar'),
  exportFiltroLider   : $('exportFiltroLider'),
  exportTitulo        : $('exportTitulo'),
  exportIconHead      : $('exportIconHead'),
  nombreEliminar      : $('nombreEliminar'),
  idEliminar          : $('idEliminar'),
  toast               : $('toast'),
  campoId              : $('campoId'),
  campoIdLider         : $('campoIdLider'),
  liderSearchInput     : $('liderSearchInput'),
  liderDropdown        : $('liderDropdown'),
  liderSelBadge        : $('liderSelBadge'),
  campoPrimerNombre    : $('campoPrimerNombre'),
  campoSegundoNombre   : $('campoSegundoNombre'),
  campoTercerNombre    : $('campoTercerNombre'),
  campoPrimerApellido  : $('campoPrimerApellido'),
  campoSegundoApellido : $('campoSegundoApellido'),
  campoApellidoCasado  : $('campoApellidoCasado'),
  campoDpi             : $('campoDpi'),
  campoFechaNac        : $('campoFechaNac'),
  campoTelefono        : $('campoTelefono'),
  campoDireccion       : $('campoDireccion'),
  campoComunidad       : $('campoComunidad'),
  campoVotaEn          : $('campoVotaEn'),
  campoMesa            : $('campoMesa'),
  campoTrabajo         : $('campoTrabajo'),
  campoTipoComercio    : $('campoTipoComercio'),
  campoProfesion       : $('campoProfesion'),
  campoGraduadoDe      : $('campoGraduadoDe'),
  campoCampania        : $('campoCampania'),
  campoObservaciones   : $('campoObservaciones'),
};

const CAMPOS_REQ = [
  { campo:'campoPrimerNombre',   err:'err-primer_nombre',   min:2 },
  { campo:'campoPrimerApellido', err:'err-primer_apellido', min:2 },
  { campo:'campoDpi',            err:'err-dpi',             min:13 },
  { campo:'campoFechaNac',       err:'err-fecha_nacimiento',min:1 },
  { campo:'campoTelefono',       err:'err-telefono',        min:8 },
  { campo:'campoDireccion',      err:'err-direccion',       min:3 },
];

const SELECTS_REQ = [
  { campo:'campoComunidad', err:'err-idcomunidad' },
  { campo:'campoVotaEn',    err:'err-vota_en'     },
  { campo:'campoTrabajo',   err:'err-idtrabajo'   },
  { campo:'campoProfesion', err:'err-idprofesion' },
  { campo:'campoCampania',  err:'err-idcampania'  },
];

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
  $('btnMenuToggle')?.addEventListener('click', () => $('sidebar')?.classList.toggle('open'));

  $('btnNuevoSimp')?.addEventListener('click', abrirModalNuevo);
  $('btnCerrarModal')?.addEventListener('click', cerrarModal);
  $('btnCancelar')?.addEventListener('click', cerrarModal);
  DOM.modalOverlay?.addEventListener('click', e => { if (e.target === DOM.modalOverlay) cerrarModal(); });

  $('btnGuardar')?.addEventListener('click', guardarSimpatizante);
  $('btnConfirmarEliminar')?.addEventListener('click', confirmarEliminar);
  $('btnCerrarEliminar')?.addEventListener('click', cerrarEliminar);
  $('btnCancelarEliminar')?.addEventListener('click', cerrarEliminar);
  DOM.modalEliminar?.addEventListener('click', e => { if (e.target === DOM.modalEliminar) cerrarEliminar(); });

  $('btnExportarPDF')?.addEventListener('click', () => abrirModalExportar('pdf'));
  $('btnExportarExcel')?.addEventListener('click', () => abrirModalExportar('excel'));
  $('btnCerrarExportar')?.addEventListener('click', cerrarModalExportar);
  $('btnCancelarExportar')?.addEventListener('click', cerrarModalExportar);
  $('btnConfirmarExportar')?.addEventListener('click', confirmarExportar);
  DOM.modalExportar?.addEventListener('click', e => { if (e.target === DOM.modalExportar) cerrarModalExportar(); });

  DOM.inputBuscar?.addEventListener('input', () => {
    clearTimeout(state.timerBuscar);
    state.timerBuscar = setTimeout(aplicarFiltros, 300);   // espera a que termine de escribir
  });
  // Líder: buscadores con autocompletado desde el servidor
  enlazarBuscadorLider(DOM.filtroLider, $('dlFiltroLider'), id => {
    state.idLiderFiltro = id;
    aplicarFiltros();
  });
  enlazarBuscadorLider(DOM.exportFiltroLider, $('dlExportLider'), id => {
    state.idLiderExport = id;
  });
  DOM.filtroComunidad?.addEventListener('change', aplicarFiltros);
  DOM.filtroCampania?.addEventListener('change', aplicarFiltros);
  DOM.filtroEmpadronado?.addEventListener('change', aplicarFiltros);

  DOM.liderDropdown?.addEventListener('click', e => {
    const opt = e.target.closest('.lider-opt[data-id]');
    if (opt) seleccionarLider(Number(opt.dataset.id), opt.dataset.nombre);
  });
  DOM.liderSearchInput?.addEventListener('input', onLiderSearch);
  DOM.liderSearchInput?.addEventListener('focus', onLiderSearch);
  document.addEventListener('click', e => {
    if (!e.target.closest('.lider-search-wrap')) {
      DOM.liderDropdown?.classList.remove('open');
    }
  });

  CAMPOS_REQ.forEach(({ campo, err }) => {
    DOM[campo]?.addEventListener('input', () => clearErr(err, DOM[campo]));
  });
  SELECTS_REQ.forEach(({ campo, err }) => {
    DOM[campo]?.addEventListener('change', () => clearErr(err, DOM[campo]));
  });
}

/* ── MAYÚSCULAS ────────────────────────────────────────────── */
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

/* ── NUMÉRICOS ─────────────────────────────────────────────── */
function restringirNumericos() {
  DOM.campoDpi?.addEventListener('input', () => {
    DOM.campoDpi.value = DOM.campoDpi.value.replace(/\D/g, '').slice(0, 13);
  });
  DOM.campoTelefono?.addEventListener('input', () => {
    DOM.campoTelefono.value = DOM.campoTelefono.value.replace(/\D/g, '').slice(0, 8);
  });
}

function clearErr(errId, el) {
  const errEl = $(errId);
  if (errEl) errEl.style.display = 'none';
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
    idlider     : state.idLiderFiltro,
    idcomunidad : DOM.filtroComunidad?.value   ?? '',
    idcampania  : DOM.filtroCampania?.value    ?? '',
    empadronado : DOM.filtroEmpadronado?.value ?? '',
  };
}

function aplicarRespuesta(d) {
  state.simpatizantes = d?.filas ?? [];
  state.total         = d?.total ?? 0;
  state.pagina        = d?.pagina ?? 1;
  renderTabla();
}

async function cargarDatos() {
  if (DOM.tablaBody) {
    DOM.tablaBody.innerHTML = `<tr><td colspan="8" class="loading-row">
      <i class="fa fa-spinner fa-spin"></i> Cargando simpatizantes...</td></tr>`;
  }

  if (auxCache) {
    await cargarPagina();
    return;
  }

  // Primera carga: página + catálogos en una sola petición
  const resp = await apiFetch({ accion: 'listar_completo', ...filtrosActuales() });
  if (!resp.ok) { mostrarErrorCarga(resp.mensaje); return; }

  auxCache          = resp.datos.auxiliares;
  state.comunidades = auxCache?.comunidades ?? [];
  state.mesas       = auxCache?.mesas ?? [];
  state.trabajos    = auxCache?.trabajos    ?? [];
  state.profesiones = auxCache?.profesiones ?? [];
  state.campanias   = auxCache?.campanias   ?? [];
  llenarSelects();
  aplicarRespuesta(resp.datos.simpatizantes);
}

/** Pide al servidor solo la página que se está viendo. */
async function cargarPagina(p) {
  if (p) state.pagina = p;
  const miSeq = ++state.seq;
  const r = await apiFetch({ accion: 'listar', ...filtrosActuales() });
  if (miSeq !== state.seq) return;
  if (!r.ok) { mostrarErrorCarga(r.mensaje); return; }
  aplicarRespuesta(r.datos);
}

function mostrarErrorCarga(msg) {
  mostrarAlerta(msg || 'Error al cargar.', 'error');
  if (DOM.tablaBody) {
    DOM.tablaBody.innerHTML = `<tr><td colspan="8" class="loading-row">
      <i class="fa fa-circle-exclamation"></i> No se pudieron cargar los datos.</td></tr>`;
  }
}

function llenarSelects() {
  llenarSelect(DOM.filtroComunidad, state.comunidades, 'id', 'nombre',          '— Comunidad —');
  llenarSelect(DOM.filtroCampania,  state.campanias,   'id', 'nombre',          '— Campaña —');

  llenarSelect(DOM.campoComunidad, state.comunidades, 'id', 'nombre', '— Seleccione —');
  llenarSelect(DOM.campoVotaEn,    state.comunidades, 'id', 'nombre', '— Seleccione —');
  llenarSelect(DOM.campoMesa,      state.mesas ?? [], 'id', 'nombre', '— Sin asignar —');
  llenarSelect(DOM.campoTrabajo,   state.trabajos,    'id', 'nombre', '— Seleccione —');
  llenarSelect(DOM.campoProfesion, state.profesiones, 'id', 'nombre', '— Seleccione —');
  llenarSelect(DOM.campoCampania,  state.campanias,   'id', 'nombre', '— Seleccione —');

}

function llenarSelect(el, arr, valKey, txtKey, placeholder) {
  if (!el) return;
  el.innerHTML = `<option value="">${placeholder}</option>`;
  arr.forEach(item => {
    el.innerHTML += `<option value="${item[valKey]}">${item[txtKey]}</option>`;
  });
}

/* ── BUSCADORES DE LÍDERES (servidor, máx. 20 resultados) ──── */
let timerLider = null;
async function buscarLideresServidor(q) {
  const r = await apiFetch({ accion: 'buscar_lideres', q });
  return r.ok ? (r.datos?.lideres ?? []) : [];
}

function onLiderSearch() {
  if (state.idLiderSel) return;
  clearTimeout(timerLider);
  timerLider = setTimeout(async () => {
    if (state.idLiderSel || !DOM.liderDropdown) return;
    const q = (DOM.liderSearchInput?.value ?? '').trim();
    const resultados = await buscarLideresServidor(q);
    if (state.idLiderSel) return;

    if (!resultados.length) {
      DOM.liderDropdown.innerHTML = `<div class="lider-opt-empty">No se encontraron líderes</div>`;
    } else {
      DOM.liderDropdown.innerHTML = resultados.map(l => {
        const alias        = l.alias ? `(${deco(l.alias)}) ` : '';
        const displayTexto = `${alias}${deco(l.nombre_completo)}`;
        return `<div class="lider-opt" data-id="${l.id}" data-nombre="${escHtml(displayTexto)}">
          <i class="fa fa-user" style="margin-right:6px;color:var(--purple-l)"></i>${escHtml(displayTexto)}
        </div>`;
      }).join('');
    }
    DOM.liderDropdown.classList.add('open');
  }, 250);
}

/** Campo de texto + datalist: escribe, el servidor sugiere líderes, al elegir devuelve el id. */
function enlazarBuscadorLider(input, datalist, alElegir) {
  if (!input || !datalist) return;
  const mapa = {};     // texto mostrado -> id
  let timer = null;
  input.addEventListener('input', () => {
    const v = input.value.trim();
    if (v === '') { alElegir(''); return; }
    if (mapa[v] !== undefined) { alElegir(mapa[v]); return; }
    alElegir('');
    clearTimeout(timer);
    timer = setTimeout(async () => {
      const lista = await buscarLideresServidor(v);
      datalist.innerHTML = '';
      lista.forEach(l => {
        const txt = `${l.alias ? '(' + deco(l.alias) + ') ' : ''}${deco(l.nombre_completo)}`.trim();
        mapa[txt] = l.id;
        const o = document.createElement('option');
        o.value = txt;
        datalist.appendChild(o);
      });
    }, 250);
  });
}

function seleccionarLider(id, nombreDisplay) {
  state.idLiderSel = id;
  if (DOM.campoIdLider) DOM.campoIdLider.value = id;

  if (DOM.liderSearchInput) {
    DOM.liderSearchInput.value = '';
    DOM.liderSearchInput.style.display = 'none';
    clearErr('err-idlider', DOM.liderSearchInput);
  }
  DOM.liderDropdown?.classList.remove('open');

  if (DOM.liderSelBadge) {
    DOM.liderSelBadge.innerHTML = `
      <div class="lider-selected-badge" onclick="deseleccionarLider()" title="Clic para cambiar">
        <i class="fa fa-user-tie"></i> ${escHtml(nombreDisplay)}
        <i class="fa fa-xmark"></i>
      </div>`;
    DOM.liderSelBadge.style.display = 'block';
  }
}

function deseleccionarLider() {
  state.idLiderSel = null;
  if (DOM.campoIdLider) DOM.campoIdLider.value = '';
  if (DOM.liderSearchInput) {
    DOM.liderSearchInput.style.display = 'block';
    DOM.liderSearchInput.value = '';
  }
  if (DOM.liderSelBadge) DOM.liderSelBadge.style.display = 'none';
  DOM.liderDropdown?.classList.remove('open');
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
  const data   = state.simpatizantes;
  const fin    = inicio + data.length;

  DOM.totalRegistros.textContent = total;

  if (!data.length) {
    DOM.tablaBody.innerHTML = `<tr><td colspan="8" class="loading-row">
      <i class="fa fa-user-group"></i>&nbsp; No hay simpatizantes registrados.</td></tr>`;
  } else {
    DOM.tablaBody.innerHTML = data.map((s, i) => {
      const nombre   = nombreCompleto(s);
      const inics    = iniciales(s.primer_nombre, s.primer_apellido);
      const fecha    = new Date(s.fecha_registro).toLocaleDateString('es-GT', {
        day:'2-digit', month:'short', year:'numeric'
      });
      const badgeEmp = s.empadronado === 'si'
        ? `<span class="badge badge-si"><i class="fa fa-check"></i> Sí</span>`
        : `<span class="badge badge-no"><i class="fa fa-xmark"></i> No</span>`;
      const nom       = nombre.replace(/'/g, "\\'");
      const puedeElim = (typeof ROL !== 'undefined' && ROL === 'administrador');

      return `<tr>
        <td style="color:var(--muted);font-size:12px">${inicio + i + 1}</td>
        <td>
          <div class="simp-cell">
            <div class="simp-avatar">${inics}</div>
            <div>
              <div class="simp-name">${nombre}</div>
              <div class="simp-dpi"><i class="fa fa-id-card"></i>${s.dpi}</div>
            </div>
          </div>
        </td>
        <td style="font-size:13px">${s.telefono}</td>
        <td style="font-size:13px">${s.comunidad_nombre ?? '—'}</td>
        <td style="font-size:13px">${s.lider_nombre ?? '—'}</td>
        <td>${badgeEmp}</td>
        <td style="font-size:12px;color:var(--muted)">${fecha}</td>
        <td>
          <div class="action-btns">
            <button class="act-btn edit" title="Editar" onclick="abrirModalEditar(${s.idsimpatizante})">
              <i class="fa fa-pen"></i>
            </button>
            ${puedeElim ? `<button class="act-btn del" title="Eliminar"
              onclick="abrirModalEliminar(${s.idsimpatizante})">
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
  if (DOM.modalTitulo) DOM.modalTitulo.textContent = 'Nuevo Simpatizante';
  limpiarFormulario();
  abrirModal();
}


/* Los textos se guardan escapados (O&#039;BRIEN, &amp;): para editarlos hay que
   mostrarlos como texto real, o cada edición los volvería a escapar. */
function escHtml(v) {
  return String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
                        .replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}
function deco(v) {
  if (v === null || v === undefined) return '';
  const t = document.createElement('textarea');
  t.innerHTML = String(v);
  return t.value;
}

function abrirModalEditar(id) {
  const s = state.simpatizantes.find(x => x.idsimpatizante == id);
  if (!s) { mostrarAlerta('No se encontró el simpatizante.', 'error'); return; }

  state.modoEdicion = true;
  state.idEditando  = id;
  if (DOM.modalTitulo) DOM.modalTitulo.textContent = 'Editar Simpatizante';
  limpiarFormulario();

  DOM.campoId            && (DOM.campoId.value            = s.idsimpatizante);
  DOM.campoPrimerNombre  && (DOM.campoPrimerNombre.value   = deco(s.primer_nombre));
  DOM.campoSegundoNombre && (DOM.campoSegundoNombre.value  = deco(s.segundo_nombre));
  DOM.campoTercerNombre  && (DOM.campoTercerNombre.value   = deco(s.tercer_nombre));
  DOM.campoPrimerApellido  && (DOM.campoPrimerApellido.value  = deco(s.primer_apellido));
  DOM.campoSegundoApellido && (DOM.campoSegundoApellido.value = deco(s.segundo_apellido));
  DOM.campoApellidoCasado  && (DOM.campoApellidoCasado.value  = deco(s.apellido_casado));
  DOM.campoDpi           && (DOM.campoDpi.value           = s.dpi ?? '');
  DOM.campoFechaNac      && (DOM.campoFechaNac.value      = s.fecha_nacimiento ?? '');
  DOM.campoTelefono      && (DOM.campoTelefono.value      = s.telefono ?? '');
  DOM.campoDireccion     && (DOM.campoDireccion.value     = deco(s.direccion_exacta));
  DOM.campoComunidad     && (DOM.campoComunidad.value     = s.idcomunidad ?? '');
  DOM.campoVotaEn        && (DOM.campoVotaEn.value        = s.vota_en ?? '');
  DOM.campoMesa          && (DOM.campoMesa.value          = s.idmesa ?? '');
  DOM.campoTrabajo       && (DOM.campoTrabajo.value       = s.idtrabajo ?? '');
  DOM.campoTipoComercio  && (DOM.campoTipoComercio.value  = deco(s.tipo_comercio));
  DOM.campoProfesion     && (DOM.campoProfesion.value     = s.idprofesion ?? '');
  DOM.campoGraduadoDe    && (DOM.campoGraduadoDe.value    = deco(s.graduado_de));
  DOM.campoCampania      && (DOM.campoCampania.value      = s.idcampania ?? '');
  DOM.campoObservaciones && (DOM.campoObservaciones.value = deco(s.observaciones));

  if (s.idlider && s.lider_nombre) {
    seleccionarLider(s.idlider, deco(s.lider_nombre));
  }

  selEmpadronado(s.empadronado ?? 'no');
  abrirModal();
}

/* ── EMPADRONADO CARDS ─────────────────────────────────────── */
function selEmpadronado(val) {
  state.empadronado = val;
  const cardSi = $('card-empad-si');
  const cardNo = $('card-empad-no');
  if (cardSi) {
    cardSi.className = `empad-card${val === 'si' ? ' sel-si' : ''}`;
    const inSi = cardSi.querySelector('input');
    if (inSi) inSi.checked = (val === 'si');
  }
  if (cardNo) {
    cardNo.className = `empad-card${val === 'no' ? ' sel-no' : ''}`;
    const inNo = cardNo.querySelector('input');
    if (inNo) inNo.checked = (val === 'no');
  }
}

/* ── GUARDAR ───────────────────────────────────────────────── */
async function guardarSimpatizante() {
  if (!validarFormulario()) return;

  const btn = $('btnGuardar');
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Guardando...'; }

  const resp = await apiFetch({
    accion           : state.modoEdicion ? 'editar' : 'crear',
    idsimpatizante   : state.idEditando,
    idlider          : state.idLiderSel,
    primer_nombre    : DOM.campoPrimerNombre.value.trim().toUpperCase(),
    segundo_nombre   : DOM.campoSegundoNombre.value.trim().toUpperCase()   || null,
    tercer_nombre    : DOM.campoTercerNombre.value.trim().toUpperCase()    || null,
    primer_apellido  : DOM.campoPrimerApellido.value.trim().toUpperCase(),
    segundo_apellido : DOM.campoSegundoApellido.value.trim().toUpperCase() || null,
    apellido_casado  : DOM.campoApellidoCasado.value.trim().toUpperCase()  || null,
    dpi              : DOM.campoDpi.value.trim(),
    fecha_nacimiento : DOM.campoFechaNac.value,
    telefono         : DOM.campoTelefono.value.trim(),
    direccion_exacta : DOM.campoDireccion.value.trim().toUpperCase(),
    idcomunidad      : DOM.campoComunidad.value,
    vota_en          : DOM.campoVotaEn.value,
    idmesa           : DOM.campoMesa ? DOM.campoMesa.value : '',
    idtrabajo        : DOM.campoTrabajo.value,
    tipo_comercio    : DOM.campoTipoComercio.value.trim().toUpperCase()  || null,
    idprofesion      : DOM.campoProfesion.value,
    graduado_de      : DOM.campoGraduadoDe.value.trim().toUpperCase()    || null,
    idcampania       : DOM.campoCampania.value,
    empadronado      : state.empadronado,
    observaciones    : DOM.campoObservaciones.value.trim().toUpperCase() || null,
  });

  if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-floppy-disk"></i> Guardar'; }

  if (resp.ok) {
    cerrarModal();
    mostrarToast(state.modoEdicion ? '✏️ Simpatizante actualizado correctamente' : '✅ Simpatizante registrado exitosamente');
    await cargarPagina();
  } else {
    mostrarAlerta(resp.mensaje || 'Error al guardar.', 'error');
  }
}

/* ── VALIDACIÓN ────────────────────────────────────────────── */
function validarFormulario() {
  let ok = true;

  if (!state.idLiderSel) {
    $('err-idlider') && ($('err-idlider').style.display = 'flex');
    DOM.liderSearchInput?.classList.add('invalid');
    if (ok) { DOM.liderSearchInput?.focus(); ok = false; }
  }

  const dpiVal = DOM.campoDpi?.value.trim() ?? '';
  if (!/^\d{13}$/.test(dpiVal)) {
    $('err-dpi') && ($('err-dpi').style.display = 'flex');
    DOM.campoDpi?.classList.add('invalid');
    if (ok) { DOM.campoDpi?.focus(); ok = false; }
  }

  const telVal = DOM.campoTelefono?.value.trim() ?? '';
  if (!/^\d{8}$/.test(telVal)) {
    $('err-telefono') && ($('err-telefono').style.display = 'flex');
    DOM.campoTelefono?.classList.add('invalid');
    if (ok) { DOM.campoTelefono?.focus(); ok = false; }
  }

  CAMPOS_REQ
    .filter(c => c.campo !== 'campoDpi' && c.campo !== 'campoTelefono')
    .forEach(({ campo, err, min }) => {
      const el = DOM[campo];
      if (!el) return;
      if (!el.value.trim() || el.value.trim().length < min) {
        $(err) && ($(err).style.display = 'flex');
        el.classList.add('invalid');
        if (ok) { el.focus(); ok = false; }
      }
    });

  SELECTS_REQ.forEach(({ campo, err }) => {
    const el = DOM[campo];
    if (!el) return;
    if (!el.value) {
      $(err) && ($(err).style.display = 'flex');
      el.classList.add('invalid');
      if (ok) { el.focus(); ok = false; }
    }
  });

  return ok;
}

/* ── ELIMINAR ──────────────────────────────────────────────── */
function abrirModalEliminar(id) {
  const x = state.simpatizantes.find(r => r.idsimpatizante == id);
  const nombre = x ? deco(nombreCompleto(x)) : '';
  if (DOM.idEliminar)     DOM.idEliminar.value           = id;
  if (DOM.nombreEliminar) DOM.nombreEliminar.textContent = nombre;
  DOM.modalEliminar?.classList.add('open');
}
function cerrarEliminar() { DOM.modalEliminar?.classList.remove('open'); }

async function confirmarEliminar() {
  const btn = $('btnConfirmarEliminar');
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Eliminando...'; }

  const resp = await apiFetch({ accion: 'eliminar', idsimpatizante: DOM.idEliminar?.value });

  if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-trash"></i> Sí, Eliminar'; }

  if (resp.ok) {
    cerrarEliminar();
    mostrarToast('🗑️ Simpatizante eliminado correctamente');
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
    ? '<i class="fa fa-file-pdf"></i>'
    : '<i class="fa fa-file-excel"></i>';
  DOM.modalExportar?.classList.add('open');
}
function cerrarModalExportar() { DOM.modalExportar?.classList.remove('open'); }

function confirmarExportar() {
  const idLider = (DOM.exportFiltroLider?.value ?? '').trim() === '' ? '' : state.idLiderExport;
  const params  = new URLSearchParams({ tipo: state.tipoExport });
  if (idLider) params.append('idlider', idLider);
  window.open(`phpbackend/simpatizantes_exportar.php?${params.toString()}`, '_blank');
  cerrarModalExportar();
}

/* ── HELPERS ───────────────────────────────────────────────── */
function nombreCompleto(s) {
  return [s.primer_nombre, s.segundo_nombre, s.tercer_nombre,
          s.primer_apellido, s.segundo_apellido, s.apellido_casado]
    .filter(Boolean).join(' ');
}

function iniciales(nombre, apellido) {
  return ((nombre?.[0] ?? '') + (apellido?.[0] ?? '')).toUpperCase() || '?';
}

function limpiarFormulario() {
  if (DOM.campoId) DOM.campoId.value = '';
  deseleccionarLider();

  const textos = [
    'campoPrimerNombre','campoSegundoNombre','campoTercerNombre',
    'campoPrimerApellido','campoSegundoApellido','campoApellidoCasado',
    'campoDpi','campoFechaNac','campoTelefono','campoDireccion',
    'campoTipoComercio','campoGraduadoDe','campoObservaciones',
  ];
  textos.forEach(c => {
    if (!DOM[c]) return;
    DOM[c].value = '';
    DOM[c].classList.remove('invalid');
  });

  ['campoComunidad','campoVotaEn','campoMesa','campoTrabajo','campoProfesion','campoCampania']
    .forEach(s => {
      if (!DOM[s]) return;
      DOM[s].value = '';
      DOM[s].classList.remove('invalid');
    });

  [...CAMPOS_REQ, ...SELECTS_REQ].forEach(({ err }) => {
    $(err) && ($(err).style.display = 'none');
  });
  $('err-idlider') && ($('err-idlider').style.display = 'none');

  selEmpadronado('si');
}

function abrirModal() {
  DOM.modalOverlay?.classList.add('open');
  setTimeout(() => DOM.liderSearchInput?.focus(), 200);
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