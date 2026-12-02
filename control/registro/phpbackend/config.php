<?php
/* ============================================================
   POLÍTICA — phpbackend/config.php  (CARGADOR, sin secretos)
   ------------------------------------------------------------
   La configuración real (credenciales de BD, sesión, utilidades)
   vive en  privado/politica_config.php , fuera de public_html.
   Este archivo sube de carpeta hasta encontrar /privado, así
   funciona igual en local y en Hostinger.
   ============================================================ */
(function (): void {
    $dir = __DIR__;
    for ($i = 0; $i < 8; $i++) {
        $archivo = $dir . '/privado/politica_config.php';
        if (is_file($archivo)) {
            require_once $archivo;
            return;
        }
        $padre = dirname($dir);
        if ($padre === $dir) break;
        $dir = $padre;
    }
    error_log('[POLITICA] No se encontró privado/politica_config.php');
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'success' => false, 'mensaje' => 'Configuración no disponible.', 'message' => 'Configuración no disponible.']);
    exit;
})();
