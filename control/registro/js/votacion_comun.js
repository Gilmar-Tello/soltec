'use strict';
/* Utilidades compartidas del módulo de votación (fase 2). */
const $ = id => document.getElementById(id);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const fmt = n => Number(n || 0).toLocaleString('es-GT');
const ETQ = {
  sin_acta:    ['Sin captura', 'b-gris'], borrador:  ['Borrador', 'b-azul'], enviada: ['Enviada', 'b-amar'],
  en_revision: ['En revisión', 'b-amar'], verificada: ['Verificada', 'b-verde'], rechazada: ['Rechazada', 'b-rojo'],
};
const badge = e => { const [t, c] = ETQ[e] || ETQ.sin_acta; return `<span class="vb ${c}">${t}</span>`; };

async function api(url, body) {
  try {
    const r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
    return await r.json();
  } catch { return { ok: false, mensaje: 'Error de conexión con el servidor.' }; }
}
let _tt;
function toast(m) { const t = $('toast'); if (!t) return; t.textContent = m; t.classList.add('show'); clearTimeout(_tt); _tt = setTimeout(() => t.classList.remove('show'), 3200); }
function alerta(m) { const a = $('alertBox'); if (!a) return; a.className = 'alert-box error'; a.textContent = m; a.style.display = 'flex'; setTimeout(() => a.style.display = 'none', 6000); }
document.addEventListener('DOMContentLoaded', () => $('btnMenuToggle')?.addEventListener('click', () => $('sidebar').classList.toggle('open')));
