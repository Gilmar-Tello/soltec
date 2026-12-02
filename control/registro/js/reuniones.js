/* ============================================================
   POLÍTICA — js/reuniones.js
   CRUD completo → phpbackend/reuniones_crud.php
   BD: campania / idcampania (sin ñ)
   ============================================================ */

'use strict';

const API = 'phpbackend/reuniones_crud.php';

const state = {
  reuniones     : [],
  filtradas     : [],
  comunidades   : [],
  campanias     : [],
  pagina        : 1,
  porPagina     : 10,
  modoEdicion   : false,
  idEditando    : null,
  estadoSelCard : null,
};

const $ = id => document.getElementById(id);

const DOM = {
  tablaBody         : $('tablaBody'),
  totalRegistros    : $('totalRegistros'),
  pagInfo           : $('pagInfo'),
  pagBtns           : $('pagBtns'),
  alertBox          : $('alertBox'),
  inputBuscar       : $('inputBuscar'),
  filtroEstado      : $('filtroEstado'),
  filtroComunidad   : $('filtroComunidad'),
  filtroCampania    : $('filtroCampania'),   // ✅ SIN Ñ
  modalOverlay      : $('modalOverlay'),
  modalTitulo       : $('modalTitulo'),
  campoId           : $('campoId'),
  campoTitulo       : $('campoTitulo'),
  campoLugar        : $('campoLugar'),
  campoDescripcion  : $('campoDescripcion'),
  campoComunidad    : $('campoComunidad'),
  campoCampania     : $('campoCampania'),    // ✅ SIN Ñ
  campoFecha        : $('campoFecha'),
  campoEstadoForm   : $('campoEstadoForm'),
  modalEliminar     : $('modalEliminar'),
  nombreEliminar    : $('nombreEliminar'),
  idEliminar        : $('idEliminar'),
  modalEstado       : $('modalEstado'),
  idEstadoCambiar   : $('idEstadoCambiar'),
  estadoActualLabel : $('estadoActualLabel'),
  toast             : $('toast'),
};

document.addEventListener('DOMContentLoaded', () => {
  cargarDatos();
  registrarEventos();
});

function registrarEventos() {
  $('btnMenuToggle')?.addEventListener('click', () =>
    $('sidebar')?.classList.toggle('open'));

  $('btnNuevaReunion')?.addEventListener('click', abrirModalNuevo);
  $('btnCerrarModal')?.addEventListener('click', cerrarModal);
  $('btnCancelar')?.addEventListener('click', cerrarModal);
  DOM.modalOverlay?.addEventListener('click', e => {
    if (e.target === DOM.modalOverlay) cerrarModal();
  });

  $('btnGuardar')?.addEventListener('click', guardarReunion);
  $('btnConfirmarEliminar')?.addEventListener('click', confirmarEliminar);
  $('btnConfirmarEstado')?.addEventListener('click', confirmarCambioEstado);

  DOM.inputBuscar?.addEventListener('input', aplicarFiltros);
  DOM.filtroEstado?.addEventListener('change', aplicarFiltros);
  DOM.filtroComunidad?.addEventListener('change', aplicarFiltros);
  DOM.filtroCampania?.addEventListener('change', aplicarFiltros);

  // Limpiar errores en tiempo real
  DOM.campoTitulo?.addEventListener('input', () => clearErr('titulo'));
  DOM.campoLugar?.addEventListener('input',  () => clearErr('lugar'));
  DOM.campoFecha?.addEventListener('change', () => clearErr('fecha'));
}

function clearErr(campo) {
  const err = $(`err-${campo}`);
  if (err) err.style.display = 'none';

  const map = { titulo: DOM.campoTitulo, lugar: DOM.campoLugar, fecha: DOM.campoFecha };
  map[campo]?.classList.remove('invalid');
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
    return { ok: false, mensaje: 'Error de conexión con el servidor.' };
  }
}

/* ── CARGA INICIAL ─────────────────────────────────────────── */
async function cargarDatos() {
  if (DOM.tablaBody) {
    DOM.tablaBody.innerHTML = `
      <tr><td colspan="7" class="loading-row">
        <i class="fa fa-spinner fa-spin"></i> Cargando reuniones...
      </td></tr>`;
  }

  const [rReun, rAux] = await Promise.all([
    apiFetch({ accion: 'listar' }),
    apiFetch({ accion: 'auxiliares' }),
  ]);

  if (!rReun.ok) {
    mostrarAlerta(rReun.mensaje || 'Error al cargar.', 'error');
    if (DOM.tablaBody) {
      DOM.tablaBody.innerHTML = `
        <tr><td colspan="7" class="loading-row">
          <i class="fa fa-circle-exclamation"></i> No se pudieron cargar los datos.
        </td></tr>`;
    }
    return;
  }

  state.reuniones   = rReun.datos ?? [];
  state.comunidades = rAux.ok ? (rAux.datos?.comunidades ?? []) : [];
  state.campanias   = rAux.ok ? (rAux.datos?.campanias   ?? []) : []; // ✅ campanias sin ñ

  llenarSelects();
  aplicarFiltros();
}

function llenarSelects() {
  // Filtros
  const fCom  = DOM.filtroComunidad;
  const fCamp = DOM.filtroCampania;

  if (fCom)  fCom.innerHTML  = '<option value="">— Todas las comunidades —</option>';
  if (fCamp) fCamp.innerHTML = '<option value="">— Todas las campañas —</option>';

  state.comunidades.forEach(c => {
    if (fCom) fCom.innerHTML += `<option value="${c.id}">${c.nombre}</option>`;
  });
  state.campanias.forEach(c => {
    if (fCamp) fCamp.innerHTML += `<option value="${c.id}">${c.nombre}</option>`;
  });

  // Modal
  if (DOM.campoComunidad) DOM.campoComunidad.innerHTML = '<option value="">— Sin comunidad —</option>';
  if (DOM.campoCampania)  DOM.campoCampania.innerHTML  = '<option value="">— Sin campaña —</option>';

  state.comunidades.forEach(c => {
    if (DOM.campoComunidad) DOM.campoComunidad.innerHTML += `<option value="${c.id}">${c.nombre}</option>`;
  });
  state.campanias.forEach(c => {
    if (DOM.campoCampania) DOM.campoCampania.innerHTML += `<option value="${c.id}">${c.nombre}</option>`;
  });
}

/* ── FILTROS ───────────────────────────────────────────────── */
function aplicarFiltros() {
  const q    = (DOM.inputBuscar?.value ?? '').toLowerCase().trim();
  const est  = DOM.filtroEstado?.value ?? '';
  const com  = DOM.filtroComunidad?.value ?? '';
  const camp = DOM.filtroCampania?.value ?? '';

  state.filtradas = state.reuniones.filter(r => {
    const t = String(r.titulo ?? '').toLowerCase();
    const l = String(r.lugar  ?? '').toLowerCase();

    const matchQ    = !q    || t.includes(q) || l.includes(q);
    const matchEst  = !est  || r.estado === est;
    const matchCom  = !com  || String(r.idcomunidad ?? '') === com;
    const matchCamp = !camp || String(r.idcampania  ?? '') === camp; // ✅ idcampania
    return matchQ && matchEst && matchCom && matchCamp;
  });

  state.pagina = 1;
  renderTabla();
}

/* ── RENDER ────────────────────────────────────────────────── */
const BADGE_CFG = {
  programada: { cls:'badge-programada', icon:'fa-clock',        txt:'Programada' },
  realizada : { cls:'badge-realizada',  icon:'fa-circle-check', txt:'Realizada'  },
  cancelada : { cls:'badge-cancelada',  icon:'fa-circle-xmark', txt:'Cancelada'  },
};

function badgeEstado(est) {
  const c = BADGE_CFG[est] ?? BADGE_CFG.programada;
  return `<span class="badge ${c.cls}"><i class="fa ${c.icon}"></i> ${c.txt}</span>`;
}

function renderTabla() {
  if (!DOM.tablaBody || !DOM.totalRegistros || !DOM.pagInfo || !DOM.pagBtns) return;

  const total   = state.filtradas.length;
  const totPag  = Math.max(1, Math.ceil(total / state.porPagina));
  const inicio  = (state.pagina - 1) * state.porPagina;
  const fin     = inicio + state.porPagina;
  const pagData = state.filtradas.slice(inicio, fin);

  DOM.totalRegistros.textContent = total;

  if (!pagData.length) {
    DOM.tablaBody.innerHTML = `
      <tr><td colspan="7" class="loading-row">
        <i class="fa fa-calendar-days"></i>&nbsp; No hay reuniones registradas.
      </td></tr>`;
  } else {
    DOM.tablaBody.innerHTML = pagData.map((r, i) => {
      const com = r.comunidad_nombre
        ? r.comunidad_nombre
        : `<span style="color:var(--muted)">—</span>`;

      const camp = r.campania_nombre
        ? r.campania_nombre
        : `<span style="color:var(--muted)">—</span>`;

      const dt = new Date(r.fecha_reunion);
      const fecha = isNaN(dt) ? (r.fecha_reunion ?? '')
        : dt.toLocaleString('es-GT', {
            day:'2-digit', month:'short', year:'numeric',
            hour:'2-digit', minute:'2-digit',
          });

      const tit = String(r.titulo ?? '').replace(/'/g, "\\'");
      return `
        <tr>
          <td style="color:var(--muted);font-size:12px">${inicio + i + 1}</td>
          <td>
            <div class="reun-cell">
              <div class="reun-icon"><i class="fa fa-calendar-days"></i></div>
              <div>
                <div class="reun-title">${r.titulo ?? ''}</div>
                <div class="reun-lugar"><i class="fa fa-location-dot"></i>${r.lugar ?? ''}</div>
              </div>
            </div>
          </td>
          <td style="font-size:13px">${com}</td>
          <td style="font-size:13px">${camp}</td>
          <td style="font-size:12.5px;color:var(--muted)">${fecha}</td>
          <td>${badgeEstado(r.estado)}</td>
          <td>
            <div class="action-btns">
              <button class="act-btn edit" title="Editar"
                onclick="abrirModalEditar(${r.idreunion})">
                <i class="fa fa-pen"></i>
              </button>
              <button class="act-btn toggle-estado" title="Cambiar Estado"
                onclick="abrirModalEstado(${r.idreunion},'${r.estado}')">
                <i class="fa fa-arrows-rotate"></i>
              </button>
              <button class="act-btn del" title="Eliminar"
                onclick="abrirModalEliminar(${r.idreunion},'${tit}')">
                <i class="fa fa-trash"></i>
              </button>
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

function irPagina(p) { state.pagina = p; renderTabla(); }

/* ── MODAL CREAR / EDITAR ──────────────────────────────────── */
function abrirModalNuevo() {
  state.modoEdicion = false;
  state.idEditando  = null;
  if (DOM.modalTitulo) DOM.modalTitulo.textContent = 'Nueva Reunión';
  limpiarFormulario();
  abrirModal();
}

function abrirModalEditar(id) {
  const r = state.reuniones.find(x => x.idreunion == id);
  if (!r) { mostrarAlerta('No se encontró la reunión.', 'error'); return; }

  state.modoEdicion = true;
  state.idEditando  = id;
  if (DOM.modalTitulo) DOM.modalTitulo.textContent = 'Editar Reunión';

  limpiarFormulario();
  if (DOM.campoId) DOM.campoId.value = r.idreunion ?? '';
  if (DOM.campoTitulo) DOM.campoTitulo.value = r.titulo ?? '';
  if (DOM.campoLugar) DOM.campoLugar.value = r.lugar ?? '';
  if (DOM.campoDescripcion) DOM.campoDescripcion.value = r.descripcion ?? '';
  if (DOM.campoComunidad) DOM.campoComunidad.value = r.idcomunidad ?? '';
  if (DOM.campoCampania) DOM.campoCampania.value = r.idcampania ?? '';
  if (DOM.campoEstadoForm) DOM.campoEstadoForm.value = r.estado ?? 'programada';

  // "YYYY-MM-DD HH:MM:SS" → "YYYY-MM-DDTHH:MM"
  if (r.fecha_reunion && DOM.campoFecha) {
    DOM.campoFecha.value = String(r.fecha_reunion).replace(' ', 'T').slice(0, 16);
  }

  abrirModal();
}

async function guardarReunion() {
  if (!validarFormulario()) return;

  const btn = $('btnGuardar');
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Guardando...';
  }

  const resp = await apiFetch({
    accion        : state.modoEdicion ? 'editar' : 'crear',
    idreunion     : state.idEditando,
    titulo        : DOM.campoTitulo.value.trim(),
    lugar         : DOM.campoLugar.value.trim(),
    descripcion   : DOM.campoDescripcion.value.trim(),
    idcomunidad   : DOM.campoComunidad.value || null,
    idcampania    : DOM.campoCampania.value  || null,   // ✅ idcampania
    fecha_reunion : DOM.campoFecha.value,
    estado        : DOM.campoEstadoForm.value,
  });

  if (btn) {
    btn.disabled = false;
    btn.innerHTML = '<i class="fa fa-floppy-disk"></i> Guardar';
  }

  if (resp.ok) {
    cerrarModal();
    mostrarToast(state.modoEdicion
      ? '✏️ Reunión actualizada correctamente'
      : '✅ Reunión creada exitosamente');
    await cargarDatos();
  } else {
    mostrarAlerta(resp.mensaje || 'Error al guardar.', 'error');
  }
}

function validarFormulario() {
  let ok = true;

  if (DOM.campoTitulo.value.trim().length < 3) {
    $('err-titulo') && ($('err-titulo').style.display = 'flex');
    DOM.campoTitulo.classList.add('invalid');
    DOM.campoTitulo.focus();
    ok = false;
  }

  if (DOM.campoLugar.value.trim().length < 3) {
    $('err-lugar') && ($('err-lugar').style.display = 'flex');
    DOM.campoLugar.classList.add('invalid');
    if (ok) DOM.campoLugar.focus();
    ok = false;
  }

  if (!DOM.campoFecha.value) {
    $('err-fecha') && ($('err-fecha').style.display = 'flex');
    DOM.campoFecha.classList.add('invalid');
    if (ok) DOM.campoFecha.focus();
    ok = false;
  }

  return ok;
}

function limpiarFormulario() {
  if (DOM.campoId) DOM.campoId.value = '';
  if (DOM.campoTitulo) DOM.campoTitulo.value = '';
  if (DOM.campoLugar) DOM.campoLugar.value = '';
  if (DOM.campoDescripcion) DOM.campoDescripcion.value = '';
  if (DOM.campoComunidad) DOM.campoComunidad.value = '';
  if (DOM.campoCampania) DOM.campoCampania.value = '';
  if (DOM.campoFecha) DOM.campoFecha.value = '';
  if (DOM.campoEstadoForm) DOM.campoEstadoForm.value = 'programada';

  ['titulo','lugar','fecha'].forEach(c => {
    const err = $(`err-${c}`);
    if (err) err.style.display = 'none';
    const el = { titulo: DOM.campoTitulo, lugar: DOM.campoLugar, fecha: DOM.campoFecha }[c];
    el?.classList.remove('invalid');
  });
}

function abrirModal() {
  DOM.modalOverlay?.classList.add('open');
  setTimeout(() => DOM.campoTitulo?.focus(), 200);
}

function cerrarModal() {
  DOM.modalOverlay?.classList.remove('open');
  limpiarFormulario();
}

/* ── MODAL CAMBIAR ESTADO ──────────────────────────────────── */
const ESTADO_LABELS = { programada:'Programada', realizada:'Realizada', cancelada:'Cancelada' };

function abrirModalEstado(id, estadoActual) {
  if (DOM.idEstadoCambiar) DOM.idEstadoCambiar.value = id;
  if (DOM.estadoActualLabel) DOM.estadoActualLabel.textContent = ESTADO_LABELS[estadoActual] ?? estadoActual;

  ['programada','realizada','cancelada'].forEach(e => {
    const card = $(`card-${e}`);
    if (card) card.className = 'estado-card';
  });

  selEstadoCard(estadoActual);
  DOM.modalEstado?.classList.add('open');
}

function selEstadoCard(estado) {
  ['programada','realizada','cancelada'].forEach(e => {
    const card = $(`card-${e}`);
    if (!card) return;
    card.className = `estado-card${e === estado ? ` sel-${e}` : ''}`;
    const input = card.querySelector('input');
    if (input) input.checked = (e === estado);
  });
  state.estadoSelCard = estado;
}

function cerrarModalEstado() {
  DOM.modalEstado?.classList.remove('open');
  state.estadoSelCard = null;
}

async function confirmarCambioEstado() {
  if (!state.estadoSelCard) { mostrarAlerta('Seleccione un estado.', 'warn'); return; }

  const id  = DOM.idEstadoCambiar?.value;
  const btn = $('btnConfirmarEstado');

  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Guardando...';
  }

  const resp = await apiFetch({
    accion   : 'cambiarEstado',
    idreunion: id,
    estado   : state.estadoSelCard,
  });

  if (btn) {
    btn.disabled = false;
    btn.innerHTML = '<i class="fa fa-floppy-disk"></i> Guardar Estado';
  }

  if (resp.ok) {
    cerrarModalEstado();
    const emojis = { programada:'📅', realizada:'✅', cancelada:'❌' };
    mostrarToast(`${emojis[state.estadoSelCard] ?? ''} Estado actualizado: ${ESTADO_LABELS[state.estadoSelCard]}`);
    await cargarDatos();
  } else {
    mostrarAlerta(resp.mensaje || 'Error al cambiar estado.', 'error');
  }
}

/* ── MODAL ELIMINAR ────────────────────────────────────────── */
function abrirModalEliminar(id, titulo) {
  if (DOM.idEliminar) DOM.idEliminar.value = id;
  if (DOM.nombreEliminar) DOM.nombreEliminar.textContent = titulo;
  DOM.modalEliminar?.classList.add('open');
}

function cerrarEliminar() {
  DOM.modalEliminar?.classList.remove('open');
}

async function confirmarEliminar() {
  const id  = DOM.idEliminar?.value;
  const btn = $('btnConfirmarEliminar');

  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Eliminando...';
  }

  const resp = await apiFetch({ accion: 'eliminar', idreunion: id });

  if (btn) {
    btn.disabled = false;
    btn.innerHTML = '<i class="fa fa-trash"></i> Sí, Eliminar';
  }

  if (resp.ok) {
    cerrarEliminar();
    mostrarToast('🗑️ Reunión eliminada correctamente');
    await cargarDatos();
  } else {
    mostrarAlerta(resp.mensaje || 'Error al eliminar.', 'error');
    cerrarEliminar();
  }
}

/* ── HELPERS ───────────────────────────────────────────────── */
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
  setTimeout(() => { if (DOM.alertBox) DOM.alertBox.style.display = 'none'; }, 5000);
}