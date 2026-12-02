<?php
/* ============================================================
   POLÍTICA — phpbackend/simpatizantes_crud.php
   Acciones: listar | listar_completo | auxiliares | crear | editar | eliminar
   DPI único entre lider + simpatizante
   ============================================================ */
require_once 'config.php';
verificarSesionAPI();
setCabecerasJSON();

$body   = file_get_contents('php://input');
$data   = json_decode($body, true);
$accion = trim($data['accion'] ?? '');

bloquearEliminacionDigitador($accion);

switch ($accion) {
    case 'listar':          listarSimpatizantes($data);  break;
    case 'listar_completo': listarCompleto($data);       break;
    case 'auxiliares':      obtenerAuxiliares();         break;
    case 'buscar_lideres':  buscarLideres($data);        break;
    case 'crear':           crearSimpatizante($data);    break;
    case 'editar':          editarSimpatizante($data);   break;
    case 'eliminar':        eliminarSimpatizante($data); break;
    default:                responder(false, 'Acción no reconocida.');
}

// ─────────────────────────────────────────────────────────────
// Auxiliares (catálogos pequeños). Los líderes NO se envían completos:
// con miles de registros se buscan bajo demanda (buscar_lideres).
// ─────────────────────────────────────────────────────────────
function catalogosAuxiliares(PDO $pdo): array {
    $coms  = $pdo->query("SELECT idcomunidad AS id, nombre FROM comunidad WHERE estado = 'activo' ORDER BY nombre ASC")->fetchAll();
    $trabs = $pdo->query("SELECT idtrabajo AS id, nombre FROM trabajo WHERE estado = 'activo' ORDER BY nombre ASC")->fetchAll();
    $profs = $pdo->query("SELECT idprofesion AS id, nombre FROM profesion WHERE estado = 'activo' ORDER BY nombre ASC")->fetchAll();
    $camps = $pdo->query("SELECT idcampania AS id, nombre FROM campania WHERE estado = 'activo' ORDER BY nombre ASC")->fetchAll();
    $mesas = [];
    try {
        $mesas = $pdo->query("SELECT m.idmesa AS id, CONCAT(c.nombre, ' - Mesa ', m.numero) AS nombre
            FROM mesa m JOIN centro_votacion c ON c.idcentro = m.idcentro
            WHERE m.estado = 'activo' AND c.estado = 'activo' ORDER BY c.nombre ASC, m.numero ASC")->fetchAll();
    } catch (PDOException $e) { /* módulo de votación aún no instalado */ }
    $nLid  = (int) $pdo->query("SELECT COUNT(*) FROM lider")->fetchColumn();
    return [
        'lideres'       => [],
        'lideres_total' => $nLid,
        'comunidades'   => $coms,
        'mesas'         => $mesas,
        'trabajos'      => $trabs,
        'profesiones'   => $profs,
        'campanias'     => $camps,
    ];
}

// ─────────────────────────────────────────────────────────────
// BUSCAR LÍDERES (autocompletado, máx. 20)
// ─────────────────────────────────────────────────────────────
function buscarLideres(array $d): void {
    try {
        $pdo = conectar();
        $q   = trim((string) ($d['q'] ?? ''));
        $res = [];
        foreach (($q === '' ? ['prefijo'] : ['prefijo', 'contiene']) as $modo) {
            $params = [];
            $c = $q === '' ? '' : condicionBusquedaPersona('l', $q, $params, 'q', true, $modo);
            $w = $c !== '' ? "WHERE $c" : '';
            $st = $pdo->prepare("
                SELECT l.idlider AS id,
                       TRIM(CONCAT(l.primer_nombre, ' ',
                           COALESCE(CONCAT(l.segundo_nombre,' '),''),
                           l.primer_apellido, ' ',
                           COALESCE(l.segundo_apellido,''))) AS nombre_completo,
                       COALESCE(l.alias,'') AS alias
                FROM lider l $w
                ORDER BY l.primer_apellido ASC, l.primer_nombre ASC, l.idlider ASC
                LIMIT 20");
            bindTodos($st, $params);
            $st->execute();
            $res = $st->fetchAll();
            if ($res || ($q !== '' && mb_strlen($q) < 3)) break;
        }
        responder(true, 'OK', ['lideres' => $res]);
    } catch (PDOException $e) {
        error_log('[POLITICA] buscarLideres: ' . $e->getMessage());
        responder(false, 'Error al buscar líderes.');
    }
}

// ─────────────────────────────────────────────────────────────
// LISTAR (paginado y filtrado en el servidor)
// ─────────────────────────────────────────────────────────────
function consultaPaginada(array $d): array {
    $pdo    = conectar();
    $pagina = max(1, (int) ($d['pagina'] ?? 1));
    $por    = max(5, min(100, (int) ($d['por_pagina'] ?? 10)));
    $q      = trim((string) ($d['q'] ?? ''));

    $filtros = []; $pF = [];
    foreach (['idlider', 'idcomunidad', 'idcampania'] as $k) {
        if (!empty($d[$k])) { $filtros[] = "s.$k = :$k"; $pF[":$k"] = (int) $d[$k]; }
    }
    if (in_array($d['empadronado'] ?? '', ['si', 'no'], true)) {
        $filtros[] = 's.empadronado = :emp'; $pF[':emp'] = $d['empadronado'];
    }

    $modos = ($q === '') ? ['prefijo'] : ['prefijo', 'contiene'];
    $total = 0; $params = []; $w = '';
    foreach ($modos as $modo) {
        $where = $filtros; $params = $pF;
        if ($q !== '') {
            $c = condicionBusquedaPersona('s', $q, $params, 'q', false, $modo);
            if ($c !== '') $where[] = $c;
        }
        $w  = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $st = $pdo->prepare("SELECT COUNT(*) FROM simpatizante s $w");
        bindTodos($st, $params);
        $st->execute();
        $total = (int) $st->fetchColumn();
        if ($total > 0 || $modo === 'contiene') break;
        if (mb_strlen($q) < 3) break;
    }

    $paginas = max(1, (int) ceil($total / $por));
    if ($pagina > $paginas) $pagina = $paginas;
    $filas = [];
    if ($total > 0) {
        $params[':off'] = ($pagina - 1) * $por;
        $params[':lim'] = $por;
        $hint = ($q !== '') ? 'USE INDEX ()' : '';   // con búsqueda: recorrer y ordenar los pocos resultados
        $st = $pdo->prepare("
            SELECT s.idsimpatizante FROM simpatizante s $hint $w
            ORDER BY s.primer_apellido ASC, s.primer_nombre ASC, s.idsimpatizante ASC
            LIMIT :off, :lim
        ");
        bindTodos($st, $params);
        $st->execute();
        $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        if ($ids) {
            $in = implode(',', $ids);
            $filas = $pdo->query("
                SELECT
                    s.idsimpatizante,
                    s.idlider,
                    TRIM(CONCAT(
                        IF(l.alias IS NOT NULL AND l.alias != '', CONCAT('(', l.alias, ') '), ''),
                        l.primer_nombre, ' ',
                        COALESCE(CONCAT(l.segundo_nombre,' '),''),
                        l.primer_apellido, ' ',
                        COALESCE(l.segundo_apellido,'')
                    )) AS lider_nombre,
                    COALESCE(l.alias, '') AS lider_alias,
                    s.primer_nombre,    s.segundo_nombre,   s.tercer_nombre,
                    s.primer_apellido,  s.segundo_apellido, s.apellido_casado,
                    s.dpi,              s.fecha_nacimiento,
                    s.telefono,         s.direccion_exacta,
                    s.idcomunidad,      c.nombre  AS comunidad_nombre,
                    s.idtrabajo,        tr.nombre AS trabajo_nombre,
                    s.tipo_comercio,
                    s.idprofesion,      pr.nombre AS profesion_nombre,
                    s.graduado_de,
                    s.idcampania,       ca.nombre AS campania_nombre,
                    s.empadronado,      s.vota_en,
                    s.idmesa,
                    vc.nombre           AS vota_en_nombre,
                    s.observaciones,    s.fecha_registro
                FROM simpatizante s
                LEFT JOIN lider     l  ON l.idlider      = s.idlider
                LEFT JOIN comunidad c  ON c.idcomunidad  = s.idcomunidad
                LEFT JOIN comunidad vc ON vc.idcomunidad = s.vota_en
                LEFT JOIN trabajo   tr ON tr.idtrabajo   = s.idtrabajo
                LEFT JOIN profesion pr ON pr.idprofesion = s.idprofesion
                LEFT JOIN campania  ca ON ca.idcampania  = s.idcampania
                WHERE s.idsimpatizante IN ($in)
                ORDER BY s.primer_apellido ASC, s.primer_nombre ASC, s.idsimpatizante ASC
            ")->fetchAll();
        }
    }
    return [
        'total'      => $total,
        'pagina'     => $pagina,
        'por_pagina' => $por,
        'paginas'    => $paginas,
        'filas'      => $filas,
    ];
}

function listarSimpatizantes(array $d): void {
    try {
        responder(true, 'OK', consultaPaginada($d));
    } catch (PDOException $e) {
        error_log('[POLITICA] listarSimpatizantes: ' . $e->getMessage());
        responder(false, 'Error al obtener los simpatizantes.');
    }
}

// Primera carga: página + catálogos en una sola petición
function listarCompleto(array $d): void {
    try {
        $pag = consultaPaginada($d);
        responder(true, 'OK', [
            'simpatizantes' => $pag,
            'auxiliares'    => catalogosAuxiliares(conectar()),
        ]);
    } catch (PDOException $e) {
        error_log('[POLITICA] listarCompleto: ' . $e->getMessage());
        responder(false, 'Error al cargar datos completos.');
    }
}

// ─────────────────────────────────────────────────────────────
// AUXILIARES
// ─────────────────────────────────────────────────────────────
function obtenerAuxiliares(): void {
    try {
        responder(true, 'OK', catalogosAuxiliares(conectar()));
    } catch (PDOException $e) {
        error_log('[POLITICA] auxiliares: ' . $e->getMessage());
        responder(false, 'Error al obtener datos auxiliares.');
    }
}

// ─────────────────────────────────────────────────────────────
// CREAR
// ─────────────────────────────────────────────────────────────
function crearSimpatizante(array $d): void {
    $campos = extraerCampos($d);
    $err    = validarCampos($campos);
    if ($err) responder(false, $err);

    try {
        $pdo = conectar();

        $errDpi = verificarDpiUnico($pdo, $campos['dpi'], 0);
        if ($errDpi) responder(false, $errDpi);

        $errNom = verificarNombreUnico($pdo, $campos, 0);
        if ($errNom) responder(false, $errNom);

        $stmt = $pdo->prepare("
            INSERT INTO simpatizante (
                idlider,
                primer_nombre, segundo_nombre, tercer_nombre,
                primer_apellido, segundo_apellido, apellido_casado,
                dpi, fecha_nacimiento, telefono, direccion_exacta,
                idcomunidad, idtrabajo, tipo_comercio,
                idprofesion, graduado_de, idcampania,
                empadronado, vota_en, idmesa, observaciones
            ) VALUES (
                :idlider,
                :primer_nombre, :segundo_nombre, :tercer_nombre,
                :primer_apellido, :segundo_apellido, :apellido_casado,
                :dpi, :fecha_nacimiento, :telefono, :direccion_exacta,
                :idcomunidad, :idtrabajo, :tipo_comercio,
                :idprofesion, :graduado_de, :idcampania,
                :empadronado, :vota_en, :idmesa, :observaciones
            )
        ");
        $stmt->execute(buildParams($campos));
        bitacora('crear', 'simpatizante', (int) $pdo->lastInsertId(), 'dpi=' . $campos['dpi']);
        responder(true, 'Simpatizante registrado correctamente.');
    } catch (PDOException $e) {
        error_log('[POLITICA] crearSimpatizante: ' . $e->getMessage());
        responder(false, 'Error al registrar el simpatizante.');
    }
}

// ─────────────────────────────────────────────────────────────
// EDITAR
// ─────────────────────────────────────────────────────────────
function editarSimpatizante(array $d): void {
    $id = intval($d['idsimpatizante'] ?? 0);
    if (!$id) responder(false, 'ID no válido.');

    $campos = extraerCampos($d);
    $err    = validarCampos($campos);
    if ($err) responder(false, $err);

    try {
        $pdo = conectar();

        $errDpi = verificarDpiUnico($pdo, $campos['dpi'], $id);
        if ($errDpi) responder(false, $errDpi);

        $errNom = verificarNombreUnico($pdo, $campos, $id);
        if ($errNom) responder(false, $errNom);

        $params = buildParams($campos);
        $params[':id'] = $id;

        $stmt = $pdo->prepare("
            UPDATE simpatizante SET
                idlider          = :idlider,
                primer_nombre    = :primer_nombre,
                segundo_nombre   = :segundo_nombre,
                tercer_nombre    = :tercer_nombre,
                primer_apellido  = :primer_apellido,
                segundo_apellido = :segundo_apellido,
                apellido_casado  = :apellido_casado,
                dpi              = :dpi,
                fecha_nacimiento = :fecha_nacimiento,
                telefono         = :telefono,
                direccion_exacta = :direccion_exacta,
                idcomunidad      = :idcomunidad,
                idtrabajo        = :idtrabajo,
                tipo_comercio    = :tipo_comercio,
                idprofesion      = :idprofesion,
                graduado_de      = :graduado_de,
                idcampania       = :idcampania,
                empadronado      = :empadronado,
                vota_en          = :vota_en,
                idmesa           = :idmesa,
                observaciones    = :observaciones
            WHERE idsimpatizante = :id
        ");
        $stmt->execute($params);

        if ($stmt->rowCount() === 0) {
            $ex = $pdo->prepare("SELECT 1 FROM simpatizante WHERE idsimpatizante = ?");
            $ex->execute([$id]);
            if (!$ex->fetch()) responder(false, 'No se encontró el simpatizante.');
        } else {
            bitacora('editar', 'simpatizante', $id, 'dpi=' . $campos['dpi']);
        }
        responder(true, 'Simpatizante actualizado correctamente.');
    } catch (PDOException $e) {
        error_log('[POLITICA] editarSimpatizante: ' . $e->getMessage());
        responder(false, 'Error al actualizar el simpatizante.');
    }
}

// ─────────────────────────────────────────────────────────────
// ELIMINAR
// ─────────────────────────────────────────────────────────────
function eliminarSimpatizante(array $d): void {
    $id = intval($d['idsimpatizante'] ?? 0);
    if (!$id) responder(false, 'ID no válido.');

    try {
        $pdo = conectar();
        $chk = $pdo->prepare("SELECT idsimpatizante FROM simpatizante WHERE idsimpatizante = ?");
        $chk->execute([$id]);
        if (!$chk->fetch()) responder(false, 'El simpatizante no existe.');

        $pdo->prepare("DELETE FROM simpatizante WHERE idsimpatizante = ?")->execute([$id]);
        bitacora('eliminar', 'simpatizante', $id);
        responder(true, 'Simpatizante eliminado correctamente.');
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            responder(false, 'No se puede eliminar: el simpatizante tiene registros relacionados.');
        }
        responder(false, 'Error al eliminar el simpatizante.');
    }
}

// ─────────────────────────────────────────────────────────────
// HELPERS
// ─────────────────────────────────────────────────────────────
function extraerCampos(array $d): array {
    $primer_nombre   = sanitizar($d['primer_nombre']    ?? '') ?? '';
    $primer_apellido = sanitizar($d['primer_apellido']  ?? '') ?? '';
    $dpi             = preg_replace('/\D/', '', (string) ($d['dpi'] ?? ''));
    $fecha_nac       = sanitizar($d['fecha_nacimiento'] ?? '') ?? '';
    $telefono        = normalizarTelefono((string) ($d['telefono'] ?? ''));
    $direccion       = sanitizar($d['direccion_exacta'] ?? '') ?? '';

    return [
        'idlider'          => intval($d['idlider'] ?? 0),
        'primer_nombre'    => $primer_nombre,
        'segundo_nombre'   => sanitizar($d['segundo_nombre']   ?? ''),
        'tercer_nombre'    => sanitizar($d['tercer_nombre']    ?? ''),
        'primer_apellido'  => $primer_apellido,
        'segundo_apellido' => sanitizar($d['segundo_apellido'] ?? ''),
        'apellido_casado'  => sanitizar($d['apellido_casado']  ?? ''),
        'dpi'              => $dpi,
        'fecha_nacimiento' => $fecha_nac,
        'telefono'         => $telefono,
        'direccion_exacta' => $direccion,
        'idcomunidad'      => intval($d['idcomunidad'] ?? 0),
        'idtrabajo'        => intval($d['idtrabajo']   ?? 0),
        'tipo_comercio'    => sanitizar($d['tipo_comercio'] ?? ''),
        'idprofesion'      => intval($d['idprofesion'] ?? 0),
        'graduado_de'      => sanitizar($d['graduado_de'] ?? ''),
        'idcampania'       => intval($d['idcampania'] ?? 0),
        'empadronado'      => in_array($d['empadronado'] ?? '', ['si','no'], true) ? $d['empadronado'] : 'no',
        'vota_en'          => intval($d['vota_en'] ?? 0),
        'idmesa'           => intval($d['idmesa'] ?? 0) ?: null,
        'observaciones'    => sanitizar($d['observaciones'] ?? ''),
    ];
}

// Teléfono de simpatizante: 8 dígitos (se quita +502 / espacios / guiones).
function normalizarTelefono(string $v): string {
    $dig = preg_replace('/\D/', '', $v);
    if (strlen($dig) === 11 && strpos($dig, '502') === 0) $dig = substr($dig, 3);
    return $dig;
}

function validarCampos(array $c): ?string {
    if (!$c['idlider'])                                                  return 'Seleccione un líder responsable.';
    if (!$c['primer_nombre']   || strlen($c['primer_nombre'])   < 2)    return 'El primer nombre es obligatorio.';
    if (!$c['primer_apellido'] || strlen($c['primer_apellido']) < 2)    return 'El primer apellido es obligatorio.';
    if (!preg_match('/^\d{13}$/', $c['dpi']))                           return 'El DPI debe tener exactamente 13 dígitos numéricos.';
    if (!$c['fecha_nacimiento'])                                         return 'La fecha de nacimiento es obligatoria.';
    if (!fechaNacimientoValida($c['fecha_nacimiento']))                  return 'La fecha de nacimiento no es válida.';
    if (!preg_match('/^\d{8}$/', $c['telefono']))                       return 'El teléfono debe tener exactamente 8 dígitos.';
    if (!$c['direccion_exacta'])                                         return 'La dirección exacta es obligatoria.';
    if (!$c['idcomunidad'])                                              return 'Seleccione una comunidad.';
    if (!$c['vota_en'])                                                  return 'Seleccione la comunidad donde vota.';
    if (!$c['idtrabajo'])                                                return 'Seleccione un trabajo/ocupación.';
    if (!$c['idprofesion'])                                              return 'Seleccione una profesión.';
    if (!$c['idcampania'])                                               return 'Seleccione una campaña.';
    return null;
}

function buildParams(array $c): array {
    return [
        ':idlider'          => $c['idlider'],
        ':primer_nombre'    => $c['primer_nombre'],
        ':segundo_nombre'   => $c['segundo_nombre']   ?: null,
        ':tercer_nombre'    => $c['tercer_nombre']    ?: null,
        ':primer_apellido'  => $c['primer_apellido'],
        ':segundo_apellido' => $c['segundo_apellido'] ?: null,
        ':apellido_casado'  => $c['apellido_casado']  ?: null,
        ':dpi'              => $c['dpi'],
        ':fecha_nacimiento' => $c['fecha_nacimiento'],
        ':telefono'         => $c['telefono'],
        ':direccion_exacta' => $c['direccion_exacta'],
        ':idcomunidad'      => $c['idcomunidad'],
        ':idtrabajo'        => $c['idtrabajo'],
        ':tipo_comercio'    => $c['tipo_comercio']    ?: null,
        ':idprofesion'      => $c['idprofesion'],
        ':graduado_de'      => $c['graduado_de']      ?: null,
        ':idcampania'       => $c['idcampania'],
        ':empadronado'      => $c['empadronado'],
        ':vota_en'          => $c['vota_en'],
        ':idmesa'           => $c['idmesa'],
        ':observaciones'    => $c['observaciones']    ?: null,
    ];
}

function verificarDpiUnico(PDO $pdo, string $dpi, int $excludeSimp): ?string {
    $chk = $pdo->prepare("SELECT idlider FROM lider WHERE dpi = ?");
    $chk->execute([$dpi]);
    if ($chk->fetch()) return "El DPI \"{$dpi}\" ya está registrado como Líder.";

    $sql    = "SELECT idsimpatizante FROM simpatizante WHERE dpi = ?";
    $params = [$dpi];
    if ($excludeSimp > 0) { $sql .= " AND idsimpatizante != ?"; $params[] = $excludeSimp; }
    $chk2 = $pdo->prepare($sql);
    $chk2->execute($params);
    if ($chk2->fetch()) return "El DPI \"{$dpi}\" ya está registrado como Simpatizante.";

    return null;
}

function verificarNombreUnico(PDO $pdo, array $c, int $excludeId): ?string {
    $sql = "
        SELECT idsimpatizante FROM simpatizante
        WHERE primer_apellido = :pa AND primer_nombre = :pn
          AND COALESCE(segundo_nombre,   '') = :sn
          AND COALESCE(tercer_nombre,    '') = :tn
          AND COALESCE(segundo_apellido, '') = :sa
          AND COALESCE(apellido_casado,  '') = :ac
    ";
    $params = [
        ':pn' => $c['primer_nombre'],    ':pa' => $c['primer_apellido'],
        ':sn' => $c['segundo_nombre']    ?? '', ':tn' => $c['tercer_nombre']    ?? '',
        ':sa' => $c['segundo_apellido']  ?? '', ':ac' => $c['apellido_casado']  ?? '',
    ];
    if ($excludeId > 0) { $sql .= " AND idsimpatizante != :excl"; $params[':excl'] = $excludeId; }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    if ($stmt->fetch()) return "Ya existe un simpatizante registrado con ese nombre completo.";
    return null;
}

function sanitizar(?string $v): ?string {
    if ($v === null) return null;
    $v = trim(escaparTexto($v));
    return $v !== '' ? $v : null;
}