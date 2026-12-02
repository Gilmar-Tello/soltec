<?php
/* ============================================================
   POLÍTICA — phpbackend/votacion_comparar_crud.php
   Comparación INTERNA: votos de nuestro candidato (actas verificadas)
   vs simpatizantes registrados, por comunidad y por mesa.
   Solo administrador. Acción: datos { soloEmpadronados }
   Nunca muestra quién votó: solo cifras agregadas.
   ============================================================ */
require_once 'config.php';
verificarSesionAPI();
setCabecerasJSON();
require_once 'votacion_lib.php';
requerirRol(['administrador']);

$data = json_decode(file_get_contents('php://input'), true) ?: [];
if (trim($data['accion'] ?? '') !== 'datos') responder(false, 'Acción no reconocida.');
$soloEmp = !empty($data['soloEmpadronados']);

try {
    $pdo = conectar();
    $nuestro = $pdo->query("SELECT idcandidato AS id, organizacion, candidato FROM candidato_alcalde
                            WHERE es_nuestro = 1 AND estado = 'activo' LIMIT 1")->fetch();
    if (!$nuestro) responder(false, 'Marque un candidato como «nuestro» en Candidatos para poder comparar.');

    $filtro = $soloEmp ? " AND s.empadronado = 'si'" : '';

    // Una fila por mesa activa (acta solo cuenta si está verificada).
    $st = $pdo->prepare("
        SELECT m.idmesa, m.numero, m.electores, c.nombre AS centro,
               COALESCE(c.idcomunidad, 0) AS idcomunidad, COALESCE(co.nombre, 'SIN COMUNIDAD') AS comunidad,
               COALESCE(a.estado, 'sin_acta') AS estado,
               (SELECT COUNT(*) FROM simpatizante s WHERE s.idmesa = m.idmesa $filtro) AS sims,
               (SELECT av.votos FROM acta_voto av WHERE av.idacta = a.idacta AND av.idcandidato = :nuestro) AS votos,
               (SELECT SUM(av2.votos) FROM acta_voto av2 WHERE av2.idacta = a.idacta) AS validos
        FROM mesa m
        JOIN centro_votacion c ON c.idcentro = m.idcentro
        LEFT JOIN comunidad co ON co.idcomunidad = c.idcomunidad
        LEFT JOIN acta a ON a.idmesa = m.idmesa
        WHERE m.estado = 'activo' AND c.estado = 'activo'
        ORDER BY comunidad, c.nombre, m.numero");
    $st->execute([':nuestro' => (int)$nuestro['id']]);
    $mesas = $st->fetchAll();

    // Agregado por comunidad (misma base: la comunidad donde está el centro).
    $com = [];
    foreach ($mesas as &$m) {
        $ver = $m['estado'] === 'verificada';
        $m['verificada'] = $ver;
        $m['votos'] = $ver ? (int)$m['votos'] : null;
        $m['validos'] = $ver ? (int)$m['validos'] : null;
        $k = (int)$m['idcomunidad'];
        $com[$k] ??= ['idcomunidad' => $k, 'nombre' => $m['comunidad'], 'mesas' => 0, 'mesas_ver' => 0,
                      'sims_mesas' => 0, 'sims_ver' => 0, 'votos' => 0, 'validos' => 0, 'sims_vota_en' => 0];
        $com[$k]['mesas']++;
        $com[$k]['sims_mesas'] += (int)$m['sims'];
        if ($ver) {
            $com[$k]['mesas_ver']++;
            $com[$k]['sims_ver'] += (int)$m['sims'];
            $com[$k]['votos']    += (int)$m['votos'];
            $com[$k]['validos']  += (int)$m['validos'];
        }
    }
    unset($m);

    // Simpatizantes que declaran votar en cada comunidad (referencia).
    $q = $pdo->query("SELECT s.vota_en AS id, co.nombre, COUNT(*) AS n
                      FROM simpatizante s JOIN comunidad co ON co.idcomunidad = s.vota_en
                      WHERE 1=1 $filtro GROUP BY s.vota_en, co.nombre");
    foreach ($q->fetchAll() as $r) {
        $k = (int)$r['id'];
        $com[$k] ??= ['idcomunidad' => $k, 'nombre' => $r['nombre'], 'mesas' => 0, 'mesas_ver' => 0,
                      'sims_mesas' => 0, 'sims_ver' => 0, 'votos' => 0, 'validos' => 0, 'sims_vota_en' => 0];
        $com[$k]['sims_vota_en'] = (int)$r['n'];
    }
    usort($com, fn($a, $b) => strcmp($a['nombre'], $b['nombre']));

    $sinMesa = (int)$pdo->query("SELECT COUNT(*) FROM simpatizante s WHERE s.idmesa IS NULL $filtro")->fetchColumn();
    $totSim  = (int)$pdo->query("SELECT COUNT(*) FROM simpatizante s WHERE 1=1 $filtro")->fetchColumn();

    responder(true, 'OK', [
        'nuestro' => $nuestro, 'comunidades' => array_values($com), 'mesas' => $mesas,
        'sin_mesa' => $sinMesa, 'total_simpatizantes' => $totSim, 'solo_empadronados' => $soloEmp,
    ]);
} catch (PDOException $e) {
    error_log('[POLITICA] votacion_comparar: ' . $e->getMessage());
    responder(false, 'Error al calcular la comparación.');
}
