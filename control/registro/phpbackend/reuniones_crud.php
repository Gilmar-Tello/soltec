<?php
/* ============================================================
   POLÍTICA — phpbackend/reuniones_crud.php
   Acciones: listar | auxiliares | crear | editar
             | cambiarEstado | eliminar
   BD (según tu .sql):
   - reunion.idcampania
   - tabla campania.idcampania
   ============================================================ */
require_once 'config.php';
verificarSesionAPI();
setCabecerasJSON();

$body   = file_get_contents('php://input');
$data   = json_decode($body, true);
$accion = trim($data['accion'] ?? '');

bloquearEliminacionDigitador($accion);

switch ($accion) {
    case 'listar':        listarReunionesFn();        break;
    case 'auxiliares':    obtenerAuxiliares();        break;
    case 'crear':         crearReunion($data);        break;
    case 'editar':        editarReunion($data);       break;
    case 'cambiarEstado': cambiarEstadoReunion($data);break;
    case 'eliminar':      eliminarReunion($data);     break;
    default:              responder(false, 'Acción no reconocida.');
}

// ─────────────────────────────────────────────────────────────
// LISTAR (con JOIN a comunidad y campania)
// ─────────────────────────────────────────────────────────────
function listarReunionesFn(): void {
    try {
        $pdo  = conectar();
        $stmt = $pdo->query("
            SELECT
                r.idreunion,
                r.titulo,
                r.descripcion,
                r.lugar,
                r.idcomunidad,
                c.nombre  AS comunidad_nombre,
                r.idcampania,
                ca.nombre AS campania_nombre,
                r.fecha_reunion,
                r.estado,
                r.created_at
            FROM reunion r
            LEFT JOIN comunidad c ON r.idcomunidad = c.idcomunidad
            LEFT JOIN campania  ca ON r.idcampania  = ca.idcampania
            ORDER BY r.fecha_reunion DESC
        ");
        responder(true, 'OK', $stmt->fetchAll());
    } catch (PDOException $e) {
        responder(false, 'Error al obtener las reuniones.');
    }
}

// ─────────────────────────────────────────────────────────────
// AUXILIARES (comunidades y campanias para los selects)
// ─────────────────────────────────────────────────────────────
function obtenerAuxiliares(): void {
    try {
        $pdo = conectar();

        $coms  = $pdo->query("
            SELECT idcomunidad AS id, nombre
            FROM comunidad
            WHERE estado = 'activo'
            ORDER BY nombre ASC
        ")->fetchAll();

        $camps = $pdo->query("
            SELECT idcampania AS id, nombre
            FROM campania
            WHERE estado = 'activo'
            ORDER BY nombre ASC
        ")->fetchAll();

        // Importante: devolver 'campanias' (sin ñ) para que el JS no falle
        responder(true, 'OK', [
            'comunidades' => $coms,
            'campanias'   => $camps,
        ]);
    } catch (PDOException $e) {
        responder(false, 'Error al obtener datos auxiliares.');
    }
}

// ─────────────────────────────────────────────────────────────
// CREAR
// ─────────────────────────────────────────────────────────────
function crearReunion(array $d): void {
    $titulo  = sanitizar($d['titulo']        ?? '');
    $lugar   = sanitizar($d['lugar']         ?? '');
    $desc    = sanitizar($d['descripcion']   ?? '');
    $fecha   = sanitizar($d['fecha_reunion'] ?? '');

    $idcom   = !empty($d['idcomunidad']) ? intval($d['idcomunidad']) : null;
    $idcamp  = !empty($d['idcampania'])  ? intval($d['idcampania'])  : null;

    $estado  = estadoValido($d['estado'] ?? '');

    if (!$titulo || strlen($titulo) < 3) responder(false, 'El título es obligatorio (mín. 3 caracteres).');
    if (!$lugar  || strlen($lugar)  < 3) responder(false, 'El lugar es obligatorio (mín. 3 caracteres).');
    if (!$fecha)                         responder(false, 'La fecha y hora son obligatorias.');
    if (!validarFecha($fecha))           responder(false, 'Formato de fecha inválido.');

    // datetime-local: "YYYY-MM-DDTHH:MM" → MySQL: "YYYY-MM-DD HH:MM"
    $fecha = str_replace('T', ' ', $fecha);

    try {
        $pdo = conectar();

        if (!session_id()) session_start();
        $creadoPor = intval($_SESSION['idusuario'] ?? 1);

        $stmt = $pdo->prepare("
            INSERT INTO reunion
                (titulo, descripcion, lugar, idcomunidad, idcampania,
                 fecha_reunion, estado, creado_por)
            VALUES
                (:titulo, :desc, :lugar, :idcom, :idcamp,
                 :fecha, :estado, :creadoPor)
        ");
        $stmt->execute([
            ':titulo'    => $titulo,
            ':desc'      => $desc ?: null,
            ':lugar'     => $lugar,
            ':idcom'     => $idcom,
            ':idcamp'    => $idcamp,
            ':fecha'     => $fecha,
            ':estado'    => $estado,
            ':creadoPor' => $creadoPor,
        ]);

        responder(true, 'Reunión creada correctamente.');
    } catch (PDOException $e) {
        responder(false, 'Error al crear la reunión.');
    }
}

// ─────────────────────────────────────────────────────────────
// EDITAR
// ─────────────────────────────────────────────────────────────
function editarReunion(array $d): void {
    $id     = intval($d['idreunion'] ?? 0);
    $titulo = sanitizar($d['titulo']        ?? '');
    $lugar  = sanitizar($d['lugar']         ?? '');
    $desc   = sanitizar($d['descripcion']   ?? '');
    $fecha  = sanitizar($d['fecha_reunion'] ?? '');

    $idcom  = !empty($d['idcomunidad']) ? intval($d['idcomunidad']) : null;
    $idcamp = !empty($d['idcampania'])  ? intval($d['idcampania'])  : null;

    $estado = estadoValido($d['estado'] ?? '');

    if (!$id)                            responder(false, 'ID no válido.');
    if (!$titulo || strlen($titulo) < 3) responder(false, 'El título es obligatorio.');
    if (!$lugar  || strlen($lugar)  < 3) responder(false, 'El lugar es obligatorio.');
    if (!$fecha || !validarFecha($fecha))responder(false, 'Fecha inválida u obligatoria.');

    $fecha = str_replace('T', ' ', $fecha);

    try {
        $pdo  = conectar();
        $stmt = $pdo->prepare("
            UPDATE reunion
            SET titulo        = :titulo,
                descripcion   = :desc,
                lugar         = :lugar,
                idcomunidad   = :idcom,
                idcampania    = :idcamp,
                fecha_reunion = :fecha,
                estado        = :estado
            WHERE idreunion = :id
        ");
        $stmt->execute([
            ':titulo' => $titulo,
            ':desc'   => $desc ?: null,
            ':lugar'  => $lugar,
            ':idcom'  => $idcom,
            ':idcamp' => $idcamp,
            ':fecha'  => $fecha,
            ':estado' => $estado,
            ':id'     => $id,
        ]);

        if ($stmt->rowCount() === 0) responder(false, 'No se encontró la reunión o no hubo cambios.');
        responder(true, 'Reunión actualizada correctamente.');
    } catch (PDOException $e) {
        responder(false, 'Error al actualizar la reunión.');
    }
}

// ─────────────────────────────────────────────────────────────
// CAMBIAR ESTADO
// ─────────────────────────────────────────────────────────────
function cambiarEstadoReunion(array $d): void {
    $id     = intval($d['idreunion'] ?? 0);
    $estado = estadoValido($d['estado'] ?? '');

    if (!$id) responder(false, 'ID no válido.');

    try {
        $pdo  = conectar();
        $stmt = $pdo->prepare("UPDATE reunion SET estado = ? WHERE idreunion = ?");
        $stmt->execute([$estado, $id]);

        if ($stmt->rowCount() === 0) responder(false, 'No se encontró la reunión.');
        responder(true, 'Estado actualizado correctamente.');
    } catch (PDOException $e) {
        responder(false, 'Error al cambiar el estado.');
    }
}

// ─────────────────────────────────────────────────────────────
// ELIMINAR
// ─────────────────────────────────────────────────────────────
function eliminarReunion(array $d): void {
    $id = intval($d['idreunion'] ?? 0);
    if (!$id) responder(false, 'ID no válido.');

    try {
        $pdo = conectar();

        $chk = $pdo->prepare("SELECT idreunion FROM reunion WHERE idreunion = ?");
        $chk->execute([$id]);
        if (!$chk->fetch()) responder(false, 'La reunión no existe.');

        $pdo->prepare("DELETE FROM reunion WHERE idreunion = ?")->execute([$id]);
        responder(true, 'Reunión eliminada correctamente.');
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            responder(false, 'No se puede eliminar: existen registros relacionados para esta reunión.');
        }
        responder(false, 'Error al eliminar la reunión.');
    }
}

// ─────────────────────────────────────────────────────────────
// HELPERS
// ─────────────────────────────────────────────────────────────
function estadoValido(string $e): string {
    return in_array($e, ['programada', 'realizada', 'cancelada'], true) ? $e : 'programada';
}

function validarFecha(string $f): bool {
    $f = str_replace('T', ' ', $f);
    $dt = DateTime::createFromFormat('Y-m-d H:i', $f)
       ?? DateTime::createFromFormat('Y-m-d H:i:s', $f);
    return $dt !== false;
}

function sanitizar(?string $v): ?string {
    if ($v === null) return null;
    $v = trim(escaparTexto($v));
    return $v !== '' ? $v : null;
}