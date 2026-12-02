'use strict';
const API = 'phpbackend/votacion_verificar_crud.php';
let timer = null, actaAbierta = null;

document.addEventListener('DOMContentLoaded', () => { cargarCola(); timer = setInterval(() => { if (!actaAbierta) cargarCola(); }, 20000); });

const hora = s => s ? new Date(s.replace(' ', 'T')).toLocaleTimeString('es-GT', { hour: '2-digit', minute: '2-digit' }) : '';

async function cargarCola() {
  const r = await api(API, { accion: 'cola' });
  if (!r.ok) { alerta(r.mensaje || 'No se pudo cargar la cola.'); return; }
  const { actas, yo } = r.datos;
  $('totCola').textContent = actas.length;
  $('colaBody').innerHTML = actas.length ? actas.map(a => {
    const mia = a.estado === 'en_revision' && +a.idverificador === +yo;
    const libre = a.estado === 'enviada' || (a.estado === 'en_revision' && +a.bloqueo_vencido);
    const est = a.estado === 'enviada' ? badge('enviada')
      : `<span class="vb b-amar">En revisión${mia ? ' (usted)' : ' · ' + esc(a.verificador || '')}</span>`;
    const btn = mia || libre ? `<button class="btn btn-primary" style="padding:6px 14px" onclick="tomar(${a.idacta})">${mia ? 'Continuar' : 'Tomar'}</button>` : '';
    return `<tr><td>${esc(a.centro)}</td><td><b>${a.mesa}</b></td><td>${esc(a.capturista)}</td><td>${hora(a.enviada_at)}</td><td>${est}</td><td>${btn}</td></tr>`;
  }).join('') : '<tr><td colspan="6" style="color:var(--muted)">No hay actas pendientes de verificación.</td></tr>';
}

async function tomar(id) {
  const r = await api(API, { accion: 'tomar', idacta: id });
  if (!r.ok) { alerta(r.mensaje || 'No se pudo tomar el acta.'); cargarCola(); return; }
  abrirRevision(id);
}

async function abrirRevision(id) {
  const r = await api(API, { accion: 'obtener', idacta: id });
  if (!r.ok) { alerta(r.mensaje || 'No se pudo abrir el acta.'); cargarCola(); return; }
  const d = r.datos; actaAbierta = id;
  const total = Object.values(d.votos).reduce((a, b) => a + b, 0) + d.nulos + d.blancos;
  $('vistaCola').style.display = 'none';
  const v = $('vistaRev'); v.style.display = '';
  v.innerHTML = `
    <div class="v-panel">
      <h3>Mesa ${d.mesa.numero} — ${esc(d.mesa.centro)}</h3>
      <div style="color:var(--muted);font-size:13px">${esc(d.mesa.comunidad || '')} · Capturó: ${esc(d.mesa.capturista)}${d.mesa.electores ? ' · Electores: ' + fmt(d.mesa.electores) : ''}</div>
      <div class="v-dos" style="margin-top:14px">
        <div><b style="font-size:14px">Foto del acta</b>
          ${d.tiene_foto ? `<a href="phpbackend/votacion_foto.php?idacta=${id}" target="_blank" rel="noopener"><img class="v-fotoprev" src="phpbackend/votacion_foto.php?idacta=${id}" alt="Foto del acta"></a>
          <div class="field-hint" style="margin-top:6px">Toque la imagen para verla en grande.</div>` : '<div class="v-aviso">Esta acta no tiene foto.</div>'}
        </div>
        <div><b style="font-size:14px">Números capturados</b>
          ${d.candidatos.map(c => `<div class="cand-row"><div class="cand-chip" style="background:${esc(c.color)}"></div><div class="cand-info"><b>${esc(c.candidato)}</b><span>${esc(c.organizacion)}</span></div><b style="font-size:22px">${fmt(d.votos[c.id] || 0)}</b></div>`).join('')}
          <div class="cand-row"><div class="cand-chip" style="background:#9aa7b8"></div><div class="cand-info"><b>Nulos</b></div><b style="font-size:22px">${fmt(d.nulos)}</b></div>
          <div class="cand-row"><div class="cand-chip" style="background:#cbd5e1"></div><div class="cand-info"><b>Blancos</b></div><b style="font-size:22px">${fmt(d.blancos)}</b></div>
          <div class="v-total"><span>Total</span><b>${fmt(total)}</b></div>
          ${d.mesa.electores && total > d.mesa.electores ? `<div class="v-aviso">El total supera los electores de la mesa (${fmt(d.mesa.electores)}).</div>` : ''}
        </div>
      </div>
      <label style="display:flex;gap:10px;align-items:center;margin-top:18px;font-size:14px;cursor:pointer">
        <input type="checkbox" id="chkOk" style="width:20px;height:20px"> Confirmo que los números coinciden con la foto del acta</label>
      <div class="v-acciones">
        <button class="btn btn-primary" id="btnVerificar" disabled>Verificar y sumar al conteo</button>
        <button class="btn btn-outline" id="btnRechazar" style="color:#b42318">Devolver al fiscal</button>
        <button class="btn btn-outline" id="btnLiberar">Volver a la cola</button>
      </div>
      <div id="boxRechazo" style="display:none;margin-top:14px">
        <label style="font-size:13px;font-weight:700">Motivo de la devolución</label>
        <textarea id="motivo" rows="3" maxlength="255" style="width:100%;padding:10px;border:1.5px solid var(--border);border-radius:10px;font:inherit" placeholder="Ej: El total de la foto es distinto al digitado"></textarea>
        <button class="btn btn-danger" id="btnConfRechazo" style="margin-top:8px">Confirmar devolución</button>
      </div>
    </div>`;
  $('chkOk').addEventListener('change', e => $('btnVerificar').disabled = !e.target.checked);
  $('btnVerificar').addEventListener('click', () => resolver('verificar'));
  $('btnRechazar').addEventListener('click', () => { $('boxRechazo').style.display = ''; $('motivo').focus(); });
  $('btnConfRechazo').addEventListener('click', () => resolver('rechazar'));
  $('btnLiberar').addEventListener('click', () => resolver('liberar'));
}

async function resolver(accion) {
  const body = { accion, idacta: actaAbierta };
  if (accion === 'rechazar') body.motivo = $('motivo').value;
  const r = await api(API, body);
  if (!r.ok) { alerta(r.mensaje || 'No se pudo completar.'); return; }
  toast(r.mensaje);
  actaAbierta = null; $('vistaRev').style.display = 'none'; $('vistaCola').style.display = '';
  cargarCola();
}
window.tomar = tomar;
