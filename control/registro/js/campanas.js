/* ============================================================
   POLÍTICA — js/campanias.js
   CRUD completo de campañas → phpbackend/campanas_crud.php
   ============================================================ */

'use strict';

const API = 'phpbackend/campanas_crud.php';

// ── SVG HELPER ────────────────────────────────────────────
const svg = (id, size = 14) =>
  `<svg style="width:${size}px;height:${size}px;vertical-align:middle" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><use xlink:href="#${id}"/></svg>`;

// ── ESTADO ───────────────────────────────────────────────
const state = {
  campanias  : [],
  filtrados  : [],
  pagina     : 1,
  porPagina  : 10,
  modoEdicion: false,
  idEditando : null,
};

// ── DOM ──────────────────────────────────────────────────
const $ = id => document.getElementById(id);

const DOM = {
  tablaBody      : $('tablaBody'),
  totalRegistros : $('totalRegistros'),
  pagInfo        : $('pagInfo'),
  pagBtns        : $('pagBtns'),
  alertBox       : $('alertBox'),
  inputBuscar    : $('inputBuscar'),
  filtroEstado   : $('filtroEstado'),
  modalOverlay   : $('modalOverlay'),
  modalTitulo    : $('modalTitulo'),
  campoId        : $('campoId'),
  campoNombre    : $('campoNombre'),
  campoEstado    : $('campoEstado'),
  estadoLabel    : $('estadoLabel'),
  modalEliminar  : $('modalEliminar'),
  nombreEliminar : $('nombreEliminar'),
  idEliminar     : $('idEliminar'),
  toast          : $('toast'),
};

// ════════════════════════════════════════════════════════
//  INICIALIZAR
// ════════════════════════════════════════════════════════
document.addEventListener('DOMContentLoaded', () => {
  cargarCampanias();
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
    document.getElementById('sidebar')?.classList.toggle('open')
  );
  $('btnNuevaCampania')?.addEventListener('click', abrirModalNuevo);
  $('btnCerrarModal')?.addEventListener('click',  cerrarModal);
  $('btnCancelar')?.addEventListener('click',     cerrarModal);
  DOM.modalOverlay?.addEventListener('click', e => {
    if (e.target === DOM.modalOverlay) cerrarModal();
  });
  $('btnGuardar')?.addEventListener('click',           guardarCampania);
  $('btnConfirmarEliminar')?.addEventListener('click', confirmarEliminar);
  DOM.inputBuscar?.addEventListener('input',   aplicarFiltros);
  DOM.filtroEstado?.addEventListener('change', aplicarFiltros);
  DOM.campoEstado?.addEventListener('change', () => actualizarEstadoLabel(DOM.campoEstado));
  DOM.campoNombre?.addEventListener('input', () => {
    $('err-nombre').style.display = 'none';
    DOM.campoNombre.classList.remove('invalid');
  });
}

// ════════════════════════════════════════════════════════
//  FETCH HELPER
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
async function cargarCampanias() {
  DOM.tablaBody.innerHTML = `
    <tr><td colspan="5" class="loading-row">
      <span class="spinner-sm dark"></span> Cargando campañas...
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

  state.campanias = resp.datos ?? [];
  aplicarFiltros();
}

// ════════════════════════════════════════════════════════
//  FILTRAR
// ════════════════════════════════════════════════════════
function aplicarFiltros() {
  const q      = (DOM.inputBuscar?.value || '').toLowerCase().trim();
  const estado = DOM.filtroEstado?.value || '';

  state.filtrados = state.campanias.filter(c => {
    const nombre = (c.nombre ?? '').toLowerCase();
    return (!q || nombre.includes(q)) && (!estado || c.estado === estado);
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
        ${svg('ico-flag', 15)}&nbsp; No hay campañas registradas.
      </td></tr>`;
  } else {
    DOM.tablaBody.innerHTML = pagina.map((c, i) => {
      const id = c.idcampania;

      const badgeEst = c.estado === 'activo'
        ? `<span class="badge badge-activo">${svg('ico-check', 12)} Activo</span>`
        : `<span class="badge badge-inactivo">${svg('ico-xmark', 12)} Inactivo</span>`;

      const iconoToggle = c.estado === 'activo'
        ? svg('ico-toggle-on', 20)
        : svg('ico-toggle-off', 20);

      const dt    = new Date(c.created_at);
      const fecha = isNaN(dt)
        ? (c.created_at ?? '—')
        : dt.toLocaleDateString('es-GT', { day:'2-digit', month:'short', year:'numeric' });

      const nombreEsc = (c.nombre ?? '').replace(/'/g, "\\'");

      return `
        <tr>
          <td style="color:var(--muted);font-size:12px">${inicio + i + 1}</td>
          <td>
            <div class="camp-cell">
              <div class="camp-icon">${svg('ico-flag', 16)}</div>
              <div class="camp-name">${c.nombre ?? ''}</div>
            </div>
          </td>
          <td>${badgeEst}</td>
          <td style="font-size:12.5px;color:var(--muted)">${fecha}</td>
          <td>
            <div class="action-btns">
              <button class="act-btn edit" title="Editar" onclick="abrirModalEditar(${id})">
                ${svg('ico-pen', 14)}
              </button>
              <button class="act-btn toggle-estado" title="Cambiar estado"
                onclick="toggleEstado(${id}, '${c.estado}')">
                ${iconoToggle}
              </button>
              <button class="act-btn del" title="Eliminar"
                onclick="abrirModalEliminar(${id}, '${nombreEsc}')">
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
  DOM.modalTitulo.textContent = 'Nueva Campaña';
  limpiarFormulario();
  abrirModal();
}

function abrirModalEditar(id) {
  const c = state.campanias.find(x => String(x.idcampania) === String(id));
  if (!c) { mostrarAlerta('No se encontró la campaña.', 'error'); return; }

  state.modoEdicion = true;
  state.idEditando  = id;
  DOM.modalTitulo.textContent = 'Editar Campaña';
  limpiarFormulario();
  DOM.campoId.value       = c.idcampania;
  DOM.campoNombre.value   = c.nombre ?? '';
  DOM.campoEstado.checked = c.estado === 'activo';
  actualizarEstadoLabel(DOM.campoEstado);
  abrirModal();
}

// ════════════════════════════════════════════════════════
//  GUARDAR
// ════════════════════════════════════════════════════════
async function guardarCampania() {
  if (!validarFormulario()) return;

  const btn = $('btnGuardar');
  btn.disabled  = true;
  btn.innerHTML = `<span class="spinner-sm"></span> Guardando...`;

  const resp = await apiFetch({
    accion     : state.modoEdicion ? 'editar' : 'crear',
    idcampania : state.idEditando,
    nombre     : DOM.campoNombre.value.trim(),
    estado     : DOM.campoEstado.checked ? 'activo' : 'inactivo',
  });

  btn.disabled  = false;
  btn.innerHTML = `${svg('ico-save', 14)} Guardar`;

  if (resp.ok) {
    cerrarModal();
    mostrarToast(state.modoEdicion
      ? '✏️ Campaña actualizada correctamente'
      : '✅ Campaña creada exitosamente');
    await cargarCampanias();
  } else {
    mostrarAlerta(resp.mensaje || 'Error al guardar.', 'error');
  }
}

// ════════════════════════════════════════════════════════
//  TOGGLE ESTADO
// ════════════════════════════════════════════════════════
async function toggleEstado(id, estadoActual) {
  const nuevo  = estadoActual === 'activo' ? 'inactivo' : 'activo';
  const c      = state.campanias.find(x => String(x.idcampania) === String(id));
  const nombre = c?.nombre ?? 'esta campaña';

  if (!confirm(`¿${nuevo === 'activo' ? 'Activar' : 'Desactivar'} la campaña "${nombre}"?`)) return;

  const resp = await apiFetch({ accion: 'toggleEstado', idcampania: id, estado: nuevo });

  if (resp.ok) {
    mostrarToast(nuevo === 'activo' ? '🟢 Campaña activada' : '🔴 Campaña desactivada');
    await cargarCampanias();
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

  const resp = await apiFetch({ accion: 'eliminar', idcampania: id });

  btn.disabled  = false;
  btn.innerHTML = `${svg('ico-trash', 14)} Sí, Eliminar`;

  if (resp.ok) {
    cerrarEliminar();
    mostrarToast('🗑️ Campaña eliminada correctamente');
    await cargarCampanias();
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
    ? 'Activo — La campaña está disponible'
    : 'Inactivo — La campaña no estará disponible';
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