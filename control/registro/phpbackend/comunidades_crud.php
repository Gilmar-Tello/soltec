<?php
/* ============================================================
   POLÍTICA — phpbackend/comunidades_crud.php
   Acciones: listar | crear | editar | toggleEstado | eliminar
   ============================================================ */
require_once 'config.php';
verificarSesionAPI();
setCabecerasJSON();
requerirAdmin();   // catálogos/informes: solo administradores
require_once 'votacion_lib.php';

$body   = file_get_contents('php://input');
$data   = json_decode($body, true);
$accion = trim($data['accion'] ?? '');
if ($accion !== 'listar') register_shutdown_function('invalidarResumen');   // los nombres salen en la pantalla

switch ($accion) {
    case 'listar':       listarComunidades();      break;
    case 'crear':        crearComunidad($data);    break;
    case 'editar':       editarComunidad($data);   break;
    case 'toggleEstado': toggleEstado($data);      break;
    case 'eliminar':     eliminarComunidad($data); break;
    default:             responder(false, 'Acción no reconocida.');
}

// ════════════════════════════════════════════════════════
//  LISTAR
// ════════════════════════════════════════════════════════
function listarComunidades(): void {
    try {
        $pdo  = conectar();
        $stmt = $pdo->query("
            SELECT idcomunidad, nombre, estado, created_at
            FROM comunidad
            ORDER BY nombre ASC
        ");
        responder(true, 'OK', $stmt->fetchAll());
    } catch (PDOException $e) {
        responder(false, 'Error al obtener las comunidades.');
    }
}

// ════════════════════════════════════════════════════════
//  CREAR
// ════════════════════════════════════════════════════════
function crearComunidad(array $d): void {
    $nombre = mayus($d['nombre'] ?? '');
    if (!$nombre || strlen($nombre) < 3) {
        responder(false, 'El nombre de la comunidad es obligatorio (mín. 3 caracteres).');
    }

    try {
        $pdo = conectar();

        $chk = $pdo->prepare("SELECT idcomunidad FROM comunidad WHERE LOWER(nombre) = LOWER(?)");
        $chk->execute([$nombre]);
        if ($chk->fetch()) {
            responder(false, "Ya existe una comunidad con el nombre \"{$nombre}\".");
        }

        $stmt = $pdo->prepare("INSERT INTO comunidad (nombre, estado) VALUES (:nombre, :estado)");
        $stmt->execute([
            ':nombre' => $nombre,
            ':estado' => ($d['estado'] ?? '') === 'activo' ? 'activo' : 'inactivo',
        ]);

        responder(true, 'Comunidad creada correctamente.');
    } catch (PDOException $e) {
        responder(false, 'Error al crear la comunidad.');
    }
}

// ════════════════════════════════════════════════════════
//  EDITAR
// ════════════════════════════════════════════════════════
function editarComunidad(array $d): void {
    $id     = intval($d['idcomunidad'] ?? 0);
    $nombre = mayus($d['nombre'] ?? '');

    if (!$id)                            responder(false, 'ID no válido.');
    if (!$nombre || strlen($nombre) < 3) responder(false, 'El nombre es obligatorio (mín. 3 caracteres).');

    try {
        $pdo = conectar();

        $chk = $pdo->prepare("
            SELECT idcomunidad FROM comunidad
            WHERE LOWER(nombre) = LOWER(?) AND idcomunidad != ?
        ");
        $chk->execute([$nombre, $id]);
        if ($chk->fetch()) {
            responder(false, "Ya existe otra comunidad con el nombre \"{$nombre}\".");
        }

        $stmt = $pdo->prepare("
            UPDATE comunidad SET nombre = :nombre, estado = :estado
            WHERE idcomunidad = :id
        ");
        $stmt->execute([
            ':nombre' => $nombre,
            ':estado' => ($d['estado'] ?? '') === 'activo' ? 'activo' : 'inactivo',
            ':id'     => $id,
        ]);

        if ($stmt->rowCount() === 0) responder(false, 'No se encontró la comunidad o no hubo cambios.');

        responder(true, 'Comunidad actualizada correctamente.');
    } catch (PDOException $e) {
        responder(false, 'Error al actualizar la comunidad.');
    }
}

// ════════════════════════════════════════════════════════
//  TOGGLE ESTADO
// ════════════════════════════════════════════════════════
function toggleEstado(array $d): void {
    $id     = intval($d['idcomunidad'] ?? 0);
    $estado = $d['estado'] ?? '';

    if (!$id) responder(false, 'ID no válido.');
    if (!in_array($estado, ['activo', 'inactivo'])) responder(false, 'Estado no válido.');

    try {
        $pdo  = conectar();
        $stmt = $pdo->prepare("UPDATE comunidad SET estado = ? WHERE idcomunidad = ?");
        $stmt->execute([$estado, $id]);

        if ($stmt->rowCount() === 0) responder(false, 'No se encontró la comunidad.');

        responder(true, $estado === 'activo' ? 'Comunidad activada.' : 'Comunidad desactivada.');
    } catch (PDOException $e) {
        responder(false, 'Error al cambiar el estado.');
    }
}

// ════════════════════════════════════════════════════════
//  ELIMINAR
// ════════════════════════════════════════════════════════
function eliminarComunidad(array $d): void {
    $id = intval($d['idcomunidad'] ?? 0);
    if (!$id) responder(false, 'ID no válido.');

    try {
        $pdo = conectar();

        $chk = $pdo->prepare("SELECT idcomunidad FROM comunidad WHERE idcomunidad = ?");
        $chk->execute([$id]);
        if (!$chk->fetch()) responder(false, 'La comunidad no existe.');

        $stmt = $pdo->prepare("DELETE FROM comunidad WHERE idcomunidad = ?");
        $stmt->execute([$id]);

        responder(true, 'Comunidad eliminada correctamente.');
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            responder(false, 'No se puede eliminar: existen líderes o simpatizantes asociados a esta comunidad.');
        }
        responder(false, 'Error al eliminar la comunidad.');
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