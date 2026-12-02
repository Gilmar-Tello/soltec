'use strict';
const API_E = 'phpbackend/votacion_estado_crud.php', API_V = 'phpbackend/votacion_verificar_crud.php';
document.addEventListener('DOMContentLoaded', cargar);

async function cargar() {
  const r = await api(API_E, { accion: 'panel' });
  if (!r.ok) { alerta(r.mensaje || 'No se pudo cargar el avance.'); return; }
  const { mesas, conteo } = r.datos, c = k => conteo[k] || 0;
  $('stats').innerHTML = [['Mesas', mesas.length], ['Sin captura', c('sin_acta')], ['Borrador', c('borrador')], ['Enviadas', c('enviada') + c('en_revision')], ['Verificadas', c('verificada')], ['Devueltas', c('rechazada')]]
    .map(([t, n]) => `<div class="v-stat"><b>${fmt(n)}</b><span>${t}</span></div>`).join('');
  $('avanceBody').innerHTML = mesas.length ? mesas.map(m => `
    <tr><td>${esc(m.centro)}</td><td><b>${m.numero}</b></td><td>${esc(m.fiscal || '— sin fiscal —')}</td>
    <td>${badge(m.estado)}${m.estado === 'rechazada' && m.motivo_rechazo ? `<div style="font-size:12px;color:#b42318">${esc(m.motivo_rechazo)}</div>` : ''}</td>
    <td>${esc(m.verificador || '')}</td>
    <td>${m.estado === 'verificada' ? `<button class="btn btn-outline" style="padding:5px 10px;font-size:12px" onclick="reabrir(${m.idacta})">Reabrir</button>` : ''}</td></tr>`).join('')
    : '<tr><td colspan="6" style="color:var(--muted)">Aún no hay mesas. Créelas en Centros y mesas.</td></tr>';
}
async function reabrir(id) {
  if (!confirm('¿Reabrir esta acta? Se resta del conteo y vuelve al fiscal para corregirla.')) return;
  const r = await api(API_V, { accion: 'reabrir', idacta: id });
  if (r.ok) { toast(r.mensaje); cargar(); } else alerta(r.mensaje || 'No se pudo reabrir.');
}
window.reabrir = reabrir;
