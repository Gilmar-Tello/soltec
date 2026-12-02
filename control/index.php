<?php
require_once __DIR__ . '/registro/phpbackend/config.php';
iniciarSesionSegura();
header('Cache-Control: no-store');
if (isset($_SESSION['idusuario']) && revalidarUsuario()) {
    header('Location: registro/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>POLÍTICA — Iniciar Sesión</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><circle cx='50' cy='50' r='45' fill='%232563eb'/><rect x='30' y='18' width='9' height='34' rx='4' fill='white'/><rect x='44' y='14' width='9' height='38' rx='4' fill='white'/><rect x='58' y='18' width='9' height='34' rx='4' fill='white'/><path d='M30 48 Q30 70 50 70 Q70 70 70 48' stroke='%234db8ff' stroke-width='8' fill='none' stroke-linecap='round'/></svg>">
  <link rel="stylesheet" href="registro/css/app.css">
  <style>
    body {
      min-height:100vh; display:flex;
      align-items:center; justify-content:center;
      background:linear-gradient(135deg,var(--purple-d) 0%,var(--purple-l) 60%,#1b4bc0 100%);
      padding:20px;
    }
    .login-card {
      background:#fff; border-radius:var(--radius);
      box-shadow:0 20px 60px rgba(0,0,0,.25);
      width:100%; max-width:420px; overflow:hidden;
    }
    .login-header {
      background:linear-gradient(135deg,var(--purple-d),var(--purple-l));
      padding:36px 32px 28px; text-align:center;
      position:relative; overflow:hidden;
    }
    .login-header::before {
      content:''; position:absolute; right:-30px; top:-30px;
      width:130px; height:130px; border-radius:50%;
      background:rgba(77,184,255,.18); pointer-events:none;
    }
    .login-logo { width:64px; height:64px; margin:0 auto 14px; position:relative; z-index:1; }
    .login-logo svg { width:100%; height:100%; }
    .login-title { color:#fff; font-size:26px; font-weight:800; letter-spacing:2px; position:relative; z-index:1; }
    .login-sub   { color:rgba(255,255,255,.65); font-size:13px; margin-top:4px; position:relative; z-index:1; }

    .login-body  { padding:32px; }

    .form-group  { margin-bottom:20px; }
    .form-label  {
      display:flex; align-items:center; gap:6px;
      font-size:12px; font-weight:700;
      text-transform:uppercase; letter-spacing:.7px;
      color:var(--muted); margin-bottom:7px;
    }
    .form-label svg { width:13px; height:13px; flex-shrink:0; }

    .input-wrap  { position:relative; }
    .input-icon {
      position:absolute; left:14px; top:50%;
      transform:translateY(-50%);
      color:var(--muted); pointer-events:none;
      display:flex; align-items:center;
    }
    .input-icon svg { width:15px; height:15px; }

    .form-input {
      width:100%; padding:12px 14px 12px 42px;
      border:2px solid var(--border); border-radius:var(--radius-sm);
      font-size:14px; color:var(--text);
      outline:none; transition:.2s; background:#fff;
      box-sizing:border-box;
    }
    .form-input:focus {
      border-color:var(--purple-l);
      box-shadow:0 0 0 3px rgba(37,99,235,.12);
    }
    .btn-toggle-pass {
      position:absolute; right:12px; top:50%;
      transform:translateY(-50%);
      background:none; border:none;
      color:var(--muted); cursor:pointer;
      padding:4px; transition:.18s;
      display:flex; align-items:center;
    }
    .btn-toggle-pass svg { width:15px; height:15px; }
    .btn-toggle-pass:hover { color:var(--purple-l); }

    .btn-login {
      width:100%; padding:13px;
      background:linear-gradient(135deg,var(--purple-d),var(--purple-l));
      color:#fff; border:none; border-radius:var(--radius-sm);
      font-size:15px; font-weight:700; cursor:pointer;
      transition:.2s; display:flex; align-items:center;
      justify-content:center; gap:8px; margin-top:8px;
    }
    .btn-login svg { width:16px; height:16px; flex-shrink:0; }
    .btn-login:hover   { opacity:.9; transform:translateY(-1px); }
    .btn-login:disabled{ opacity:.6; cursor:not-allowed; transform:none; }

    /* Spinner CSS puro */
    .spinner {
      width:16px; height:16px; flex-shrink:0;
      border:2px solid rgba(255,255,255,.35);
      border-top-color:#fff;
      border-radius:50%;
      animation:spin .7s linear infinite;
    }
    @keyframes spin { to { transform:rotate(360deg); } }

    .login-error {
      background:#FEF2F2; border:1px solid #FECACA;
      border-radius:var(--radius-sm); padding:11px 14px;
      color:#DC2626; font-size:13px; font-weight:600;
      display:none; align-items:center; gap:8px; margin-bottom:18px;
    }
    .login-error svg { width:15px; height:15px; flex-shrink:0; }
    .login-error.show { display:flex; }

    .login-footer {
      text-align:center; padding:14px;
      border-top:1px solid var(--border);
      font-size:11.5px; color:var(--muted);
      display:flex; align-items:center; justify-content:center; gap:5px;
    }
    .login-footer svg { width:13px; height:13px; color:var(--purple-l); }
  </style>
</head>
<body>

<!-- ── SVG SPRITE (cero peticiones externas) ───────────────────────────── -->
<svg xmlns="http://www.w3.org/2000/svg" style="display:none">
  <!-- user -->
  <symbol id="ico-user" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>
  </symbol>
  <!-- lock -->
  <symbol id="ico-lock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>
  </symbol>
  <!-- eye -->
  <symbol id="ico-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/>
  </symbol>
  <!-- eye-slash -->
  <symbol id="ico-eye-slash" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 7 11 7a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/>
  </symbol>
  <!-- arrow-right (login) -->
  <symbol id="ico-login" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/>
  </symbol>
  <!-- shield -->
  <symbol id="ico-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
  </symbol>
  <!-- check -->
  <symbol id="ico-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
    <polyline points="20 6 9 17 4 12"/>
  </symbol>
  <!-- exclamation -->
  <symbol id="ico-exclamation" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><circle cx="12" cy="16" r=".5" fill="currentColor"/>
  </symbol>
</svg>

<div class="login-card">
  <div class="login-header">
    <div class="login-logo">
      <svg viewBox="0 0 100 110" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="50" cy="48" r="44" stroke="white" stroke-width="5" fill="none"/>
        <rect x="30" y="14" width="10" height="38" rx="5" fill="white"/>
        <rect x="44" y="10" width="10" height="42" rx="5" fill="white"/>
        <rect x="58" y="14" width="10" height="38" rx="5" fill="white"/>
        <path d="M30 48 Q30 72 50 72 Q70 72 70 48" stroke="#4db8ff" stroke-width="9" fill="none" stroke-linecap="round"/>
      </svg>
    </div>
    <div class="login-title">POLÍTICA</div>
    <div class="login-sub">Sistema de Registro</div>
  </div>

  <div class="login-body">
    <div class="login-error" id="loginError">
      <svg><use href="#ico-exclamation"/></svg>
      <span id="loginErrorMsg">Usuario o contraseña incorrectos.</span>
    </div>

    <div class="form-group">
      <label class="form-label">
        <svg><use href="#ico-user"/></svg> Usuario
      </label>
      <div class="input-wrap">
        <span class="input-icon"><svg><use href="#ico-user"/></svg></span>
        <input type="text" id="usuario" class="form-input"
          placeholder="Ingrese su usuario"
          autocomplete="username" autofocus>
      </div>
    </div>

    <div class="form-group">
      <label class="form-label">
        <svg><use href="#ico-lock"/></svg> Contraseña
      </label>
      <div class="input-wrap">
        <span class="input-icon"><svg><use href="#ico-lock"/></svg></span>
        <input type="password" id="password" class="form-input"
          placeholder="Ingrese su contraseña"
          autocomplete="current-password">
        <button type="button" class="btn-toggle-pass" id="togglePass" aria-label="Mostrar/ocultar contraseña">
          <svg id="eyeIcon"><use href="#ico-eye"/></svg>
        </button>
      </div>
    </div>

    <button class="btn-login" id="btnLogin" onclick="iniciarSesion()">
      <svg><use href="#ico-login"/></svg> Iniciar Sesión
    </button>
  </div>

  <div class="login-footer">
    <svg style="color:var(--purple-l)"><use href="#ico-shield"/></svg>
    POLÍTICA v1.0.0 &mdash; Acceso restringido
  </div>
</div>

<script>
  document.addEventListener('keydown', e => { if (e.key === 'Enter') iniciarSesion(); });

  document.getElementById('togglePass').addEventListener('click', () => {
    const inp  = document.getElementById('password');
    const icon = document.getElementById('eyeIcon');
    const show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    icon.querySelector('use').setAttribute('href', show ? '#ico-eye-slash' : '#ico-eye');
  });

  async function iniciarSesion() {
    const usuario  = document.getElementById('usuario').value.trim();
    const password = document.getElementById('password').value;
    const btn      = document.getElementById('btnLogin');
    const errBox   = document.getElementById('loginError');
    const errMsg   = document.getElementById('loginErrorMsg');

    errBox.classList.remove('show');

    if (!usuario || !password) {
      errMsg.textContent = 'Complete todos los campos.';
      errBox.classList.add('show');
      return;
    }

    btn.disabled  = true;
    btn.innerHTML = '<div class="spinner"></div> Verificando...';

    try {
      const r    = await fetch('registro/phpbackend/login_crud.php', {
        method : 'POST',
        headers: { 'Content-Type': 'application/json' },
        body   : JSON.stringify({ accion: 'login', usuario, password }),
      });
      const data = await r.json();

      if (data?.ok) {
        btn.innerHTML = '<svg style="width:16px;height:16px"><use href="#ico-check"/></svg> Acceso concedido';
        setTimeout(() => window.location.href = 'registro/dashboard.php', 600);
      } else {
        errMsg.textContent = data?.mensaje || 'Usuario o contraseña incorrectos.';
        errBox.classList.add('show');
        btn.disabled  = false;
        btn.innerHTML = '<svg style="width:16px;height:16px"><use href="#ico-login"/></svg> Iniciar Sesión';
        document.getElementById('password').value = '';
        document.getElementById('password').focus();
      }
    } catch {
      errMsg.textContent = 'Error de conexión. Intente de nuevo.';
      errBox.classList.add('show');
      btn.disabled  = false;
      btn.innerHTML = '<svg style="width:16px;height:16px"><use href="#ico-login"/></svg> Iniciar Sesión';
    }
  }
</script>
</body>
</html>