/* ============================================================
   POLÍTICA — js/informes.js
   ============================================================ */
const API = 'phpbackend/informes_crud.php';
const charts = {};

const P = {
  purples: ['#0d1b2a','#1b263b','#2563eb','#2563eb','#4db8ff','#4db8ff','#dbe3ee'],
  mixed  : ['#1b263b','#4db8ff','#2563eb','#1b4bc0','#4db8ff','#22D3EE','#0d1b2a'],
};
Chart.defaults.font.family = "'Segoe UI', system-ui, sans-serif";
Chart.defaults.font.size   = 12;

// ── FILTROS ──────────────────────────────────────────────
function getFiltros() {
  return {
    idcampania  : document.getElementById('filCampania').value,
    idcomunidad : document.getElementById('filComunidad').value,
    desde       : document.getElementById('filDesde').value,
    hasta       : document.getElementById('filHasta').value,
  };
}

async function post(accion, extra = {}) {
  const res = await fetch(API, {
    method : 'POST',
    headers: { 'Content-Type': 'application/json' },
    body   : JSON.stringify({ accion, ...getFiltros(), ...extra }),
  });
  const json = await res.json();
  if (!json.ok) throw new Error(json.mensaje || json.message || 'Error desconocido');
  return json.datos ?? json.data ?? {};
}

// ── CARGAR SELECTS ────────────────────────────────────────
async function cargarFiltros() {
  const data = await post('filtros');
  const selC = document.getElementById('filCampania');
  const selCo = document.getElementById('filComunidad');
  data.campanias.forEach(c => {
    selC.insertAdjacentHTML('beforeend', `<option value="${c.idcampania}">${c.nombre}</option>`);
  });
  data.comunidades.forEach(c => {
    selCo.insertAdjacentHTML('beforeend', `<option value="${c.idcomunidad}">${c.nombre}</option>`);
  });
}

// ── RESUMEN ───────────────────────────────────────────────
async function cargarResumen() {
  const d = await post('resumen');
  document.getElementById('statLideres').textContent  = d.lideres;
  document.getElementById('statSimp').textContent     = d.simp;
  document.getElementById('statReuniones').textContent = d.reuniones;
  document.getElementById('statSinEmp').textContent   = d.sin_emp;
}

// ── HELPERS CHART ─────────────────────────────────────────
function destroyChart(id) { if (charts[id]) { charts[id].destroy(); delete charts[id]; } }

function barH(id, labels, valores) {
  destroyChart(id);
  charts[id] = new Chart(document.getElementById(id), {
    type: 'bar',
    data: {
      labels,
      datasets: [{ label: 'Líderes', data: valores, backgroundColor: P.purples, borderRadius: 6 }],
    },
    options: {
      indexAxis: 'y',
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { color: 'rgba(0,0,0,.04)' }, ticks: { color: '#5b6779' } },
        y: { grid: { color: 'rgba(0,0,0,.04)' }, ticks: { color: '#5b6779' } },
      },
    },
  });
}

function doughnut(id, labels, valores, colors) {
  destroyChart(id);
  charts[id] = new Chart(document.getElementById(id), {
    type: 'doughnut',
    data: {
      labels,
      datasets: [{ data: valores, backgroundColor: colors, borderWidth: 0, hoverOffset: 6 }],
    },
    options: {
      responsive: true, maintainAspectRatio: false, cutout: '62%',
      plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 12, font: { size: 11 } } } },
    },
  });
}

function barV(id, labels, valores, colors) {
  destroyChart(id);
  charts[id] = new Chart(document.getElementById(id), {
    type: 'bar',
    data: {
      labels,
      datasets: [{ data: valores, backgroundColor: colors, borderRadius: 8 }],
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { color: 'rgba(0,0,0,.04)' } },
        y: { grid: { color: 'rgba(0,0,0,.04)' }, beginAtZero: true },
      },
    },
  });
}

// ── GRÁFICAS ──────────────────────────────────────────────
async function cargarComunidad() {
  const rows = await post('por_comunidad');
  barH('chartComunidad', rows.map(r => r.nombre), rows.map(r => +r.total));
  document.getElementById('badgeComunidad').textContent = rows.length + ' comunidades';
}

async function cargarCampania() {
  const rows = await post('por_campania');
  doughnut('chartCampania', rows.map(r => r.nombre), rows.map(r => +r.total),
    ['#0d1b2a','#4db8ff','#2563eb','#F59E0B','#16A34A']);
  document.getElementById('badgeCampania').textContent = rows.length + ' campañas';
}

async function cargarTipo() {
  const rows = await post('por_tipo');
  doughnut('chartTipo', rows.map(r => r.nombre), rows.map(r => +r.total), P.mixed);
}

async function cargarEmpadronamiento() {
  const d = await post('empadronamiento');
  doughnut('chartEmp',
    ['Empadronados', 'Sin Empadronar'],
    [d.si, d.no],
    ['#16A34A','#DC2626']);
}

async function cargarAsistencia() {
  const d = await post('asistencia');
  barV('chartAsistencia',
    ['Asistió', 'No Asistió', 'Justificado'],
    [d.si, d.no, d.justificado],
    ['#16A34A','#DC2626','#D97706']);
}

// ── TOP LÍDERES ───────────────────────────────────────────
async function cargarTopLideres() {
  const rows = await post('top_lideres');
  const cols = ['gold','silver','bronze','',''];
  document.getElementById('rankList').innerHTML = rows.length
    ? rows.map((l, i) => `
        <div class="rank-item">
          <div class="rank-num ${cols[i]||''}">${i+1}</div>
          <div class="rank-info">
            <div class="rank-name">${l.nombre}</div>
            <div class="rank-sub"><i class="fa fa-map-pin" style="color:var(--cyan);font-size:10px"></i> ${l.comunidad}</div>
          </div>
          <div class="rank-count">${l.total}</div>
        </div>`).join('')
    : '<p style="color:var(--muted);font-size:13px;padding:10px">Sin datos con los filtros aplicados.</p>';
}

// ── TRABAJOS ──────────────────────────────────────────────
async function cargarTrabajos() {
  const rows = await post('por_trabajo');
  const max = rows[0]?.total || 1;
  const colores = ['#0d1b2a','#1b263b','#2563eb','#2563eb','#4db8ff','#4db8ff','#dbe3ee','#dbe9fb'];
  document.getElementById('trabajosBars').innerHTML = rows.length
    ? rows.map((t, i) => `
        <div class="prog-item">
          <div class="prog-label"><span>${t.nombre}</span><span>${t.total}</span></div>
          <div class="prog-bar">
            <div class="prog-fill" style="width:${Math.round(t.total/max*100)}%;background:${colores[i]}"></div>
          </div>
        </div>`).join('')
    : '<p style="color:var(--muted);font-size:13px">Sin datos.</p>';
}

// ── REUNIONES ─────────────────────────────────────────────
async function cargarReuniones() {
  const rows = await post('reuniones');
  const badges = { realizada:'b-green', programada:'b-cyan', cancelada:'b-red' };
  document.getElementById('tablaReuniones').innerHTML = rows.length
    ? rows.map((r, i) => {
        const pct = r.citados > 0 ? Math.round(r.asistieron / r.citados * 100) : 0;
        const fecha = new Date(r.fecha_reunion).toLocaleDateString('es-GT');
        return `<tr>
          <td style="color:var(--muted);font-size:12px">${i+1}</td>
          <td style="font-weight:600">${r.titulo}</td>
          <td style="font-size:12.5px;color:var(--muted)">
            <i class="fa fa-map-pin" style="color:var(--cyan);margin-right:4px"></i>${r.lugar}
          </td>
          <td style="font-size:12.5px">${fecha}</td>
          <td style="text-align:center;font-weight:700">${r.citados}</td>
          <td>
            ${r.estado === 'realizada'
              ? `<span style="font-weight:700;color:var(--success)">${r.asistieron}</span>
                 <span style="font-size:11px;color:var(--muted);margin-left:4px">(${pct}%)</span>`
              : '—'}
          </td>
          <td><span class="badge ${badges[r.estado]||'b-gray'}">${r.estado.charAt(0).toUpperCase()+r.estado.slice(1)}</span></td>
        </tr>`;
      }).join('')
    : '<tr><td colspan="7" style="text-align:center;color:var(--muted);padding:20px">Sin reuniones con los filtros aplicados.</td></tr>';
}

// ── ÚLTIMOS LÍDERES ───────────────────────────────────────
async function cargarUltimosLideres() {
  const rows = await post('ultimos_lideres');
  document.getElementById('tablaLideres').innerHTML = rows.length
    ? rows.map((l, i) => {
        const ini = l.nombre.split(' ').slice(0,2).map(p => p[0]).join('').toUpperCase();
        const fecha = new Date(l.fecha_registro).toLocaleDateString('es-GT');
        return `<tr>
          <td style="color:var(--muted);font-size:12px">${i+1}</td>
          <td><div class="u-cell"><div class="u-av">${ini}</div><span style="font-weight:600">${l.nombre}</span></div></td>
          <td><span class="badge b-purple" style="font-size:11px">${l.comunidad}</span></td>
          <td><span class="badge b-cyan">${l.tipo}</span></td>
          <td style="font-size:12px;color:var(--muted)">${l.campania}</td>
          <td>${l.empadronado==='si'
            ? '<span class="badge b-green">✓ Sí</span>'
            : '<span class="badge b-red">✗ No</span>'}</td>
          <td style="font-size:12px;color:var(--muted)">${fecha}</td>
        </tr>`;
      }).join('')
    : '<tr><td colspan="7" style="text-align:center;color:var(--muted);padding:20px">Sin registros.</td></tr>';
}

// ── ACTUALIZAR TODO ───────────────────────────────────────
async function actualizarTodo() {
  const btn = document.getElementById('btnActualizar');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Cargando...';
  try {
    await Promise.all([
      cargarResumen(),
      cargarComunidad(),
      cargarCampania(),
      cargarTipo(),
      cargarEmpadronamiento(),
      cargarAsistencia(),
      cargarTopLideres(),
      cargarTrabajos(),
      cargarReuniones(),
      cargarUltimosLideres(),
    ]);
  } catch (e) {
    console.error(e);
  } finally {
    btn.disabled = false;
    btn.innerHTML = '<i class="fa fa-arrows-rotate"></i> Actualizar';
  }
}

// ── INIT ──────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', async () => {
  await cargarFiltros();
  await actualizarTodo();
  document.getElementById('btnActualizar').addEventListener('click', actualizarTodo);
});