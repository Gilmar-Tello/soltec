<?php
/* ============================================================
   POLÍTICA — phpbackend/login_crud.php
   Acción: login | logout
   Protecciones: límite de intentos, sesión regenerada, mensajes
   genéricos, tiempo de respuesta uniforme, bitácora.
   ============================================================ */

require_once 'config.php';
iniciarSesionSegura();
setCabecerasJSON();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST')    { responderError(405, 'Método no permitido.'); }
verificarOrigenSeguro();

const MAX_INTENTOS_USUARIO_IP = 5;    // fallos por usuario+IP
const MAX_INTENTOS_IP         = 30;   // fallos por IP (cualquier usuario)
const VENTANA_MINUTOS         = 15;

$data   = json_decode(file_get_contents('php://input'), true);
$data   = is_array($data) ? $data : [];
$accion = trim((string) ($data['accion'] ?? ''));

switch ($accion) {
    case 'login':  hacerLogin($data);  break;
    case 'logout': hacerLogout();      break;
    default:       responder(false, 'Acción no reconocida.');
}

// ─────────────────────────────────────────────────────────────
// Límite de intentos (tabla login_intentos; si no existe, no bloquea)
// ─────────────────────────────────────────────────────────────
function demasiadosIntentos(PDO $pdo, string $ip, string $usuario): bool {
    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM login_intentos
                             WHERE ip = ? AND usuario = ? AND fecha > (NOW() - INTERVAL " . VENTANA_MINUTOS . " MINUTE)");
        $st->execute([$ip, $usuario]);
        if ((int) $st->fetchColumn() >= MAX_INTENTOS_USUARIO_IP) return true;

        $st = $pdo->prepare("SELECT COUNT(*) FROM login_intentos
                             WHERE ip = ? AND fecha > (NOW() - INTERVAL " . VENTANA_MINUTOS . " MINUTE)");
        $st->execute([$ip]);
        return (int) $st->fetchColumn() >= MAX_INTENTOS_IP;
    } catch (Throwable $e) {
        error_log('[POLITICA] login_intentos no disponible: ' . $e->getMessage());
        return false;
    }
}
function registrarFallo(PDO $pdo, string $ip, string $usuario): void {
    try {
        $pdo->prepare("INSERT INTO login_intentos (ip, usuario) VALUES (?, ?)")->execute([$ip, $usuario]);
        if (random_int(1, 50) === 1) {
            $pdo->exec("DELETE FROM login_intentos WHERE fecha < (NOW() - INTERVAL 1 DAY)");
        }
    } catch (Throwable $e) { error_log('[POLITICA] registrarFallo: ' . $e->getMessage()); }
}
function limpiarFallos(PDO $pdo, string $ip, string $usuario): void {
    try {
        $pdo->prepare("DELETE FROM login_intentos WHERE ip = ? AND usuario = ?")->execute([$ip, $usuario]);
    } catch (Throwable $e) { /* sin tabla: nada que limpiar */ }
}

// ─────────────────────────────────────────────────────────────
// LOGIN
// ─────────────────────────────────────────────────────────────
function hacerLogin(array $d): void {
    $usuario  = mb_substr(trim((string) ($d['usuario']  ?? '')), 0, 50);
    $password = (string) ($d['password'] ?? '');        // no se recorta: un espacio puede ser parte de la clave

    if ($usuario === '' || $password === '') {
        responder(false, 'Complete todos los campos.');
    }
    if (strlen($password) > 200) {
        responder(false, 'Usuario o contraseña incorrectos.');
    }

    $ip  = mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $pdo = conectar();

    if (demasiadosIntentos($pdo, $ip, $usuario)) {
        http_response_code(429);
        bitacora('login_bloqueado', 'usuario', null, "usuario={$usuario}");
        responder(false, 'Demasiados intentos fallidos. Espere ' . VENTANA_MINUTOS . ' minutos e intente de nuevo.');
    }

    try {
        $stmt = $pdo->prepare("
            SELECT idusuario, primer_nombre, primer_apellido, usuario, password, rol, estado
            FROM usuario WHERE usuario = :u LIMIT 1
        ");
        $stmt->execute([':u' => $usuario]);
        $user = $stmt->fetch();

        // Siempre se verifica un hash (aunque el usuario no exista) para que
        // el tiempo de respuesta no revele qué usuarios existen.
        $hashFalso = '$2y$10$NwhlFTS1hhc4awu/7vSPgO0zKbc78YTir/vOtVpRXrAYyBLx5fMVi';
        $passOk    = password_verify($password, $user['password'] ?? $hashFalso);

        if (!$user || !$passOk) {
            registrarFallo($pdo, $ip, $usuario);
            bitacora('login_fallido', 'usuario', $user ? (int) $user['idusuario'] : null, "usuario={$usuario}");
            responder(false, 'Usuario o contraseña incorrectos.');
        }
        if ($user['estado'] !== 'activo') {
            // Solo se revela el estado a quien ya demostró conocer la clave
            bitacora('login_inactivo', 'usuario', (int) $user['idusuario'], "usuario={$usuario}");
            responder(false, 'Su cuenta está inactiva. Contacte al administrador.');
        }

        // Autenticado: nueva sesión (evita fijación de sesión)
        session_regenerate_id(true);
        $_SESSION['idusuario']        = (int) $user['idusuario'];
        $_SESSION['nombre']           = $user['primer_nombre'] . ' ' . $user['primer_apellido'];
        $_SESSION['usuario']          = $user['usuario'];
        $_SESSION['rol']              = $user['rol'];
        $_SESSION['ultima_actividad'] = time();
        $_SESSION['revalidado']       = time();

        limpiarFallos($pdo, $ip, $usuario);
        bitacora('login_ok', 'usuario', (int) $user['idusuario']);

        responder(true, 'Acceso concedido.', [
            'nombre' => $_SESSION['nombre'],
            'rol'    => $_SESSION['rol'],
        ]);

    } catch (PDOException $e) {
        error_log('[POLITICA] login: ' . $e->getMessage());
        responder(false, 'Error de servidor. Intente de nuevo.');
    }
}

// ─────────────────────────────────────────────────────────────
// LOGOUT
// ─────────────────────────────────────────────────────────────
function hacerLogout(): void {
    if (!empty($_SESSION['idusuario'])) bitacora('logout', 'usuario', (int) $_SESSION['idusuario']);
    destruirSesion();
    responder(true, 'Sesión cerrada.');
}
