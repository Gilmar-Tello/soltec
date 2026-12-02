<?php
/* ============================================================
   POLÍTICA — phpbackend/informes_crud.php
   ============================================================ */
require_once 'config.php';
verificarSesionAPI();
setCabecerasJSON();
requerirAdmin();   // catálogos/informes: solo administradores


$data   = json_decode(file_get_contents('php://input'), true) ?? [];
$accion = trim($data['accion'] ?? $_GET['accion'] ?? '');

try {
switch ($accion) {
    case 'resumen':         resumen($data);         break;
    case 'por_comunidad':   porComunidad($data);    break;
    case 'por_campania':    porCampania($data);      break;
    case 'por_tipo':        porTipo($data);          break;
    case 'empadronamiento': empadronamiento($data);  break;
    case 'asistencia':      asistencia($data);       break;
    case 'top_lideres':     topLideres($data);       break;
    case 'por_trabajo':     porTrabajo($data);       break;
    case 'reuniones':       reuniones($data);        break;
    case 'ultimos_lideres': ultimosLideres($data);   break;
    case 'filtros':         filtros();               break;
    default: responder(false, 'Acción no reconocida.');
}
} catch (Throwable $e) {
    error_log('[POLITICA] informes: ' . $e->getMessage());
    responder(false, 'No se pudo generar el informe.');
}

// ── Helpers de filtro ────────────────────────────────────
function whereBase(array $d, string $alias = 'l'): array {
    $where = []; $params = [];
    if (!empty($d['idcampania'])) {
        $where[] = "$alias.idcampania = :idc";
        $params[':idc'] = (int)$d['idcampania'];
    }
    if (!empty($d['idcomunidad'])) {
        $where[] = "$alias.idcomunidad = :idco";
        $params[':idco'] = (int)$d['idcomunidad'];
    }
    if ($f = fechaValida($d['desde'] ?? null)) {
        $where[] = "$alias.fecha_registro >= :desde";
        $params[':desde'] = $f . ' 00:00:00';
    }
    if ($f = fechaValida($d['hasta'] ?? null)) {
        $where[] = "$alias.fecha_registro < :hasta";
        $params[':hasta'] = date('Y-m-d', strtotime($f . ' +1 day')) . ' 00:00:00';
    }
    return [$where, $params];
}

function buildWhere(array $where): string {
    return $where ? 'WHERE ' . implode(' AND ', $where) : '';
}

// ── RESUMEN GENERAL ──────────────────────────────────────
function resumen(array $d): void {
    $pdo = conectar();
    [$wL, $pL] = whereBase($d, 'l');
    [$wS, $pS] = whereBase($d, 's');

    $wlStr = buildWhere($wL);
    $wsStr = buildWhere($wS);

    $totalLideres    = $pdo->prepare("SELECT COUNT(*) FROM lider l $wlStr");
    $totalLideres->execute($pL);

    $totalSimp       = $pdo->prepare("SELECT COUNT(*) FROM simpatizante s $wsStr");
    $totalSimp->execute($pS);

    // Reuniones: filtro por campaña si aplica
    $wR = []; $pR = [];
    if (!empty($d['idcampania'])) { $wR[] = 'idcampania = :idc'; $pR[':idc'] = (int)$d['idcampania']; }
    if ($f = fechaValida($d['desde'] ?? null)) { $wR[] = 'fecha_reunion >= :desde'; $pR[':desde'] = $f . ' 00:00:00'; }
    if ($f = fechaValida($d['hasta'] ?? null)) { $wR[] = 'fecha_reunion < :hasta';  $pR[':hasta'] = date('Y-m-d', strtotime($f . ' +1 day')) . ' 00:00:00'; }
    $wrStr = $wR ? 'WHERE ' . implode(' AND ', $wR) : '';
    $totalReuniones  = $pdo->prepare("SELECT COUNT(*) FROM reunion $wrStr");
    $totalReuniones->execute($pR);

    $wLE = $wL;
    $wLE[] = "l.empadronado = 'no'";
    $sinEmpQ = $pdo->prepare("SELECT COUNT(*) FROM lider l " . buildWhere($wLE));
    $sinEmpQ->execute($pL);

    responder(true, 'ok', [
        'lideres'   => (int)$totalLideres->fetchColumn(),
        'simp'      => (int)$totalSimp->fetchColumn(),
        'reuniones' => (int)$totalReuniones->fetchColumn(),
        'sin_emp'   => (int)$sinEmpQ->fetchColumn(),
    ]);
}

// ── LÍDERES POR COMUNIDAD ────────────────────────────────
function porComunidad(array $d): void {
    $pdo = conectar();
    [$wL, $pL] = whereBase($d, 'l');
    $sql = "SELECT c.nombre, COUNT(l.idlider) AS total
            FROM comunidad c
            LEFT JOIN lider l ON l.idcomunidad = c.idcomunidad " .
            ($wL ? 'AND ' . implode(' AND ', $wL) : '') .
            " GROUP BY c.idcomunidad, c.nombre ORDER BY total DESC";
    $st = $pdo->prepare($sql);
    $st->execute($pL);
    responder(true, 'ok', $st->fetchAll());
}

// ── LÍDERES POR CAMPAÑA ───────────────────────────────────
function porCampania(array $d): void {
    $pdo = conectar();
    [$wL, $pL] = whereBase($d, 'l');
    // excluir filtro de campaña para que la gráfica siempre muestre todas
    unset($pL[':idc']);
    $wL = array_values(array_filter($wL, fn($w) => strpos($w, 'idcampania') === false));
    $sql = "SELECT ca.nombre, COUNT(l.idlider) AS total
            FROM campania ca
            LEFT JOIN lider l ON l.idcampania = ca.idcampania " .
            ($wL ? 'AND ' . implode(' AND ', $wL) : '') .
            " GROUP BY ca.idcampania, ca.nombre ORDER BY ca.idcampania";
    $st = $pdo->prepare($sql);
    $st->execute($pL);
    responder(true, 'ok', $st->fetchAll());
}

// ── LÍDERES POR TIPO ─────────────────────────────────────
function porTipo(array $d): void {
    $pdo = conectar();
    [$wL, $pL] = whereBase($d, 'l');
    $sql = "SELECT tl.nombre, COUNT(l.idlider) AS total
            FROM tipolider tl
            LEFT JOIN lider l ON l.idtipolider = tl.idtipolider " .
            ($wL ? 'AND ' . implode(' AND ', $wL) : '') .
            " GROUP BY tl.idtipolider, tl.nombre ORDER BY total DESC";
    $st = $pdo->prepare($sql);
    $st->execute($pL);
    responder(true, 'ok', $st->fetchAll());
}

// ── EMPADRONAMIENTO ──────────────────────────────────────
function empadronamiento(array $d): void {
    $pdo = conectar();
    [$wL, $pL] = whereBase($d, 'l');
    $sql = "SELECT l.empadronado AS label, COUNT(*) AS total
            FROM lider l " . buildWhere($wL) .
            " GROUP BY l.empadronado";
    $st = $pdo->prepare($sql);
    $st->execute($pL);
    $rows = $st->fetchAll();
    $out = ['si' => 0, 'no' => 0];
    foreach ($rows as $r) $out[$r['label']] = (int)$r['total'];
    responder(true, 'ok', $out);
}

// ── ASISTENCIA GLOBAL ────────────────────────────────────
function asistencia(array $d): void {
    $pdo = conectar();
    $w = []; $p = [];
    if (!empty($d['idcampania'])) {
        $w[] = 'r.idcampania = :idc'; $p[':idc'] = (int)$d['idcampania'];
    }
    if ($f = fechaValida($d['desde'] ?? null)) { $w[] = 'r.fecha_reunion >= :desde'; $p[':desde'] = $f . ' 00:00:00'; }
    if ($f = fechaValida($d['hasta'] ?? null)) { $w[] = 'r.fecha_reunion < :hasta';  $p[':hasta'] = date('Y-m-d', strtotime($f . ' +1 day')) . ' 00:00:00'; }
    $wStr = $w ? 'WHERE ' . implode(' AND ', $w) : '';
    $sql = "SELECT a.asistio AS label, COUNT(*) AS total
            FROM asistencia a
            JOIN reunion r ON r.idreunion = a.idreunion
            $wStr GROUP BY a.asistio";
    $st = $pdo->prepare($sql);
    $st->execute($p);
    $rows = $st->fetchAll();
    $out = ['si' => 0, 'no' => 0, 'justificado' => 0];
    foreach ($rows as $r) $out[$r['label']] = (int)$r['total'];
    responder(true, 'ok', $out);
}

// ── TOP LÍDERES POR SIMPATIZANTES ────────────────────────
function topLideres(array $d): void {
    $pdo = conectar();
    $w = []; $p = [];
    if (!empty($d['idcampania'])) { $w[] = 's.idcampania = :idc'; $p[':idc'] = (int)$d['idcampania']; }
    if (!empty($d['idcomunidad'])){ $w[] = 'l0.idcomunidad = :idco'; $p[':idco'] = (int)$d['idcomunidad']; }
    $wStr = $w ? 'WHERE ' . implode(' AND ', $w) : '';
    // Paso 1: contar simpatizantes por líder y tomar los 5 mayores (solo índices).
    $st = $pdo->prepare("SELECT s.idlider, COUNT(*) AS total
                         FROM simpatizante s
                         JOIN lider l0 ON l0.idlider = s.idlider
                         $wStr
                         GROUP BY s.idlider
                         ORDER BY total DESC, s.idlider ASC
                         LIMIT 5");
    $st->execute($p);
    $top = $st->fetchAll();
    if (!$top) responder(true, 'ok', []);

    // Paso 2: datos de esos 5 líderes.
    $ids = array_map(fn($r) => (int) $r['idlider'], $top);
    $in  = implode(',', $ids);
    $info = [];
    foreach ($pdo->query("SELECT l.idlider, CONCAT(l.primer_nombre,' ',l.primer_apellido) AS nombre, co.nombre AS comunidad
                          FROM lider l JOIN comunidad co ON co.idcomunidad = l.idcomunidad
                          WHERE l.idlider IN ($in)") as $r) {
        $info[(int) $r['idlider']] = $r;
    }
    $out = [];
    foreach ($top as $r) {
        $i = $info[(int) $r['idlider']] ?? null;
        if ($i) $out[] = ['nombre' => $i['nombre'], 'comunidad' => $i['comunidad'], 'total' => (int) $r['total']];
    }
    responder(true, 'ok', $out);
}

// ── LÍDERES POR TRABAJO ──────────────────────────────────
function porTrabajo(array $d): void {
    $pdo = conectar();
    [$wL, $pL] = whereBase($d, 'l');
    $sql = "SELECT t.nombre, COUNT(l.idlider) AS total
            FROM trabajo t
            LEFT JOIN lider l ON l.idtrabajo = t.idtrabajo " .
            ($wL ? 'AND ' . implode(' AND ', $wL) : '') .
            " GROUP BY t.idtrabajo, t.nombre ORDER BY total DESC LIMIT 8";
    $st = $pdo->prepare($sql);
    $st->execute($pL);
    responder(true, 'ok', $st->fetchAll());
}

// ── ÚLTIMAS REUNIONES ────────────────────────────────────
function reuniones(array $d): void {
    $pdo = conectar();
    $w = []; $p = [];
    if (!empty($d['idcampania'])) { $w[] = 'r.idcampania = :idc'; $p[':idc'] = (int)$d['idcampania']; }
    if ($f = fechaValida($d['desde'] ?? null)) { $w[] = 'r.fecha_reunion >= :desde'; $p[':desde'] = $f . ' 00:00:00'; }
    if ($f = fechaValida($d['hasta'] ?? null)) { $w[] = 'r.fecha_reunion < :hasta';  $p[':hasta'] = date('Y-m-d', strtotime($f . ' +1 day')) . ' 00:00:00'; }
    $wStr = $w ? 'WHERE ' . implode(' AND ', $w) : '';
    $sql = "SELECT r.idreunion, r.titulo, r.lugar, r.fecha_reunion, r.estado,
                   co.nombre AS comunidad,
                   (SELECT COUNT(*) FROM asistencia a WHERE a.idreunion = r.idreunion) AS citados,
                   (SELECT COUNT(*) FROM asistencia a WHERE a.idreunion = r.idreunion AND a.asistio = 'si') AS asistieron
            FROM reunion r
            LEFT JOIN comunidad co ON co.idcomunidad = r.idcomunidad
            $wStr ORDER BY r.fecha_reunion DESC LIMIT 8";
    $st = $pdo->prepare($sql);
    $st->execute($p);
    responder(true, 'ok', $st->fetchAll());
}

// ── ÚLTIMOS LÍDERES REGISTRADOS ──────────────────────────
function ultimosLideres(array $d): void {
    $pdo = conectar();
    [$wL, $pL] = whereBase($d, 'l');
    $sql = "SELECT CONCAT(l.primer_nombre,' ',l.primer_apellido) AS nombre,
                   co.nombre AS comunidad,
                   tl.nombre AS tipo,
                   ca.nombre AS campania,
                   l.empadronado,
                   l.fecha_registro
            FROM lider l
            JOIN comunidad co ON co.idcomunidad = l.idcomunidad
            JOIN tipolider tl ON tl.idtipolider = l.idtipolider
            JOIN campania ca ON ca.idcampania = l.idcampania
            " . buildWhere($wL) . "
            ORDER BY l.fecha_registro DESC LIMIT 8";
    $st = $pdo->prepare($sql);
    $st->execute($pL);
    responder(true, 'ok', $st->fetchAll());
}

// ── FILTROS (campañas + comunidades para selects) ────────
function filtros(): void {
    $pdo = conectar();
    $campanias  = $pdo->query("SELECT idcampania, nombre FROM campania WHERE estado='activo' ORDER BY idcampania")->fetchAll();
    $comunidades = $pdo->query("SELECT idcomunidad, nombre FROM comunidad WHERE estado='activo' ORDER BY nombre")->fetchAll();
    responder(true, 'ok', ['campanias' => $campanias, 'comunidades' => $comunidades]);
}