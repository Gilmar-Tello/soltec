<?php
/* ============================================================
   POLÍTICA — phpbackend/lideres_exportar.php
   Exporta líderes en PDF o Excel.
   Parámetros GET:
     tipo       = pdf | excel
     idcampania = (opcional) filtrar por campaña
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

$tipo   = $_GET['tipo']      ?? 'pdf';
$idCamp = intval($_GET['idcampania'] ?? 0);

/* ── CONSULTA ─────────────────────────────────────────────── */
try {
    $pdo = conectar();

    $where  = $idCamp ? 'WHERE l.idcampania = :idcampania' : '';
    $params = $idCamp ? [':idcampania' => $idCamp] : [];

    $sql = "
        SELECT
            COALESCE(l.alias,'')  AS alias,
            TRIM(CONCAT(
                l.primer_nombre,' ',
                COALESCE(CONCAT(l.segundo_nombre,' '),''),
                COALESCE(CONCAT(l.tercer_nombre,' '),''),
                l.primer_apellido,' ',
                COALESCE(l.segundo_apellido,'')
            ))                    AS nombre_completo,
            l.dpi,
            l.telefono,
            l.fecha_nacimiento,
            l.direccion_exacta,
            c.nombre              AS comunidad,
            tr.nombre             AS trabajo,
            pr.nombre             AS profesion,
            tl.nombre             AS tipo_lider,
            ca.nombre             AS campania,
            l.empadronado,
            vc.nombre             AS vota_en_nombre,
            l.observaciones,
            l.fecha_registro
        FROM lider l
        LEFT JOIN comunidad  c  ON c.idcomunidad  = l.idcomunidad
        LEFT JOIN comunidad  vc ON vc.idcomunidad = l.vota_en
        LEFT JOIN trabajo    tr ON tr.idtrabajo   = l.idtrabajo
        LEFT JOIN profesion  pr ON pr.idprofesion = l.idprofesion
        LEFT JOIN tipolider  tl ON tl.idtipolider = l.idtipolider
        LEFT JOIN campania   ca ON ca.idcampania  = l.idcampania
        $where
        ORDER BY l.primer_apellido ASC, l.primer_nombre ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('Error al consultar la base de datos.');
}

bitacora('exportar', 'líderes', null, 'tipo=' . ($tipo === 'excel' ? 'excel' : 'pdf') . ' filas=' . count($rows));

$titulo = 'Reporte de Líderes';
if ($idCamp && !empty($rows)) {
    $titulo .= ' — Campaña: ' . $rows[0]['campania'];
}

/* ══════════════════════════════════════════════════════════════
   EXCEL
   ══════════════════════════════════════════════════════════════ */
if ($tipo === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="lideres_' . date('Ymd_Hi') . '.xls"');
    header('Cache-Control: max-age=0');
    header('Pragma: public');
    echo "\xEF\xBB\xBF";

    echo '<table border="1" cellpadding="4" cellspacing="0">';
    echo '<tr><th colspan="13" style="background:#1b263b;color:#fff;font-size:14pt">'
       . celdaExcel($titulo) . '</th></tr>';
    echo '<tr style="background:#2563eb;color:#fff;">
        <th>#</th><th>Alias</th><th>Nombre Completo</th><th>DPI</th>
        <th>Teléfono</th><th>Comunidad</th><th>Trabajo</th>
        <th>Profesión</th><th>Tipo Líder</th><th>Campaña</th>
        <th>Empadronado</th><th>Vota En</th><th>Observaciones</th>
    </tr>';

    $i = 1;
    foreach ($rows as $r) {
        $alias = $r['alias'] ? '(' . $r['alias'] . ') ' : '';
        echo '<tr>';
        echo '<td>' . $i++ . '</td>';
        echo '<td>' . celdaExcel($r['alias']) . '</td>';
        echo '<td>' . celdaExcel($alias . $r['nombre_completo']) . '</td>';
        echo '<td style="mso-number-format:\'@\'">' . h($r['dpi']) . '</td>';
        echo '<td style="mso-number-format:\'@\'">' . h($r['telefono']) . '</td>';
        echo '<td>' . celdaExcel($r['comunidad']      ?? '') . '</td>';
        echo '<td>' . celdaExcel($r['trabajo']        ?? '') . '</td>';
        echo '<td>' . celdaExcel($r['profesion']      ?? '') . '</td>';
        echo '<td>' . celdaExcel($r['tipo_lider']     ?? '') . '</td>';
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
   PDF (HTML imprimible)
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
  table { width:100%; border-collapse:collapse; font-size:8.5pt; }
  thead th {
    background:#2563eb; color:#fff;
    padding:4px 6px; text-align:left; border:1px solid #1b4bc0;
  }
  tbody td { padding:3px 6px; border:1px solid #ddd; vertical-align:top; }
  tbody tr:nth-child(even) { background:#f4f7fb; }
  .alias { color:#2563eb; font-style:italic; }
  .badge-si { color:#16A34A; font-weight:bold; }
  .badge-no { color:#6B7280; }
  .footer { margin-top:16px; font-size:8pt; color:#888; text-align:right; }
  @media print {
    @page { margin:15mm 12mm; size:A4 landscape; }
  }
</style>
</head>
<body>
<h1>👥 <?= h($titulo) ?></h1>
<div class="sub">
  Generado el <?= date('d/m/Y \a \l\a\s H:i') ?> &nbsp;|&nbsp;
  Total: <?= count($rows) ?> líder<?= count($rows) !== 1 ? 'es' : '' ?>
</div>

<table>
  <thead>
    <tr>
      <th>#</th>
      <th>Alias</th>
      <th>Nombre Completo</th>
      <th>DPI</th>
      <th>Teléfono</th>
      <th>Comunidad</th>
      <th>Trabajo</th>
      <th>Profesión</th>
      <th>Tipo Líder</th>
      <th>Campaña</th>
      <th>Empadronado</th>
      <th>Vota En</th>
    </tr>
  </thead>
  <tbody>
  <?php $n = 1; foreach ($rows as $r): ?>
    <tr>
      <td><?= $n++ ?></td>
      <td class="alias"><?= h($r['alias']) ?></td>
      <td><?= h($r['nombre_completo']) ?></td>
      <td><?= h($r['dpi']) ?></td>
      <td><?= h($r['telefono']) ?></td>
      <td><?= h($r['comunidad']      ?? '—') ?></td>
      <td><?= h($r['trabajo']        ?? '—') ?></td>
      <td><?= h($r['profesion']      ?? '—') ?></td>
      <td><?= h($r['tipo_lider']     ?? '—') ?></td>
      <td><?= h($r['campania']       ?? '—') ?></td>
      <td class="<?= $r['empadronado']==='si' ? 'badge-si' : 'badge-no' ?>">
        <?= $r['empadronado']==='si' ? '✅ Sí' : '❌ No' ?>
      </td>
      <td><?= h($r['vota_en_nombre'] ?? '—') ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<div class="footer">Sistema POLÍTICA &mdash; Reporte generado automáticamente</div>
<script>window.onload = () => window.print();</script>
</body>
</html>