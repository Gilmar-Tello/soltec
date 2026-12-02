<?php
/* ============================================================
   POLÍTICA — phpbackend/votacion_lib.php
   Utilidades compartidas del módulo de votación (fase 2).
   Se incluye DESPUÉS de config.php (APIs) o session_check.php (páginas).
   ============================================================ */

/** APIs: exige uno de los roles indicados. */
function requerirRol(array $roles): void {
    if (!in_array($_SESSION['rol'] ?? '', $roles, true)) {
        http_response_code(403);
        responder(false, 'No tiene permisos para esta acción.');
    }
}

/** Páginas: exige uno de los roles; si no, vuelve al inicio de votación. */
function requerirRolPagina(array $roles): void {
    if (!in_array($_SESSION['rol'] ?? '', $roles, true)) {
        header('Location: votacion_inicio.php');
        exit;
    }
}

/** Descarta el resumen guardado; la pantalla lo recalcula en su próxima lectura. */
function invalidarResumen(): void {
    try { conectar()->exec("DELETE FROM resumen_cache WHERE clave = 'conteo'"); } catch (Throwable $e) { /* tabla aún no instalada */ }
}

/** Carpeta privada para las fotos de actas (fuera de public_html). */
function dirActas(): string {
    $dir = __DIR__;
    for ($i = 0; $i < 8; $i++) {
        $p = $dir . '/privado';
        if (is_dir($p)) {
            $a = $p . '/actas';
            if (!is_dir($a)) @mkdir($a, 0750, true);
            if (is_dir($a) && is_writable($a)) return $a;
            throw new RuntimeException('Carpeta de actas sin permiso de escritura.');
        }
        $n = dirname($dir);
        if ($n === $dir) break;
        $dir = $n;
    }
    throw new RuntimeException('No se encontró la carpeta privada.');
}

/** Número entero no negativo y razonable (votos). */
function entero($v, int $max = 100000): int {
    $n = is_numeric($v) ? (int) $v : 0;
    return max(0, min($max, $n));
}

/** Candidatos activos para las actas. */
function candidatosActivos(PDO $pdo): array {
    return $pdo->query("SELECT idcandidato AS id, organizacion, candidato, color, es_nuestro
                        FROM candidato_alcalde WHERE estado='activo'
                        ORDER BY orden ASC, organizacion ASC")->fetchAll();
}

/**
 * Recalcula el resumen (solo actas VERIFICADAS) y lo guarda en
 * resumen_cache. Se llama al verificar o reabrir un acta.
 */
function regenerarResumen(PDO $pdo): array {
    $cand = candidatosActivos($pdo);

    $tot = $pdo->query("
        SELECT (SELECT COUNT(*) FROM mesa WHERE estado='activo') AS mesas_total,
               COUNT(*) AS mesas_verificadas,
               COALESCE(SUM(votos_nulos),0)   AS nulos,
               COALESCE(SUM(votos_blancos),0) AS blancos
        FROM acta WHERE estado='verificada'")->fetch();

    $porCand = [];
    foreach ($pdo->query("
        SELECT av.idcandidato, SUM(av.votos) AS v
        FROM acta_voto av JOIN acta a ON a.idacta = av.idacta
        WHERE a.estado='verificada' GROUP BY av.idcandidato")->fetchAll() as $r) {
        $porCand[(int)$r['idcandidato']] = (int)$r['v'];
    }

    $com = [];
    foreach ($pdo->query("
        SELECT COALESCE(co.nombre,'SIN COMUNIDAD') AS nombre,
               COUNT(m.idmesa) AS total, SUM(a.estado='verificada') AS ver
        FROM mesa m
        JOIN centro_votacion c ON c.idcentro = m.idcentro
        LEFT JOIN comunidad co ON co.idcomunidad = c.idcomunidad
        LEFT JOIN acta a ON a.idmesa = m.idmesa
        WHERE m.estado='activo'
        GROUP BY co.idcomunidad, co.nombre ORDER BY nombre")->fetchAll() as $r) {
        $com[$r['nombre']] = ['nombre' => $r['nombre'], 'mesas_total' => (int)$r['total'],
                              'mesas_ver' => (int)$r['ver'], 'votos' => new stdClass()];
    }
    $votosCom = [];
    foreach ($pdo->query("
        SELECT COALESCE(co.nombre,'SIN COMUNIDAD') AS nombre, av.idcandidato, SUM(av.votos) AS v
        FROM acta_voto av
        JOIN acta a ON a.idacta = av.idacta AND a.estado='verificada'
        JOIN mesa m ON m.idmesa = a.idmesa
        JOIN centro_votacion c ON c.idcentro = m.idcentro
        LEFT JOIN comunidad co ON co.idcomunidad = c.idcomunidad
        GROUP BY co.idcomunidad, co.nombre, av.idcandidato")->fetchAll() as $r) {
        $votosCom[$r['nombre']][(int)$r['idcandidato']] = (int)$r['v'];
    }
    foreach ($com as $n => &$c) { $c['votos'] = $votosCom[$n] ?? new stdClass(); }
    unset($c);

    $res = [
        'actualizado'       => date('Y-m-d H:i:s'),
        'mesas_total'       => (int)$tot['mesas_total'],
        'mesas_verificadas' => (int)$tot['mesas_verificadas'],
        'nulos'             => (int)$tot['nulos'],
        'blancos'           => (int)$tot['blancos'],
        'candidatos'        => array_map(fn($c) => [
            'id' => (int)$c['id'], 'organizacion' => $c['organizacion'], 'candidato' => $c['candidato'],
            'color' => $c['color'], 'votos' => $porCand[(int)$c['id']] ?? 0,
        ], $cand),
        'comunidades'       => array_values($com),
    ];
    $pdo->prepare("INSERT INTO resumen_cache (clave, contenido) VALUES ('conteo', ?)
                   ON DUPLICATE KEY UPDATE contenido = VALUES(contenido)")
        ->execute([json_encode($res, JSON_UNESCAPED_UNICODE)]);
    return $res;
}
