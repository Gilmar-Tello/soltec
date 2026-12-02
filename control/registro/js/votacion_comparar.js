'use strict';
const API = 'phpbackend/votacion_comparar_crud.php';
let D = null, vista = 'com';

document.addEventListener('DOMContentLoaded', () => {
  $('chkEmp').addEventListener('change', cargar);
  $('tabCom').addEventListener('click', () => cambiar('com'));
  $('tabMesa').addEventListener('click', () => cambiar('mesa'));
  $('filtroCom').addEventListener('change', pintar);
  $('btnCsv').addEventListener('click', exportar);
  cargar();
});

async function cargar() {
  const r = await api(API, { accion: 'datos', soloEmpadronados: $('chkEmp').checked });
  if (!r.ok) { alerta(r.mensaje || 'No se pudo calcular.'); $('tabla').innerHTML = ''; $('stats').innerHTML = ''; return; }
  D = r.datos;
  $('nomNuestro').textContent = `${D.nuestro.candidato} (${D.nuestro.organizacion})`;
  const sel = $('filtroCom'), act = sel.value;
  sel.innerHTML = '<option value="">— Todas las comunidades —</option>' + D.comunidades.filter(c => c.mesas).map(c => `<option value="${c.idcomunidad}">${esc(c.nombre)}</option>`).join('');
  sel.value = act;
  pintar();
}
function cambiar(v) {
  vista = v; $('tabCom').classList.toggle('activo', v === 'com'); $('tabMesa').classList.toggle('activo', v === 'mesa');
  $('filtroCom').style.display = v === 'mesa' ? '' : 'none'; pintar();
}

const pct = (v, b) => b > 0 ? v * 100 / b : null;
function cum(v, b) {
  const p = pct(v, b); if (p === null) return '<span style="color:var(--muted)">—</span>';
  const c = p >= 100 ? 'cum-ok' : p >= 70 ? 'cum-medio' : 'cum-bajo';
  return `<span class="${c}">${p.toFixed(0)}%</span>`;
}
const dif = (v, b) => { const d = v - b; return `<span style="color:${d >= 0 ? '#14703a' : '#b42318'}">${d > 0 ? '+' : ''}${fmt(d)}</span>`; };

function filasCom() { return D.comunidades; }
function filasMesa() { const f = $('filtroCom').value; return D.mesas.filter(m => !f || String(m.idcomunidad) === f); }

function pintar() {
  if (!D) return;
  const c = D.comunidades, mv = D.mesas.filter(m => m.verificada);
  const votos = mv.reduce((a, m) => a + m.votos, 0), simsVer = mv.reduce((a, m) => a + (+m.sims), 0);
  $('stats').innerHTML = [['Mesas verificadas', `${mv.length}/${D.mesas.length}`], ['Votos nuestros', fmt(votos)], ['Simpatizantes (mesas verificadas)', fmt(simsVer)],
    ['Cumplimiento', simsVer ? (votos * 100 / simsVer).toFixed(0) + '%' : '—'], ['Simpatizantes registrados', fmt(D.total_simpatizantes)]]
    .map(([t, n]) => `<div class="v-stat"><b>${n}</b><span>${t}</span></div>`).join('');
  $('avisoSinMesa').innerHTML = D.sin_mesa ? `<div class="v-aviso">${fmt(D.sin_mesa)} simpatizante(s) no tienen mesa asignada y no entran en la comparación por mesa. Asígnelas en Simpatizantes → «Mesa donde vota».</div>` : '';

  if (vista === 'com') {
    const f = filasCom();
    const t = f.reduce((a, r) => ({ mv: a.mv + r.mesas_ver, m: a.m + r.mesas, sv: a.sv + r.sims_ver, v: a.v + r.votos, vo: a.vo + r.sims_vota_en }), { mv: 0, m: 0, sv: 0, v: 0, vo: 0 });
    $('tabla').innerHTML = `<thead><tr><th>COMUNIDAD</th><th>MESAS VERIF.</th><th>SIMP. QUE VOTAN AQUÍ</th><th>SIMP. EN MESAS VERIF.</th><th>VOTOS NUESTROS</th><th>DIFERENCIA</th><th>CUMPLIMIENTO</th></tr></thead><tbody>` +
      f.map(r => `<tr><td><b>${esc(r.nombre)}</b></td><td>${r.mesas_ver}/${r.mesas}</td><td>${fmt(r.sims_vota_en)}</td><td>${fmt(r.sims_ver)}</td><td>${r.mesas_ver ? fmt(r.votos) : '<span style="color:var(--muted)">pendiente</span>'}</td><td>${r.mesas_ver ? dif(r.votos, r.sims_ver) : '—'}</td><td>${cum(r.votos, r.sims_ver)}</td></tr>`).join('') +
      `</tbody><tfoot><tr><td>TOTAL</td><td>${t.mv}/${t.m}</td><td>${fmt(t.vo)}</td><td>${fmt(t.sv)}</td><td>${fmt(t.v)}</td><td>${dif(t.v, t.sv)}</td><td>${cum(t.v, t.sv)}</td></tr></tfoot>`;
  } else {
    const f = filasMesa();
    $('tabla').innerHTML = `<thead><tr><th>CENTRO</th><th>MESA</th><th>COMUNIDAD</th><th>ELECTORES</th><th>SIMPATIZANTES</th><th>ACTA</th><th>VOTOS NUESTROS</th><th>VÁLIDOS</th><th>DIFERENCIA</th><th>CUMPLIMIENTO</th></tr></thead><tbody>` +
      f.map(m => `<tr><td>${esc(m.centro)}</td><td><b>${m.numero}</b></td><td>${esc(m.comunidad)}</td><td>${m.electores ? fmt(m.electores) : '—'}</td><td>${fmt(m.sims)}</td><td>${badge(m.estado)}</td>
        <td>${m.verificada ? fmt(m.votos) : '—'}</td><td>${m.verificada ? fmt(m.validos) : '—'}</td><td>${m.verificada ? dif(m.votos, +m.sims) : '—'}</td><td>${m.verificada ? cum(m.votos, +m.sims) : '—'}</td></tr>`).join('') + '</tbody>';
  }
}

function exportar() {
  if (!D) return;
  const L = [];
  if (vista === 'com') {
    L.push(['Comunidad', 'Mesas verificadas', 'Mesas', 'Simpatizantes que votan aquí', 'Simpatizantes en mesas verificadas', 'Votos nuestros', 'Diferencia', 'Cumplimiento %']);
    D.comunidades.forEach(r => L.push([r.nombre, r.mesas_ver, r.mesas, r.sims_vota_en, r.sims_ver, r.votos, r.votos - r.sims_ver, r.sims_ver ? (r.votos * 100 / r.sims_ver).toFixed(1) : '']));
  } else {
    L.push(['Centro', 'Mesa', 'Comunidad', 'Electores', 'Simpatizantes', 'Estado acta', 'Votos nuestros', 'Válidos', 'Diferencia', 'Cumplimiento %']);
    filasMesa().forEach(m => L.push([m.centro, m.numero, m.comunidad, m.electores ?? '', m.sims, m.estado, m.verificada ? m.votos : '', m.verificada ? m.validos : '', m.verificada ? m.votos - m.sims : '', m.verificada && +m.sims ? (m.votos * 100 / m.sims).toFixed(1) : '']));
  }
  const csv = '﻿' + L.map(r => r.map(c => `"${String(c).replace(/"/g, '""')}"`).join(';')).join('\r\n');
  const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
  a.download = `votos_vs_simpatizantes_${vista === 'com' ? 'comunidad' : 'mesa'}.csv`; a.click(); URL.revokeObjectURL(a.href);
}
