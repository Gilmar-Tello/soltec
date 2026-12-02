'use strict';
const API = 'phpbackend/candidatos_crud.php';
const $ = id => document.getElementById(id);
const st = { lista: [], idEdit: null };
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

async function api(body) {
  try {
    const r = await fetch(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
    return await r.json();
  } catch { return { ok: false, mensaje: 'Error de conexión con el servidor.' }; }
}
let tT;
function toast(m) { const t = $('toast'); t.textContent = m; t.classList.add('show'); clearTimeout(tT); tT = setTimeout(() => t.classList.remove('show'), 3000); }
function alerta(m) { const a = $('alertBox'); a.className = 'alert-box error'; a.textContent = m; a.style.display = 'flex'; setTimeout(() => a.style.display = 'none', 5000); }

document.addEventListener('DOMContentLoaded', () => {
  $('btnMenuToggle')?.addEventListener('click', () => $('sidebar').classList.toggle('open'));
  document.querySelectorAll('[data-cerrar]').forEach(b => b.addEventListener('click', () => $(b.dataset.cerrar).classList.remove('open')));
  $('btnNuevo').addEventListener('click', () => abrir(null));
  $('btnGuardar').addEventListener('click', guardar);
  $('btnConfirmarEliminar').addEventListener('click', eliminar);
  ['campoOrg', 'campoCand'].forEach(id => $(id).addEventListener('input', e => { e.target.value = e.target.value.toUpperCase(); }));
  cargar();
});

async function cargar() {
  const r = await api({ accion: 'listar' });
  if (!r.ok) { alerta(r.mensaje || 'Error al cargar.'); return; }
  st.lista = r.datos ?? [];
  $('totalRegistros').textContent = st.lista.length;
  $('tablaBody').innerHTML = st.lista.length ? st.lista.map(c => `
    <tr>
      <td>${c.orden}</td>
      <td><b>${esc(c.organizacion)}</b></td>
      <td>${esc(c.candidato)}</td>
      <td><span style="display:inline-block;width:34px;height:18px;border-radius:5px;background:${esc(c.color)};border:1px solid var(--border)"></span></td>
      <td>${+c.es_nuestro ? '<span class="badge badge-activo">Nuestro</span>' : '—'}</td>
      <td><span class="badge ${c.estado === 'activo' ? 'badge-activo' : 'badge-inactivo'}">${c.estado === 'activo' ? 'Activo' : 'Inactivo'}</span></td>
      <td><div class="action-btns">
        <button class="btn btn-outline" style="padding:5px 10px;font-size:12px" onclick="abrir(${c.idcandidato})">Editar</button>
        <button class="btn btn-outline" style="padding:5px 10px;font-size:12px" onclick="toggle(${c.idcandidato}, '${c.estado}')">${c.estado === 'activo' ? 'Desactivar' : 'Activar'}</button>
        <button class="btn btn-outline" style="padding:5px 10px;font-size:12px;color:#DC2626" onclick="pedir(${c.idcandidato})">Eliminar</button>
      </div></td>
    </tr>`).join('') : '<tr><td colspan="7" class="loading-row">Aún no hay candidatos. Agregue a cada organización que participa en la alcaldía.</td></tr>';
}

function abrir(id) {
  st.idEdit = id;
  const c = id ? st.lista.find(x => x.idcandidato == id) : null;
  $('modalCandTitulo').textContent = c ? 'Editar candidato' : 'Nuevo candidato';
  $('campoOrg').value = c?.organizacion ?? '';
  $('campoCand').value = c?.candidato ?? '';
  $('campoOrden').value = c?.orden ?? (st.lista.reduce((a, x) => Math.max(a, +x.orden), 0) + 1);
  $('campoColor').value = c?.color ?? '#2563eb';
  $('campoNuestro').checked = c ? !!+c.es_nuestro : false;
  $('campoEstado').checked = c ? c.estado === 'activo' : true;
  $('err-org').style.display = $('err-cand').style.display = 'none';
  $('modalCand').classList.add('open');
  setTimeout(() => $('campoOrg').focus(), 150);
}

async function guardar() {
  const okO = $('campoOrg').value.trim().length >= 2, okC = $('campoCand').value.trim().length >= 3;
  $('err-org').style.display = okO ? 'none' : 'flex';
  $('err-cand').style.display = okC ? 'none' : 'flex';
  if (!okO || !okC) return;
  const r = await api({
    accion: st.idEdit ? 'editar' : 'crear', idcandidato: st.idEdit,
    organizacion: $('campoOrg').value.trim(), candidato: $('campoCand').value.trim(),
    orden: $('campoOrden').value, color: $('campoColor').value,
    es_nuestro: $('campoNuestro').checked ? 1 : 0, estado: $('campoEstado').checked ? 'activo' : 'inactivo',
  });
  if (r.ok) { $('modalCand').classList.remove('open'); toast(r.mensaje); cargar(); } else alerta(r.mensaje || 'Error al guardar.');
}

async function toggle(id, est) {
  const r = await api({ accion: 'toggleEstado', idcandidato: id, estado: est === 'activo' ? 'inactivo' : 'activo' });
  if (r.ok) { toast(r.mensaje); cargar(); } else alerta(r.mensaje);
}
function pedir(id) {
  const c = st.lista.find(x => x.idcandidato == id);
  $('idEliminar').value = id; $('nombreEliminar').textContent = c ? `${c.candidato} (${c.organizacion})` : '';
  $('modalEliminar').classList.add('open');
}
async function eliminar() {
  const r = await api({ accion: 'eliminar', idcandidato: $('idEliminar').value });
  $('modalEliminar').classList.remove('open');
  if (r.ok) { toast(r.mensaje); cargar(); } else alerta(r.mensaje || 'Error al eliminar.');
}
