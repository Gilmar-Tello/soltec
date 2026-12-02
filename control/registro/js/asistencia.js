'use strict';

const API = 'phpbackend/asistencia_crud.php';

const state = {
  reuniones  : [],
  lideres    : [],
  filtrados  : [],
  registros  : {},
  reunion    : null,
  pagina     : 1,
  porPagina  : 15,
};

const $ = id => document.getElementById(id);

const SVG = {
  spinner    : `<svg style="width:14px;height:14px;animation:spin .8s linear infinite" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2a10 10 0 0 1 10 10" opacity=".9"/><path d="M12 2a10 10 0 0 0-10 10" opacity=".3"/></svg>`,
  save       : `<svg style="width:14px;height:14px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>`,
  check      : `<svg style="width:13px;height:13px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>`,
  checkCircle: `<svg style="width:13px;height:13px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="9 12 11 14 15 10"/></svg>`,
  xCircle    : `<svg style="width:13px;height:13px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>`,
  note       : `<svg style="width:13px;height:13px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><line x1="9" y1="12" x2="15" y2="12"/><line x1="9" y1="16" x2="13" y2="16"/></svg>`,
  users      : `<svg style="width:14px;height:14px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>`,
  clock      : `<svg style="width:12px;height:12px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>`,
  pin        : `<svg style="width:12px;height:12px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>`,
  excl       : `<svg style="width:14px;height:14px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><circle cx="12" cy="16" r=".5" fill="currentColor"/></svg>`,
  warn       : `<svg style="width:14px;height:14px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><circle cx="12" cy="17" r=".5" fill="currentColor"/></svg>`,
};

const DOM = {
  selectReunion    : $('selectReunion'),
  inputBuscarLider : $('inputBuscarLider'),
  boxBuscarLider   : $('boxBuscarLider'),
  filtroAsistio    : $('filtroAsistio'),
  reunionBanner    : $('reunionBanner'),
  panelTabla       : $('panelTabla'),
  panelVacio       : $('panelVacio'),
  tablaBody        : $('tablaBody'),
  totalLideres     : $('totalLideres'),
  pagInfo          : $('pagInfo'),
  pagBtns          : $('pagBtns'),
  alertBox         : $('alertBox'),
  toast            : $('toast'),
  btnGuardar       : $('btnGuardarAsistencia'),
  ribTitulo        : $('ribTitulo'),
  ribFecha         : $('ribFecha'),
  ribLugar         : $('ribLugar'),
  ribEstado        : $('ribEstado'),
  statTotal        : $('statTotal'),
  statSi           : $('statSi'),
  statNo           : $('statNo'),
  statJust         : $('statJust'),
  progFill         : $('progFill'),
  progPct          : $('progPct'),
  btnExportPDF     : $('btnExportPDF'),
  btnExportExcel   : $('btnExportExcel'),
};

const ESTADO_LABELS = {
  programada: 'Programada',
  realizada : 'Realizada',
  cancelada : 'Cancelada',
};

const ASISTIO_LABEL = {
  si          : 'ASISTIÓ',
  no          : 'NO ASISTIÓ',
  justificado : 'JUSTIFICADO',
};

document.addEventListener('DOMContentLoaded', () => {
  cargarReunionesFn();
  registrarEventos();
  inyectarSpinCSS();
});

function inyectarSpinCSS() {
  if (document.getElementById('spin-css')) return;
  const s = document.createElement('style');
  s.id = 'spin-css';
  s.textContent = '@keyframes spin{to{transform:rotate(360deg)}}';
  document.head.appendChild(s);
}

function registrarEventos() {
  $('btnMenuToggle')?.addEventListener('click', () =>
    $('sidebar').classList.toggle('open'));

  DOM.selectReunion.addEventListener('change', onSeleccionarReunion);
  DOM.inputBuscarLider.addEventListener('input', aplicarFiltros);
  DOM.filtroAsistio.addEventListener('change', aplicarFiltros);
  DOM.btnGuardar.addEventListener('click', guardarAsistencia);
  $('btnMarcarTodos').addEventListener('click', marcarTodosAsistieron);
  $('btnLimpiarTodos').addEventListener('click', limpiarTodos);
  DOM.btnExportPDF.addEventListener('click',   exportarPDF);
  DOM.btnExportExcel.addEventListener('click', exportarExcel);
}

/* ── API ─────────────────────────────────────────────────── */
async function apiFetch(body) {
  try {
    const r = await fetch(API, {
      method : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body   : JSON.stringify(body),
    });
    return await r.json();
  } catch {
    return { ok: false, mensaje: 'Error de conexión.' };
  }
}

/* ── CARGA DE REUNIONES ──────────────────────────────────── */
async function cargarReunionesFn() {
  DOM.selectReunion.innerHTML = '<option value="">— Cargando... —</option>';
  const resp = await apiFetch({ accion: 'listarReunionesFn' });
  if (!resp.ok) {
    DOM.selectReunion.innerHTML = '<option value="">— Error al cargar reuniones —</option>';
    return;
  }
  state.reuniones = resp.datos ?? [];
  DOM.selectReunion.innerHTML = '<option value="">— Seleccione una reunión —</option>';
  state.reuniones.forEach(r => {
    const dt    = new Date(r.fecha_reunion);
    const fecha = isNaN(dt) ? '' : ` · ${dt.toLocaleDateString('es-GT', { day:'2-digit', month:'short', year:'numeric' })}`;
    DOM.selectReunion.innerHTML +=
      `<option value="${r.idreunion}">${r.titulo}${fecha} [${r.estado}]</option>`;
  });
}

/* ── SELECCIONAR REUNIÓN ─────────────────────────────────── */
async function onSeleccionarReunion() {
  const id = DOM.selectReunion.value;
  if (!id) { mostrarEstadoVacio(); return; }

  state.reunion = state.reuniones.find(r => r.idreunion == id) ?? null;
  actualizarBanner();

  DOM.tablaBody.innerHTML = `
    <tr><td colspan="5" class="loading-row">
      ${SVG.spinner} Cargando líderes...
    </td></tr>`;
  DOM.panelVacio.style.display     = 'none';
  DOM.panelTabla.style.display     = 'block';
  DOM.reunionBanner.style.display  = 'block';
  DOM.boxBuscarLider.style.display = 'block';
  DOM.filtroAsistio.style.display  = 'block';
  DOM.btnGuardar.style.display     = 'inline-flex';

  const resp = await apiFetch({ accion: 'cargarAsistencia', idreunion: id });
  if (!resp.ok) {
    DOM.tablaBody.innerHTML = `
      <tr><td colspan="5" class="loading-row">
        ${SVG.excl} ${resp.mensaje}
      </td></tr>`;
    return;
  }

  state.lideres = resp.datos ?? [];
  state.registros = {};
  state.lideres.forEach(l => {
    state.registros[l.idlider] = {
      asistio    : l.asistio    ?? null,
      observacion: l.observacion ?? '',
    };
  });

  aplicarFiltros();
}

/* ── BANNER ──────────────────────────────────────────────── */
function actualizarBanner() {
  if (!state.reunion) return;
  const r  = state.reunion;
  const dt = new Date(r.fecha_reunion);
  const fs = isNaN(dt) ? r.fecha_reunion
    : dt.toLocaleString('es-GT', { day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' });

  DOM.ribTitulo.textContent = r.titulo;
  DOM.ribFecha.innerHTML    = `${SVG.clock} ${fs}`;
  DOM.ribLugar.innerHTML    = `${SVG.pin} ${r.lugar}`;
  DOM.ribEstado.textContent = ESTADO_LABELS[r.estado] ?? r.estado;
}

/* ── FILTROS ─────────────────────────────────────────────── */
function aplicarFiltros() {
  const q   = DOM.inputBuscarLider.value.toLowerCase().trim();
  const fil = DOM.filtroAsistio.value;

  state.filtrados = state.lideres.filter(l => {
    const reg    = state.registros[l.idlider];
    const matchQ = !q || l.nombre_completo.toLowerCase().includes(q)
                       || (l.comunidad ?? '').toLowerCase().includes(q);
    let matchF = true;
    if (fil === 'pendiente') matchF = reg.asistio === null;
    else if (fil)            matchF = reg.asistio === fil;
    return matchQ && matchF;
  });

  state.pagina = 1;
  renderTabla();
  actualizarStats();
}

/* ── RENDER TABLA ────────────────────────────────────────── */
function renderTabla() {
  const total  = state.filtrados.length;
  const totPag = Math.max(1, Math.ceil(total / state.porPagina));
  const inicio = (state.pagina - 1) * state.porPagina;
  const fin    = inicio + state.porPagina;
  const data   = state.filtrados.slice(inicio, fin);

  DOM.totalLideres.textContent = state.lideres.length;

  if (!data.length) {
    DOM.tablaBody.innerHTML = `
      <tr><td colspan="5" class="loading-row">
        ${SVG.users}&nbsp; No hay líderes registrados.
      </td></tr>`;
  } else {
    DOM.tablaBody.innerHTML = data.map((l, i) => {
      const reg     = state.registros[l.idlider];
      const asistio = reg.asistio;
      const obs     = (reg.observacion ?? '').replace(/"/g, '&quot;');
      const inics   = iniciales(l.nombre_completo);
      const com     = l.comunidad ?? '—';

      const bSi   = `asist-btn${asistio === 'si'          ? ' act-si'   : ''}`;
      const bNo   = `asist-btn${asistio === 'no'          ? ' act-no'   : ''}`;
      const bJust = `asist-btn${asistio === 'justificado' ? ' act-just' : ''}`;

      return `
        <tr id="fila-${l.idlider}">
          <td style="color:var(--muted);font-size:12px">${inicio + i + 1}</td>
          <td>
            <div class="lid-cell">
              <div class="lid-avatar">${inics}</div>
              <div>
                <div class="lid-name">${l.nombre_completo}</div>
                <div class="lid-com">${SVG.pin} ${com}</div>
              </div>
            </div>
          </td>
          <td style="font-size:13px;color:var(--muted)">${com}</td>
          <td>
            <div class="asist-btns">
              <button class="${bSi}"   onclick="setAsistio(${l.idlider},'si')">
                ${SVG.checkCircle}<span>Asistió</span>
              </button>
              <button class="${bNo}"   onclick="setAsistio(${l.idlider},'no')">
                ${SVG.xCircle}<span>No asistió</span>
              </button>
              <button class="${bJust}" onclick="setAsistio(${l.idlider},'justificado')">
                ${SVG.note}<span>Justificado</span>
              </button>
            </div>
          </td>
          <td>
            <input type="text" class="obs-input" value="${obs}"
              placeholder="Observación opcional..."
              maxlength="255"
              onchange="setObservacion(${l.idlider}, this.value)">
          </td>
        </tr>`;
    }).join('');
  }

  DOM.pagInfo.textContent = total > 0
    ? `Mostrando ${inicio + 1}–${Math.min(fin, total)} de ${total}`
    : 'Sin resultados';

  let html = `<button class="pag-btn" ${state.pagina === 1 ? 'disabled' : ''}
    onclick="irPagina(${state.pagina - 1})">‹</button>`;
  for (let p = 1; p <= totPag; p++) {
    if (totPag > 6 && Math.abs(p - state.pagina) > 2 && p !== 1 && p !== totPag) {
      if (p === 2 || p === totPag - 1) html += `<button class="pag-btn" disabled>…</button>`;
      continue;
    }
    html += `<button class="pag-btn ${p === state.pagina ? 'active' : ''}"
      onclick="irPagina(${p})">${p}</button>`;
  }
  html += `<button class="pag-btn" ${state.pagina === totPag ? 'disabled' : ''}
    onclick="irPagina(${state.pagina + 1})">›</button>`;
  DOM.pagBtns.innerHTML = html;
}

function irPagina(p) { state.pagina = p; renderTabla(); }

/* ── ACCIONES POR FILA ───────────────────────────────────── */
function setAsistio(idlider, valor) {
  if (!state.registros[idlider]) return;
  state.registros[idlider].asistio = state.registros[idlider].asistio === valor ? null : valor;
  actualizarFilaBotones(idlider);
  actualizarStats();
}

function setObservacion(idlider, val) {
  if (state.registros[idlider]) state.registros[idlider].observacion = val;
}

function actualizarFilaBotones(idlider) {
  const fila = $(`fila-${idlider}`);
  if (!fila) return;
  const asistio = state.registros[idlider].asistio;
  const btns    = fila.querySelectorAll('.asist-btn');
  const vals    = ['si', 'no', 'justificado'];
  const clases  = ['act-si', 'act-no', 'act-just'];
  btns.forEach((btn, idx) => {
    btn.className = `asist-btn${asistio === vals[idx] ? ` ${clases[idx]}` : ''}`;
  });
}

function marcarTodosAsistieron() {
  state.lideres.forEach(l => state.registros[l.idlider].asistio = 'si');
  renderTabla();
  actualizarStats();
}

function limpiarTodos() {
  state.lideres.forEach(l => state.registros[l.idlider].asistio = null);
  renderTabla();
  actualizarStats();
}

/* ── STATS ───────────────────────────────────────────────── */
function actualizarStats() {
  const vals  = Object.values(state.registros);
  const total = vals.length;
  const si    = vals.filter(r => r.asistio === 'si').length;
  const no    = vals.filter(r => r.asistio === 'no').length;
  const just  = vals.filter(r => r.asistio === 'justificado').length;
  const reg   = si + no + just;
  const pct   = total > 0 ? Math.round((reg / total) * 100) : 0;

  DOM.statTotal.textContent = total;
  DOM.statSi.textContent    = si;
  DOM.statNo.textContent    = no;
  DOM.statJust.textContent  = just;
  DOM.progFill.style.width  = `${pct}%`;
  DOM.progPct.textContent   = `${pct}% registrado (${reg}/${total})`;
}

/* ── GUARDAR ─────────────────────────────────────────────── */
async function guardarAsistencia() {
  if (!state.reunion) { mostrarAlerta('Seleccione una reunión primero.', 'warn'); return; }

  const registros = state.lideres
    .filter(l => state.registros[l.idlider].asistio !== null)
    .map(l => ({
      idlider    : l.idlider,
      asistio    : state.registros[l.idlider].asistio,
      observacion: state.registros[l.idlider].observacion,
    }));

  if (!registros.length) {
    mostrarAlerta('No hay asistencia registrada. Marque al menos un líder.', 'warn');
    return;
  }

  const btn = DOM.btnGuardar;
  btn.disabled = true;
  btn.innerHTML = `${SVG.spinner} Guardando...`;

  const resp = await apiFetch({
    accion    : 'guardarAsistencia',
    idreunion : state.reunion.idreunion,
    registros,
  });

  btn.disabled = false;
  btn.innerHTML = `${SVG.save} Guardar Asistencia`;

  if (resp.ok) {
    mostrarToast(`✅ Asistencia guardada — ${registros.length} registros`);
    const fresh = await apiFetch({ accion: 'cargarAsistencia', idreunion: state.reunion.idreunion });
    if (fresh.ok) {
      state.lideres = fresh.datos ?? [];
      state.lideres.forEach(l => {
        state.registros[l.idlider] = {
          asistio    : l.asistio    ?? null,
          observacion: l.observacion ?? '',
        };
      });
      aplicarFiltros();
    }
  } else {
    mostrarAlerta(resp.mensaje || 'Error al guardar.', 'error');
  }
}

/* ════════════════════════════════════════════════════════
   EXPORTACIÓN
════════════════════════════════════════════════════════ */
function datosParaExportar() {
  if (!state.reunion) return null;
  const r  = state.reunion;
  const dt = new Date(r.fecha_reunion);
  const fechaStr = isNaN(dt) ? r.fecha_reunion
    : dt.toLocaleString('es-GT', { day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' });

  const filas = state.lideres.map((l, i) => {
    const reg = state.registros[l.idlider];
    return {
      n          : i + 1,
      nombre     : l.nombre_completo,
      comunidad  : l.comunidad  ?? '—',
      asistio    : reg.asistio ? (ASISTIO_LABEL[reg.asistio] ?? reg.asistio) : 'SIN REGISTRAR',
      observacion: reg.observacion ?? '',
    };
  });

  return { reunion: r, fechaStr, filas };
}

/* ── EXPORTAR PDF ────────────────────────────────────────── */
function exportarPDF() {
  const exp = datosParaExportar();
  if (!exp) { mostrarAlerta('Seleccione una reunión primero.', 'warn'); return; }
  if (!exp.filas.length) { mostrarAlerta('No hay líderes para exportar.', 'warn'); return; }

  const { jsPDF } = window.jspdf;
  const doc = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'letter' });
  const PW  = doc.internal.pageSize.getWidth();

  doc.setFillColor(76, 29, 149);
  doc.rect(0, 0, PW, 28, 'F');
  doc.setTextColor(255, 255, 255);
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(16);
  doc.text('POLÍTICA — Sistema de Registro', PW / 2, 11, { align: 'center' });
  doc.setFontSize(11);
  doc.text('Reporte de Asistencia', PW / 2, 19, { align: 'center' });

  doc.setTextColor(40, 40, 40);
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(12);
  doc.text(exp.reunion.titulo, 14, 38);
  doc.setFont('helvetica', 'normal');
  doc.setFontSize(9);
  doc.setTextColor(100, 100, 100);
  doc.text(`Fecha: ${exp.fechaStr}`, 14, 45);
  doc.text(`Lugar: ${exp.reunion.lugar}`, 14, 50);
  doc.text(`Estado: ${ESTADO_LABELS[exp.reunion.estado] ?? exp.reunion.estado}`, 14, 55);

  const vals = Object.values(state.registros);
  const si   = vals.filter(r => r.asistio === 'si').length;
  const no   = vals.filter(r => r.asistio === 'no').length;
  const just = vals.filter(r => r.asistio === 'justificado').length;
  const pend = vals.filter(r => r.asistio === null).length;

  doc.setFont('helvetica', 'bold');
  doc.setFontSize(9);
  doc.setTextColor(40, 40, 40);
  doc.text(
    `Total: ${vals.length}   Asistieron: ${si}   No asistieron: ${no}   Justificados: ${just}   Sin registrar: ${pend}`,
    PW - 14, 55, { align: 'right' }
  );

  doc.setDrawColor(220, 220, 230);
  doc.line(14, 59, PW - 14, 59);

  doc.autoTable({
    startY     : 63,
    head       : [['#', 'Nombre del Líder', 'Comunidad', 'Asistencia', 'Observación']],
    body       : exp.filas.map(f => [f.n, f.nombre, f.comunidad, f.asistio, f.observacion]),
    styles     : { fontSize: 8, cellPadding: 3, font: 'helvetica' },
    headStyles : { fillColor: [27, 38, 59], textColor: 255, fontStyle: 'bold', halign: 'center' },
    columnStyles: {
      0: { halign: 'center', cellWidth: 10 },
      1: { cellWidth: 60 },
      2: { cellWidth: 35 },
      3: { halign: 'center', cellWidth: 28 },
      4: { cellWidth: 'auto' },
    },
    alternateRowStyles: { fillColor: [248, 245, 255] },
    didDrawCell: (data) => {
      if (data.section === 'body' && data.column.index === 3) {
        const val = data.cell.raw;
        let color;
        if (val === 'ASISTIÓ')      color = [220, 252, 231];
        else if (val === 'NO ASISTIÓ') color = [254, 226, 226];
        else if (val === 'JUSTIFICADO') color = [254, 243, 199];
        else color = [240, 240, 240];
        doc.setFillColor(...color);
        doc.rect(data.cell.x, data.cell.y, data.cell.width, data.cell.height, 'F');
        doc.setTextColor(40, 40, 40);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(7.5);
        doc.text(val, data.cell.x + data.cell.width / 2,
          data.cell.y + data.cell.height / 2 + 1, { align: 'center' });
      }
    },
    didDrawPage: (data) => {
      const pageH = doc.internal.pageSize.getHeight();
      doc.setFontSize(7.5);
      doc.setTextColor(160, 160, 160);
      doc.setFont('helvetica', 'normal');
      doc.text(
        `Generado el ${new Date().toLocaleString('es-GT')}  ·  POLÍTICA Sistema de Registro`,
        PW / 2, pageH - 6, { align: 'center' }
      );
      doc.text(`Página ${data.pageNumber}`, PW - 14, pageH - 6, { align: 'right' });
    },
  });

  doc.save(`asistencia_${exp.reunion.titulo.replace(/\s+/g, '_')}.pdf`);
  mostrarToast('📄 PDF exportado correctamente');
}

/* ── EXPORTAR EXCEL ──────────────────────────────────────── */
function exportarExcel() {
  const exp = datosParaExportar();
  if (!exp) { mostrarAlerta('Seleccione una reunión primero.', 'warn'); return; }
  if (!exp.filas.length) { mostrarAlerta('No hay líderes para exportar.', 'warn'); return; }

  const wb = XLSX.utils.book_new();
  const vals = Object.values(state.registros);
  const si   = vals.filter(r => r.asistio === 'si').length;
  const no   = vals.filter(r => r.asistio === 'no').length;
  const just = vals.filter(r => r.asistio === 'justificado').length;
  const pend = vals.filter(r => r.asistio === null).length;

  const datos = [
    ['POLÍTICA — Sistema de Registro'],
    ['Reporte de Asistencia'],
    [],
    ['Reunión:', exp.reunion.titulo],
    ['Fecha:'  , exp.fechaStr],
    ['Lugar:'  , exp.reunion.lugar],
    ['Estado:' , ESTADO_LABELS[exp.reunion.estado] ?? exp.reunion.estado],
    [],
    ['Resumen'],
    ['Total líderes', vals.length],
    ['Asistieron'   , si],
    ['No asistieron', no],
    ['Justificados' , just],
    ['Sin registrar', pend],
    [],
    ['#', 'Nombre del Líder', 'Comunidad', 'Asistencia', 'Observación'],
    ...exp.filas.map(f => [f.n, f.nombre, f.comunidad, f.asistio, f.observacion]),
  ];

  const ws = XLSX.utils.aoa_to_sheet(datos);
  ws['!cols'] = [{ wch:5 }, { wch:40 }, { wch:25 }, { wch:18 }, { wch:35 }];
  XLSX.utils.book_append_sheet(wb, ws, 'Asistencia');
  XLSX.writeFile(wb, `asistencia_${exp.reunion.titulo.replace(/\s+/g, '_')}.xlsx`);
  mostrarToast('📊 Excel exportado correctamente');
}

/* ── HELPERS ─────────────────────────────────────────────── */
function mostrarEstadoVacio() {
  DOM.reunionBanner.style.display  = 'none';
  DOM.panelTabla.style.display     = 'none';
  DOM.panelVacio.style.display     = 'block';
  DOM.boxBuscarLider.style.display = 'none';
  DOM.filtroAsistio.style.display  = 'none';
  DOM.btnGuardar.style.display     = 'none';
  state.lideres   = [];
  state.registros = {};
  state.reunion   = null;
}

function iniciales(nombre) {
  const partes = (nombre ?? '').trim().split(' ').filter(Boolean);
  return ((partes[0]?.[0] ?? '') + (partes[1]?.[0] ?? '')).toUpperCase() || '?';
}

let toastTimer = null;
function mostrarToast(msg) {
  DOM.toast.innerHTML = `${SVG.check} ${msg}`;
  DOM.toast.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => DOM.toast.classList.remove('show'), 3500);
}

function mostrarAlerta(msg, tipo = 'error') {
  const ico = tipo === 'warn' ? SVG.warn : SVG.excl;
  DOM.alertBox.className     = `alert-box ${tipo}`;
  DOM.alertBox.innerHTML     = `${ico} ${msg}`;
  DOM.alertBox.style.display = 'flex';
  setTimeout(() => DOM.alertBox.style.display = 'none', 5000);
}