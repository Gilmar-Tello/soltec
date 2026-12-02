<?php
/* ============================================================
   POLÍTICA — phpbackend/campanias_crud.php
   Acciones: listar | crear | editar | toggleEstado | eliminar
   BD: tabla campania, PK idcampania
   ============================================================ */
require_once 'config.php';
verificarSesionAPI();
setCabecerasJSON();
requerirAdmin();   // catálogos/informes: solo administradores

$body   = file_get_contents('php://input');
$data   = json_decode($body, true);
$accion = trim($data['accion'] ?? '');

switch ($accion) {
    case 'listar':       listarCampanias();        break;
    case 'crear':        crearCampania($data);     break;
    case 'editar':       editarCampania($data);    break;
    case 'toggleEstado': toggleEstado($data);      break;
    case 'eliminar':     eliminarCampania($data);  break;
    default:             responder(false, 'Acción no reconocida.');
}

// ════════════════════════════════════════════════════════
//  LISTAR
// ════════════════════════════════════════════════════════
function listarCampanias(): void {
    try {
        $pdo  = conectar();
        $stmt = $pdo->query("
            SELECT idcampania, nombre, estado, created_at
            FROM campania
            ORDER BY created_at ASC
        ");
        responder(true, 'OK', $stmt->fetchAll());
    } catch (PDOException $e) {
        responder(false, 'Error al obtener las campañas.');
    }
}

// ════════════════════════════════════════════════════════
//  CREAR
// ════════════════════════════════════════════════════════
function crearCampania(array $d): void {
    $nombre = mayus($d['nombre'] ?? '');
    if (!$nombre || strlen($nombre) < 3) {
        responder(false, 'El nombre de la campaña es obligatorio (mín. 3 caracteres).');
    }

    try {
        $pdo = conectar();

        $chk = $pdo->prepare("SELECT idcampania FROM campania WHERE LOWER(nombre) = LOWER(?)");
        $chk->execute([$nombre]);
        if ($chk->fetch()) {
            responder(false, "Ya existe una campaña con el nombre \"{$nombre}\".");
        }

        $stmt = $pdo->prepare("
            INSERT INTO campania (nombre, estado)
            VALUES (:nombre, :estado)
        ");
        $stmt->execute([
            ':nombre' => $nombre,
            ':estado' => ($d['estado'] ?? '') === 'activo' ? 'activo' : 'inactivo',
        ]);

        responder(true, 'Campaña creada correctamente.');
    } catch (PDOException $e) {
        responder(false, 'Error al crear la campaña.');
    }
}

// ════════════════════════════════════════════════════════
//  EDITAR
// ════════════════════════════════════════════════════════
function editarCampania(array $d): void {
    $id     = intval($d['idcampania'] ?? 0);
    $nombre = mayus($d['nombre'] ?? '');

    if (!$id) responder(false, 'ID no válido.');
    if (!$nombre || strlen($nombre) < 3) {
        responder(false, 'El nombre de la campaña es obligatorio (mín. 3 caracteres).');
    }

    try {
        $pdo = conectar();

        $chk = $pdo->prepare("
            SELECT idcampania FROM campania
            WHERE LOWER(nombre) = LOWER(?) AND idcampania != ?
        ");
        $chk->execute([$nombre, $id]);
        if ($chk->fetch()) {
            responder(false, "Ya existe otra campaña con el nombre \"{$nombre}\".");
        }

        $stmt = $pdo->prepare("
            UPDATE campania
            SET nombre = :nombre,
                estado = :estado
            WHERE idcampania = :id
        ");
        $stmt->execute([
            ':nombre' => $nombre,
            ':estado' => ($d['estado'] ?? '') === 'activo' ? 'activo' : 'inactivo',
            ':id'     => $id,
        ]);

        if ($stmt->rowCount() === 0) {
            responder(false, 'No se encontró la campaña o no hubo cambios.');
        }

        responder(true, 'Campaña actualizada correctamente.');
    } catch (PDOException $e) {
        responder(false, 'Error al actualizar la campaña.');
    }
}

// ════════════════════════════════════════════════════════
//  TOGGLE ESTADO
// ════════════════════════════════════════════════════════
function toggleEstado(array $d): void {
    $id     = intval($d['idcampania'] ?? 0);
    $estado = $d['estado'] ?? '';

    if (!$id) responder(false, 'ID no válido.');
    if (!in_array($estado, ['activo', 'inactivo'], true)) responder(false, 'Estado no válido.');

    try {
        $pdo  = conectar();
        $stmt = $pdo->prepare("UPDATE campania SET estado = ? WHERE idcampania = ?");
        $stmt->execute([$estado, $id]);

        if ($stmt->rowCount() === 0) responder(false, 'No se encontró la campaña.');

        $msg = $estado === 'activo' ? 'Campaña activada.' : 'Campaña desactivada.';
        responder(true, $msg);
    } catch (PDOException $e) {
        responder(false, 'Error al cambiar el estado.');
    }
}

// ════════════════════════════════════════════════════════
//  ELIMINAR
// ════════════════════════════════════════════════════════
function eliminarCampania(array $d): void {
    $id = intval($d['idcampania'] ?? 0);
    if (!$id) responder(false, 'ID no válido.');

    try {
        $pdo = conectar();

        $chk = $pdo->prepare("SELECT idcampania FROM campania WHERE idcampania = ?");
        $chk->execute([$id]);
        if (!$chk->fetch()) responder(false, 'La campaña no existe.');

        $stmt = $pdo->prepare("DELETE FROM campania WHERE idcampania = ?");
        $stmt->execute([$id]);

        responder(true, 'Campaña eliminada correctamente.');
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            responder(false, 'No se puede eliminar: existen líderes, simpatizantes o reuniones asociadas a esta campaña.');
        }
        responder(false, 'Error al eliminar la campaña.');
    }
}

// ════════════════════════════════════════════════════════
//  HELPERS
// ════════════════════════════════════════════════════════

/**
 * Limpiar string y convertir a MAYÚSCULAS
 */
function mayus(?string $v): ?string {
    if ($v === null) return null;
    $v = trim(escaparTexto($v));
    return $v !== '' ? mb_strtoupper($v, 'UTF-8') : null;
}

/**
 * Limpiar string preservando capitalización original
 */
function sanitizar(?string $v): ?string {
    if ($v === null) return null;
    $v = trim(escaparTexto($v));
    return $v !== '' ? $v : null;
}