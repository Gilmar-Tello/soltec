<?php
/* ============================================================
   POLÍTICA — phpbackend/profesiones_crud.php
   Acciones: listar | crear | editar | toggleEstado | eliminar
   ============================================================ */
require_once 'config.php';
verificarSesionAPI();
setCabecerasJSON();
requerirAdmin();   // catálogos/informes: solo administradores

$body   = file_get_contents('php://input');
$data   = json_decode($body, true);
$accion = trim($data['accion'] ?? '');

switch ($accion) {
    case 'listar':       listarProfesiones();       break;
    case 'crear':        crearProfesion($data);     break;
    case 'editar':       editarProfesion($data);    break;
    case 'toggleEstado': toggleEstado($data);       break;
    case 'eliminar':     eliminarProfesion($data);  break;
    default:             responder(false, 'Acción no reconocida.');
}

// ════════════════════════════════════════════════════════
//  LISTAR
// ════════════════════════════════════════════════════════
function listarProfesiones(): void {
    try {
        $pdo  = conectar();
        $stmt = $pdo->query("
            SELECT idprofesion, nombre, estado, created_at
            FROM profesion
            ORDER BY nombre ASC
        ");
        responder(true, 'OK', $stmt->fetchAll());
    } catch (PDOException $e) {
        responder(false, 'Error al obtener las profesiones.');
    }
}

// ════════════════════════════════════════════════════════
//  CREAR
// ════════════════════════════════════════════════════════
function crearProfesion(array $d): void {
    $nombre = mayus($d['nombre'] ?? '');
    if (!$nombre || strlen($nombre) < 3) {
        responder(false, 'El nombre de la profesión es obligatorio (mín. 3 caracteres).');
    }

    try {
        $pdo = conectar();

        $chk = $pdo->prepare("SELECT idprofesion FROM profesion WHERE LOWER(nombre) = LOWER(?)");
        $chk->execute([$nombre]);
        if ($chk->fetch()) {
            responder(false, "Ya existe una profesión con el nombre \"{$nombre}\".");
        }

        $stmt = $pdo->prepare("INSERT INTO profesion (nombre, estado) VALUES (:nombre, :estado)");
        $stmt->execute([
            ':nombre' => $nombre,
            ':estado' => $d['estado'] === 'activo' ? 'activo' : 'inactivo',
        ]);

        responder(true, 'Profesión creada correctamente.');
    } catch (PDOException $e) {
        responder(false, 'Error al crear la profesión.');
    }
}

// ════════════════════════════════════════════════════════
//  EDITAR
// ════════════════════════════════════════════════════════
function editarProfesion(array $d): void {
    $id     = intval($d['idprofesion'] ?? 0);
    $nombre = mayus($d['nombre'] ?? '');

    if (!$id)                            responder(false, 'ID no válido.');
    if (!$nombre || strlen($nombre) < 3) responder(false, 'El nombre es obligatorio (mín. 3 caracteres).');

    try {
        $pdo = conectar();

        $chk = $pdo->prepare("
            SELECT idprofesion FROM profesion
            WHERE LOWER(nombre) = LOWER(?) AND idprofesion != ?
        ");
        $chk->execute([$nombre, $id]);
        if ($chk->fetch()) {
            responder(false, "Ya existe otra profesión con el nombre \"{$nombre}\".");
        }

        $stmt = $pdo->prepare("
            UPDATE profesion SET nombre = :nombre, estado = :estado
            WHERE idprofesion = :id
        ");
        $stmt->execute([
            ':nombre' => $nombre,
            ':estado' => $d['estado'] === 'activo' ? 'activo' : 'inactivo',
            ':id'     => $id,
        ]);

        if ($stmt->rowCount() === 0) responder(false, 'No se encontró la profesión o no hubo cambios.');

        responder(true, 'Profesión actualizada correctamente.');
    } catch (PDOException $e) {
        responder(false, 'Error al actualizar la profesión.');
    }
}

// ════════════════════════════════════════════════════════
//  TOGGLE ESTADO
// ════════════════════════════════════════════════════════
function toggleEstado(array $d): void {
    $id     = intval($d['idprofesion'] ?? 0);
    $estado = $d['estado'] ?? '';

    if (!$id) responder(false, 'ID no válido.');
    if (!in_array($estado, ['activo', 'inactivo'])) responder(false, 'Estado no válido.');

    try {
        $pdo  = conectar();
        $stmt = $pdo->prepare("UPDATE profesion SET estado = ? WHERE idprofesion = ?");
        $stmt->execute([$estado, $id]);

        if ($stmt->rowCount() === 0) responder(false, 'No se encontró la profesión.');

        responder(true, $estado === 'activo' ? 'Profesión activada.' : 'Profesión desactivada.');
    } catch (PDOException $e) {
        responder(false, 'Error al cambiar el estado.');
    }
}

// ════════════════════════════════════════════════════════
//  ELIMINAR
// ════════════════════════════════════════════════════════
function eliminarProfesion(array $d): void {
    $id = intval($d['idprofesion'] ?? 0);
    if (!$id) responder(false, 'ID no válido.');

    try {
        $pdo = conectar();

        $chk = $pdo->prepare("SELECT idprofesion FROM profesion WHERE idprofesion = ?");
        $chk->execute([$id]);
        if (!$chk->fetch()) responder(false, 'La profesión no existe.');

        $stmt = $pdo->prepare("DELETE FROM profesion WHERE idprofesion = ?");
        $stmt->execute([$id]);

        responder(true, 'Profesión eliminada correctamente.');
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            responder(false, 'No se puede eliminar: existen líderes con esta profesión asignada.');
        }
        responder(false, 'Error al eliminar la profesión.');
    }
}

// ════════════════════════════════════════════════════════
//  HELPERS
// ════════════════════════════════════════════════════════

/**
 * Limpiar y convertir a MAYÚSCULAS
 */
function mayus(?string $v): ?string {
    if ($v === null) return null;
    $v = trim(escaparTexto($v));
    return $v !== '' ? mb_strtoupper($v, 'UTF-8') : null;
}

/**
 * Limpiar preservando capitalización original
 */
function sanitizar(?string $v): ?string {
    if ($v === null) return null;
    $v = trim(escaparTexto($v));
    return $v !== '' ? $v : null;
}