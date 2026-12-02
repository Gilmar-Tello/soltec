'use strict';

const API = 'phpbackend/trabajos_crud.php';

const state = {
  trabajos    : [],
  filtrados   : [],
  pagina      : 1,
  porPagina   : 10,
  modoEdicion : false,
  idEditando  : null,
};

const $ = id => document.getElementById(id);

const SVG = {
  spinner   : `<svg style="width:14px;height:14px;animation:spin .8s linear infinite" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2a10 10 0 0 1 10 10" opacity=".9"/><path d="M12 2a10 10 0 0 0-10 10" opacity=".3"/></svg>`,
  brief     : `<svg style="width:14px;height:14px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/><path d="M2 12h20"/></svg>`,
  save      : `<svg style="width:14px;height:14px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>`,
  pen       : `<svg style="width:13px;height:13px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>`,
  trash     : `<svg style="width:13px;height:13px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>`,
  toggleOn  : `<svg style="width:14px;height:14px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="6" width="22" height="12" rx="6"/><circle cx="17" cy="12" r="4" fill="currentColor" stroke="none"/></svg>`,
  toggleOff : `<svg style="width:14px;height:14px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="6" width="22" height="12" rx="6"/><circle cx="7" cy="12" r="4" fill="currentColor" stroke="none"/></svg>`,
  check     : `<svg style="width:11px;height:11px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>`,
  xmark     : `<svg style="width:11px;height:11px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>`,
  excl      : `<svg style="width:14px;height:14px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><circle cx="12" cy="16" r=".5" fill="currentColor"/></svg>`,
};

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

document.addEventListener('DOMContentLoaded', () => {
  cargarTrabajos();
  registrarEventos();
  aplicarMayusculas();
  inyectarSpinCSS();
});

function inyectarSpinCSS() {
  if (document.getElementById('spin-css')) return;
  const s = document.createElement('style');
  s.id = 'spin-css';
  s.textContent = '@keyframes spin{to{transform:rotate(360deg)}}';
  document.head.appendChild(s);
}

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

  $('btnNuevoTrabajo').addEventListener('click', abrirModalNuevo);
  $('btnCerrarModal').addEventListener('click',  cerrarModal);
  $('btnCancelar').addEventListener('click',     cerrarModal);

  DOM.modalOverlay.addEventListener('click', e => {
    if (e.target === DOM.modalOverlay) cerrarModal();
  });

  $('btnGuardar').addEventListener('click',           guardarTrabajo);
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
async function cargarTrabajos() {
  DOM.tablaBody.innerHTML = `
    <tr><td colspan="5" class="loading-row">
      ${SVG.spinner} Cargando trabajos...
    </td></tr>`;

  const resp = await apiFetch({ accion: 'listar' });

  if (!resp.ok) {
    mostrarAlerta(resp.mensaje || 'Error al cargar.', 'error');
    DOM.tablaBody.innerHTML = `
      <tr><td colspan="5" class="loading-row">
        ${SVG.excl} No se pudieron cargar los datos.
      </td></tr>`;
    return;
  }

  state.trabajos = resp.datos ?? [];
  aplicarFiltros();
}

// ════════════════════════════════════════════════════════
//  FILTRAR
// ════════════════════════════════════════════════════════
function aplicarFiltros() {
  const q      = DOM.inputBuscar.value.toLowerCase().trim();
  const estado = DOM.filtroEstado.value;

  state.filtrados = state.trabajos.filter(t => {
    const matchQ = !q || t.nombre.toLowerCase().includes(q);
    const matchE = !estado || t.estado === estado;
    return matchQ && matchE;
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
        ${SVG.brief}&nbsp; No hay trabajos registrados.
      </td></tr>`;
  } else {
    DOM.tablaBody.innerHTML = pagina.map((t, i) => {
      const badgeEst = t.estado === 'activo'
        ? `<span class="badge badge-activo">${SVG.check} Activo</span>`
        : `<span class="badge badge-inactivo">${SVG.xmark} Inactivo</span>`;
      const iconoToggle = t.estado === 'activo' ? SVG.toggleOn : SVG.toggleOff;
      const fecha = new Date(t.created_at).toLocaleDateString('es-GT', {
        day: '2-digit', month: 'short', year: 'numeric'
      });

      return `
        <tr>
          <td style="color:var(--muted);font-size:12px">${inicio + i + 1}</td>
          <td>
            <div class="prof-cell">
              <div class="prof-icon">${SVG.brief}</div>
              <div class="prof-name">${t.nombre}</div>
            </div>
          </td>
          <td>${badgeEst}</td>
          <td style="font-size:12.5px;color:var(--muted)">${fecha}</td>
          <td>
            <div class="action-btns">
              <button class="act-btn edit" title="Editar"
                onclick="abrirModalEditar(${t.idtrabajo})">
                ${SVG.pen}
              </button>
              <button class="act-btn toggle-estado" title="Cambiar estado"
                onclick="toggleEstado(${t.idtrabajo}, '${t.estado}')">
                ${iconoToggle}
              </button>
              <button class="act-btn del" title="Eliminar"
                onclick="abrirModalEliminar(${t.idtrabajo}, '${t.nombre.replace(/'/g,"\\'")}')">
                ${SVG.trash}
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
    onclick="irPagina(${state.pagina - 1})">‹</button>`;

  for (let p = 1; p <= totalPag; p++) {
    if (totalPag > 6 && Math.abs(p - state.pagina) > 2 && p !== 1 && p !== totalPag) {
      if (p === 2 || p === totalPag - 1) html += `<button class="pag-btn" disabled>…</button>`;
      continue;
    }
    html += `<button class="pag-btn ${p === state.pagina ? 'active' : ''}"
      onclick="irPagina(${p})">${p}</button>`;
  }

  html += `<button class="pag-btn" ${state.pagina === totalPag ? 'disabled' : ''}
    onclick="irPagina(${state.pagina + 1})">›</button>`;

  DOM.pagBtns.innerHTML = html;
}

function irPagina(p) { state.pagina = p; renderTabla(); }

// ════════════════════════════════════════════════════════
//  MODALES
// ════════════════════════════════════════════════════════
function abrirModalNuevo() {
  state.modoEdicion = false;
  state.idEditando  = null;
  DOM.modalTitulo.textContent = 'Nuevo Trabajo';
  limpiarFormulario();
  abrirModal();
}

function abrirModalEditar(id) {
  const t = state.trabajos.find(x => x.idtrabajo == id);
  if (!t) { mostrarAlerta('No se encontró el trabajo.', 'error'); return; }

  state.modoEdicion = true;
  state.idEditando  = id;
  DOM.modalTitulo.textContent = 'Editar Trabajo';

  limpiarFormulario();
  DOM.campoId.value       = t.idtrabajo;
  DOM.campoNombre.value   = t.nombre;
  DOM.campoEstado.checked = t.estado === 'activo';
  actualizarEstadoLabel(DOM.campoEstado);

  abrirModal();
}

// ════════════════════════════════════════════════════════
//  GUARDAR
// ════════════════════════════════════════════════════════
async function guardarTrabajo() {
  if (!validarFormulario()) return;

  const btn = $('btnGuardar');
  btn.disabled = true;
  btn.innerHTML = `${SVG.spinner} Guardando...`;

  const resp = await apiFetch({
    accion    : state.modoEdicion ? 'editar' : 'crear',
    idtrabajo : state.idEditando,
    nombre    : DOM.campoNombre.value.trim(),
    estado    : DOM.campoEstado.checked ? 'activo' : 'inactivo',
  });

  btn.disabled = false;
  btn.innerHTML = `${SVG.save} Guardar`;

  if (resp.ok) {
    cerrarModal();
    mostrarToast(state.modoEdicion
      ? '✏️ Trabajo actualizado correctamente'
      : '✅ Trabajo creado exitosamente');
    await cargarTrabajos();
  } else {
    mostrarAlerta(resp.mensaje || 'Error al guardar.', 'error');
  }
}

// ════════════════════════════════════════════════════════
//  TOGGLE ESTADO
// ════════════════════════════════════════════════════════
async function toggleEstado(id, estadoActual) {
  const nuevo  = estadoActual === 'activo' ? 'inactivo' : 'activo';
  const t      = state.trabajos.find(x => x.idtrabajo == id);
  const nombre = t?.nombre ?? 'este trabajo';

  if (!confirm(`¿${nuevo === 'activo' ? 'Activar' : 'Desactivar'} el trabajo "${nombre}"?`)) return;

  const resp = await apiFetch({ accion: 'toggleEstado', idtrabajo: id, estado: nuevo });

  if (resp.ok) {
    mostrarToast(nuevo === 'activo' ? '🟢 Trabajo activado' : '🔴 Trabajo desactivado');
    await cargarTrabajos();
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

  btn.disabled = true;
  btn.innerHTML = `${SVG.spinner} Eliminando...`;

  const resp = await apiFetch({ accion: 'eliminar', idtrabajo: id });

  btn.disabled = false;
  btn.innerHTML = `${SVG.trash} Sí, Eliminar`;

  if (resp.ok) {
    cerrarEliminar();
    mostrarToast('🗑️ Trabajo eliminado correctamente');
    await cargarTrabajos();
  } else {
    mostrarAlerta(resp.mensaje || 'Error al eliminar.', 'error');
    cerrarEliminar();
  }
}

// ════════════════════════════════════════════════════════
//  VALIDAR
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

// ════════════════════════════════════════════════════════
//  HELPERS
// ════════════════════════════════════════════════════════
function actualizarEstadoLabel(cb) {
  DOM.estadoLabel.textContent = cb.checked
    ? 'Activo — El trabajo está disponible'
    : 'Inactivo — El trabajo no estará disponible';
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

let toastTimer = null;
function mostrarToast(msg) {
  DOM.toast.innerHTML = `${SVG.check} ${msg}`;
  DOM.toast.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => DOM.toast.classList.remove('show'), 3200);
}

function mostrarAlerta(msg, tipo = 'error') {
  DOM.alertBox.className     = `alert-box ${tipo}`;
  DOM.alertBox.innerHTML     = `${SVG.excl} ${msg}`;
  DOM.alertBox.style.display = 'flex';
  setTimeout(() => DOM.alertBox.style.display = 'none', 5000);
}