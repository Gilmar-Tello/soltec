<?php
/* ============================================================
   POLÍTICA — phpbackend/usuarios_crud.php
   Acciones: listar | crear | editar | toggleEstado | eliminar
   ============================================================ */
require_once 'config.php';
verificarSesionAPI();
setCabecerasJSON();
requerirAdmin();   // toda la gestión de usuarios es solo para administradores

$body   = file_get_contents('php://input');
$data   = json_decode($body, true);
$accion = trim($data['accion'] ?? '');

switch ($accion) {
    case 'listar':       listarUsuarios();       break;
    case 'crear':        crearUsuario($data);    break;
    case 'editar':       editarUsuario($data);   break;
    case 'toggleEstado': toggleEstado($data);    break;
    case 'eliminar':     eliminarUsuario($data); break;
    default:
        responder(false, 'Acción no reconocida.');
}

// ════════════════════════════════════════════════════════
//  LISTAR
// ════════════════════════════════════════════════════════
function listarUsuarios(): void {
    try {
        $pdo  = conectar();
        $stmt = $pdo->query("
            SELECT idusuario, primer_nombre, segundo_nombre,
                   primer_apellido, segundo_apellido, apellido_casado,
                   telefono, direccion, usuario, rol, estado, created_at
            FROM usuario
            ORDER BY primer_apellido, primer_nombre
        ");
        responder(true, 'OK', $stmt->fetchAll());
    } catch (PDOException $e) {
        responder(false, 'Error al obtener los usuarios.');
    }
}

// ════════════════════════════════════════════════════════
//  CREAR
// ════════════════════════════════════════════════════════
function crearUsuario(array $d): void {
    $errores = validarCampos($d, false);
    if ($errores) responder(false, $errores);

    try {
        $pdo = conectar();

        $chk = $pdo->prepare("SELECT idusuario FROM usuario WHERE usuario = ?");
        $chk->execute([trim($d['usuario'])]);
        if ($chk->fetch()) {
            responder(false, "El nombre de usuario '{$d['usuario']}' ya está en uso.");
        }

        $stmt = $pdo->prepare("
            INSERT INTO usuario (
                primer_nombre, segundo_nombre,
                primer_apellido, segundo_apellido, apellido_casado,
                telefono, direccion, usuario, password, rol, estado
            ) VALUES (
                :primer_nombre, :segundo_nombre,
                :primer_apellido, :segundo_apellido, :apellido_casado,
                :telefono, :direccion, :usuario, :password, :rol, :estado
            )
        ");

        $stmt->execute([
            ':primer_nombre'    => mayus($d['primer_nombre']),
            ':segundo_nombre'   => mayus($d['segundo_nombre']   ?? null),
            ':primer_apellido'  => mayus($d['primer_apellido']),
            ':segundo_apellido' => mayus($d['segundo_apellido'] ?? null),
            ':apellido_casado'  => mayus($d['apellido_casado']  ?? null),
            ':telefono'         => sanitizar($d['telefono']  ?? null),
            ':direccion'        => mayus($d['direccion']  ?? null),
            ':usuario'          => sanitizar($d['usuario']),
            ':password'         => password_hash($d['password'], PASSWORD_BCRYPT, ['cost' => 12]),
            ':rol'              => in_array($d['rol'] ?? '', ['administrador','digitador','fiscal','verificador','pantalla'], true)
                                     ? $d['rol'] : 'digitador',
            ':estado'           => ($d['estado'] ?? '') === 'activo' ? 'activo' : 'inactivo',
        ]);

        bitacora('crear', 'usuario', (int) $pdo->lastInsertId(), 'usuario=' . trim($d['usuario']) . ' rol=' . ($d['rol'] ?? 'digitador'));
        responder(true, 'Usuario creado correctamente.');

    } catch (PDOException $e) {
        responder(false, 'Error al crear el usuario.');
    }
}

// ════════════════════════════════════════════════════════
//  EDITAR
// ════════════════════════════════════════════════════════
function editarUsuario(array $d): void {
    $id = intval($d['idusuario'] ?? 0);
    if (!$id) responder(false, 'ID de usuario no válido.');

    $errores = validarCampos($d, true);
    if ($errores) responder(false, $errores);

    try {
        $pdo = conectar();

        // No permitir que un administrador se quite a sí mismo el acceso,
        // ni dejar el sistema sin ningún administrador activo.
        $nuevoRol    = in_array($d['rol'] ?? '', ['administrador','digitador','fiscal','verificador','pantalla'], true) ? $d['rol'] : 'digitador';
        $nuevoEstado = ($d['estado'] ?? '') === 'activo' ? 'activo' : 'inactivo';
        if ($nuevoRol !== 'administrador' || $nuevoEstado !== 'activo') {
            if ($id === (int) $_SESSION['idusuario']) {
                responder(false, 'No puede quitarse a sí mismo el rol de administrador ni desactivar su propia cuenta.');
            }
            if (!quedaOtroAdminActivo($pdo, $id)) {
                responder(false, 'Debe existir al menos un administrador activo.');
            }
        }

        $chk = $pdo->prepare("
            SELECT idusuario FROM usuario
            WHERE usuario = ? AND idusuario != ?
        ");
        $chk->execute([trim($d['usuario']), $id]);
        if ($chk->fetch()) {
            responder(false, "El nombre de usuario '{$d['usuario']}' ya está en uso por otro usuario.");
        }

        $campos = "
            primer_nombre    = :primer_nombre,
            segundo_nombre   = :segundo_nombre,
            primer_apellido  = :primer_apellido,
            segundo_apellido = :segundo_apellido,
            apellido_casado  = :apellido_casado,
            telefono         = :telefono,
            direccion        = :direccion,
            usuario          = :usuario,
            rol              = :rol,
            estado           = :estado
        ";

        $params = [
            ':primer_nombre'    => mayus($d['primer_nombre']),
            ':segundo_nombre'   => mayus($d['segundo_nombre']   ?? null),
            ':primer_apellido'  => mayus($d['primer_apellido']),
            ':segundo_apellido' => mayus($d['segundo_apellido'] ?? null),
            ':apellido_casado'  => mayus($d['apellido_casado']  ?? null),
            ':telefono'         => sanitizar($d['telefono']  ?? null),
            ':direccion'        => mayus($d['direccion']  ?? null),
            ':usuario'          => sanitizar($d['usuario']),
            ':rol'              => $nuevoRol,
            ':estado'           => $nuevoEstado,
            ':id'               => $id,
        ];

        if (!empty($d['password'])) {
            if ($e = contrasenaDebil($d['password'], trim($d['usuario'] ?? ''))) {
                responder(false, $e);
            }
            $campos .= ", password = :password";
            $params[':password'] = password_hash($d['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        }

        $stmt = $pdo->prepare("UPDATE usuario SET {$campos} WHERE idusuario = :id");
        $stmt->execute($params);

        bitacora('editar', 'usuario', $id, 'rol=' . $nuevoRol . ' estado=' . $nuevoEstado . (!empty($d['password']) ? ' (cambió contraseña)' : ''));
        responder(true, 'Usuario actualizado correctamente.');

    } catch (PDOException $e) {
        responder(false, 'Error al actualizar el usuario.');
    }
}

// ════════════════════════════════════════════════════════
//  TOGGLE ESTADO
// ════════════════════════════════════════════════════════
function toggleEstado(array $d): void {
    $id     = intval($d['idusuario'] ?? 0);
    $estado = $d['estado'] ?? '';

    if (!$id) responder(false, 'ID no válido.');
    if (!in_array($estado, ['activo','inactivo'])) {
        responder(false, 'Estado no válido.');
    }

    try {
        $pdo  = conectar();
        if ($estado === 'inactivo') {
            if ($id === (int) $_SESSION['idusuario']) {
                responder(false, 'No puede desactivar su propia cuenta.');
            }
            if (!quedaOtroAdminActivo($pdo, $id)) {
                responder(false, 'Debe existir al menos un administrador activo.');
            }
        }
        $stmt = $pdo->prepare("UPDATE usuario SET estado = ? WHERE idusuario = ?");
        $stmt->execute([$estado, $id]);

        if ($stmt->rowCount() === 0) {
            responder(false, 'No se encontró el usuario.');
        }

        bitacora('estado', 'usuario', $id, 'estado=' . $estado);
        $msg = $estado === 'activo' ? 'Usuario activado.' : 'Usuario desactivado.';
        responder(true, $msg);

    } catch (PDOException $e) {
        responder(false, 'Error al cambiar el estado.');
    }
}

// ════════════════════════════════════════════════════════
//  ELIMINAR
// ════════════════════════════════════════════════════════
function eliminarUsuario(array $d): void {
    $id = intval($d['idusuario'] ?? 0);
    if (!$id) responder(false, 'ID no válido.');

    if ($id === (int) $_SESSION['idusuario']) {
        responder(false, 'No puede eliminar su propia cuenta.');
    }

    try {
        $pdo = conectar();

        if (!quedaOtroAdminActivo($pdo, $id)) {
            responder(false, 'Debe existir al menos un administrador activo.');
        }

        $chk = $pdo->prepare("SELECT idusuario FROM usuario WHERE idusuario = ?");
        $chk->execute([$id]);
        if (!$chk->fetch()) {
            responder(false, 'El usuario no existe.');
        }

        $stmt = $pdo->prepare("DELETE FROM usuario WHERE idusuario = ?");
        $stmt->execute([$id]);

        bitacora('eliminar', 'usuario', $id);
        responder(true, 'Usuario eliminado correctamente.');

    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            responder(false, 'No se puede eliminar: el usuario tiene registros asociados en el sistema.');
        }
        responder(false, 'Error al eliminar el usuario.');
    }
}

// ════════════════════════════════════════════════════════
//  HELPERS
// ════════════════════════════════════════════════════════

/**
 * Validar campos requeridos
 */
/** ¿Queda al menos un administrador activo además del usuario $excluirId? */
function quedaOtroAdminActivo(PDO $pdo, int $excluirId): bool {
    $st = $pdo->prepare("SELECT COUNT(*) FROM usuario
                         WHERE rol = 'administrador' AND estado = 'activo' AND idusuario != ?");
    $st->execute([$excluirId]);
    return (int) $st->fetchColumn() > 0;
}

/** Contraseña: mínimo 8 caracteres, con al menos una letra y un número. */
function contrasenaDebil(string $p, string $usuario): ?string {
    if (strlen($p) < 8)                     return 'La contraseña debe tener mínimo 8 caracteres.';
    if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p))
                                            return 'La contraseña debe combinar letras y números.';
    if (strcasecmp($p, $usuario) === 0)     return 'La contraseña no puede ser igual al usuario.';
    return null;
}

function validarCampos(array $d, bool $editar): string {
    if (empty(trim($d['primer_nombre']  ?? ''))) return 'El primer nombre es obligatorio.';
    if (empty(trim($d['primer_apellido']?? ''))) return 'El primer apellido es obligatorio.';
    if (empty(trim($d['usuario']        ?? ''))) return 'El nombre de usuario es obligatorio.';
    if (!preg_match('/^[a-zA-Z0-9_.]{3,50}$/', trim($d['usuario'] ?? ''))) {
        return 'El usuario solo puede contener letras, números, puntos y guiones bajos (3–50 caracteres).';
    }
    if (!$editar) {
        if (empty($d['password']))      return 'La contraseña es obligatoria.';
        if ($e = contrasenaDebil($d['password'], trim($d['usuario'] ?? ''))) return $e;
    }
    return '';
}

/**
 * Limpiar string preservando minúsculas (para usuario, teléfono, etc.)
 */
function sanitizar(?string $valor): ?string {
    if ($valor === null) return null;
    $limpio = trim(escaparTexto($valor));
    return $limpio !== '' ? $limpio : null;
}

/**
 * Limpiar string y convertir a MAYÚSCULAS (nombres, apellidos, dirección)
 */
function mayus(?string $valor): ?string {
    if ($valor === null) return null;
    $limpio = trim(escaparTexto($valor));
    return $limpio !== '' ? mb_strtoupper($limpio, 'UTF-8') : null;
}