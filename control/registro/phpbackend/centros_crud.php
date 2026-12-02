<?php
/* ============================================================
   POLÍTICA — phpbackend/centros_crud.php
   Centros de votación y sus mesas.
   Acciones: listar | crear | editar | toggleEstado | eliminar
             mesasListar | mesasCrearLote | mesaEditar | mesaEliminar
             catalogos (comunidades + fiscales activos)
   ============================================================ */
require_once 'config.php';
verificarSesionAPI();
setCabecerasJSON();
requerirAdmin();
require_once 'votacion_lib.php';

$data   = json_decode(file_get_contents('php://input'), true) ?: [];
$accion = trim($data['accion'] ?? '');
if (!in_array($accion, ['listar', 'mesasListar', 'catalogos'], true)) register_shutdown_function('invalidarResumen');

switch ($accion) {
    case 'listar':         listarCentros();          break;
    case 'crear':          crearCentro($data);       break;
    case 'editar':         editarCentro($data);      break;
    case 'toggleEstado':   toggleCentro($data);      break;
    case 'eliminar':       eliminarCentro($data);    break;
    case 'mesasListar':    mesasListar($data);       break;
    case 'mesasCrearLote': mesasCrearLote($data);    break;
    case 'mesaEditar':     mesaEditar($data);        break;
    case 'mesaEliminar':   mesaEliminar($data);      break;
    case 'catalogos':      catalogos();              break;
    default:               responder(false, 'Acción no reconocida.');
}

function mayus(?string $v): ?string {
    if ($v === null) return null;
    $v = trim(escaparTexto($v));
    return $v !== '' ? mb_strtoupper($v, 'UTF-8') : null;
}

function catalogos(): void {
    try {
        $pdo = conectar();
        $com = $pdo->query("SELECT idcomunidad AS id, nombre FROM comunidad WHERE estado='activo' ORDER BY nombre")->fetchAll();
        $fis = $pdo->query("SELECT idusuario AS id, CONCAT(primer_nombre,' ',primer_apellido) AS nombre, usuario
                            FROM usuario WHERE rol='fiscal' AND estado='activo' ORDER BY primer_nombre")->fetchAll();
        responder(true, 'OK', ['comunidades' => $com, 'fiscales' => $fis]);
    } catch (PDOException $e) {
        responder(false, 'Error al cargar catálogos.');
    }
}

// ── CENTROS ──────────────────────────────────────────────
function listarCentros(): void {
    try {
        $st = conectar()->query("
            SELECT c.idcentro, c.numero, c.nombre, c.direccion, c.tipo, c.idcomunidad,
                   co.nombre AS comunidad_nombre, c.estado, c.created_at,
                   (SELECT COUNT(*) FROM mesa m WHERE m.idcentro = c.idcentro) AS total_mesas,
                   (SELECT COALESCE(SUM(m.electores),0) FROM mesa m WHERE m.idcentro = c.idcentro) AS total_electores
            FROM centro_votacion c
            LEFT JOIN comunidad co ON co.idcomunidad = c.idcomunidad
            ORDER BY c.nombre ASC");
        responder(true, 'OK', $st->fetchAll());
    } catch (PDOException $e) {
        responder(false, 'Error al obtener los centros de votación.');
    }
}

function validarCentro(array $d): array {
    $nombre = mayus($d['nombre'] ?? '');
    if (!$nombre || mb_strlen($nombre) < 3) responder(false, 'El nombre del centro es obligatorio (mín. 3 caracteres).');
    $numero = trim(escaparTexto((string)($d['numero'] ?? '')));
    $dir    = trim(escaparTexto((string)($d['direccion'] ?? '')));
    $tipo   = ($d['tipo'] ?? '') === 'rural' ? 'rural' : 'urbano';
    $com    = intval($d['idcomunidad'] ?? 0) ?: null;
    $est    = ($d['estado'] ?? '') === 'inactivo' ? 'inactivo' : 'activo';
    return [$nombre, $numero !== '' ? mb_substr($numero, 0, 20) : null, $dir !== '' ? mb_substr($dir, 0, 200) : null, $tipo, $com, $est];
}

function crearCentro(array $d): void {
    [$nombre, $numero, $dir, $tipo, $com, $est] = validarCentro($d);
    try {
        $pdo = conectar();
        $chk = $pdo->prepare("SELECT 1 FROM centro_votacion WHERE LOWER(nombre)=LOWER(?)");
        $chk->execute([$nombre]);
        if ($chk->fetch()) responder(false, "Ya existe un centro con el nombre \"{$nombre}\".");
        $pdo->prepare("INSERT INTO centro_votacion (numero,nombre,direccion,tipo,idcomunidad,estado) VALUES (?,?,?,?,?,?)")
            ->execute([$numero, $nombre, $dir, $tipo, $com, $est]);
        bitacora('crear', 'centro_votacion', (int)$pdo->lastInsertId(), $nombre);
        responder(true, 'Centro de votación creado correctamente.');
    } catch (PDOException $e) {
        responder(false, 'Error al crear el centro.');
    }
}

function editarCentro(array $d): void {
    $id = intval($d['idcentro'] ?? 0);
    if (!$id) responder(false, 'ID no válido.');
    [$nombre, $numero, $dir, $tipo, $com, $est] = validarCentro($d);
    try {
        $pdo = conectar();
        $chk = $pdo->prepare("SELECT 1 FROM centro_votacion WHERE LOWER(nombre)=LOWER(?) AND idcentro<>?");
        $chk->execute([$nombre, $id]);
        if ($chk->fetch()) responder(false, "Ya existe otro centro con el nombre \"{$nombre}\".");
        $pdo->prepare("UPDATE centro_votacion SET numero=?, nombre=?, direccion=?, tipo=?, idcomunidad=?, estado=? WHERE idcentro=?")
            ->execute([$numero, $nombre, $dir, $tipo, $com, $est, $id]);
        bitacora('editar', 'centro_votacion', $id, $nombre);
        responder(true, 'Centro de votación actualizado correctamente.');
    } catch (PDOException $e) {
        responder(false, 'Error al actualizar el centro.');
    }
}

function toggleCentro(array $d): void {
    $id = intval($d['idcentro'] ?? 0);
    $est = $d['estado'] ?? '';
    if (!$id || !in_array($est, ['activo','inactivo'], true)) responder(false, 'Datos no válidos.');
    try {
        conectar()->prepare("UPDATE centro_votacion SET estado=? WHERE idcentro=?")->execute([$est, $id]);
        responder(true, $est === 'activo' ? 'Centro activado.' : 'Centro desactivado.');
    } catch (PDOException $e) {
        responder(false, 'Error al cambiar el estado.');
    }
}

function eliminarCentro(array $d): void {
    $id = intval($d['idcentro'] ?? 0);
    if (!$id) responder(false, 'ID no válido.');
    try {
        $pdo = conectar();
        $st = $pdo->prepare("DELETE FROM centro_votacion WHERE idcentro=?");
        $st->execute([$id]);
        if (!$st->rowCount()) responder(false, 'El centro no existe.');
        bitacora('eliminar', 'centro_votacion', $id, '');
        responder(true, 'Centro eliminado junto con sus mesas.');
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') responder(false, 'No se puede eliminar: tiene datos asociados.');
        responder(false, 'Error al eliminar el centro.');
    }
}

// ── MESAS ────────────────────────────────────────────────
function mesasListar(array $d): void {
    $id = intval($d['idcentro'] ?? 0);
    if (!$id) responder(false, 'ID no válido.');
    try {
        $st = conectar()->prepare("
            SELECT m.idmesa, m.numero, m.electores, m.idfiscal, m.estado,
                   CONCAT(u.primer_nombre,' ',u.primer_apellido) AS fiscal_nombre
            FROM mesa m LEFT JOIN usuario u ON u.idusuario = m.idfiscal
            WHERE m.idcentro = ? ORDER BY m.numero ASC");
        $st->execute([$id]);
        responder(true, 'OK', $st->fetchAll());
    } catch (PDOException $e) {
        responder(false, 'Error al obtener las mesas.');
    }
}

/** Crea mesas numeradas del desde al hasta (omite las que ya existen). */
function mesasCrearLote(array $d): void {
    $id    = intval($d['idcentro'] ?? 0);
    $desde = intval($d['desde'] ?? 0);
    $hasta = intval($d['hasta'] ?? 0);
    $elec  = ($d['electores'] ?? '') === '' ? null : max(0, intval($d['electores']));
    if (!$id) responder(false, 'ID no válido.');
    if ($desde < 1 || $hasta < $desde) responder(false, 'Rango de mesas no válido.');
    if ($hasta - $desde + 1 > 200)     responder(false, 'Máximo 200 mesas por operación.');
    try {
        $pdo = conectar();
        $ins = $pdo->prepare("INSERT IGNORE INTO mesa (idcentro, numero, electores) VALUES (?,?,?)");
        $creadas = 0;
        $pdo->beginTransaction();
        for ($n = $desde; $n <= $hasta; $n++) {
            $ins->execute([$id, $n, $elec]);
            $creadas += $ins->rowCount();
        }
        $pdo->commit();
        bitacora('crear', 'mesa', $id, "mesas $desde-$hasta ($creadas nuevas)");
        responder(true, $creadas . ' mesa(s) creada(s)' . ($creadas < ($hasta-$desde+1) ? ' (las demás ya existían).' : '.'));
    } catch (PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        responder(false, 'Error al crear las mesas.');
    }
}

function mesaEditar(array $d): void {
    $id   = intval($d['idmesa'] ?? 0);
    $elec = ($d['electores'] ?? '') === '' ? null : max(0, intval($d['electores']));
    $fis  = intval($d['idfiscal'] ?? 0) ?: null;
    $est  = ($d['estado'] ?? '') === 'inactivo' ? 'inactivo' : 'activo';
    if (!$id) responder(false, 'ID no válido.');
    try {
        $pdo = conectar();
        if ($fis) {
            $c = $pdo->prepare("SELECT 1 FROM usuario WHERE idusuario=? AND rol='fiscal' AND estado='activo'");
            $c->execute([$fis]);
            if (!$c->fetch()) responder(false, 'El fiscal seleccionado no es válido.');
        }
        $pdo->prepare("UPDATE mesa SET electores=?, idfiscal=?, estado=? WHERE idmesa=?")
            ->execute([$elec, $fis, $est, $id]);
        bitacora('editar', 'mesa', $id, 'fiscal=' . ($fis ?? 'ninguno'));
        responder(true, 'Mesa actualizada.');
    } catch (PDOException $e) {
        responder(false, 'Error al actualizar la mesa.');
    }
}

function mesaEliminar(array $d): void {
    $id = intval($d['idmesa'] ?? 0);
    if (!$id) responder(false, 'ID no válido.');
    try {
        $st = conectar()->prepare("DELETE FROM mesa WHERE idmesa=?");
        $st->execute([$id]);
        if (!$st->rowCount()) responder(false, 'La mesa no existe.');
        bitacora('eliminar', 'mesa', $id, '');
        responder(true, 'Mesa eliminada.');
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') responder(false, 'No se puede eliminar: la mesa tiene actas registradas.');
        responder(false, 'Error al eliminar la mesa.');
    }
}
