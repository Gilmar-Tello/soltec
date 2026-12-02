'use strict';
const API = 'phpbackend/centros_crud.php';
const $ = id => document.getElementById(id);
const st = { centros: [], filtrados: [], pagina: 1, porPagina: 10, idEdit: null, comunidades: [], fiscales: [], mesas: [] };

const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

async function api(body) {
  try {
    const r = await fetch(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
    return await r.json();
  } catch { return { ok: false, mensaje: 'Error de conexión con el servidor.' }; }
}

let toastT;
function toast(m) { const t = $('toast'); t.textContent = m; t.classList.add('show'); clearTimeout(toastT); toastT = setTimeout(() => t.classList.remove('show'), 3000); }
function alerta(m) { const a = $('alertBox'); a.className = 'alert-box error'; a.textContent = m; a.style.display = 'flex'; setTimeout(() => a.style.display = 'none', 5000); }

document.addEventListener('DOMContentLoaded', async () => {
  $('btnMenuToggle')?.addEventListener('click', () => $('sidebar').classList.toggle('open'));
  document.querySelectorAll('[data-cerrar]').forEach(b => b.addEventListener('click', () => $(b.dataset.cerrar).classList.remove('open')));
  $('btnNuevo').addEventListener('click', () => abrirCentro(null));
  $('btnGuardar').addEventListener('click', guardarCentro);
  $('btnConfirmarEliminar').addEventListener('click', eliminarCentro);
  $('btnLote').addEventListener('click', crearLote);
  $('inputBuscar').addEventListener('input', filtrar);
  $('filtroTipo').addEventListener('change', filtrar);
  $('campoNombre').addEventListener('input', e => { e.target.value = e.target.value.toUpperCase(); });
  const c = await api({ accion: 'catalogos' });
  if (c.ok) {
    st.comunidades = c.datos.comunidades; st.fiscales = c.datos.fiscales;
    $('campoComunidad').innerHTML = '<option value="">— Sin asignar —</option>' + st.comunidades.map(x => `<option value="${x.id}">${esc(x.nombre)}</option>`).join('');
  }
  cargar();
});

async function cargar() {
  const r = await api({ accion: 'listar' });
  if (!r.ok) { alerta(r.mensaje || 'Error al cargar.'); return; }
  st.centros = r.datos ?? [];
  filtrar();
}

function filtrar() {
  const q = $('inputBuscar').value.toLowerCase().trim(), t = $('filtroTipo').value;
  st.filtrados = st.centros.filter(c => (!q || (c.nombre + ' ' + (c.numero ?? '') + ' ' + (c.comunidad_nombre ?? '')).toLowerCase().includes(q)) && (!t || c.tipo === t));
  st.pagina = 1; render();
}

function render() {
  const total = st.filtrados.length, tp = Math.max(1, Math.ceil(total / st.porPagina));
  const ini = (st.pagina - 1) * st.porPagina, pag = st.filtrados.slice(ini, ini + st.porPagina);
  $('totalRegistros').textContent = total;
  $('totMesas').textContent = st.filtrados.reduce((a, c) => a + +c.total_mesas, 0);
  $('totElec').textContent = st.filtrados.reduce((a, c) => a + +c.total_electores, 0).toLocaleString('es-GT');
  $('tablaBody').innerHTML = pag.length ? pag.map((c, i) => `
    <tr>
      <td style="color:var(--muted);font-size:12px">${ini + i + 1}</td>
      <td>${esc(c.numero ?? '—')}</td>
      <td><b>${esc(c.nombre)}</b><div style="font-size:12px;color:var(--muted)">${esc(c.direccion ?? '')}</div></td>
      <td>${esc(c.comunidad_nombre ?? '—')}</td>
      <td>${c.tipo === 'rural' ? 'Rural' : 'Urbano'}</td>
      <td>${c.total_mesas}</td>
      <td>${(+c.total_electores).toLocaleString('es-GT')}</td>
      <td><span class="badge ${c.estado === 'activo' ? 'badge-activo' : 'badge-inactivo'}">${c.estado === 'activo' ? 'Activo' : 'Inactivo'}</span></td>
      <td><div class="action-btns">
        <button class="btn btn-outline" style="padding:5px 10px;font-size:12px" onclick="abrirMesas(${c.idcentro})">Mesas</button>
        <button class="btn btn-outline" style="padding:5px 10px;font-size:12px" onclick="abrirCentro(${c.idcentro})">Editar</button>
        <button class="btn btn-outline" style="padding:5px 10px;font-size:12px;color:#DC2626" onclick="pedirEliminar(${c.idcentro})">Eliminar</button>
      </div></td>
    </tr>`).join('') : '<tr><td colspan="9" class="loading-row">No hay centros de votación registrados.</td></tr>';
  $('pagInfo').textContent = total ? `Mostrando ${ini + 1}–${Math.min(ini + st.porPagina, total)} de ${total}` : 'Sin resultados';
  let h = `<button class="pag-btn" ${st.pagina === 1 ? 'disabled' : ''} onclick="irPag(${st.pagina - 1})">‹</button>`;
  for (let p = 1; p <= tp; p++) h += `<button class="pag-btn ${p === st.pagina ? 'active' : ''}" onclick="irPag(${p})">${p}</button>`;
  h += `<button class="pag-btn" ${st.pagina === tp ? 'disabled' : ''} onclick="irPag(${st.pagina + 1})">›</button>`;
  $('pagBtns').innerHTML = h;
}
function irPag(p) { st.pagina = p; render(); }

// ── Centro ──
function abrirCentro(id) {
  st.idEdit = id;
  const c = id ? st.centros.find(x => x.idcentro == id) : null;
  $('modalCentroTitulo').textContent = c ? 'Editar centro' : 'Nuevo centro';
  $('campoNombre').value = c?.nombre ?? '';
  $('campoNumero').value = c?.numero ?? '';
  $('campoTipo').value = c?.tipo ?? 'urbano';
  $('campoComunidad').value = c?.idcomunidad ?? '';
  $('campoDireccion').value = c?.direccion ?? '';
  $('campoEstado').checked = c ? c.estado === 'activo' : true;
  $('modalCentro').classList.add('open');
  setTimeout(() => $('campoNombre').focus(), 150);
}
async function guardarCentro() {
  if ($('campoNombre').value.trim().length < 3) { $('err-nombre').style.display = 'flex'; return; }
  $('err-nombre').style.display = 'none';
  const r = await api({
    accion: st.idEdit ? 'editar' : 'crear', idcentro: st.idEdit,
    nombre: $('campoNombre').value.trim(), numero: $('campoNumero').value.trim(), tipo: $('campoTipo').value,
    idcomunidad: $('campoComunidad').value, direccion: $('campoDireccion').value.trim(),
    estado: $('campoEstado').checked ? 'activo' : 'inactivo',
  });
  if (r.ok) { $('modalCentro').classList.remove('open'); toast(r.mensaje); cargar(); } else alerta(r.mensaje || 'Error al guardar.');
}
function pedirEliminar(id) {
  const c = st.centros.find(x => x.idcentro == id);
  $('idEliminar').value = id; $('nombreEliminar').textContent = c?.nombre ?? '';
  $('modalEliminar').classList.add('open');
}
async function eliminarCentro() {
  const r = await api({ accion: 'eliminar', idcentro: $('idEliminar').value });
  $('modalEliminar').classList.remove('open');
  if (r.ok) { toast(r.mensaje); cargar(); } else alerta(r.mensaje || 'Error al eliminar.');
}

// ── Mesas ──
async function abrirMesas(id) {
  const c = st.centros.find(x => x.idcentro == id);
  $('mesasIdCentro').value = id;
  $('modalMesasTitulo').textContent = 'Mesas — ' + (c?.nombre ?? '');
  $('modalMesas').classList.add('open');
  await cargarMesas();
}
async function cargarMesas() {
  const id = $('mesasIdCentro').value;
  const r = await api({ accion: 'mesasListar', idcentro: id });
  if (!r.ok) { alerta(r.mensaje || 'Error al cargar las mesas.'); return; }
  st.mesas = r.datos ?? [];
  const max = st.mesas.reduce((a, m) => Math.max(a, +m.numero), 0);
  $('loteDesde').value = max + 1; $('loteHasta').value = max + 1;
  const opts = sel => '<option value="">— Sin fiscal —</option>' + st.fiscales.map(f => `<option value="${f.id}" ${f.id == sel ? 'selected' : ''}>${esc(f.nombre)} (${esc(f.usuario)})</option>`).join('');
  $('mesasBody').innerHTML = st.mesas.length ? st.mesas.map(m => `
    <tr>
      <td><b>Mesa ${m.numero}</b></td>
      <td><input type="number" min="0" id="me-${m.idmesa}" value="${m.electores ?? ''}" style="width:100px;padding:6px 8px;border:1px solid var(--border);border-radius:8px"></td>
      <td><select id="mf-${m.idmesa}" class="campo-select">${opts(m.idfiscal)}</select></td>
      <td><select id="ms-${m.idmesa}" class="campo-select"><option value="activo" ${m.estado === 'activo' ? 'selected' : ''}>Activa</option><option value="inactivo" ${m.estado === 'inactivo' ? 'selected' : ''}>Inactiva</option></select></td>
      <td><div class="action-btns">
        <button class="btn btn-primary" style="padding:5px 10px;font-size:12px" onclick="guardarMesa(${m.idmesa})">Guardar</button>
        <button class="btn btn-outline" style="padding:5px 10px;font-size:12px;color:#DC2626" onclick="borrarMesa(${m.idmesa})">Quitar</button>
      </div></td>
    </tr>`).join('') : '<tr><td colspan="5" class="loading-row">Este centro aún no tiene mesas. Cree las mesas en lote arriba.</td></tr>';
}
async function crearLote() {
  const r = await api({ accion: 'mesasCrearLote', idcentro: $('mesasIdCentro').value, desde: $('loteDesde').value, hasta: $('loteHasta').value, electores: $('loteElec').value });
  if (r.ok) { toast(r.mensaje); await cargarMesas(); cargar(); } else alerta(r.mensaje || 'Error al crear las mesas.');
}
async function guardarMesa(id) {
  const r = await api({ accion: 'mesaEditar', idmesa: id, electores: $(`me-${id}`).value, idfiscal: $(`mf-${id}`).value, estado: $(`ms-${id}`).value });
  if (r.ok) { toast(r.mensaje); cargar(); } else alerta(r.mensaje || 'Error al guardar la mesa.');
}
async function borrarMesa(id) {
  if (!confirm('¿Quitar esta mesa?')) return;
  const r = await api({ accion: 'mesaEliminar', idmesa: id });
  if (r.ok) { toast(r.mensaje); await cargarMesas(); cargar(); } else alerta(r.mensaje || 'Error al eliminar la mesa.');
}
