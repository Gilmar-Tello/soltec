/* ============================================================
   POLÍTICA — js/tipolider.js
   CRUD completo → phpbackend/tipolider_crud.php
   ============================================================ */

'use strict';

const API = 'phpbackend/tipolider_crud.php';

// ── SVG HELPER ────────────────────────────────────────────
const svg = (id, size = 14) =>
  `<svg style="width:${size}px;height:${size}px;vertical-align:middle" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><use xlink:href="#${id}"/></svg>`;

// ── ESTADO ───────────────────────────────────────────────
const state = {
  tipos      : [],
  filtrados  : [],
  pagina     : 1,
  porPagina  : 10,
  modoEdicion: false,
  idEditando : null,
};

const $ = id => document.getElementById(id);

const DOM = {
  tablaBody     : $('tablaBody'),
  totalRegistros: $('totalRegistros'),
  pagInfo       : $('pagInfo'),
  pagBtns       : $('pagBtns'),
  alertBox      : $('alertBox'),
  inputBuscar   : $('inputBuscar'),
  filtroEstado  : $('filtroEstado'),
  modalOverlay  : $('modalOverlay'),
  modalTitulo   : $('modalTitulo'),
  campoId       : $('campoId'),
  campoNombre   : $('campoNombre'),
  campoEstado   : $('campoEstado'),
  estadoLabel   : $('estadoLabel'),
  modalEliminar : $('modalEliminar'),
  nombreEliminar: $('nombreEliminar'),
  idEliminar    : $('idEliminar'),
  toast         : $('toast'),
};

// ════════════════════════════════════════════════════════
//  INIT
// ════════════════════════════════════════════════════════
document.addEventListener('DOMContentLoaded', () => {
  cargarTipos();
  registrarEventos();
  aplicarMayusculas();
});

// ════════════════════════════════════════════════════════
//  MAYÚSCULAS AUTOMÁTICAS
// ════════════════════════════════════════════════════════
function aplicarMayusculas() {
  DOM.campoNombre.addEventListener('input', () => {
    const pos = DOM.campoNombre.selectionStart;
    DOM.campoNombre.value = DOM.campoNombre.value.toUpperCase();
    DOM.campoNombre.setSelectionRange(pos, pos);
  });
}

// ════════════════════════════════════════════════════════
//  EVENTOS
// ════════════════════════════════════════════════════════
function registrarEventos() {
  $('btnMenuToggle')?.addEventListener('click', () =>
    document.getElementById('sidebar').classList.toggle('open'));

  $('btnNuevoTipo').addEventListener('click',    abrirModalNuevo);
  $('btnCerrarModal').addEventListener('click',  cerrarModal);
  $('btnCancelar').addEventListener('click',     cerrarModal);
  DOM.modalOverlay.addEventListener('click', e => {
    if (e.target === DOM.modalOverlay) cerrarModal();
  });
  $('btnGuardar').addEventListener('click',           guardarTipo);
  $('btnConfirmarEliminar').addEventListener('click', confirmarEliminar);
  DOM.inputBuscar.addEventListener('input',   aplicarFiltros);
  DOM.filtroEstado.addEventListener('change', aplicarFiltros);
  DOM.campoNombre.addEventListener('input', () => {
    $('err-nombre').style.display = 'none';
    DOM.campoNombre.classList.remove('invalid');
  });
}

// ════════════════════════════════════════════════════════
//  FETCH
// ════════════════════════════════════════════════════════
async function apiFetch(body) {
  try {
    const res = await fetch(API, {
      method : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body   : JSON.stringify(body),
    });
    return await res.json();
  } catch {
    return { ok: false, mensaje: 'Error de conexión con el servidor.' };
  }
}

// ════════════════════════════════════════════════════════
//  CARGAR
// ════════════════════════════════════════════════════════
async function cargarTipos() {
  DOM.tablaBody.innerHTML = `
    <tr><td colspan="5" class="loading-row">
      <span class="spinner-sm dark"></span> Cargando tipos de líder...
    </td></tr>`;

  const resp = await apiFetch({ accion: 'listar' });

  if (!resp.ok) {
    mostrarAlerta(resp.mensaje || 'Error al cargar.', 'error');
    DOM.tablaBody.innerHTML = `
      <tr><td colspan="5" class="loading-row">
        ${svg('ico-exclamation', 15)} No se pudieron cargar los datos.
      </td></tr>`;
    return;
  }

  state.tipos = resp.datos ?? [];
  aplicarFiltros();
}

// ════════════════════════════════════════════════════════
//  FILTRAR
// ════════════════════════════════════════════════════════
function aplicarFiltros() {
  const q      = DOM.inputBuscar.value.toLowerCase().trim();
  const estado = DOM.filtroEstado.value;

  state.filtrados = state.tipos.filter(t => {
    return (!q || t.nombre.toLowerCase().includes(q)) &&
           (!estado || t.estado === estado);
  });

  state.pagina = 1;
  renderTabla();
}

// ════════════════════════════════════════════════════════
//  RENDER TABLA
// ════════════════════════════════════════════════════════
function renderTabla() {
  const total    = state.filtrados.length;
  const totalPag = Math.max(1, Math.ceil(total / state.porPagina));
  const inicio   = (state.pagina - 1) * state.porPagina;
  const fin      = inicio + state.porPagina;
  const pagina   = state.filtrados.slice(inicio, fin);

  DOM.totalRegistros.textContent = total;

  if (!pagina.length) {
    DOM.tablaBody.innerHTML = `
      <tr><td colspan="5" class="loading-row">
        ${svg('ico-star', 15)}&nbsp; No hay tipos de líder registrados.
      </td></tr>`;
  } else {
    DOM.tablaBody.innerHTML = pagina.map((t, i) => {
      const badgeEst = t.estado === 'activo'
        ? `<span class="badge badge-activo">${svg('ico-check', 12)} Activo</span>`
        : `<span class="badge badge-inactivo">${svg('ico-xmark', 12)} Inactivo</span>`;

      const iconoToggle = t.estado === 'activo'
        ? svg('ico-toggle-on', 20)
        : svg('ico-toggle-off', 20);

      const fecha = new Date(t.created_at).toLocaleDateString('es-GT', {
        day: '2-digit', month: 'short', year: 'numeric'
      });

      return `
        <tr>
          <td style="color:var(--muted);font-size:12px">${inicio + i + 1}</td>
          <td>
            <div class="tipo-cell">
              <div class="tipo-icon">${svg('ico-star', 16)}</div>
              <div class="tipo-name">${t.nombre}</div>
            </div>
          </td>
          <td>${badgeEst}</td>
          <td style="font-size:12.5px;color:var(--muted)">${fecha}</td>
          <td>
            <div class="action-btns">
              <button class="act-btn edit" title="Editar"
                onclick="abrirModalEditar(${t.idtipolider})">
                ${svg('ico-pen', 14)}
              </button>
              <button class="act-btn toggle-estado" title="Cambiar estado"
                onclick="toggleEstado(${t.idtipolider}, '${t.estado}')">
                ${iconoToggle}
              </button>
              <button class="act-btn del" title="Eliminar"
                onclick="abrirModalEliminar(${t.idtipolider}, '${t.nombre.replace(/'/g,"\\'")}')">
                ${svg('ico-trash', 14)}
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
    onclick="irPagina(${state.pagina - 1})">${svg('ico-chevron-left', 13)}</button>`;

  for (let p = 1; p <= totalPag; p++) {
    if (totalPag > 6 && Math.abs(p - state.pagina) > 2 && p !== 1 && p !== totalPag) {
      if (p === 2 || p === totalPag - 1) html += `<button class="pag-btn" disabled>…</button>`;
      continue;
    }
    html += `<button class="pag-btn ${p === state.pagina ? 'active' : ''}"
      onclick="irPagina(${p})">${p}</button>`;
  }

  html += `<button class="pag-btn" ${state.pagina === totalPag ? 'disabled' : ''}
    onclick="irPagina(${state.pagina + 1})">${svg('ico-chevron-right', 13)}</button>`;

  DOM.pagBtns.innerHTML = html;
}

function irPagina(p) { state.pagina = p; renderTabla(); }

// ════════════════════════════════════════════════════════
//  MODAL NUEVO / EDITAR
// ════════════════════════════════════════════════════════
function abrirModalNuevo() {
  state.modoEdicion = false;
  state.idEditando  = null;
  DOM.modalTitulo.textContent = 'Nuevo Tipo de Líder';
  limpiarFormulario();
  abrirModal();
}

function abrirModalEditar(id) {
  const t = state.tipos.find(x => x.idtipolider == id);
  if (!t) { mostrarAlerta('No se encontró el tipo.', 'error'); return; }

  state.modoEdicion = true;
  state.idEditando  = id;
  DOM.modalTitulo.textContent = 'Editar Tipo de Líder';
  limpiarFormulario();
  DOM.campoId.value       = t.idtipolider;
  DOM.campoNombre.value   = t.nombre;
  DOM.campoEstado.checked = t.estado === 'activo';
  actualizarEstadoLabel(DOM.campoEstado);
  abrirModal();
}

// ════════════════════════════════════════════════════════
//  GUARDAR
// ════════════════════════════════════════════════════════
async function guardarTipo() {
  if (!validarFormulario()) return;

  const btn = $('btnGuardar');
  btn.disabled  = true;
  btn.innerHTML = `<span class="spinner-sm"></span> Guardando...`;

  const resp = await apiFetch({
    accion     : state.modoEdicion ? 'editar' : 'crear',
    idtipolider: state.idEditando,
    nombre     : DOM.campoNombre.value.trim(),
    estado     : DOM.campoEstado.checked ? 'activo' : 'inactivo',
  });

  btn.disabled  = false;
  btn.innerHTML = `${svg('ico-save', 14)} Guardar`;

  if (resp.ok) {
    cerrarModal();
    mostrarToast(state.modoEdicion
      ? '✏️ Tipo actualizado correctamente'
      : '✅ Tipo creado exitosamente');
    await cargarTipos();
  } else {
    mostrarAlerta(resp.mensaje || 'Error al guardar.', 'error');
  }
}

// ════════════════════════════════════════════════════════
//  TOGGLE ESTADO
// ════════════════════════════════════════════════════════
async function toggleEstado(id, estadoActual) {
  const nuevo  = estadoActual === 'activo' ? 'inactivo' : 'activo';
  const t      = state.tipos.find(x => x.idtipolider == id);
  const nombre = t?.nombre ?? 'este tipo';

  if (!confirm(`¿${nuevo === 'activo' ? 'Activar' : 'Desactivar'} el tipo "${nombre}"?`)) return;

  const resp = await apiFetch({ accion: 'toggleEstado', idtipolider: id, estado: nuevo });

  if (resp.ok) {
    mostrarToast(nuevo === 'activo' ? '🟢 Tipo activado' : '🔴 Tipo desactivado');
    await cargarTipos();
  } else {
    mostrarAlerta(resp.mensaje || 'Error al cambiar estado.', 'error');
  }
}

// ════════════════════════════════════════════════════════
//  ELIMINAR
// ════════════════════════════════════════════════════════
function abrirModalEliminar(id, nombre) {
  DOM.idEliminar.value           = id;
  DOM.nombreEliminar.textContent = nombre;
  DOM.modalEliminar.classList.add('open');
}

function cerrarEliminar() {
  DOM.modalEliminar.classList.remove('open');
}

async function confirmarEliminar() {
  const id  = DOM.idEliminar.value;
  const btn = $('btnConfirmarEliminar');

  btn.disabled  = true;
  btn.innerHTML = `<span class="spinner-sm"></span> Eliminando...`;

  const resp = await apiFetch({ accion: 'eliminar', idtipolider: id });

  btn.disabled  = false;
  btn.innerHTML = `${svg('ico-trash', 14)} Sí, Eliminar`;

  if (resp.ok) {
    cerrarEliminar();
    mostrarToast('🗑️ Tipo eliminado correctamente');
    await cargarTipos();
  } else {
    mostrarAlerta(resp.mensaje || 'Error al eliminar.', 'error');
    cerrarEliminar();
  }
}

// ════════════════════════════════════════════════════════
//  VALIDAR / HELPERS
// ════════════════════════════════════════════════════════
function validarFormulario() {
  if (DOM.campoNombre.value.trim().length < 3) {
    $('err-nombre').style.display = 'flex';
    DOM.campoNombre.classList.add('invalid');
    DOM.campoNombre.focus();
    return false;
  }
  return true;
}

function actualizarEstadoLabel(cb) {
  DOM.estadoLabel.textContent = cb.checked
    ? 'Activo — El tipo está disponible'
    : 'Inactivo — El tipo no estará disponible';
}

function limpiarFormulario() {
  DOM.campoId.value     = '';
  DOM.campoNombre.value = '';
  DOM.campoNombre.classList.remove('invalid', 'valid');
  $('err-nombre').style.display = 'none';
  DOM.campoEstado.checked = true;
  actualizarEstadoLabel(DOM.campoEstado);
}

function abrirModal() {
  DOM.modalOverlay.classList.add('open');
  setTimeout(() => DOM.campoNombre.focus(), 200);
}
function cerrarModal() {
  DOM.modalOverlay.classList.remove('open');
  limpiarFormulario();
}

// ════════════════════════════════════════════════════════
//  NOTIFICACIONES
// ════════════════════════════════════════════════════════
let toastTimer = null;

function mostrarToast(msg) {
  DOM.toast.innerHTML = `${svg('ico-check', 14)} ${msg}`;
  DOM.toast.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => DOM.toast.classList.remove('show'), 3200);
}

function mostrarAlerta(msg, tipo = 'error') {
  const iconos = { error:'ico-exclamation', success:'ico-check', warn:'ico-warning' };
  DOM.alertBox.className     = `alert-box ${tipo}`;
  DOM.alertBox.innerHTML     = `${svg(iconos[tipo] ?? 'ico-exclamation', 15)} ${msg}`;
  DOM.alertBox.style.display = 'flex';
  setTimeout(() => DOM.alertBox.style.display = 'none', 5000);
}