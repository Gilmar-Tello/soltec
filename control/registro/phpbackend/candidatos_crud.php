<?php
/* ============================================================
   POLÍTICA — phpbackend/candidatos_crud.php
   Candidatos a alcalde. Acciones: listar | crear | editar | toggleEstado | eliminar
   ============================================================ */
require_once 'config.php';
verificarSesionAPI();
setCabecerasJSON();
requerirAdmin();
require_once 'votacion_lib.php';

$data   = json_decode(file_get_contents('php://input'), true) ?: [];
$accion = trim($data['accion'] ?? '');
if ($accion !== 'listar') register_shutdown_function('invalidarResumen');   // cambia lo que muestra la pantalla

switch ($accion) {
    case 'listar':       listar();            break;
    case 'crear':        guardar($data, false); break;
    case 'editar':       guardar($data, true);  break;
    case 'toggleEstado': toggle($data);       break;
    case 'eliminar':     eliminar($data);     break;
    default:             responder(false, 'Acción no reconocida.');
}

function limpio(?string $v): string { return trim(escaparTexto((string)$v)); }

function listar(): void {
    try {
        responder(true, 'OK', conectar()->query("
            SELECT idcandidato, organizacion, candidato, color, es_nuestro, orden, estado, created_at
            FROM candidato_alcalde ORDER BY orden ASC, organizacion ASC")->fetchAll());
    } catch (PDOException $e) {
        responder(false, 'Error al obtener los candidatos.');
    }
}

function guardar(array $d, bool $edit): void {
    $id    = intval($d['idcandidato'] ?? 0);
    $org   = mb_strtoupper(limpio($d['organizacion'] ?? ''), 'UTF-8');
    $cand  = mb_strtoupper(limpio($d['candidato'] ?? ''), 'UTF-8');
    $color = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($d['color'] ?? '')) ? strtolower($d['color']) : '#2563eb';
    $nues  = !empty($d['es_nuestro']) ? 1 : 0;
    $orden = max(1, intval($d['orden'] ?? 1));
    $est   = ($d['estado'] ?? '') === 'inactivo' ? 'inactivo' : 'activo';

    if ($edit && !$id)                       responder(false, 'ID no válido.');
    if (mb_strlen($org) < 2)                 responder(false, 'La organización es obligatoria.');
    if (mb_strlen($cand) < 3)                responder(false, 'El nombre del candidato es obligatorio.');

    try {
        $pdo = conectar();
        $chk = $pdo->prepare("SELECT 1 FROM candidato_alcalde WHERE LOWER(organizacion)=LOWER(?) AND idcandidato<>?");
        $chk->execute([$org, $edit ? $id : 0]);
        if ($chk->fetch()) responder(false, "Ya existe un candidato de \"{$org}\".");

        // Solo un candidato puede ser "nuestro".
        if ($nues) $pdo->prepare("UPDATE candidato_alcalde SET es_nuestro=0 WHERE idcandidato<>?")->execute([$edit ? $id : 0]);

        if ($edit) {
            $pdo->prepare("UPDATE candidato_alcalde SET organizacion=?, candidato=?, color=?, es_nuestro=?, orden=?, estado=? WHERE idcandidato=?")
                ->execute([$org, $cand, $color, $nues, $orden, $est, $id]);
            bitacora('editar', 'candidato_alcalde', $id, $org);
            responder(true, 'Candidato actualizado.');
        }
        $pdo->prepare("INSERT INTO candidato_alcalde (organizacion,candidato,color,es_nuestro,orden,estado) VALUES (?,?,?,?,?,?)")
            ->execute([$org, $cand, $color, $nues, $orden, $est]);
        bitacora('crear', 'candidato_alcalde', (int)$pdo->lastInsertId(), $org);
        responder(true, 'Candidato creado.');
    } catch (PDOException $e) {
        responder(false, 'Error al guardar el candidato.');
    }
}

function toggle(array $d): void {
    $id = intval($d['idcandidato'] ?? 0);
    $est = $d['estado'] ?? '';
    if (!$id || !in_array($est, ['activo','inactivo'], true)) responder(false, 'Datos no válidos.');
    try {
        conectar()->prepare("UPDATE candidato_alcalde SET estado=? WHERE idcandidato=?")->execute([$est, $id]);
        responder(true, 'Estado actualizado.');
    } catch (PDOException $e) {
        responder(false, 'Error al cambiar el estado.');
    }
}

function eliminar(array $d): void {
    $id = intval($d['idcandidato'] ?? 0);
    if (!$id) responder(false, 'ID no válido.');
    try {
        $st = conectar()->prepare("DELETE FROM candidato_alcalde WHERE idcandidato=?");
        $st->execute([$id]);
        if (!$st->rowCount()) responder(false, 'El candidato no existe.');
        bitacora('eliminar', 'candidato_alcalde', $id, '');
        responder(true, 'Candidato eliminado.');
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') responder(false, 'No se puede eliminar: tiene votos registrados. Desactívelo.');
        responder(false, 'Error al eliminar el candidato.');
    }
}
