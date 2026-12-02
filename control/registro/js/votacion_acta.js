'use strict';
const API = 'phpbackend/votacion_acta_crud.php';
let D = null;           // datos de la mesa abierta
let fotoLista = false;  // ya hay foto guardada

document.addEventListener('DOMContentLoaded', cargarLista);

async function cargarLista() {
  $('vistaActa').style.display = 'none'; $('vistaLista').style.display = '';
  const r = await api(API, { accion: 'misMesas' });
  if (!r.ok) { alerta(r.mensaje || 'No se pudieron cargar las mesas.'); return; }
  const m = r.datos ?? [];
  $('listaMesas').innerHTML = m.length ? m.map(x => `
    <button class="mesa-card" onclick="abrir(${x.idmesa})">
      <b>Mesa ${x.numero}</b><small>${esc(x.centro)}</small>${badge(x.acta_estado || 'sin_acta')}
      ${x.acta_estado === 'rechazada' ? '<div style="color:#b42318;font-size:12px;margin-top:6px">Devuelta: corregir</div>' : ''}
    </button>`).join('') : '<div class="loading-row">Aún no tiene mesas asignadas. Pida al administrador que lo asigne a una mesa.</div>';
}

async function abrir(id) {
  const r = await api(API, { accion: 'obtener', idmesa: id });
  if (!r.ok) { alerta(r.mensaje || 'No se pudo abrir la mesa.'); return; }
  D = r.datos; fotoLista = !!D.acta?.tiene_foto;
  const est = D.acta?.estado || 'sin_acta';
  const bloqueada = !['sin_acta', 'borrador', 'rechazada'].includes(est);
  const v = D.votos || {};
  $('vistaLista').style.display = 'none';
  const cont = $('vistaActa'); cont.style.display = '';
  cont.innerHTML = `
    <div class="v-panel">
      <button class="btn btn-outline" onclick="cargarLista()">‹ Volver a mis mesas</button>
      <h3 style="margin-top:14px">Mesa ${D.mesa.numero} — ${esc(D.mesa.centro)} ${badge(est)}</h3>
      <div style="color:var(--muted);font-size:13px">${esc(D.mesa.comunidad || '')}${D.mesa.electores ? ' · Electores: ' + fmt(D.mesa.electores) : ''}</div>
      ${est === 'rechazada' ? `<div class="v-rech" style="margin-top:12px"><b>El verificador devolvió el acta:</b> ${esc(D.acta.motivo_rechazo || '')}</div>` : ''}
      ${bloqueada ? '<div class="v-aviso">Esta acta ya fue enviada. Solo se puede modificar si el verificador la devuelve.</div>' : ''}
      <div style="margin-top:10px">
        ${D.candidatos.map(c => `
          <div class="cand-row"><div class="cand-chip" style="background:${esc(c.color)}"></div>
            <div class="cand-info"><b>${esc(c.candidato)}</b><span>${esc(c.organizacion)}</span></div>
            <input class="num-in" type="number" inputmode="numeric" min="0" id="v-${c.id}" value="${v[c.id] ?? ''}" placeholder="0" ${bloqueada ? 'disabled' : ''}>
          </div>`).join('')}
        <div class="cand-row"><div class="cand-chip" style="background:#9aa7b8"></div><div class="cand-info"><b>Votos nulos</b></div>
          <input class="num-in" type="number" inputmode="numeric" min="0" id="v-nulos" value="${D.acta?.nulos || ''}" placeholder="0" ${bloqueada ? 'disabled' : ''}></div>
        <div class="cand-row"><div class="cand-chip" style="background:#cbd5e1"></div><div class="cand-info"><b>Votos en blanco</b></div>
          <input class="num-in" type="number" inputmode="numeric" min="0" id="v-blancos" value="${D.acta?.blancos || ''}" placeholder="0" ${bloqueada ? 'disabled' : ''}></div>
      </div>
      <div class="v-total"><span>Total de papeletas contadas</span><b id="totalVotos">0</b></div>
      <div id="avisoTotal"></div>
      <div style="margin-top:18px"><b style="font-size:14px">Foto del acta</b>
        ${bloqueada ? '' : `<div class="field-hint" style="margin:4px 0 8px">Tome una foto clara del acta firmada. Se guarda al elegirla.</div>
        <input type="file" id="fotoInput" accept="image/*">`}
        <div id="fotoEstado" style="font-size:13px;margin-top:6px"></div>
        <img id="fotoPrev" class="v-fotoprev" style="display:none" alt="Foto del acta">
      </div>
      ${bloqueada ? '' : `<div class="v-acciones">
        <button class="btn btn-outline" id="btnBorrador">Guardar borrador</button>
        <button class="btn btn-primary" id="btnEnviar">Enviar a verificación</button></div>`}
    </div>`;
  cont.querySelectorAll('.num-in').forEach(i => i.addEventListener('input', recalcular));
  recalcular();
  if (fotoLista && D.acta?.idacta) mostrarFoto(`phpbackend/votacion_foto.php?idacta=${D.acta.idacta}&t=${Date.now()}`);
  $('fotoInput')?.addEventListener('change', subirFoto);
  $('btnBorrador')?.addEventListener('click', () => guardar(false));
  $('btnEnviar')?.addEventListener('click', () => guardar(true));
}

function valores() {
  const votos = {};
  D.candidatos.forEach(c => votos[c.id] = parseInt($('v-' + c.id).value || '0', 10) || 0);
  return { votos, nulos: parseInt($('v-nulos').value || '0', 10) || 0, blancos: parseInt($('v-blancos').value || '0', 10) || 0 };
}
function total() { const v = valores(); return Object.values(v.votos).reduce((a, b) => a + b, 0) + v.nulos + v.blancos; }
function recalcular() {
  const t = total(); $('totalVotos').textContent = fmt(t);
  const e = D.mesa.electores;
  $('avisoTotal').innerHTML = e && t > e ? `<div class="v-aviso">El total (${fmt(t)}) supera los electores registrados de la mesa (${fmt(e)}). Revise los números.</div>` : '';
}

function mostrarFoto(src) { const i = $('fotoPrev'); i.src = src; i.style.display = 'block'; $('fotoEstado').textContent = 'Foto guardada.'; $('fotoEstado').style.color = '#14703a'; }

/* Lee la foto SIN usar blob: (la política de seguridad del sitio no lo permite en <img>).
   1) createImageBitmap  2) FileReader + data: URL como alternativa. */
async function cargarBitmap(file) {
  if (window.createImageBitmap) {
    try { return await createImageBitmap(file); } catch (_) { /* probar alternativa */ }
  }
  const url = await new Promise((ok, no) => { const f = new FileReader(); f.onload = () => ok(f.result); f.onerror = () => no(new Error('lectura')); f.readAsDataURL(file); });
  return await new Promise((ok, no) => { const i = new Image(); i.onload = () => ok(i); i.onerror = () => no(new Error('imagen')); i.src = url; });
}
async function aDataURL(file) {
  const img = await cargarBitmap(file);
  const w0 = img.width, h0 = img.height, M = 1600, k = Math.min(1, M / Math.max(w0, h0));
  const c = document.createElement('canvas'); c.width = Math.round(w0 * k); c.height = Math.round(h0 * k);
  c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
  if (img.close) img.close();
  return c.toDataURL('image/jpeg', 0.82);
}
async function subirFoto(e) {
  const f = e.target.files[0]; if (!f) return;
  $('fotoEstado').textContent = 'Subiendo foto…'; $('fotoEstado').style.color = 'var(--muted)';
  let data;
  try { data = await aDataURL(f); } catch { $('fotoEstado').textContent = 'No se pudo leer la imagen. Pruebe con otra foto o tómela de nuevo con la cámara.'; $('fotoEstado').style.color = '#b42318'; return; }
  const r = await api(API, { accion: 'subirFoto', idmesa: D.mesa.idmesa, imagen: data });
  if (r.ok) { fotoLista = true; mostrarFoto(data); } else { $('fotoEstado').textContent = r.mensaje || 'No se pudo subir la foto.'; $('fotoEstado').style.color = '#b42318'; }
}

async function guardar(enviar) {
  const v = valores();
  if (enviar) {
    if (!fotoLista) { alerta('Primero adjunte la foto del acta.'); return; }
    if (!confirm(`¿Enviar el acta de la mesa ${D.mesa.numero}?\nTotal contado: ${fmt(total())} papeletas.\nNo podrá modificarla después.`)) return;
  }
  const b = enviar ? $('btnEnviar') : $('btnBorrador'); b.disabled = true;
  const r = await api(API, { accion: 'guardar', idmesa: D.mesa.idmesa, votos: v.votos, nulos: v.nulos, blancos: v.blancos, enviar });
  b.disabled = false;
  if (r.ok) { toast(r.mensaje); if (enviar) cargarLista(); } else alerta(r.mensaje || 'No se pudo guardar.');
}
window.abrir = abrir; window.cargarLista = cargarLista;
