/* ============================================================
   POLÍTICA — js/dashboard.js
   Buscador universal + boleta imprimible
   ============================================================ */

'use strict';

const API = 'phpbackend/dashboard_crud.php';

const state = {
  tipo       : 'todos',   // 'todos' | 'lider' | 'simpatizante'
  resultados : [],
  timer      : null,
  cargando   : false,
};

const $ = id => document.getElementById(id);

document.addEventListener('DOMContentLoaded', () => {
  registrarEventos();
});

/* ── EVENTOS ───────────────────────────────────────────────── */
function registrarEventos() {
  $('btnMenuToggle')?.addEventListener('click', () =>
    $('sidebar').classList.toggle('open'));

  const inp = $('searchInput');

  inp.addEventListener('input', () => {
    const q = inp.value.trim();
    $('btnClearSearch').classList.toggle('show', q.length > 0);

    clearTimeout(state.timer);

    if (q.length < 2) {
      state.resultados = [];
      cerrarDrop();
      return;
    }

    state.timer = setTimeout(() => buscar(q), 250);
  });

  inp.addEventListener('focus', () => {
    if (state.resultados.length) abrirDrop();
  });

  document.addEventListener('click', e => {
    if (!e.target.closest('#searchWrap')) cerrarDrop();
  });
}

/* ── TIPO ──────────────────────────────────────────────────── */
function setTipo(tipo) {
  state.tipo = tipo;

  // Mapa explícito para evitar errores de capitalización
  const tabs = {
    todos        : 'tabTodos',
    lider        : 'tabLider',
    simpatizante : 'tabSimpatizante',
  };

  Object.entries(tabs).forEach(([key, id]) => {
    $(id)?.classList.toggle('active', tipo === key);
  });

  const q = $('searchInput').value.trim();
  if (q.length >= 2) buscar(q);
}

/* ── BÚSQUEDA ──────────────────────────────────────────────── */
async function buscar(q) {
  if (state.cargando) return;

  state.cargando = true;
  mostrarDropCargando();

  try {
    const r = await fetch(API, {
      method : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body   : JSON.stringify({ accion: 'buscar', q, tipo: state.tipo }),
    });

    const data = await r.json();

    if (!data?.ok) {
      renderDropError(data?.mensaje || 'Error al buscar registros.');
      state.resultados = [];
      return;
    }

    state.resultados = data.datos ?? [];
    renderDrop(state.resultados, q);
  } catch {
    renderDropError('Error al buscar. Intente de nuevo.');
    state.resultados = [];
  } finally {
    state.cargando = false;
  }
}

/* ── DROPDOWN ──────────────────────────────────────────────── */
function mostrarDropCargando() {
  const d = $('searchDrop');
  d.innerHTML = `<div class="srd-empty">
    <i class="fa fa-spinner fa-spin" style="font-size:22px;opacity:.4;display:block;margin-bottom:8px"></i>
    Buscando...
  </div>`;
  d.classList.add('open');
}

function renderDropError(msg = 'Error al buscar registros.') {
  const d = $('searchDrop');
  d.innerHTML = `<div class="srd-empty" style="color:var(--error)">
    <i class="fa fa-circle-exclamation"></i> ${esc(msg)}
  </div>`;
  d.classList.add('open');
}

function renderDrop(items, q) {
  const d = $('searchDrop');

  if (!items.length) {
    d.innerHTML = `<div class="srd-empty">
      <i class="fa fa-magnifying-glass"></i>
      No se encontraron resultados para <strong>"${esc(q)}"</strong>
    </div>`;
    d.classList.add('open');
    return;
  }

  const total = items.length;

  d.innerHTML = `
    <div class="srd-header">
      <span>${total} resultado${total !== 1 ? 's' : ''}</span>
      <span>Haga clic para ver la boleta</span>
    </div>
    ${items.map(it => {
      const esLider = it._tipo === 'lider';
      const clsAv   = esLider ? 'lider' : 'simpatizante';
      const inics   = iniciales(it.primer_nombre, it.primer_apellido);
      const nombre  = nombreCompleto(it);
      const meta    = [it.dpi, it.comunidad_nombre, it.telefono].filter(Boolean).join(' · ');

      return `
        <div class="srd-item" onclick="verBoleta(${Number(it._id)},'${esLider ? 'lider' : 'simpatizante'}')">
          <div class="srd-avatar ${clsAv}">${inics}</div>
          <div>
            <div class="srd-name">${resaltar(nombre, q)}</div>
            <div class="srd-meta">
              <span class="badge ${esLider ? 'badge-admin' : 'badge-digit'}"
                style="font-size:10px;padding:2px 7px">
                ${esLider ? 'Líder' : 'Simpatizante'}
              </span>
              &nbsp;${esc(meta)}
            </div>
          </div>
        </div>`;
    }).join('')}
  `;

  d.classList.add('open');
}

function abrirDrop() { $('searchDrop').classList.add('open'); }
function cerrarDrop() { $('searchDrop').classList.remove('open'); }

/* ── VER BOLETA ────────────────────────────────────────────── */
async function verBoleta(id, tipo) {
  cerrarDrop();
  $('searchInput').value = '';
  $('btnClearSearch').classList.remove('show');
  state.resultados = [];

  $('areaBoletaOVacio').innerHTML = `
    <div class="boleta-wrap">
      <div class="dash-empty">
        <i class="fa fa-spinner fa-spin" style="font-size:36px;opacity:.35"></i>
        <p>Cargando datos...</p>
      </div>
    </div>`;

  try {
    const r = await fetch(API, {
      method : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body   : JSON.stringify({ accion: 'detalle', id, tipo }),
    });
    const data = await r.json();

    if (!data?.ok || !data?.datos) {
      throw new Error(data?.mensaje || 'No se pudo cargar el registro');
    }

    renderBoleta(data.datos, tipo);
  } catch {
    $('areaBoletaOVacio').innerHTML = `
      <div class="boleta-wrap">
        <div class="dash-empty" style="color:var(--error)">
          <i class="fa fa-circle-exclamation"></i>
          <p>No se pudo cargar el registro</p>
        </div>
      </div>`;
  }
}

/* ── RENDER BOLETA ─────────────────────────────────────────── */
function renderBoleta(d, tipo) {
  const esLider  = tipo === 'lider';
  const nombre   = nombreCompleto(d);
  const inics    = iniciales(d.primer_nombre, d.primer_apellido);
  const fechaNac = fmtFecha(d.fecha_nacimiento);
  const fechaReg = fmtFechaHora(d.fecha_registro);
  const edad     = calcEdad(d.fecha_nacimiento);

  const val = (v, fallback = '—') =>
    v ? `<span class="boleta-campo-val">${esc(String(v))}</span>`
      : `<span class="boleta-campo-val empty">${fallback}</span>`;

  const badgeEmp = d.empadronado === 'si'
    ? `<span class="bol-badge bol-badge-si"><i class="fa fa-check"></i> Sí</span>`
    : `<span class="bol-badge bol-badge-no"><i class="fa fa-xmark"></i> No</span>`;

  const secLider = !esLider ? `
    <div class="boleta-section">
      <div class="boleta-section-title">
        <i class="fa fa-user-tie"></i> Líder Responsable
      </div>
      <div class="boleta-grid-2">
        <div class="boleta-campo">
          <div class="boleta-campo-lbl">Nombre del Líder</div>
          ${val(d.lider_nombre)}
        </div>
        <div class="boleta-campo">
          <div class="boleta-campo-lbl">ID Líder</div>
          ${val(d.idlider)}
        </div>
      </div>
    </div>` : '';

  const secTipoLider = esLider ? `
    <div class="boleta-campo">
      <div class="boleta-campo-lbl">Tipo de Líder</div>
      ${val(d.tipolider_nombre)}
    </div>` : '';

  // ✅ FIX: alias correcto sin ñ → campania_nombre
  const campNombre = d.campania_nombre;

  $('areaBoletaOVacio').innerHTML = `
    <div class="boleta-wrap boleta-print-area" id="boletaCard">

      <div class="boleta-head">
        <div class="boleta-avatar-lg ${tipo}">${esc(inics)}</div>
        <div class="boleta-head-info">
          <div class="boleta-nombre">${esc(nombre)}</div>
          <div class="boleta-dpi"><i class="fa fa-id-card"></i> DPI: ${esc(d.dpi ?? '—')}</div>
        </div>
        <div class="boleta-tipo-badge">
          <i class="fa ${esLider ? 'fa-user-tie' : 'fa-user-group'}"></i>
          ${esLider ? 'Líder' : 'Simpatizante'}
        </div>
      </div>

      <div class="boleta-actions no-print">
        <button class="btn btn-primary" onclick="imprimirBoleta()">
          <i class="fa fa-print"></i> Imprimir Boleta
        </button>
        <button class="btn btn-outline" onclick="limpiarBoleta()">
          <i class="fa fa-arrow-left"></i> Nueva búsqueda
        </button>
      </div>

      <div class="boleta-body">

        ${secLider}

        <div class="boleta-section">
          <div class="boleta-section-title">
            <i class="fa fa-user"></i> Datos Personales
          </div>
          <div class="boleta-grid">
            <div class="boleta-campo"><div class="boleta-campo-lbl">Primer Nombre</div>${val(d.primer_nombre)}</div>
            <div class="boleta-campo"><div class="boleta-campo-lbl">Segundo Nombre</div>${val(d.segundo_nombre)}</div>
            <div class="boleta-campo"><div class="boleta-campo-lbl">Tercer Nombre</div>${val(d.tercer_nombre)}</div>
            <div class="boleta-campo"><div class="boleta-campo-lbl">Primer Apellido</div>${val(d.primer_apellido)}</div>
            <div class="boleta-campo"><div class="boleta-campo-lbl">Segundo Apellido</div>${val(d.segundo_apellido)}</div>
            <div class="boleta-campo"><div class="boleta-campo-lbl">Apellido de Casada</div>${val(d.apellido_casado)}</div>
            <div class="boleta-campo"><div class="boleta-campo-lbl">DPI</div>${val(d.dpi)}</div>
            <div class="boleta-campo"><div class="boleta-campo-lbl">Fecha de Nacimiento</div>${val(fechaNac + (edad ? ` (${edad} años)` : ''))}</div>
            <div class="boleta-campo"><div class="boleta-campo-lbl">Teléfono</div>${val(d.telefono)}</div>
          </div>
          <div style="margin-top:14px">
            <div class="boleta-campo">
              <div class="boleta-campo-lbl">Dirección Exacta</div>
              ${val(d.direccion_exacta)}
            </div>
          </div>
        </div>

        <div class="boleta-section">
          <div class="boleta-section-title">
            <i class="fa fa-map-location-dot"></i> Ubicación
          </div>
          <div class="boleta-grid-2">
            <div class="boleta-campo"><div class="boleta-campo-lbl">Comunidad</div>${val(d.comunidad_nombre)}</div>
            <div class="boleta-campo"><div class="boleta-campo-lbl">Vota en</div>${val(d.vota_en_nombre)}</div>
          </div>
        </div>

        <div class="boleta-section">
          <div class="boleta-section-title">
            <i class="fa fa-briefcase"></i> Trabajo y Profesión
          </div>
          <div class="boleta-grid">
            <div class="boleta-campo"><div class="boleta-campo-lbl">Trabajo / Ocupación</div>${val(d.trabajo_nombre)}</div>
            <div class="boleta-campo"><div class="boleta-campo-lbl">Tipo / Nombre Comercio</div>${val(d.tipo_comercio)}</div>
            <div class="boleta-campo"><div class="boleta-campo-lbl">Profesión</div>${val(d.profesion_nombre)}</div>
            <div class="boleta-campo"><div class="boleta-campo-lbl">Graduado De</div>${val(d.graduado_de)}</div>
          </div>
        </div>

        <div class="boleta-section">
          <div class="boleta-section-title">
            <i class="fa fa-flag"></i> Clasificación Política
          </div>
          <div class="boleta-grid">
            ${secTipoLider}
            <div class="boleta-campo"><div class="boleta-campo-lbl">Campaña</div>${val(campNombre)}</div>
            <div class="boleta-campo"><div class="boleta-campo-lbl">Empadronado</div>${badgeEmp}</div>
          </div>
        </div>

        ${d.observaciones ? `
          <div class="boleta-section">
            <div class="boleta-section-title">
              <i class="fa fa-note-sticky"></i> Observaciones
            </div>
            <div class="boleta-obs">${esc(d.observaciones)}</div>
          </div>` : ''}

        <div style="margin-top:20px;padding-top:14px;border-top:1px dashed var(--border);
          display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
          <div style="font-size:11px;color:var(--muted)">
            <i class="fa fa-clock" style="margin-right:4px"></i>
            Registro: ${esc(fechaReg)}
          </div>
          <div style="font-size:11px;color:var(--muted)">
            Sistema POLÍTICA &mdash; v1.0.0
          </div>
        </div>

      </div>
    </div>`;
}

/* ── IMPRIMIR ──────────────────────────────────────────────── */
function imprimirBoleta() { window.print(); }

/* ── LIMPIAR ───────────────────────────────────────────────── */
function limpiarBusqueda() {
  $('searchInput').value = '';
  $('btnClearSearch').classList.remove('show');
  cerrarDrop();
  state.resultados = [];
}

function limpiarBoleta() {
  $('areaBoletaOVacio').innerHTML = `
    <div class="boleta-wrap" id="estadoVacio">
      <div class="dash-empty">
        <i class="fa fa-id-card"></i>
        <p>Busque un líder o simpatizante</p>
        <small>Los datos completos aparecerán aquí como una boleta imprimible</small>
      </div>
    </div>`;
  $('searchInput').focus();
}

/* ── HELPERS ───────────────────────────────────────────────── */
function nombreCompleto(d) {
  return [d.primer_nombre, d.segundo_nombre, d.tercer_nombre,
          d.primer_apellido, d.segundo_apellido, d.apellido_casado]
    .filter(Boolean).join(' ');
}

function iniciales(nombre, apellido) {
  return ((nombre?.[0] ?? '') + (apellido?.[0] ?? '')).toUpperCase() || '?';
}

function resaltar(texto, q) {
  if (!q) return esc(texto);
  const re = new RegExp(`(${q.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')})`, 'gi');
  return esc(texto).replace(re, '<mark style="background:#FDE68A;border-radius:3px;padding:0 2px">$1</mark>');
}

function esc(str) {
  return String(str ?? '')
    .replace(/&/g,'&amp;').replace(/</g,'&lt;')
    .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function fmtFecha(f) {
  if (!f) return '';
  const d = new Date(f);
  if (isNaN(d)) return f;
  return d.toLocaleDateString('es-GT', { day:'2-digit', month:'2-digit', year:'numeric' });
}

function fmtFechaHora(f) {
  if (!f) return '';
  const d = new Date(f);
  if (isNaN(d)) return f;
  return d.toLocaleString('es-GT', {
    day:'2-digit', month:'2-digit', year:'numeric',
    hour:'2-digit', minute:'2-digit'
  });
}

function calcEdad(f) {
  if (!f) return null;
  const hoy  = new Date();
  const nac  = new Date(f);
  if (isNaN(nac)) return null;
  let edad = hoy.getFullYear() - nac.getFullYear();
  const m  = hoy.getMonth() - nac.getMonth();
  if (m < 0 || (m === 0 && hoy.getDate() < nac.getDate())) edad--;
  return edad > 0 ? edad : null;
}