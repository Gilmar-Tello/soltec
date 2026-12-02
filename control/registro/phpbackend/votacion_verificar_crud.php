<?php
/* ============================================================
   POLÍTICA — phpbackend/votacion_verificar_crud.php
   Verificación de actas. Roles: verificador y administrador.
   Acciones: cola | tomar | obtener | verificar | rechazar | liberar | reabrir (admin)
   ============================================================ */
require_once 'config.php';
verificarSesionAPI();
setCabecerasJSON();
require_once 'votacion_lib.php';
requerirRol(['verificador', 'administrador']);

const MIN_BLOQUEO = 15;   // una acta "tomada" se libera sola tras estos minutos

$data   = json_decode(file_get_contents('php://input'), true) ?: [];
$accion = trim($data['accion'] ?? '');

try {
    switch ($accion) {
        case 'cola':      cola();            break;
        case 'tomar':     tomar($data);      break;
        case 'obtener':   obtener($data);    break;
        case 'verificar': verificar($data);  break;
        case 'rechazar':  rechazar($data);   break;
        case 'liberar':   liberar($data);    break;
        case 'reabrir':   reabrir($data);    break;
        default: responder(false, 'Acción no reconocida.');
    }
} catch (PDOException $e) {
    error_log('[POLITICA] votacion_verificar: ' . $e->getMessage());
    responder(false, 'Error en la base de datos.');
}

function yo(): int { return (int)$_SESSION['idusuario']; }

function cola(): void {
    $pdo = conectar();
    $st = $pdo->prepare("
        SELECT a.idacta, a.estado, a.enviada_at, a.tomada_at, a.idverificador,
               m.numero AS mesa, c.nombre AS centro,
               CONCAT(uc.primer_nombre,' ',uc.primer_apellido) AS capturista,
               CONCAT(uv.primer_nombre,' ',uv.primer_apellido) AS verificador,
               (a.estado = 'en_revision' AND a.tomada_at < NOW() - INTERVAL " . MIN_BLOQUEO . " MINUTE) AS bloqueo_vencido
        FROM acta a
        JOIN mesa m ON m.idmesa = a.idmesa
        JOIN centro_votacion c ON c.idcentro = m.idcentro
        JOIN usuario uc ON uc.idusuario = a.idcapturista
        LEFT JOIN usuario uv ON uv.idusuario = a.idverificador
        WHERE a.estado IN ('enviada','en_revision')
        ORDER BY a.enviada_at ASC LIMIT 200");
    $st->execute();
    $cont = $pdo->query("SELECT estado, COUNT(*) n FROM acta GROUP BY estado")->fetchAll(PDO::FETCH_KEY_PAIR);
    responder(true, 'OK', ['actas' => $st->fetchAll(), 'yo' => yo(), 'conteo' => $cont ?: new stdClass()]);
}

function tomar(array $d): void {
    $id = intval($d['idacta'] ?? 0);
    if (!$id) responder(false, 'ID no válido.');
    $pdo = conectar();
    // Toma atómica: solo una persona puede quedarse con el acta. Nadie verifica su propia captura.
    $st = $pdo->prepare("UPDATE acta SET estado='en_revision', idverificador=?, tomada_at=NOW()
        WHERE idacta=? AND idcapturista <> ?
          AND (estado='enviada'
               OR (estado='en_revision' AND (idverificador=? OR tomada_at < NOW() - INTERVAL " . MIN_BLOQUEO . " MINUTE)))");
    $st->execute([yo(), $id, yo(), yo()]);
    if (!$st->rowCount()) {
        responder(false, 'No se pudo tomar el acta: ya la tiene otra persona, ya fue procesada o usted la capturó.');
    }
    responder(true, 'Acta tomada.');
}

function actaMia(PDO $pdo, int $id): array {
    $st = $pdo->prepare("SELECT * FROM acta WHERE idacta=? AND estado='en_revision' AND idverificador=?");
    $st->execute([$id, yo()]);
    $a = $st->fetch();
    if (!$a) responder(false, 'El acta no está en revisión por usted (pudo liberarse por tiempo).');
    return $a;
}

function obtener(array $d): void {
    $pdo = conectar();
    $a   = actaMia($pdo, intval($d['idacta'] ?? 0));
    $st = $pdo->prepare("SELECT m.numero, m.electores, c.nombre AS centro, co.nombre AS comunidad,
                                CONCAT(u.primer_nombre,' ',u.primer_apellido) AS capturista
                         FROM mesa m JOIN centro_votacion c ON c.idcentro=m.idcentro
                         LEFT JOIN comunidad co ON co.idcomunidad=c.idcomunidad
                         JOIN usuario u ON u.idusuario=?
                         WHERE m.idmesa=?");
    $st->execute([(int)$a['idcapturista'], (int)$a['idmesa']]);
    $mesa = $st->fetch();
    $v = $pdo->prepare("SELECT idcandidato, votos FROM acta_voto WHERE idacta=?");
    $v->execute([(int)$a['idacta']]);
    $votos = [];
    foreach ($v->fetchAll() as $r) $votos[(int)$r['idcandidato']] = (int)$r['votos'];
    responder(true, 'OK', [
        'idacta' => (int)$a['idacta'], 'mesa' => $mesa, 'candidatos' => candidatosActivos($pdo),
        'votos' => $votos ?: new stdClass(), 'nulos' => (int)$a['votos_nulos'], 'blancos' => (int)$a['votos_blancos'],
        'tiene_foto' => !empty($a['foto']),
    ]);
}

function verificar(array $d): void {
    $pdo = conectar();
    $a   = actaMia($pdo, intval($d['idacta'] ?? 0));
    $st = $pdo->prepare("UPDATE acta SET estado='verificada', verificada_at=NOW(), motivo_rechazo=NULL
                         WHERE idacta=? AND estado='en_revision' AND idverificador=?");
    $st->execute([(int)$a['idacta'], yo()]);
    if (!$st->rowCount()) responder(false, 'No se pudo verificar el acta.');
    regenerarResumen($pdo);
    bitacora('verificar', 'acta', (int)$a['idacta'], '');
    responder(true, 'Acta verificada y sumada al conteo.');
}

function rechazar(array $d): void {
    $pdo    = conectar();
    $a      = actaMia($pdo, intval($d['idacta'] ?? 0));
    $motivo = trim(escaparTexto((string)($d['motivo'] ?? '')));
    if (mb_strlen($motivo) < 5) responder(false, 'Escriba el motivo del rechazo (mín. 5 caracteres).');
    $pdo->prepare("UPDATE acta SET estado='rechazada', motivo_rechazo=?, idverificador=NULL, tomada_at=NULL WHERE idacta=?")
        ->execute([mb_substr($motivo, 0, 255), (int)$a['idacta']]);
    bitacora('rechazar', 'acta', (int)$a['idacta'], $motivo);
    responder(true, 'Acta devuelta al fiscal para corrección.');
}

function liberar(array $d): void {
    $pdo = conectar();
    $a   = actaMia($pdo, intval($d['idacta'] ?? 0));
    $pdo->prepare("UPDATE acta SET estado='enviada', idverificador=NULL, tomada_at=NULL WHERE idacta=?")
        ->execute([(int)$a['idacta']]);
    responder(true, 'Acta liberada.');
}

/** Solo administrador: devuelve al fiscal un acta ya verificada y la resta del conteo. */
function reabrir(array $d): void {
    requerirRol(['administrador']);
    $id = intval($d['idacta'] ?? 0);
    if (!$id) responder(false, 'ID no válido.');
    $pdo = conectar();
    $st = $pdo->prepare("UPDATE acta SET estado='rechazada', verificada_at=NULL, idverificador=NULL, tomada_at=NULL,
                         motivo_rechazo='Reabierta por el administrador para corrección.' WHERE idacta=? AND estado='verificada'");
    $st->execute([$id]);
    if (!$st->rowCount()) responder(false, 'El acta no está verificada.');
    regenerarResumen($pdo);
    bitacora('reabrir', 'acta', $id, '');
    responder(true, 'Acta reabierta y restada del conteo.');
}
