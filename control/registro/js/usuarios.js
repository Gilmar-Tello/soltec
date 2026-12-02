/* ============================================================
   POLÍTICA — js/usuarios.js
   CRUD completo de usuarios  →  phpbackend/usuarios_crud.php
   ============================================================ */

'use strict';

// ── CONFIGURACIÓN ────────────────────────────────────────
const API = 'phpbackend/usuarios_crud.php';

// ── SVG HELPERS ──────────────────────────────────────────
const svg = (id, size = 14) =>
  `<svg style="width:${size}px;height:${size}px;vertical-align:middle" xmlns="http://www.w3.org/2000/svg"><use xlink:href="#${id}"/></svg>`;

// ── ESTADO GLOBAL ────────────────────────────────────────
const state = {
  usuarios   : [],
  filtrados  : [],
  pagina     : 1,
  porPagina  : 10,
  modoEdicion: false,
  idEditando : null,
};

// ── REFERENCIAS DOM ──────────────────────────────────────
const $ = id => document.getElementById(id);

const DOM = {
  tablaBody           : $('tablaBody'),
  totalRegistros      : $('totalRegistros'),
  pagInfo             : $('pagInfo'),
  pagBtns             : $('pagBtns'),
  alertBox            : $('alertBox'),
  inputBuscar         : $('inputBuscar'),
  filtroRol           : $('filtroRol'),
  filtroEstado        : $('filtroEstado'),
  modalOverlay        : $('modalOverlay'),
  modalTitulo         : $('modalTitulo'),
  campoId             : $('campoId'),
  campoPrimerNombre   : $('campoPrimerNombre'),
  campoSegundoNombre  : $('campoSegundoNombre'),
  campoPrimerApellido : $('campoPrimerApellido'),
  campoSegundoApellido: $('campoSegundoApellido'),
  campoApellidoCasado : $('campoApellidoCasado'),
  campoTelefono       : $('campoTelefono'),
  campoDireccion      : $('campoDireccion'),
  campoUsuario        : $('campoUsuario'),
  campoPassword       : $('campoPassword'),
  campoConfirm        : $('campoConfirm'),
  campoEstado         : $('campoEstado'),
  estadoLabel         : $('estadoLabel'),
  camposPassword      : $('camposPassword'),
  notaPassword        : $('notaPassword'),
  strengthFill        : $('strengthFill'),
  strengthLabel       : $('strengthLabel'),
  modalEliminar       : $('modalEliminar'),
  nombreEliminar      : $('nombreEliminar'),
  idEliminar          : $('idEliminar'),
  toast               : $('toast'),
};

// ── IDs de campos que deben ir en MAYÚSCULAS ─────────────
const CAMPOS_MAYUS = [
  'campoPrimerNombre','campoSegundoNombre','campoPrimerApellido',
  'campoSegundoApellido','campoApellidoCasado','campoDireccion',
];

// ════════════════════════════════════════════════════════
//  INICIALIZAR
// ════════════════════════════════════════════════════════
document.addEventListener('DOMContentLoaded', () => {
  cargarUsuarios();
  registrarEventos();
  aplicarMayusculas();
});

// ════════════════════════════════════════════════════════
//  MAYÚSCULAS AUTOMÁTICAS
// ════════════════════════════════════════════════════════
function aplicarMayusculas() {
  CAMPOS_MAYUS.forEach(id => {
    const el = $(id);
    if (!el) return;
    el.addEventListener('input', () => {
      const pos = el.selectionStart;
      el.value  = el.value.toUpperCase();
      el.setSelectionRange(pos, pos);
    });
  });
}

// ════════════════════════════════════════════════════════
//  REGISTRAR EVENTOS
// ════════════════════════════════════════════════════════
function registrarEventos() {
  $('btnMenuToggle')?.addEventListener('click', () => {
    document.getElementById('sidebar').classList.toggle('open');
  });

  $('btnNuevoUsuario').addEventListener('click', abrirModalNuevo);
  $('btnCerrarModal').addEventListener('click',  cerrarModal);
  $('btnCancelar').addEventListener('click',     cerrarModal);
  DOM.modalOverlay.addEventListener('click', e => {
    if (e.target === DOM.modalOverlay) cerrarModal();
  });

  $('btnGuardar').addEventListener('click', guardarUsuario);
  $('btnConfirmarEliminar').addEventListener('click', confirmarEliminar);

  DOM.inputBuscar.addEventListener('input',   aplicarFiltros);
  DOM.filtroRol.addEventListener('change',    aplicarFiltros);
  DOM.filtroEstado.addEventListener('change', aplicarFiltros);

  DOM.campoPassword.addEventListener('input', () => {
    medirFuerza(DOM.campoPassword.value);
    limpiarError('password');
  });
  DOM.campoConfirm.addEventListener('input', () => limpiarError('confirm'));

  ['campoPrimerNombre','campoPrimerApellido','campoUsuario'].forEach(id => {
    $(id).addEventListener('input', () => {
      limpiarError(id.replace('campo', '').replace(/^./, c => c.toLowerCase()));
    });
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
  } catch (err) {
    console.error('Error de red:', err);
    return { ok: false, mensaje: 'Error de conexión con el servidor.' };
  }
}

// ════════════════════════════════════════════════════════
//  CARGAR USUARIOS
// ════════════════════════════════════════════════════════
async function cargarUsuarios() {
  DOM.tablaBody.innerHTML = `
    <tr><td colspan="7" class="loading-row">
      <span class="spinner-sm"></span> Cargando usuarios...
    </td></tr>`;

  const resp = await apiFetch({ accion: 'listar' });

  if (!resp.ok) {
    mostrarAlerta(resp.mensaje || 'Error al cargar usuarios.', 'error');
    DOM.tablaBody.innerHTML = `
      <tr><td colspan="7" class="loading-row">
        ${svg('ico-exclamation', 15)} No se pudieron cargar los datos.
      </td></tr>`;
    return;
  }

  state.usuarios = resp.datos ?? [];
  aplicarFiltros();
}

// ════════════════════════════════════════════════════════
//  FILTRAR + PAGINAR
// ════════════════════════════════════════════════════════
function aplicarFiltros() {
  const q      = DOM.inputBuscar.value.toLowerCase().trim();
  const rol    = DOM.filtroRol.value;
  const estado = DOM.filtroEstado.value;

  state.filtrados = state.usuarios.filter(u => {
    const nombre = `${u.primer_nombre} ${u.segundo_nombre ?? ''} ${u.primer_apellido} ${u.segundo_apellido ?? ''}`.toLowerCase();
    const matchQ = !q || nombre.includes(q) || u.usuario.toLowerCase().includes(q);
    const matchR = !rol    || u.rol    === rol;
    const matchE = !estado || u.estado === estado;
    return matchQ && matchR && matchE;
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
      <tr><td colspan="7" class="loading-row">
        ${svg('ico-users', 15)}&nbsp; Sin resultados para esta búsqueda.
      </td></tr>`;
  } else {
    DOM.tablaBody.innerHTML = pagina.map((u, i) => {
      const nombreCompleto = nombreFull(u);
      const iniciales      = `${u.primer_nombre[0]}${u.primer_apellido[0]}`.toUpperCase();

      const ROLES = { administrador:['badge-admin','ico-user-gear','Administrador'], digitador:['badge-digit','ico-keyboard','Digitador'],
                      fiscal:['badge-digit','ico-user','Fiscal'], verificador:['badge-digit','ico-user','Verificador'], pantalla:['badge-digit','ico-user','Pantalla'] };
      const [rCls, rIco, rTxt] = ROLES[u.rol] || ROLES.digitador;
      const badgeRol = `<span class="badge ${rCls}">${svg(rIco, 12)} ${rTxt}</span>`;

      const badgeEst = u.estado === 'activo'
        ? `<span class="badge badge-activo">${svg('ico-check', 12)} Activo</span>`
        : `<span class="badge badge-inactivo">${svg('ico-xmark', 12)} Inactivo</span>`;

      const iconoToggle = u.estado === 'activo'
        ? `${svg('ico-toggle-on', 18)}`
        : `${svg('ico-toggle-off', 18)}`;

      return `
        <tr>
          <td style="color:var(--muted);font-size:12px">${inicio + i + 1}</td>
          <td>
            <div class="user-cell">
              <div class="user-avatar">${iniciales}</div>
              <div>
                <div class="user-name">${nombreCompleto}</div>
                <div class="user-extra">${u.telefono ?? '—'}</div>
              </div>
            </div>
          </td>
          <td style="font-weight:600">@${u.usuario}</td>
          <td style="font-size:13px;color:var(--muted)">${u.direccion ?? '—'}</td>
          <td>${badgeRol}</td>
          <td>${badgeEst}</td>
          <td>
            <div class="action-btns">
              <button class="act-btn edit" title="Editar"
                onclick="abrirModalEditar(${u.idusuario})">
                ${svg('ico-pen', 14)}
              </button>
              <button class="act-btn toggle-estado" title="Cambiar estado"
                onclick="toggleEstado(${u.idusuario}, '${u.estado}')">
                ${iconoToggle}
              </button>
              <button class="act-btn del" title="Eliminar"
                onclick="abrirModalEliminar(${u.idusuario}, '${nombreCompleto}')">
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
      if (p === 2 || p === totalPag - 1)
        html += `<button class="pag-btn" disabled>…</button>`;
      continue;
    }
    html += `<button class="pag-btn ${p === state.pagina ? 'active' : ''}"
      onclick="irPagina(${p})">${p}</button>`;
  }

  html += `<button class="pag-btn" ${state.pagina === totalPag ? 'disabled' : ''}
    onclick="irPagina(${state.pagina + 1})">${svg('ico-chevron-right', 13)}</button>`;

  DOM.pagBtns.innerHTML = html;
}

function irPagina(p) {
  state.pagina = p;
  renderTabla();
}

// ════════════════════════════════════════════════════════
//  MODAL — ABRIR NUEVO
// ════════════════════════════════════════════════════════
function abrirModalNuevo() {
  state.modoEdicion = false;
  state.idEditando  = null;
  DOM.modalTitulo.textContent      = 'Nuevo Usuario';
  limpiarFormulario();
  DOM.camposPassword.style.display = '';
  DOM.notaPassword.style.display   = 'none';
  abrirModal();
}

// ════════════════════════════════════════════════════════
//  MODAL — ABRIR EDITAR
// ════════════════════════════════════════════════════════
async function abrirModalEditar(id) {
  state.modoEdicion = true;
  state.idEditando  = id;
  DOM.modalTitulo.textContent      = 'Editar Usuario';
  limpiarFormulario();
  DOM.camposPassword.style.display = '';
  DOM.notaPassword.style.display   = 'flex';
  DOM.campoPassword.removeAttribute('required');
  DOM.campoConfirm.removeAttribute('required');

  const u = state.usuarios.find(x => x.idusuario == id);
  if (!u) { mostrarAlerta('No se encontró el usuario.', 'error'); return; }

  DOM.campoId.value               = u.idusuario;
  DOM.campoPrimerNombre.value     = u.primer_nombre    ?? '';
  DOM.campoSegundoNombre.value    = u.segundo_nombre   ?? '';
  DOM.campoPrimerApellido.value   = u.primer_apellido  ?? '';
  DOM.campoSegundoApellido.value  = u.segundo_apellido ?? '';
  DOM.campoApellidoCasado.value   = u.apellido_casado  ?? '';
  DOM.campoTelefono.value         = u.telefono   ?? '';
  DOM.campoDireccion.value        = u.direccion  ?? '';
  DOM.campoUsuario.value          = u.usuario;
  DOM.campoEstado.checked         = u.estado === 'activo';
  actualizarEstadoLabel(DOM.campoEstado);
  seleccionarRol(u.rol);

  abrirModal();
}

// ════════════════════════════════════════════════════════
//  GUARDAR  (CREATE / UPDATE)
// ════════════════════════════════════════════════════════
async function guardarUsuario() {
  if (!validarFormulario()) return;

  const btn = $('btnGuardar');
  btn.disabled  = true;
  btn.innerHTML = `<span class="spinner-sm"></span> Guardando...`;

  const payload = {
    accion          : state.modoEdicion ? 'editar' : 'crear',
    idusuario       : state.idEditando,
    primer_nombre   : DOM.campoPrimerNombre.value.trim(),
    segundo_nombre  : DOM.campoSegundoNombre.value.trim()    || null,
    primer_apellido : DOM.campoPrimerApellido.value.trim(),
    segundo_apellido: DOM.campoSegundoApellido.value.trim()  || null,
    apellido_casado : DOM.campoApellidoCasado.value.trim()   || null,
    telefono        : DOM.campoTelefono.value.trim()  || null,
    direccion       : DOM.campoDireccion.value.trim() || null,
    usuario         : DOM.campoUsuario.value.trim(),
    password        : DOM.campoPassword.value || null,
    rol             : document.querySelector('input[name="rol"]:checked').value,
    estado          : DOM.campoEstado.checked ? 'activo' : 'inactivo',
  };

  const resp = await apiFetch(payload);

  btn.disabled  = false;
  btn.innerHTML = `${svg('ico-save', 14)} Guardar Usuario`;

  if (resp.ok) {
    cerrarModal();
    mostrarToast(state.modoEdicion
      ? '✏️ Usuario actualizado correctamente'
      : '✅ Usuario creado exitosamente');
    await cargarUsuarios();
  } else {
    mostrarAlerta(resp.mensaje || 'Error al guardar.', 'error');
  }
}

// ════════════════════════════════════════════════════════
//  TOGGLE ESTADO
// ════════════════════════════════════════════════════════
async function toggleEstado(id, estadoActual) {
  const nuevoEstado = estadoActual === 'activo' ? 'inactivo' : 'activo';
  const u = state.usuarios.find(x => x.idusuario == id);
  const nombre = u ? nombreFull(u) : 'este usuario';

  if (!confirm(`¿${nuevoEstado === 'activo' ? 'Activar' : 'Desactivar'} a ${nombre}?`)) return;

  const resp = await apiFetch({ accion: 'toggleEstado', idusuario: id, estado: nuevoEstado });

  if (resp.ok) {
    mostrarToast(nuevoEstado === 'activo' ? '🟢 Usuario activado' : '🔴 Usuario desactivado');
    await cargarUsuarios();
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

  const resp = await apiFetch({ accion: 'eliminar', idusuario: id });

  btn.disabled  = false;
  btn.innerHTML = `${svg('ico-trash', 14)} Sí, Eliminar`;

  if (resp.ok) {
    cerrarEliminar();
    mostrarToast('🗑️ Usuario eliminado correctamente');
    await cargarUsuarios();
  } else {
    mostrarAlerta(resp.mensaje || 'Error al eliminar.', 'error');
    cerrarEliminar();
  }
}

// ════════════════════════════════════════════════════════
//  VALIDACIONES
// ════════════════════════════════════════════════════════
function validarFormulario() {
  let ok = true;

  if (DOM.campoPrimerNombre.value.trim().length < 2) {
    mostrarError('primerNombre', 'Ingrese el primer nombre (mín. 2 caracteres)');
    DOM.campoPrimerNombre.classList.add('invalid');
    ok = false;
  }
  if (DOM.campoPrimerApellido.value.trim().length < 2) {
    mostrarError('primerApellido', 'Ingrese el primer apellido (mín. 2 caracteres)');
    DOM.campoPrimerApellido.classList.add('invalid');
    ok = false;
  }
  if (!/^[a-zA-Z0-9_.]{3,50}$/.test(DOM.campoUsuario.value.trim())) {
    mostrarError('usuario', 'Solo letras, números, puntos y guiones bajos (mín. 3 caracteres)');
    DOM.campoUsuario.classList.add('invalid');
    ok = false;
  }
  if (!state.modoEdicion || DOM.campoPassword.value) {
    if (DOM.campoPassword.value.length < 8) {
      mostrarError('password', 'La contraseña debe tener mínimo 8 caracteres');
      DOM.campoPassword.classList.add('invalid');
      ok = false;
    } else if (DOM.campoPassword.value !== DOM.campoConfirm.value) {
      mostrarError('confirm', 'Las contraseñas no coinciden');
      DOM.campoConfirm.classList.add('invalid');
      ok = false;
    }
  }

  return ok;
}

function mostrarError(campo, msg) {
  const el = $(`err-${campo}`);
  if (!el) return;
  el.textContent   = msg;
  el.style.display = 'flex';
}
function limpiarError(campo) {
  const el = $(`err-${campo}`);
  if (el) el.style.display = 'none';
  const input = $(`campo${campo.charAt(0).toUpperCase() + campo.slice(1)}`);
  if (input) input.classList.remove('invalid', 'valid');
}

// ════════════════════════════════════════════════════════
//  HELPERS FORMULARIO
// ════════════════════════════════════════════════════════
function seleccionarRol(valor) {
  document.querySelectorAll('.rol-card').forEach(c => c.classList.remove('selected'));
  const radio = document.querySelector(`input[name="rol"][value="${valor}"]`);
  if (radio) {
    radio.checked = true;
    radio.closest('.rol-card').classList.add('selected');
  }
}

function medirFuerza(val) {
  if (!val) {
    DOM.strengthFill.style.width  = '0%';
    DOM.strengthLabel.textContent = '';
    return;
  }
  let score = 0;
  if (val.length >= 8)           score++;
  if (/[A-Z]/.test(val))         score++;
  if (/[0-9]/.test(val))         score++;
  if (/[^A-Za-z0-9]/.test(val))  score++;

  const niveles = [
    { w:'20%',  bg:'#DC2626', txt:'Muy débil'  },
    { w:'40%',  bg:'#F97316', txt:'Débil'      },
    { w:'65%',  bg:'#EAB308', txt:'Regular'    },
    { w:'85%',  bg:'#22C55E', txt:'Fuerte'     },
    { w:'100%', bg:'#16A34A', txt:'Muy fuerte' },
  ];
  const n = niveles[score] || niveles[0];
  DOM.strengthFill.style.width      = n.w;
  DOM.strengthFill.style.background = n.bg;
  DOM.strengthLabel.textContent     = n.txt;
  DOM.strengthLabel.style.color     = n.bg;
}

// ── Toggle ojo contraseña ─────────────────────────────────
function togglePass(inputId, btn) {
  const inp  = document.getElementById(inputId);
  const use  = btn.querySelector('use');
  const show = inp.type === 'password';
  inp.type = show ? 'text' : 'password';
  use.setAttribute('href', show ? '#ico-eye-slash' : '#ico-eye');
}

function actualizarEstadoLabel(cb) {
  DOM.estadoLabel.textContent = cb.checked
    ? 'Activo — El usuario podrá iniciar sesión'
    : 'Inactivo — El usuario no tendrá acceso';
}

function limpiarFormulario() {
  [
    'campoPrimerNombre','campoSegundoNombre','campoPrimerApellido',
    'campoSegundoApellido','campoApellidoCasado','campoTelefono',
    'campoDireccion','campoUsuario','campoPassword','campoConfirm',
  ].forEach(id => {
    const el = $(id);
    if (el) { el.value = ''; el.classList.remove('invalid','valid'); }
  });

  ['primerNombre','primerApellido','usuario','password','confirm'].forEach(limpiarError);

  DOM.campoId.value = '';
  DOM.campoEstado.checked = true;
  actualizarEstadoLabel(DOM.campoEstado);
  seleccionarRol('administrador');
  medirFuerza('');
}

function nombreFull(u) {
  return [u.primer_nombre, u.segundo_nombre, u.primer_apellido,
          u.segundo_apellido, u.apellido_casado]
    .filter(Boolean).join(' ');
}

// ════════════════════════════════════════════════════════
//  ABRIR / CERRAR MODAL PRINCIPAL
// ════════════════════════════════════════════════════════
function abrirModal() {
  DOM.modalOverlay.classList.add('open');
  DOM.campoPrimerNombre.focus();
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
  const iconos = {
    error  : 'ico-exclamation',
    success: 'ico-check',
    warn   : 'ico-warning',
  };
  DOM.alertBox.className = `alert-box ${tipo}`;
  DOM.alertBox.innerHTML = `${svg(iconos[tipo] ?? 'ico-info', 15)} ${msg}`;
  DOM.alertBox.style.display = 'flex';
  setTimeout(() => DOM.alertBox.style.display = 'none', 5000);
}