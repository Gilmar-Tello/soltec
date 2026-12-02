<?php
/* ============================================================
   POLÍTICA — phpbackend/votacion_estado_crud.php
   Panel de avance para el administrador. Acción: panel
   ============================================================ */
require_once 'config.php';
verificarSesionAPI();
setCabecerasJSON();
require_once 'votacion_lib.php';
requerirRol(['administrador']);

try {
    $pdo = conectar();
    $mesas = $pdo->query("
        SELECT m.idmesa, m.numero, c.nombre AS centro, a.idacta, COALESCE(a.estado,'sin_acta') AS estado,
               a.motivo_rechazo, a.enviada_at,
               CONCAT(f.primer_nombre,' ',f.primer_apellido) AS fiscal,
               CONCAT(v.primer_nombre,' ',v.primer_apellido) AS verificador
        FROM mesa m
        JOIN centro_votacion c ON c.idcentro = m.idcentro
        LEFT JOIN acta a ON a.idmesa = m.idmesa
        LEFT JOIN usuario f ON f.idusuario = m.idfiscal
        LEFT JOIN usuario v ON v.idusuario = a.idverificador
        WHERE m.estado='activo' AND c.estado='activo'
        ORDER BY c.nombre, m.numero")->fetchAll();
    $cont = [];
    foreach ($mesas as $m) $cont[$m['estado']] = ($cont[$m['estado']] ?? 0) + 1;
    responder(true, 'OK', ['mesas' => $mesas, 'conteo' => $cont ?: new stdClass()]);
} catch (PDOException $e) {
    error_log('[POLITICA] votacion_estado: ' . $e->getMessage());
    responder(false, 'Error al obtener el avance.');
}
