<?php
// votacion_pantalla.php — Conteo en vivo (proyector)
require_once 'phpbackend/session_check.php';
require_once 'phpbackend/votacion_lib.php';
requerirRolPagina(['pantalla','administrador']);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Conteo en vivo | POLÍTICA</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='22' fill='%230d1b2a'/><text x='50' y='72' font-family='Arial,Helvetica,sans-serif' font-size='68' font-weight='bold' text-anchor='middle' fill='%234db8ff'>S</text></svg>">
  <link rel="stylesheet" href="css/app.css?v=<?= @filemtime(__DIR__ . '/css/app.css') ?>" />
  <link rel="stylesheet" href="css/votacion.css?v=<?= @filemtime(__DIR__ . '/css/votacion.css') ?>" />
</head>
<body class="pantalla">
<div class="pant">
  <div class="pant-top">
    <div><h1>Elección de alcalde — Chicacao</h1><div class="pant-sub">Conteo de actas verificadas</div></div>
    <div class="pant-prog"><small id="progTxt">Mesas escrutadas: —</small><div class="pant-barra"><i id="progBar" style="width:0"></i></div></div>
  </div>
  <div class="pant-cands" id="cands"><div class="pant-sub">Cargando…</div></div>
  <div class="pant-extra" id="extra"></div>
  <h2>Votos por comunidad</h2>
  <div style="overflow-x:auto"><table id="tCom"></table></div>
  <div class="pant-pie">
    <span>Conteo propio a partir de actas verificadas. No es el resultado oficial del TSE.</span>
    <span><span id="act">—</span> &nbsp;·&nbsp; <button id="btnFull">Pantalla completa</button> &nbsp;·&nbsp; <?php if (esAdmin()): ?><a href="votacion_inicio.php">Volver</a><?php else: ?><a href="logout.php">Salir</a><?php endif; ?></span>
  </div>
</div>
<script src="js/votacion_pantalla.js?v=<?= @filemtime(__DIR__ . '/js/votacion_pantalla.js') ?>"></script>
</body>
</html>
