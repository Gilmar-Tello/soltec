<?php
/* ============================================================
   POLÍTICA — phpbackend/trabajos_crud.php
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
    case 'listar':       listarTrabajos();       break;
    case 'crear':        crearTrabajo($data);    break;
    case 'editar':       editarTrabajo($data);   break;
    case 'toggleEstado': toggleEstado($data);    break;
    case 'eliminar':     eliminarTrabajo($data); break;
    default:             responder(false, 'Acción no reconocida.');
}

// ════════════════════════════════════════════════════════
//  LISTAR
// ════════════════════════════════════════════════════════
function listarTrabajos(): void {
    try {
        $pdo  = conectar();
        $stmt = $pdo->query("
            SELECT idtrabajo, nombre, estado, created_at
            FROM trabajo
            ORDER BY nombre ASC
        ");
        responder(true, 'OK', $stmt->fetchAll());
    } catch (PDOException $e) {
        responder(false, 'Error al obtener los trabajos.');
    }
}

// ════════════════════════════════════════════════════════
//  CREAR
// ════════════════════════════════════════════════════════
function crearTrabajo(array $d): void {
    $nombre = mayus($d['nombre'] ?? '');
    if (!$nombre || strlen($nombre) < 3) {
        responder(false, 'El nombre del trabajo es obligatorio (mín. 3 caracteres).');
    }

    try {
        $pdo = conectar();

        $chk = $pdo->prepare("SELECT idtrabajo FROM trabajo WHERE LOWER(nombre) = LOWER(?)");
        $chk->execute([$nombre]);
        if ($chk->fetch()) {
            responder(false, "Ya existe un trabajo con el nombre \"{$nombre}\".");
        }

        $stmt = $pdo->prepare("INSERT INTO trabajo (nombre, estado) VALUES (:nombre, :estado)");
        $stmt->execute([
            ':nombre' => $nombre,
            ':estado' => ($d['estado'] ?? '') === 'activo' ? 'activo' : 'inactivo',
        ]);

        responder(true, 'Trabajo creado correctamente.');
    } catch (PDOException $e) {
        responder(false, 'Error al crear el trabajo.');
    }
}

// ════════════════════════════════════════════════════════
//  EDITAR
// ════════════════════════════════════════════════════════
function editarTrabajo(array $d): void {
    $id     = intval($d['idtrabajo'] ?? 0);
    $nombre = mayus($d['nombre'] ?? '');

    if (!$id)                            responder(false, 'ID no válido.');
    if (!$nombre || strlen($nombre) < 3) responder(false, 'El nombre es obligatorio (mín. 3 caracteres).');

    try {
        $pdo = conectar();

        $chk = $pdo->prepare("
            SELECT idtrabajo FROM trabajo
            WHERE LOWER(nombre) = LOWER(?) AND idtrabajo != ?
        ");
        $chk->execute([$nombre, $id]);
        if ($chk->fetch()) {
            responder(false, "Ya existe otro trabajo con el nombre \"{$nombre}\".");
        }

        $stmt = $pdo->prepare("
            UPDATE trabajo SET nombre = :nombre, estado = :estado
            WHERE idtrabajo = :id
        ");
        $stmt->execute([
            ':nombre' => $nombre,
            ':estado' => ($d['estado'] ?? '') === 'activo' ? 'activo' : 'inactivo',
            ':id'     => $id,
        ]);

        if ($stmt->rowCount() === 0) responder(false, 'No se encontró el trabajo o no hubo cambios.');

        responder(true, 'Trabajo actualizado correctamente.');
    } catch (PDOException $e) {
        responder(false, 'Error al actualizar el trabajo.');
    }
}

// ════════════════════════════════════════════════════════
//  TOGGLE ESTADO
// ════════════════════════════════════════════════════════
function toggleEstado(array $d): void {
    $id     = intval($d['idtrabajo'] ?? 0);
    $estado = $d['estado'] ?? '';

    if (!$id) responder(false, 'ID no válido.');
    if (!in_array($estado, ['activo', 'inactivo'])) responder(false, 'Estado no válido.');

    try {
        $pdo  = conectar();
        $stmt = $pdo->prepare("UPDATE trabajo SET estado = ? WHERE idtrabajo = ?");
        $stmt->execute([$estado, $id]);

        if ($stmt->rowCount() === 0) responder(false, 'No se encontró el trabajo.');

        responder(true, $estado === 'activo' ? 'Trabajo activado.' : 'Trabajo desactivado.');
    } catch (PDOException $e) {
        responder(false, 'Error al cambiar el estado.');
    }
}

// ════════════════════════════════════════════════════════
//  ELIMINAR
// ════════════════════════════════════════════════════════
function eliminarTrabajo(array $d): void {
    $id = intval($d['idtrabajo'] ?? 0);
    if (!$id) responder(false, 'ID no válido.');

    try {
        $pdo = conectar();

        $chk = $pdo->prepare("SELECT idtrabajo FROM trabajo WHERE idtrabajo = ?");
        $chk->execute([$id]);
        if (!$chk->fetch()) responder(false, 'El trabajo no existe.');

        $stmt = $pdo->prepare("DELETE FROM trabajo WHERE idtrabajo = ?");
        $stmt->execute([$id]);

        responder(true, 'Trabajo eliminado correctamente.');
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            responder(false, 'No se puede eliminar: existen registros que usan este trabajo.');
        }
        responder(false, 'Error al eliminar el trabajo.');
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