'use strict';
const API = 'phpbackend/votacion_pantalla_crud.php';
const $ = id => document.getElementById(id);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const fmt = n => Number(n || 0).toLocaleString('es-GT');
let fallos = 0;

async function leer() {
  if (document.hidden) return;
  try {
    const r = await fetch(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ accion: 'resumen' }) });
    if (r.status === 401) { location.href = 'logout.php'; return; }
    const j = await r.json();
    if (j.ok) { fallos = 0; pintar(j.datos); } else throw new Error();
  } catch { fallos++; $('act').textContent = fallos > 2 ? 'Sin conexión — reintentando…' : $('act').textContent; }
}

function pintar(d) {
  const pct = d.mesas_total ? Math.round(d.mesas_verificadas * 100 / d.mesas_total) : 0;
  $('progTxt').textContent = `Mesas escrutadas: ${fmt(d.mesas_verificadas)} de ${fmt(d.mesas_total)} (${pct}%)`;
  $('progBar').style.width = pct + '%';

  const cands = [...d.candidatos].sort((a, b) => b.votos - a.votos);
  const validos = cands.reduce((a, c) => a + c.votos, 0), max = Math.max(1, ...cands.map(c => c.votos));
  $('cands').innerHTML = cands.length ? cands.map((c, i) => {
    const p = validos ? (c.votos * 100 / validos) : 0;
    return `<div class="pant-c"><div class="pant-pos">${i + 1}</div>
      <div class="pant-n"><b>${esc(c.candidato)}</b><span>${esc(c.organizacion)}</span></div>
      <div class="pant-b"><i style="width:${(c.votos * 100 / max).toFixed(1)}%;background:${esc(c.color)}"></i></div>
      <div class="pant-v"><b>${fmt(c.votos)}</b><span>${p.toFixed(1)}%</span></div></div>`;
  }).join('') : '<div class="pant-sub">No hay candidatos configurados.</div>';

  $('extra').innerHTML = `<span>Votos válidos: <b>${fmt(validos)}</b></span><span>Nulos: <b>${fmt(d.nulos)}</b></span><span>Blancos: <b>${fmt(d.blancos)}</b></span><span>Total emitidos: <b>${fmt(validos + d.nulos + d.blancos)}</b></span>`;

  const hdr = d.candidatos.map(c => `<th>${esc(c.organizacion)}</th>`).join('');
  $('tCom').innerHTML = `<thead><tr><th>Comunidad</th><th>Mesas</th>${hdr}</tr></thead><tbody>` +
    d.comunidades.map(m => `<tr><td>${esc(m.nombre)}</td><td>${m.mesas_ver}/${m.mesas_total}</td>${d.candidatos.map(c => `<td>${fmt((m.votos || {})[c.id] || 0)}</td>`).join('')}</tr>`).join('') + '</tbody>';
  $('act').textContent = 'Actualizado ' + new Date().toLocaleTimeString('es-GT', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
}

$('btnFull').addEventListener('click', () => { document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen?.(); });
document.addEventListener('visibilitychange', () => { if (!document.hidden) leer(); });
leer(); setInterval(leer, 12000);
