<?php
/* ============================================================
   POLÍTICA — phpbackend/dashboard_crud.php
   Acciones: buscar | detalle
   Busca en lider y/o simpatizante por cualquier campo
   ============================================================ */
require_once 'config.php';
verificarSesionAPI();
setCabecerasJSON();


// ✅ FIX 2: leer y validar el JSON entrante antes del switch
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data) || !isset($data['accion'])) {
    responder(false, 'Solicitud inválida.');
}

$accion = trim($data['accion']);

switch ($accion) {
    case 'buscar':  buscarRegistros($data); break;
    case 'detalle': obtenerDetalle($data);  break;
    default:        responder(false, 'Acción no reconocida.');
}

// ─────────────────────────────────────────────────────────────
// BUSCAR — busca en líderes y/o simpatizantes
// Rápido con miles de registros:
//  1) nombres / DPI / teléfono por PREFIJO (usan índices);
//  2) catálogos (comunidad, trabajo, profesión, campaña, tipo) resueltos
//     primero sobre tablas diminutas y luego aplicados como "IN (ids)";
//  3) si no hay resultados, "contiene" y por último la dirección
//     (que no tiene índice).
// Se buscan primero solo los ids de la página y después sus datos.
// ─────────────────────────────────────────────────────────────

/** ids de un catálogo pequeño cuyo nombre contiene el texto. */
function idsCatalogo(PDO $pdo, string $tabla, string $pk, string $likeEscapado): array {
    static $cache = [];
    $k = "$tabla|$likeEscapado";
    if (!isset($cache[$k])) {
        $st = $pdo->prepare("SELECT $pk FROM $tabla WHERE nombre LIKE :n");
        $st->execute([':n' => '%' . $likeEscapado . '%']);
        $cache[$k] = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }
    return $cache[$k];
}

/** Fragmentos extra por palabra (catálogos y, opcionalmente, dirección). */
function extrasBusqueda(PDO $pdo, bool $conTipo, bool $conDireccion): callable {
    return function (string $a, string $wl, int $i, array &$params) use ($pdo, $conTipo, $conDireccion): array {
        $cat = [['comunidad', 'idcomunidad', 'idcomunidad'],
                ['trabajo',   'idtrabajo',   'idtrabajo'],
                ['profesion', 'idprofesion', 'idprofesion'],
                ['campania',  'idcampania',  'idcampania']];
        if ($conTipo) $cat[] = ['tipolider', 'idtipolider', 'idtipolider'];
        $frag = [];
        foreach ($cat as [$tabla, $pk, $col]) {
            $ids = idsCatalogo($pdo, $tabla, $pk, $wl);
            if ($ids) $frag[] = "{$a}.{$col} IN (" . implode(',', $ids) . ')';
        }
        if ($conDireccion) {
            $params[":qd{$i}"] = '%' . $wl . '%';
            $frag[] = "{$a}.direccion_exacta LIKE :qd{$i}";
        }
        return $frag;
    };
}

function buscarRegistros(array $d): void {
    $q    = trim((string) ($d['q'] ?? ''));
    $tipo = trim((string) ($d['tipo'] ?? 'todos')); // 'todos' | 'lider' | 'simpatizante'

    if (mb_strlen($q) < 2) {
        responder(true, 'OK', []);
    }

    try {
        $pdo     = conectar();
        $results = [];
        $modos   = ['prefijo', 'contiene', 'direccion'];

        // ── LÍDERES ──
        if (in_array($tipo, ['todos', 'lider'], true)) {
            foreach ($modos as $modo) {
                $params = [];
                $cond = condicionBusquedaPersona('l', $q, $params, 'q', true,
                    $modo === 'prefijo' ? 'prefijo' : 'contiene',
                    extrasBusqueda($pdo, true, $modo === 'direccion'));
                $st = $pdo->prepare("SELECT l.idlider FROM lider l USE INDEX () WHERE $cond
                                     ORDER BY l.primer_apellido ASC, l.primer_nombre ASC, l.idlider ASC LIMIT 40");
                bindTodos($st, $params);
                $st->execute();
                $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
                if ($ids) {
                    $in = implode(',', $ids);
                    $results = array_merge($results, $pdo->query("
                        SELECT
                            l.idlider        AS _id,
                            'lider'          AS _tipo,
                            l.primer_nombre, l.segundo_nombre, l.tercer_nombre,
                            l.primer_apellido, l.segundo_apellido, l.apellido_casado,
                            l.dpi,           l.telefono,
                            c.nombre         AS comunidad_nombre,
                            tl.nombre        AS tipolider_nombre,
                            ca.nombre        AS campania_nombre
                        FROM lider l
                        LEFT JOIN comunidad  c  ON c.idcomunidad  = l.idcomunidad
                        LEFT JOIN tipolider  tl ON tl.idtipolider = l.idtipolider
                        LEFT JOIN campania   ca ON ca.idcampania  = l.idcampania
                        WHERE l.idlider IN ($in)
                        ORDER BY l.primer_apellido ASC, l.primer_nombre ASC, l.idlider ASC
                    ")->fetchAll());
                }
                if ($ids || mb_strlen($q) < 3) break;
            }
        }

        // ── SIMPATIZANTES ──
        if (in_array($tipo, ['todos', 'simpatizante'], true)) {
            foreach ($modos as $modo) {
                $params = [];
                $cond = condicionBusquedaPersona('s', $q, $params, 'q', false,
                    $modo === 'prefijo' ? 'prefijo' : 'contiene',
                    extrasBusqueda($pdo, false, $modo === 'direccion'));
                $st = $pdo->prepare("SELECT s.idsimpatizante FROM simpatizante s USE INDEX () WHERE $cond
                                     ORDER BY s.primer_apellido ASC, s.primer_nombre ASC, s.idsimpatizante ASC LIMIT 40");
                bindTodos($st, $params);
                $st->execute();
                $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
                if ($ids) {
                    $in = implode(',', $ids);
                    $results = array_merge($results, $pdo->query("
                        SELECT
                            s.idsimpatizante  AS _id,
                            'simpatizante'    AS _tipo,
                            s.primer_nombre, s.segundo_nombre, s.tercer_nombre,
                            s.primer_apellido, s.segundo_apellido, s.apellido_casado,
                            s.dpi,            s.telefono,
                            c.nombre          AS comunidad_nombre,
                            TRIM(CONCAT(
                                l.primer_nombre, ' ',
                                COALESCE(CONCAT(l.segundo_nombre,' '),''),
                                l.primer_apellido, ' ',
                                COALESCE(l.segundo_apellido,'')
                            ))                AS lider_nombre,
                            ca.nombre         AS campania_nombre
                        FROM simpatizante s
                        LEFT JOIN comunidad  c  ON c.idcomunidad  = s.idcomunidad
                        LEFT JOIN lider      l  ON l.idlider      = s.idlider
                        LEFT JOIN campania   ca ON ca.idcampania  = s.idcampania
                        WHERE s.idsimpatizante IN ($in)
                        ORDER BY s.primer_apellido ASC, s.primer_nombre ASC, s.idsimpatizante ASC
                    ")->fetchAll());
                }
                if ($ids || mb_strlen($q) < 3) break;
            }
        }

        // Si busca en ambos, ordenar mezclados por apellido
        if ($tipo === 'todos') {
            usort($results, fn($a, $b) =>
                strcmp($a['primer_apellido'] ?? '', $b['primer_apellido'] ?? '')
            );
            $results = array_slice($results, 0, 50);
        }

        responder(true, 'OK', $results);

    } catch (PDOException $e) {
        error_log('[POLITICA] dashboard buscar: ' . $e->getMessage());
        responder(false, 'Error al buscar. Intente de nuevo.');
    }
}

// ─────────────────────────────────────────────────────────────
// DETALLE COMPLETO — para pintar la boleta
// ─────────────────────────────────────────────────────────────
function obtenerDetalle(array $d): void {
    $id   = intval($d['id']   ?? 0);
    $tipo = trim($d['tipo']   ?? '');

    if (!$id || !in_array($tipo, ['lider','simpatizante'], true)) {
        responder(false, 'Parámetros inválidos.');
    }

    try {
        $pdo = conectar();

        if ($tipo === 'lider') {
            $stmt = $pdo->prepare("
                SELECT
                    l.*,
                    c.nombre   AS comunidad_nombre,
                    vc.nombre  AS vota_en_nombre,
                    tr.nombre  AS trabajo_nombre,
                    pr.nombre  AS profesion_nombre,
                    tl.nombre  AS tipolider_nombre,
                    ca.nombre  AS campania_nombre
                FROM lider l
                LEFT JOIN comunidad  c  ON c.idcomunidad  = l.idcomunidad
                LEFT JOIN comunidad  vc ON vc.idcomunidad = l.vota_en
                LEFT JOIN trabajo    tr ON tr.idtrabajo   = l.idtrabajo
                LEFT JOIN profesion  pr ON pr.idprofesion = l.idprofesion
                LEFT JOIN tipolider  tl ON tl.idtipolider = l.idtipolider
                LEFT JOIN campania   ca ON ca.idcampania  = l.idcampania
                WHERE l.idlider = :id
            ");
        } else {
            $stmt = $pdo->prepare("
                SELECT
                    s.*,
                    c.nombre   AS comunidad_nombre,
                    vc.nombre  AS vota_en_nombre,
                    tr.nombre  AS trabajo_nombre,
                    pr.nombre  AS profesion_nombre,
                    ca.nombre  AS campania_nombre,
                    TRIM(CONCAT(
                        l.primer_nombre, ' ',
                        COALESCE(CONCAT(l.segundo_nombre,' '),''),
                        l.primer_apellido, ' ',
                        COALESCE(l.segundo_apellido,'')
                    ))         AS lider_nombre
                FROM simpatizante s
                LEFT JOIN comunidad  c  ON c.idcomunidad  = s.idcomunidad
                LEFT JOIN comunidad  vc ON vc.idcomunidad = s.vota_en
                LEFT JOIN trabajo    tr ON tr.idtrabajo   = s.idtrabajo
                LEFT JOIN profesion  pr ON pr.idprofesion = s.idprofesion
                LEFT JOIN campania   ca ON ca.idcampania  = s.idcampania
                LEFT JOIN lider      l  ON l.idlider      = s.idlider
                WHERE s.idsimpatizante = :id
            ");
        }

        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) responder(false, 'Registro no encontrado.');

        responder(true, 'OK', $row);

    } catch (PDOException $e) {
        error_log('[POLITICA] dashboard detalle: ' . $e->getMessage());
        responder(false, 'Error al obtener el detalle.');
    }
}