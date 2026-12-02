<?php
/* ============================================================
   POLÍTICA — phpbackend/asistencia_crud.php
   Acciones: listarReunionesFn | cargarAsistencia | guardarAsistencia
   ============================================================ */
require_once 'config.php';
verificarSesionAPI();
setCabecerasJSON();

$body   = file_get_contents('php://input');
$data   = json_decode($body, true);
$accion = trim($data['accion'] ?? '');

switch ($accion) {
    case 'listarReunionesFn': listarReunionesFn();          break;
    case 'cargarAsistencia':  cargarAsistencia($data);      break;
    case 'guardarAsistencia': guardarAsistencia($data);     break;
    default:                  responder(false, 'Acción no reconocida.');
}

// ─────────────────────────────────────────────────────────────
// LISTAR REUNIONES para el selector
// ─────────────────────────────────────────────────────────────
function listarReunionesFn(): void {
    try {
        $pdo  = conectar();
        $stmt = $pdo->query("
            SELECT idreunion, titulo, lugar, fecha_reunion, estado
            FROM   reunion
            ORDER  BY fecha_reunion DESC
        ");
        responder(true, 'OK', $stmt->fetchAll());
    } catch (PDOException $e) {
        responder(false, 'Error al obtener las reuniones.');
    }
}

// ─────────────────────────────────────────────────────────────
// CARGAR ASISTENCIA: todos los líderes + su estado para esa reunión
// ─────────────────────────────────────────────────────────────
function cargarAsistencia(array $d): void {
    $idreunion = intval($d['idreunion'] ?? 0);
    if (!$idreunion) responder(false, 'ID de reunión no válido.');

    try {
        $pdo  = conectar();

        // Verificar que la reunión existe
        $chk = $pdo->prepare("SELECT idreunion FROM reunion WHERE idreunion = ?");
        $chk->execute([$idreunion]);
        if (!$chk->fetch()) responder(false, 'La reunión no existe.');

        // Todos los líderes + asistencia (si existe) para esta reunión
        $stmt = $pdo->prepare("
            SELECT
                l.idlider,
                TRIM(CONCAT(
                    l.primer_nombre,  ' ',
                    COALESCE(CONCAT(l.segundo_nombre, ' '), ''),
                    COALESCE(CONCAT(l.tercer_nombre,  ' '), ''),
                    l.primer_apellido, ' ',
                    COALESCE(CONCAT(l.segundo_apellido, ' '), ''),
                    COALESCE(l.apellido_casado, '')
                )) AS nombre_completo,
                c.nombre          AS comunidad,
                a.idasistencia,
                a.asistio,
                a.observacion
            FROM   lider l
            LEFT JOIN comunidad  c ON c.idcomunidad = l.idcomunidad
            LEFT JOIN asistencia a ON a.idlider = l.idlider
                                  AND a.idreunion = :idreunion
            ORDER BY l.primer_apellido ASC, l.primer_nombre ASC
        ");
        $stmt->execute([':idreunion' => $idreunion]);
        responder(true, 'OK', $stmt->fetchAll());
    } catch (PDOException $e) {
        responder(false, 'Error al cargar la asistencia.');
    }
}

// ─────────────────────────────────────────────────────────────
// GUARDAR ASISTENCIA (bulk UPSERT)
// ─────────────────────────────────────────────────────────────
function guardarAsistencia(array $d): void {
    $idreunion = intval($d['idreunion'] ?? 0);
    $registros = $d['registros']        ?? [];

    if (!$idreunion)           responder(false, 'ID de reunión no válido.');
    if (empty($registros))     responder(false, 'No hay registros para guardar.');
    if (!is_array($registros)) responder(false, 'Formato de registros incorrecto.');

    $estadosValidos = ['si', 'no', 'justificado'];
    $registradoPor  = intval($_SESSION['idusuario'] ?? 1);

    try {
        $pdo = conectar();

        // Verificar que la reunión existe
        $chk = $pdo->prepare("SELECT idreunion FROM reunion WHERE idreunion = ?");
        $chk->execute([$idreunion]);
        if (!$chk->fetch()) responder(false, 'La reunión no existe.');

        $stmt = $pdo->prepare("
            INSERT INTO asistencia
                (idreunion, idlider, asistio, observacion, registrado_por)
            VALUES
                (:idreunion, :idlider, :asistio, :observacion, :registradoPor)
            ON DUPLICATE KEY UPDATE
                asistio        = VALUES(asistio),
                observacion    = VALUES(observacion),
                registrado_por = VALUES(registrado_por)
        ");

        $pdo->beginTransaction();
        $guardados = 0;

        foreach ($registros as $reg) {
            $idlider    = intval($reg['idlider']     ?? 0);
            $asistio    = trim($reg['asistio']       ?? '');
            $observacion= trim($reg['observacion']   ?? '');

            if (!$idlider || !in_array($asistio, $estadosValidos, true)) continue;

            $stmt->execute([
                ':idreunion'    => $idreunion,
                ':idlider'      => $idlider,
                ':asistio'      => $asistio,
                ':observacion'  => $observacion ?: null,
                ':registradoPor'=> $registradoPor,
            ]);
            $guardados++;
        }

        $pdo->commit();

        if ($guardados === 0) {
            responder(false, 'No se guardó ningún registro. Verifique los datos.');
        }

        responder(true, "Asistencia guardada: {$guardados} registros actualizados.");
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('[POLITICA] asistencia: ' . $e->getMessage());
        responder(false, 'Error al guardar la asistencia.');
    }
}