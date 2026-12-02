<?php
require_once __DIR__ . '/phpbackend/config.php';
iniciarSesionSegura();
if (!empty($_SESSION['idusuario'])) bitacora('logout', 'usuario', (int) $_SESSION['idusuario']);
destruirSesion();
header('Location: ../index.php');
exit;
