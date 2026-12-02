<?php
/* ============================================================
   POLÍTICA — phpbackend/simpatizantes_exportar.php
   Exporta simpatizantes en PDF o Excel, ordenados por líder.
   Parámetros GET:
     tipo    = pdf | excel
     idlider = (opcional) filtrar por líder
   ============================================================ */

require_once 'config.php';
iniciarSesionSegura();
if (!isset($_SESSION['idusuario']) || !revalidarUsuario()) {
    header('Location: ../../index.php');
    exit;
}
// Las exportaciones masivas contienen DPI y teléfonos: solo administradores.
if (!esAdmin()) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    die('Solo los administradores pueden exportar información.');
}
header('X-Content-Type-Options: nosniff');

$tipo    = $_GET['tipo']    ?? 'pdf';
$idLider = intval($_GET['idlider'] ?? 0);

/* ── CONSULTA ─────────────────────────────────────────────── */
try {
    $pdo = conectar();

    $where  = $idLider ? 'WHERE s.idlider = :idlider' : '';
    $params = $idLider ? [':idlider' => $idLider]    : [];

    $sql = "
        SELECT
            TRIM(CONCAT(
                l.primer_nombre, ' ',
                COALESCE(CONCAT(l.segundo_nombre,' '),''),
                l.primer_apellido, ' ',
                COALESCE(l.segundo_apellido,'')
            )) AS lider_nombre,
            COALESCE(l.alias,'') AS lider_alias,
            TRIM(CONCAT(
                s.primer_nombre, ' ',
                COALESCE(CONCAT(s.segundo_nombre,' '),''),
                COALESCE(CONCAT(s.tercer_nombre,' '),''),
                s.primer_apellido, ' ',
                COALESCE(s.segundo_apellido,'')
            )) AS nombre_completo,
            s.dpi,
            s.telefono,
            s.fecha_nacimiento,
            s.direccion_exacta,
            c.nombre  AS comunidad,
            tr.nombre AS trabajo,
            pr.nombre AS profesion,
            ca.nombre AS campania,
            s.empadronado,
            vc.nombre AS vota_en_nombre,
            s.observaciones,
            s.fecha_registro
        FROM simpatizante s
        LEFT JOIN lider     l  ON l.idlider      = s.idlider
        LEFT JOIN comunidad c  ON c.idcomunidad  = s.idcomunidad
        LEFT JOIN comunidad vc ON vc.idcomunidad = s.vota_en
        LEFT JOIN trabajo   tr ON tr.idtrabajo   = s.idtrabajo
        LEFT JOIN profesion pr ON pr.idprofesion = s.idprofesion
        LEFT JOIN campania  ca ON ca.idcampania  = s.idcampania
        $where
        ORDER BY lider_nombre ASC, s.primer_apellido ASC, s.primer_nombre ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('Error al consultar la base de datos.');
}

bitacora('exportar', 'simpatizantes', null, 'tipo=' . ($tipo === 'excel' ? 'excel' : 'pdf') . ' filas=' . count($rows));

$titulo = 'Reporte de Simpatizantes';
if ($idLider && !empty($rows)) {
    $alias  = $rows[0]['lider_alias'] ? "({$rows[0]['lider_alias']}) " : '';
    $titulo .= ' — Líder: ' . $alias . $rows[0]['lider_nombre'];
}

/* ══════════════════════════════════════════════════════════════
   EXCEL
   ══════════════════════════════════════════════════════════════ */
if ($tipo === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="simpatizantes_' . date('Ymd_Hi') . '.xls"');
    header('Cache-Control: max-age=0');
    header('Pragma: public');
    echo "\xEF\xBB\xBF"; // BOM UTF-8

    echo '<table border="1" cellpadding="4" cellspacing="0">';
    echo '<tr><th colspan="12" style="background:#1b263b;color:#fff;font-size:14pt">'
       . celdaExcel($titulo) . '</th></tr>';
    echo '<tr style="background:#2563eb;color:#fff;">
        <th>#</th>
        <th>Líder</th>
        <th>Simpatizante</th>
        <th>DPI</th>
        <th>Teléfono</th>
        <th>Comunidad</th>
        <th>Trabajo</th>
        <th>Profesión</th>
        <th>Campaña</th>
        <th>Empadronado</th>
        <th>Vota En</th>
        <th>Observaciones</th>
    </tr>';

    $i = 1;
    foreach ($rows as $r) {
        $alias = $r['lider_alias'] ? "({$r['lider_alias']}) " : '';
        $lider = celdaExcel($alias . $r['lider_nombre']);
        echo '<tr>';
        echo '<td>' . $i++ . '</td>';
        echo '<td>' . $lider . '</td>';
        echo '<td>' . celdaExcel($r['nombre_completo']) . '</td>';
        echo '<td style="mso-number-format:\'@\'">' . h($r['dpi']) . '</td>';
        echo '<td style="mso-number-format:\'@\'">' . h($r['telefono']) . '</td>';
        echo '<td>' . celdaExcel($r['comunidad']      ?? '') . '</td>';
        echo '<td>' . celdaExcel($r['trabajo']        ?? '') . '</td>';
        echo '<td>' . celdaExcel($r['profesion']      ?? '') . '</td>';
        echo '<td>' . celdaExcel($r['campania']       ?? '') . '</td>';
        echo '<td>' . ($r['empadronado'] === 'si' ? 'Sí' : 'No') . '</td>';
        echo '<td>' . celdaExcel($r['vota_en_nombre'] ?? '') . '</td>';
        echo '<td>' . celdaExcel($r['observaciones']  ?? '') . '</td>';
        echo '</tr>';
    }

    echo '</table>';
    exit;
}

/* ══════════════════════════════════════════════════════════════
   PDF  (HTML imprimible, sin dependencias externas)
   ══════════════════════════════════════════════════════════════ */
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title><?= h($titulo) ?></title>
<style>
  * { box-sizing:border-box; margin:0; padding:0; }
  body { font-family:Arial,sans-serif; font-size:10pt; color:#111; }
  h1 { font-size:13pt; color:#1b263b; margin-bottom:4px; }
  .sub { font-size:9pt; color:#555; margin-bottom:16px; }
  .lider-grupo { margin-bottom:20px; page-break-inside:avoid; }
  .lider-titulo {
    background:#1b263b; color:#fff;
    padding:5px 10px; font-size:10pt; font-weight:bold;
    border-radius:4px 4px 0 0;
    display:flex; align-items:center; gap:8px;
  }
  table { width:100%; border-collapse:collapse; font-size:8.5pt; }
  thead th {
    background:#2563eb; color:#fff;
    padding:4px 6px; text-align:left; border:1px solid #1b4bc0;
  }
  tbody td { padding:3px 6px; border:1px solid #ddd; vertical-align:top; }
  tbody tr:nth-child(even) { background:#f4f7fb; }
  .badge-si { color:#16A34A; font-weight:bold; }
  .badge-no { color:#6B7280; }
  .footer { margin-top:16px; font-size:8pt; color:#888; text-align:right; }
  @media print {
    @page { margin:15mm 12mm; size:A4 landscape; }
    .lider-grupo { page-break-inside:avoid; }
  }
</style>
</head>
<body>
<h1>📋 <?= h($titulo) ?></h1>
<div class="sub">
  Generado el <?= date('d/m/Y \a \l\a\s H:i') ?> &nbsp;|&nbsp;
  Total: <?= count($rows) ?> simpatizante<?= count($rows) !== 1 ? 's' : '' ?>
</div>

<?php
$grupos = [];
foreach ($rows as $r) {
    $alias    = $r['lider_alias'] ? "({$r['lider_alias']}) " : '';
    $key      = $alias . $r['lider_nombre'];
    $grupos[$key][] = $r;
}

$numGlobal = 1;
foreach ($grupos as $liderKey => $simps):
?>
<div class="lider-grupo">
  <div class="lider-titulo">
    👤 <?= h($liderKey) ?>
    &nbsp;&mdash;&nbsp; <?= count($simps) ?> simpatizante<?= count($simps) !== 1 ? 's' : '' ?>
  </div>
  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>Nombre Completo</th>
        <th>DPI</th>
        <th>Teléfono</th>
        <th>Comunidad</th>
        <th>Trabajo</th>
        <th>Profesión</th>
        <th>Campaña</th>
        <th>Empadronado</th>
        <th>Vota En</th>
        <th>Observaciones</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($simps as $s): ?>
      <tr>
        <td><?= $numGlobal++ ?></td>
        <td><?= h($s['nombre_completo']) ?></td>
        <td><?= h($s['dpi']) ?></td>
        <td><?= h($s['telefono']) ?></td>
        <td><?= h($s['comunidad']      ?? '—') ?></td>
        <td><?= h($s['trabajo']        ?? '—') ?></td>
        <td><?= h($s['profesion']      ?? '—') ?></td>
        <td><?= h($s['campania']       ?? '—') ?></td>
        <td class="<?= $s['empadronado'] === 'si' ? 'badge-si' : 'badge-no' ?>">
          <?= $s['empadronado'] === 'si' ? '✅ Sí' : '❌ No' ?>
        </td>
        <td><?= h($s['vota_en_nombre'] ?? '—') ?></td>
        <td><?= h($s['observaciones']  ?? '') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endforeach; ?>

<div class="footer">Sistema POLÍTICA &mdash; Reporte generado automáticamente</div>

<script>
  window.onload = () => window.print();
</script>
</body>
</html>