<?php
/* ============================================================
   POLÍTICA — phpbackend/votacion_foto.php?idacta=N
   Entrega la foto de un acta SOLO a quien corresponde:
   administrador, el fiscal de la mesa o el verificador que la tiene.
   ============================================================ */
require_once 'config.php';
iniciarSesionSegura();
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');

function negar(int $c): void { http_response_code($c); exit; }

if (empty($_SESSION['idusuario']) || !revalidarUsuario()) negar(401);
require_once 'votacion_lib.php';

$id  = intval($_GET['idacta'] ?? 0);
$rol = $_SESSION['rol'] ?? '';
if (!$id || !in_array($rol, ['administrador', 'fiscal', 'verificador'], true)) negar(403);

try {
    $st = conectar()->prepare("SELECT a.foto, a.estado, a.idverificador, m.idfiscal
                               FROM acta a JOIN mesa m ON m.idmesa = a.idmesa WHERE a.idacta = ?");
    $st->execute([$id]);
    $a = $st->fetch();
    if (!$a || empty($a['foto'])) negar(404);

    $yo = (int)$_SESSION['idusuario'];
    $ok = $rol === 'administrador'
       || ($rol === 'fiscal' && (int)$a['idfiscal'] === $yo)
       || ($rol === 'verificador' && (int)$a['idverificador'] === $yo);
    if (!$ok) negar(403);

    $ruta = dirActas() . '/' . basename($a['foto']);
    if (!is_file($ruta)) negar(404);
    $mime = str_ends_with($ruta, '.png') ? 'image/png' : 'image/jpeg';
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($ruta));
    readfile($ruta);
} catch (Throwable $e) {
    error_log('[POLITICA] votacion_foto: ' . $e->getMessage());
    negar(500);
}
