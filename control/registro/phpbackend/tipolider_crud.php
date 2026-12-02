<?php
/* ============================================================
   POLÍTICA — phpbackend/tipolider_crud.php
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
    case 'listar':       listarTipos();         break;
    case 'crear':        crearTipo($data);      break;
    case 'editar':       editarTipo($data);     break;
    case 'toggleEstado': toggleEstado($data);   break;
    case 'eliminar':     eliminarTipo($data);   break;
    default:             responder(false, 'Acción no reconocida.');
}

// ════════════════════════════════════════════════════════
//  LISTAR
// ════════════════════════════════════════════════════════
function listarTipos(): void {
    try {
        $pdo  = conectar();
        $stmt = $pdo->query("
            SELECT idtipolider, nombre, estado, created_at
            FROM tipolider
            ORDER BY nombre ASC
        ");
        responder(true, 'OK', $stmt->fetchAll());
    } catch (PDOException $e) {
        responder(false, 'Error al obtener los tipos de líder.');
    }
}

// ════════════════════════════════════════════════════════
//  CREAR
// ════════════════════════════════════════════════════════
function crearTipo(array $d): void {
    $nombre = mayus($d['nombre'] ?? '');
    if (!$nombre || strlen($nombre) < 3) {
        responder(false, 'El nombre del tipo es obligatorio (mín. 3 caracteres).');
    }

    try {
        $pdo = conectar();

        $chk = $pdo->prepare("SELECT idtipolider FROM tipolider WHERE LOWER(nombre) = LOWER(?)");
        $chk->execute([$nombre]);
        if ($chk->fetch()) {
            responder(false, "Ya existe un tipo de líder con el nombre \"{$nombre}\".");
        }

        $stmt = $pdo->prepare("
            INSERT INTO tipolider (nombre, estado)
            VALUES (:nombre, :estado)
        ");
        $stmt->execute([
            ':nombre' => $nombre,
            ':estado' => $d['estado'] === 'activo' ? 'activo' : 'inactivo',
        ]);

        responder(true, 'Tipo de líder creado correctamente.');
    } catch (PDOException $e) {
        responder(false, 'Error al crear el tipo de líder.');
    }
}

// ════════════════════════════════════════════════════════
//  EDITAR
// ════════════════════════════════════════════════════════
function editarTipo(array $d): void {
    $id     = intval($d['idtipolider'] ?? 0);
    $nombre = mayus($d['nombre'] ?? '');

    if (!$id)                            responder(false, 'ID no válido.');
    if (!$nombre || strlen($nombre) < 3) responder(false, 'El nombre es obligatorio (mín. 3 caracteres).');

    try {
        $pdo = conectar();

        $chk = $pdo->prepare("
            SELECT idtipolider FROM tipolider
            WHERE LOWER(nombre) = LOWER(?) AND idtipolider != ?
        ");
        $chk->execute([$nombre, $id]);
        if ($chk->fetch()) {
            responder(false, "Ya existe otro tipo con el nombre \"{$nombre}\".");
        }

        $stmt = $pdo->prepare("
            UPDATE tipolider SET nombre = :nombre, estado = :estado
            WHERE idtipolider = :id
        ");
        $stmt->execute([
            ':nombre' => $nombre,
            ':estado' => $d['estado'] === 'activo' ? 'activo' : 'inactivo',
            ':id'     => $id,
        ]);

        if ($stmt->rowCount() === 0) {
            responder(false, 'No se encontró el tipo o no hubo cambios.');
        }

        responder(true, 'Tipo de líder actualizado correctamente.');
    } catch (PDOException $e) {
        responder(false, 'Error al actualizar el tipo de líder.');
    }
}

// ════════════════════════════════════════════════════════
//  TOGGLE ESTADO
// ════════════════════════════════════════════════════════
function toggleEstado(array $d): void {
    $id     = intval($d['idtipolider'] ?? 0);
    $estado = $d['estado'] ?? '';

    if (!$id) responder(false, 'ID no válido.');
    if (!in_array($estado, ['activo', 'inactivo'])) responder(false, 'Estado no válido.');

    try {
        $pdo  = conectar();
        $stmt = $pdo->prepare("UPDATE tipolider SET estado = ? WHERE idtipolider = ?");
        $stmt->execute([$estado, $id]);

        if ($stmt->rowCount() === 0) responder(false, 'No se encontró el tipo.');

        $msg = $estado === 'activo' ? 'Tipo activado.' : 'Tipo desactivado.';
        responder(true, $msg);
    } catch (PDOException $e) {
        responder(false, 'Error al cambiar el estado.');
    }
}

// ════════════════════════════════════════════════════════
//  ELIMINAR
// ════════════════════════════════════════════════════════
function eliminarTipo(array $d): void {
    $id = intval($d['idtipolider'] ?? 0);
    if (!$id) responder(false, 'ID no válido.');

    try {
        $pdo = conectar();

        $chk = $pdo->prepare("SELECT idtipolider FROM tipolider WHERE idtipolider = ?");
        $chk->execute([$id]);
        if (!$chk->fetch()) responder(false, 'El tipo no existe.');

        $stmt = $pdo->prepare("DELETE FROM tipolider WHERE idtipolider = ?");
        $stmt->execute([$id]);

        responder(true, 'Tipo de líder eliminado correctamente.');
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            responder(false, 'No se puede eliminar: existen líderes con este tipo asignado.');
        }
        responder(false, 'Error al eliminar el tipo de líder.');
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