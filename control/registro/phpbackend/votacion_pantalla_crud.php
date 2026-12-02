<?php
/* ============================================================
   POLÍTICA — phpbackend/votacion_pantalla_crud.php
   Conteo en vivo. Lee UNA fila ya calculada (resumen_cache).
   Roles: pantalla y administrador. Acción: resumen
   ============================================================ */
require_once 'config.php';
verificarSesionAPI();
setCabecerasJSON();
require_once 'votacion_lib.php';
requerirRol(['pantalla', 'administrador']);

try {
    $pdo = conectar();
    $row = $pdo->query("SELECT contenido FROM resumen_cache WHERE clave='conteo'")->fetchColumn();
    $res = $row ? json_decode($row, true) : regenerarResumen($pdo);
    responder(true, 'OK', $res ?: []);
} catch (PDOException $e) {
    error_log('[POLITICA] votacion_pantalla: ' . $e->getMessage());
    responder(false, 'No se pudo leer el conteo.');
}
