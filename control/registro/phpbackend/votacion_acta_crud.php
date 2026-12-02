<?php
/* ============================================================
   POLÍTICA — phpbackend/votacion_acta_crud.php
   Captura del acta por el fiscal (o el administrador).
   Acciones: misMesas | obtener | guardar | subirFoto
   ============================================================ */
require_once 'config.php';
verificarSesionAPI();
setCabecerasJSON();
require_once 'votacion_lib.php';
requerirRol(['fiscal', 'administrador']);

$data   = json_decode(file_get_contents('php://input'), true) ?: [];
$accion = trim($data['accion'] ?? '');

try {
    switch ($accion) {
        case 'misMesas': misMesas();        break;
        case 'obtener':  obtener($data);    break;
        case 'guardar':  guardar($data);    break;
        case 'subirFoto': subirFoto($data); break;
        default: responder(false, 'Acción no reconocida.');
    }
} catch (PDOException $e) {
    error_log('[POLITICA] votacion_acta: ' . $e->getMessage());
    responder(false, 'Error en la base de datos.');
} catch (RuntimeException $e) {
    error_log('[POLITICA] votacion_acta: ' . $e->getMessage());
    responder(false, 'No se pudo completar la operación.');
}

/** Carga la mesa y valida que el usuario pueda trabajarla. */
function mesaPermitida(PDO $pdo, int $idmesa): array {
    $st = $pdo->prepare("SELECT m.idmesa, m.numero, m.electores, m.idfiscal, m.estado,
                                c.nombre AS centro, co.nombre AS comunidad
                         FROM mesa m JOIN centro_votacion c ON c.idcentro = m.idcentro
                         LEFT JOIN comunidad co ON co.idcomunidad = c.idcomunidad
                         WHERE m.idmesa = ?");
    $st->execute([$idmesa]);
    $m = $st->fetch();
    if (!$m || $m['estado'] !== 'activo') responder(false, 'La mesa no existe o está inactiva.');
    if (!esAdmin() && (int)$m['idfiscal'] !== (int)$_SESSION['idusuario']) {
        http_response_code(403);
        responder(false, 'Esta mesa no está asignada a su usuario.');
    }
    return $m;
}

function actaDeMesa(PDO $pdo, int $idmesa): ?array {
    $st = $pdo->prepare("SELECT idacta, estado, votos_nulos, votos_blancos, foto, motivo_rechazo FROM acta WHERE idmesa = ?");
    $st->execute([$idmesa]);
    return $st->fetch() ?: null;
}

function misMesas(): void {
    $pdo = conectar();
    $sql = "SELECT m.idmesa, m.numero, c.nombre AS centro, a.estado AS acta_estado, a.motivo_rechazo
            FROM mesa m JOIN centro_votacion c ON c.idcentro = m.idcentro
            LEFT JOIN acta a ON a.idmesa = m.idmesa
            WHERE m.estado = 'activo' AND c.estado = 'activo' ";
    if (esAdmin()) {
        $st = $pdo->query($sql . "ORDER BY c.nombre, m.numero");
    } else {
        $st = $pdo->prepare($sql . "AND m.idfiscal = ? ORDER BY c.nombre, m.numero");
        $st->execute([(int)$_SESSION['idusuario']]);
    }
    responder(true, 'OK', $st->fetchAll());
}

function obtener(array $d): void {
    $pdo  = conectar();
    $mesa = mesaPermitida($pdo, intval($d['idmesa'] ?? 0));
    $acta = actaDeMesa($pdo, (int)$mesa['idmesa']);
    $votos = new stdClass();
    if ($acta) {
        $st = $pdo->prepare("SELECT idcandidato, votos FROM acta_voto WHERE idacta = ?");
        $st->execute([(int)$acta['idacta']]);
        $v = [];
        foreach ($st->fetchAll() as $r) $v[(int)$r['idcandidato']] = (int)$r['votos'];
        $votos = $v ?: new stdClass();
    }
    responder(true, 'OK', [
        'mesa'       => $mesa,
        'candidatos' => candidatosActivos($pdo),
        'acta'       => $acta ? [
            'idacta' => (int)$acta['idacta'], 'estado' => $acta['estado'],
            'nulos' => (int)$acta['votos_nulos'], 'blancos' => (int)$acta['votos_blancos'],
            'tiene_foto' => !empty($acta['foto']), 'motivo_rechazo' => $acta['motivo_rechazo'],
        ] : null,
        'votos'      => $votos,
    ]);
}

/** Crea el acta en borrador si no existe y devuelve su estado e id. */
function asegurarActa(PDO $pdo, int $idmesa): array {
    $pdo->prepare("INSERT IGNORE INTO acta (idmesa, idcapturista) VALUES (?, ?)")
        ->execute([$idmesa, (int)$_SESSION['idusuario']]);
    $st = $pdo->prepare("SELECT idacta, estado, foto FROM acta WHERE idmesa = ?");
    $st->execute([$idmesa]);
    return $st->fetch();
}

function editable(array $acta): void {
    if (!in_array($acta['estado'], ['borrador', 'rechazada'], true)) {
        responder(false, 'El acta ya fue enviada y no se puede modificar.');
    }
}

function guardar(array $d): void {
    $pdo  = conectar();
    $mesa = mesaPermitida($pdo, intval($d['idmesa'] ?? 0));
    $envia = !empty($d['enviar']);

    $cands = candidatosActivos($pdo);
    if (!$cands) responder(false, 'No hay candidatos activos. Avise al administrador.');
    $enviados = is_array($d['votos'] ?? null) ? $d['votos'] : [];

    $acta = asegurarActa($pdo, (int)$mesa['idmesa']);
    editable($acta);

    if ($envia && empty($acta['foto'])) {
        responder(false, 'Adjunte la foto del acta antes de enviarla.');
    }

    $pdo->beginTransaction();
    try {
        $up = $pdo->prepare("INSERT INTO acta_voto (idacta, idcandidato, votos) VALUES (?,?,?)
                             ON DUPLICATE KEY UPDATE votos = VALUES(votos)");
        foreach ($cands as $c) {
            $up->execute([(int)$acta['idacta'], (int)$c['id'], entero($enviados[$c['id']] ?? 0)]);
        }
        if ($envia) {
            $pdo->prepare("UPDATE acta SET votos_nulos=?, votos_blancos=?, estado='enviada', enviada_at=NOW(),
                           motivo_rechazo=NULL, idverificador=NULL, tomada_at=NULL, idcapturista=? WHERE idacta=?")
                ->execute([entero($d['nulos'] ?? 0), entero($d['blancos'] ?? 0), (int)$_SESSION['idusuario'], (int)$acta['idacta']]);
        } else {
            $pdo->prepare("UPDATE acta SET votos_nulos=?, votos_blancos=?, estado='borrador' WHERE idacta=?")
                ->execute([entero($d['nulos'] ?? 0), entero($d['blancos'] ?? 0), (int)$acta['idacta']]);
        }
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        throw $e;
    }
    bitacora($envia ? 'enviar' : 'guardar', 'acta', (int)$acta['idacta'], 'mesa=' . $mesa['numero']);
    responder(true, $envia ? 'Acta enviada a verificación.' : 'Borrador guardado.');
}

function subirFoto(array $d): void {
    $pdo  = conectar();
    $mesa = mesaPermitida($pdo, intval($d['idmesa'] ?? 0));
    $acta = asegurarActa($pdo, (int)$mesa['idmesa']);
    editable($acta);

    $img = (string)($d['imagen'] ?? '');
    if (!preg_match('#^data:image/(jpeg|png);base64,#', $img, $mt)) responder(false, 'Formato de imagen no válido.');
    $bin = base64_decode(substr($img, strpos($img, ',') + 1), true);
    if ($bin === false || strlen($bin) < 1000)  responder(false, 'La imagen está vacía o dañada.');
    if (strlen($bin) > 4 * 1024 * 1024)         responder(false, 'La imagen es demasiado grande (máx. 4 MB).');
    $info = @getimagesizeFromString($bin);
    if (!$info || !in_array($info['mime'], ['image/jpeg', 'image/png'], true)) responder(false, 'El archivo no es una imagen válida.');

    $ext    = $info['mime'] === 'image/png' ? 'png' : 'jpg';
    $nombre = 'acta_' . (int)$acta['idacta'] . '.' . $ext;
    $dir    = dirActas();
    if (file_put_contents($dir . '/' . $nombre, $bin, LOCK_EX) === false) responder(false, 'No se pudo guardar la imagen.');
    if (!empty($acta['foto']) && $acta['foto'] !== $nombre) @unlink($dir . '/' . basename($acta['foto']));

    $pdo->prepare("UPDATE acta SET foto = ? WHERE idacta = ?")->execute([$nombre, (int)$acta['idacta']]);
    bitacora('foto', 'acta', (int)$acta['idacta'], 'mesa=' . $mesa['numero']);
    responder(true, 'Foto guardada.');
}
