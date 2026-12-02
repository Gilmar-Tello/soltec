<?php
/* ============================================================
   POLÍTICA — phpbackend/lideres_crud.php
   Acciones: listar | auxiliares | crear | editar | eliminar
   ============================================================ */
require_once 'config.php';
verificarSesionAPI();
setCabecerasJSON();

$body   = file_get_contents('php://input');
$data   = json_decode($body, true);
$accion = trim($data['accion'] ?? '');

// Bloquear eliminación para digitadores
bloquearEliminacionDigitador($accion);

switch ($accion) {
    case 'listar':      listarLideres($data);  break;
    case 'auxiliares':  obtenerAuxiliares();   break;
    case 'crear':       crearLider($data);     break;
    case 'editar':      editarLider($data);    break;
    case 'eliminar':    eliminarLider($data);  break;
    default:            responder(false, 'Acción no reconocida.');
}

// ─────────────────────────────────────────────────────────────
// LISTAR
// ─────────────────────────────────────────────────────────────
function listarLideres(array $d): void {
    try {
        $pdo    = conectar();
        $pagina = max(1, (int) ($d['pagina'] ?? 1));
        $por    = max(5, min(100, (int) ($d['por_pagina'] ?? 10)));
        $q      = trim((string) ($d['q'] ?? ''));

        $filtros = []; $pF = [];
        foreach (['idcomunidad', 'idtipolider', 'idcampania'] as $k) {
            if (!empty($d[$k])) { $filtros[] = "l.$k = :$k"; $pF[":$k"] = (int) $d[$k]; }
        }
        if (in_array($d['empadronado'] ?? '', ['si', 'no'], true)) {
            $filtros[] = 'l.empadronado = :emp'; $pF[':emp'] = $d['empadronado'];
        }

        // Búsqueda por prefijo (rápida, usa índices); si no hay resultados,
        // se reintenta buscando "contiene".
        $modos = ($q === '') ? ['prefijo'] : ['prefijo', 'contiene'];
        $total = 0; $filas = [];
        foreach ($modos as $modo) {
            $where = $filtros; $params = $pF;
            if ($q !== '') {
                $c = condicionBusquedaPersona('l', $q, $params, 'q', true, $modo);
                if ($c !== '') $where[] = $c;
            }
            $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

            $st = $pdo->prepare("SELECT COUNT(*) FROM lider l $w");
            bindTodos($st, $params);
            $st->execute();
            $total = (int) $st->fetchColumn();
            if ($total > 0 || $modo === 'contiene') break;
            if ($q !== '' && mb_strlen($q) < 3) break;
        }

        $paginas = max(1, (int) ceil($total / $por));
        if ($pagina > $paginas) $pagina = $paginas;
        $off = ($pagina - 1) * $por;

        if ($total > 0) {
            // Con texto de búsqueda es más rápido recorrer la tabla y ordenar los pocos
            // resultados que recorrer el índice de orden con miles de lecturas al azar.
            $hint = ($q !== '') ? 'USE INDEX ()' : '';
            // Paso 1: solo los ids de la página (índice, muy rápido aun en páginas profundas)
            $params[':off'] = $off;
            $params[':lim'] = $por;
            $st = $pdo->prepare("
                SELECT l.idlider FROM lider l $hint $w
                ORDER BY l.primer_apellido ASC, l.primer_nombre ASC, l.idlider ASC
                LIMIT :off, :lim
            ");
            bindTodos($st, $params);
            $st->execute();
            $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));

            // Paso 2: los datos completos de esos pocos registros
            if ($ids) {
                $in = implode(',', $ids);
                $filas = $pdo->query("
                    SELECT
                        l.idlider, l.alias,
                        l.primer_nombre,    l.segundo_nombre,   l.tercer_nombre,
                        l.primer_apellido,  l.segundo_apellido, l.apellido_casado,
                        l.dpi,              l.fecha_nacimiento,
                        l.telefono,         l.direccion_exacta,
                        l.idcomunidad,      c.nombre  AS comunidad_nombre,
                        l.idtrabajo,        tr.nombre AS trabajo_nombre,
                        l.tipo_comercio,
                        l.idprofesion,      pr.nombre AS profesion_nombre,
                        l.graduado_de,
                        l.idtipolider,      tl.nombre AS tipolider_nombre,
                        l.idcampania,       ca.nombre AS campania_nombre,
                        l.empadronado,      l.vota_en,
                        l.idmesa,
                        vc.nombre           AS vota_en_nombre,
                        l.observaciones,    l.fecha_registro
                    FROM lider l
                    LEFT JOIN comunidad  c  ON c.idcomunidad  = l.idcomunidad
                    LEFT JOIN comunidad  vc ON vc.idcomunidad = l.vota_en
                    LEFT JOIN trabajo    tr ON tr.idtrabajo   = l.idtrabajo
                    LEFT JOIN profesion  pr ON pr.idprofesion = l.idprofesion
                    LEFT JOIN tipolider  tl ON tl.idtipolider = l.idtipolider
                    LEFT JOIN campania   ca ON ca.idcampania  = l.idcampania
                    WHERE l.idlider IN ($in)
                    ORDER BY l.primer_apellido ASC, l.primer_nombre ASC, l.idlider ASC
                ")->fetchAll();
            }
        }

        responder(true, 'OK', [
            'total'      => $total,
            'pagina'     => $pagina,
            'por_pagina' => $por,
            'paginas'    => $paginas,
            'filas'      => $filas,
        ]);
    } catch (PDOException $e) {
        error_log('[POLITICA] listarLideres: ' . $e->getMessage());
        responder(false, 'Error al obtener los líderes.');
    }
}

// ─────────────────────────────────────────────────────────────
// AUXILIARES
// ─────────────────────────────────────────────────────────────
function obtenerAuxiliares(): void {
    try {
        $pdo = conectar();

        $coms = $pdo->query("
            SELECT idcomunidad AS id, nombre FROM comunidad
            WHERE estado = 'activo' ORDER BY nombre ASC
        ")->fetchAll();

        $mesas = [];
        try {
            $mesas = $pdo->query("
                SELECT m.idmesa AS id, CONCAT(c.nombre, ' - Mesa ', m.numero) AS nombre
                FROM mesa m JOIN centro_votacion c ON c.idcentro = m.idcentro
                WHERE m.estado = 'activo' AND c.estado = 'activo'
                ORDER BY c.nombre ASC, m.numero ASC
            ")->fetchAll();
        } catch (PDOException $e) { /* módulo de votación aún no instalado */ }

        $trabs = $pdo->query("
            SELECT idtrabajo AS id, nombre FROM trabajo
            WHERE estado = 'activo' ORDER BY nombre ASC
        ")->fetchAll();

        $profs = $pdo->query("
            SELECT idprofesion AS id, nombre FROM profesion
            WHERE estado = 'activo' ORDER BY nombre ASC
        ")->fetchAll();

        $tipos = $pdo->query("
            SELECT idtipolider AS id, nombre FROM tipolider
            WHERE estado = 'activo' ORDER BY nombre ASC
        ")->fetchAll();

        $camps = $pdo->query("
            SELECT idcampania AS id, nombre FROM campania
            WHERE estado = 'activo' ORDER BY nombre ASC
        ")->fetchAll();

        responder(true, 'OK', [
            'comunidades' => $coms,
            'mesas'       => $mesas,
            'trabajos'    => $trabs,
            'profesiones' => $profs,
            'tiposLider'  => $tipos,
            'campanias'   => $camps,
        ]);
    } catch (PDOException $e) {
        responder(false, 'Error al obtener datos auxiliares.');
    }
}

// ─────────────────────────────────────────────────────────────
// CREAR
// ─────────────────────────────────────────────────────────────
function crearLider(array $d): void {
    $campos = extraerCampos($d);
    $err    = validarCampos($campos);
    if ($err) responder(false, $err);

    try {
        $pdo = conectar();

        // DPI único en lider Y simpatizante
        $chkL = $pdo->prepare("SELECT idlider FROM lider WHERE dpi = ?");
        $chkL->execute([$campos['dpi']]);
        if ($chkL->fetch()) responder(false, "El DPI \"{$campos['dpi']}\" ya está registrado como Líder.");

        $chkS = $pdo->prepare("SELECT idsimpatizante FROM simpatizante WHERE dpi = ?");
        $chkS->execute([$campos['dpi']]);
        if ($chkS->fetch()) responder(false, "El DPI \"{$campos['dpi']}\" ya está registrado como Simpatizante.");

        $errNom = verificarNombreUnico($pdo, $campos, 0);
        if ($errNom) responder(false, $errNom);

        $stmt = $pdo->prepare("
            INSERT INTO lider (
                alias,
                primer_nombre, segundo_nombre, tercer_nombre,
                primer_apellido, segundo_apellido, apellido_casado,
                dpi, fecha_nacimiento, telefono, direccion_exacta,
                idcomunidad, idtrabajo, tipo_comercio,
                idprofesion, graduado_de, idtipolider, idcampania,
                empadronado, vota_en, idmesa, observaciones
            ) VALUES (
                :alias,
                :primer_nombre, :segundo_nombre, :tercer_nombre,
                :primer_apellido, :segundo_apellido, :apellido_casado,
                :dpi, :fecha_nacimiento, :telefono, :direccion_exacta,
                :idcomunidad, :idtrabajo, :tipo_comercio,
                :idprofesion, :graduado_de, :idtipolider, :idcampania,
                :empadronado, :vota_en, :idmesa, :observaciones
            )
        ");
        $stmt->execute(buildParams($campos));
        bitacora('crear', 'lider', (int) $pdo->lastInsertId(), 'dpi=' . $campos['dpi']);
        responder(true, 'Líder registrado correctamente.');

    } catch (PDOException $e) {
        error_log('[POLITICA] lideres: ' . $e->getMessage());
        responder(false, 'Error al registrar el líder.');
    }
}

// ─────────────────────────────────────────────────────────────
// EDITAR
// ─────────────────────────────────────────────────────────────
function editarLider(array $d): void {
    $id = intval($d['idlider'] ?? 0);
    if (!$id) responder(false, 'ID no válido.');

    $campos = extraerCampos($d);
    $err    = validarCampos($campos);
    if ($err) responder(false, $err);

    try {
        $pdo = conectar();

        // DPI único: verificar en lider (excluyendo el actual) y en simpatizante
        $chkL = $pdo->prepare("SELECT idlider FROM lider WHERE dpi = ? AND idlider != ?");
        $chkL->execute([$campos['dpi'], $id]);
        if ($chkL->fetch()) responder(false, "El DPI \"{$campos['dpi']}\" ya está registrado en otro Líder.");

        $chkS = $pdo->prepare("SELECT idsimpatizante FROM simpatizante WHERE dpi = ?");
        $chkS->execute([$campos['dpi']]);
        if ($chkS->fetch()) responder(false, "El DPI \"{$campos['dpi']}\" ya está registrado como Simpatizante.");

        $errNom = verificarNombreUnico($pdo, $campos, $id);
        if ($errNom) responder(false, $errNom);

        $params        = buildParams($campos);
        $params[':id'] = $id;

        $stmt = $pdo->prepare("
            UPDATE lider SET
                alias            = :alias,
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
                idtipolider      = :idtipolider,
                idcampania       = :idcampania,
                empadronado      = :empadronado,
                vota_en          = :vota_en,
                idmesa           = :idmesa,
                observaciones    = :observaciones
            WHERE idlider = :id
        ");
        $stmt->execute($params);

        if ($stmt->rowCount() === 0) {
            $ex = $pdo->prepare("SELECT 1 FROM lider WHERE idlider = ?");
            $ex->execute([$id]);
            if (!$ex->fetch()) responder(false, 'No se encontró el líder.');
        } else {
            bitacora('editar', 'lider', $id, 'dpi=' . $campos['dpi']);
        }
        responder(true, 'Líder actualizado correctamente.');
    } catch (PDOException $e) {
        error_log('[POLITICA] lideres: ' . $e->getMessage());
        responder(false, 'Error al actualizar el líder.');
    }
}

// ─────────────────────────────────────────────────────────────
// ELIMINAR
// ─────────────────────────────────────────────────────────────
function eliminarLider(array $d): void {
    $id = intval($d['idlider'] ?? 0);
    if (!$id) responder(false, 'ID no válido.');

    try {
        $pdo = conectar();
        $chk = $pdo->prepare("SELECT idlider FROM lider WHERE idlider = ?");
        $chk->execute([$id]);
        if (!$chk->fetch()) responder(false, 'El líder no existe.');

        $pdo->prepare("DELETE FROM lider WHERE idlider = ?")->execute([$id]);
        bitacora('eliminar', 'lider', $id);
        responder(true, 'Líder eliminado correctamente.');
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            responder(false, 'No se puede eliminar: el líder tiene simpatizantes o asistencias registradas.');
        }
        responder(false, 'Error al eliminar el líder.');
    }
}

// ─────────────────────────────────────────────────────────────
// HELPERS
// ─────────────────────────────────────────────────────────────
function extraerCampos(array $d): array {
    $primer_nombre   = sanitizar($d['primer_nombre']    ?? '') ?? '';
    $primer_apellido = sanitizar($d['primer_apellido']  ?? '') ?? '';
    $dpi             = sanitizarDpi($d['dpi']           ?? '');
    $fecha_nac       = sanitizar($d['fecha_nacimiento'] ?? '') ?? '';
    $telefono        = sanitizarTelefono($d['telefono'] ?? '');
    $direccion       = sanitizar($d['direccion_exacta'] ?? '') ?? '';

    return [
        'alias'            => sanitizar($d['alias']            ?? ''),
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
        'idcomunidad'      => intval($d['idcomunidad']  ?? 0),
        'idtrabajo'        => intval($d['idtrabajo']    ?? 0),
        'tipo_comercio'    => sanitizar($d['tipo_comercio']  ?? ''),
        'idprofesion'      => intval($d['idprofesion']  ?? 0),
        'graduado_de'      => sanitizar($d['graduado_de']    ?? ''),
        'idtipolider'      => intval($d['idtipolider']  ?? 0),
        'idcampania'       => intval($d['idcampania']   ?? 0),
        'empadronado'      => in_array($d['empadronado'] ?? '', ['si','no'], true) ? $d['empadronado'] : 'no',
        'vota_en'          => intval($d['vota_en']      ?? 0),
        'idmesa'           => intval($d['idmesa']       ?? 0) ?: null,
        'observaciones'    => sanitizar($d['observaciones']  ?? ''),
    ];
}

function validarCampos(array $c): ?string {
    if (!$c['primer_nombre']   || mb_strlen($c['primer_nombre'])   < 2) return 'El primer nombre es obligatorio.';
    if (!$c['primer_apellido'] || mb_strlen($c['primer_apellido']) < 2) return 'El primer apellido es obligatorio.';

    // DPI: exactamente 13 dígitos (sin el +502, solo números)
    if (!preg_match('/^\d{13}$/', $c['dpi']))
        return 'El DPI debe tener exactamente 13 dígitos numéricos.';

    if (!$c['fecha_nacimiento'])
        return 'La fecha de nacimiento es obligatoria.';
    if (!fechaNacimientoValida($c['fecha_nacimiento']))
        return 'La fecha de nacimiento no es válida.';

    // Teléfono: debe ser +502 seguido de exactamente 8 dígitos
    if (!preg_match('/^\+502\d{8}$/', $c['telefono']))
        return 'El teléfono debe tener exactamente 8 dígitos (se guarda con +502).';

    if (!$c['direccion_exacta'])  return 'La dirección exacta es obligatoria.';
    if (!$c['idcomunidad'])       return 'Seleccione una comunidad.';
    if (!$c['vota_en'])           return 'Seleccione la comunidad donde vota.';
    if (!$c['idtrabajo'])         return 'Seleccione un trabajo/ocupación.';
    if (!$c['idprofesion'])       return 'Seleccione una profesión.';
    if (!$c['idtipolider'])       return 'Seleccione el tipo de líder.';
    if (!$c['idcampania'])        return 'Seleccione una campaña.';
    return null;
}

function buildParams(array $c): array {
    return [
        ':alias'            => $c['alias']            ?: null,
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
        ':idtipolider'      => $c['idtipolider'],
        ':idcampania'       => $c['idcampania'],
        ':empadronado'      => $c['empadronado'],
        ':vota_en'          => $c['vota_en'],
        ':idmesa'           => $c['idmesa'],
        ':observaciones'    => $c['observaciones']    ?: null,
    ];
}

function verificarNombreUnico(PDO $pdo, array $c, int $excludeId): ?string {
    $sql = "
        SELECT idlider FROM lider
        WHERE primer_apellido = :pa AND primer_nombre = :pn
          AND COALESCE(segundo_nombre,   '') = :sn
          AND COALESCE(tercer_nombre,    '') = :tn
          AND COALESCE(segundo_apellido, '') = :sa
          AND COALESCE(apellido_casado,  '') = :ac
    ";
    $params = [
        ':pn' => $c['primer_nombre'],
        ':pa' => $c['primer_apellido'],
        ':sn' => $c['segundo_nombre']   ?? '',
        ':tn' => $c['tercer_nombre']    ?? '',
        ':sa' => $c['segundo_apellido'] ?? '',
        ':ac' => $c['apellido_casado']  ?? '',
    ];
    if ($excludeId > 0) {
        $sql .= " AND idlider != :excl";
        $params[':excl'] = $excludeId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    if ($stmt->fetch()) {
        $nombre = trim("{$c['primer_nombre']} {$c['primer_apellido']}");
        return "Ya existe un líder registrado con ese nombre completo ({$nombre}).";
    }
    return null;
}

// Sanitiza texto general
function sanitizar(?string $v): ?string {
    if ($v === null) return null;
    $v = trim(escaparTexto($v));
    return $v !== '' ? $v : null;
}

// DPI: elimina todo lo que no sea dígito
function sanitizarDpi(string $v): string {
    return preg_replace('/\D/', '', trim($v));
}

// Teléfono: normaliza a +502XXXXXXXX
// Acepta: "55551234", "+50255551234", "50255551234"
function sanitizarTelefono(string $v): string {
    $v = trim($v);
    // Quitar el + si viene
    $sinPlus = ltrim($v, '+');
    // Si ya tiene 502 al inicio, dejarlo; si no, agregarlo
    if (str_starts_with($sinPlus, '502')) {
        return '+' . $sinPlus;
    }
    // Solo los 8 dígitos — agregar prefijo
    $soloDigitos = preg_replace('/\D/', '', $v);
    if (strlen($soloDigitos) === 8) {
        return '+502' . $soloDigitos;
    }
    // Retornar como vino para que la validación lo rechace si está mal
    return $v;
}