<?php
/* ============================================================
   POLÍTICA — phpbackend/session_check.php
   ============================================================ */

require_once __DIR__ . '/config.php';
iniciarSesionSegura();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: Sat, 01 Jan 2000 00:00:00 GMT');
header('X-Content-Type-Options: nosniff');

/** Carpeta raíz de la aplicación web (donde vive index.php del login). */
function rutaLogin(): string {
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    if (str_ends_with($base, '/phpbackend')) $base = dirname($base);   // /registro
    $raiz = rtrim(dirname($base), '/\\');                            // /
    return ($raiz === '' ? '' : $raiz) . '/index.php';
}

if (!isset($_SESSION['idusuario']) || !revalidarUsuario()) {
    if (isset($_SESSION['idusuario'])) destruirSesion();
    header('Location: ' . rutaLogin());
    exit;
}

// Roles de votación: solo ven las páginas "votacion_*" y logout.
if (esRolVotacion()) {
    $pag = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if (strpos($pag, 'votacion_') !== 0 && $pag !== 'logout.php') {
        header('Location: votacion_inicio.php');
        exit;
    }
}

/** Solo administradores (para páginas): si no, vuelve al dashboard. */
function soloAdmin(): void {
    if (!esAdmin()) {
        header('Location: dashboard.php');
        exit;
    }
}

// ── SVGs para el menú ────────────────────────────────────────
function menuSvg(string $icon): string {
    $svgs = [
        // Dashboard
        'fa-gauge' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a10 10 0 0 1 7.38 16.75"/><path d="M4.62 18.75A10 10 0 0 1 12 2"/><circle cx="12" cy="12" r="1.5" fill="currentColor"/><line x1="12" y1="10.5" x2="16" y2="7"/></svg>',
        // Líderes
        'fa-users' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        // Simpatizantes
        'fa-user-group' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="7" r="4"/><path d="M3 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/><path d="M21 21v-2a4 4 0 0 0-3-3.87"/></svg>',
        // Reuniones
        'fa-calendar-days' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><circle cx="8" cy="15" r="1" fill="currentColor"/><circle cx="12" cy="15" r="1" fill="currentColor"/><circle cx="16" cy="15" r="1" fill="currentColor"/></svg>',
        // Asistencia
        'fa-clipboard-check' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><polyline points="9 12 11 14 15 10"/></svg>',
        // Comunidades
        'fa-map-location-dot' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7l6-3 6 3 6-3v13l-6 3-6-3-6 3V7z"/><line x1="9" y1="4" x2="9" y2="17"/><line x1="15" y1="7" x2="15" y2="20"/></svg>',
        // Trabajos
        'fa-briefcase' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/><line x1="12" y1="12" x2="12" y2="12"/><path d="M2 12h20"/></svg>',
        // Profesiones
        'fa-graduation-cap' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10l-10-7L2 10l10 7 10-7z"/><path d="M6 12v5c0 1.657 2.686 3 6 3s6-1.343 6-3v-5"/></svg>',
        // Tipos de Líder
        'fa-star' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
        // Campañas
        'fa-flag' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>',
        // Informes
        'fa-chart-bar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="12" width="4" height="9"/><rect x="10" y="7" width="4" height="14"/><rect x="17" y="3" width="4" height="18"/><line x1="1" y1="21" x2="23" y2="21"/></svg>',
        // Usuarios
        'fa-user-shield' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><path d="M17 11l1.5 1.5L22 9"/></svg>',
        // Centros de votación
        'fa-building-columns' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V10"/><path d="M19 21V10"/><path d="M9 21V10"/><path d="M15 21V10"/><path d="M2 10l10-6 10 6z"/></svg>',
        // Candidatos
        'fa-person-booth' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><circle cx="12" cy="10" r="3"/><path d="M7 19c.8-2.4 2.7-3.5 5-3.5s4.2 1.1 5 3.5"/></svg>',
        // Inicio votación
        'fa-vote-yea' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12l9-9 9 9"/><path d="M5 10v10h14V10"/></svg>',
        // Salir
        'fa-right-from-bracket' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>',
    ];
    return $svgs[$icon] ?? '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="4" fill="currentColor"/></svg>';
}

// ── Menú según rol ───────────────────────────────────────────
function renderMenu(string $paginaActual = ''): void {
    $admin = esAdmin();

    if (esRolVotacion()) {
        $rol = $_SESSION['rol'] ?? '';
        $it = [['votacion_inicio.php','fa-vote-yea','Inicio']];
        if ($rol === 'fiscal')      $it[] = ['votacion_acta.php','fa-clipboard-check','Mi acta'];
        if ($rol === 'verificador') $it[] = ['votacion_verificar.php','fa-user-shield','Verificar actas'];
        if ($rol === 'pantalla')    $it[] = ['votacion_pantalla.php','fa-chart-bar','Conteo en vivo'];
        $it[] = ['logout.php','fa-right-from-bracket','Salir'];
        echo '<div class="menu-label">Votación</div>';
        foreach ($it as [$h,$ic,$lb]) {
            $act = basename($paginaActual) === $h ? ' active' : '';
            echo '<a href="'.$h.'" class="menu-item'.$act.'"><span class="menu-ico">'.menuSvg($ic).'</span> '.htmlspecialchars($lb).'</a>';
        }
        return;
    }

    $menus = [
        'Principal' => [
            ['href' => 'dashboard.php',     'icon' => 'fa-gauge',             'label' => 'Dashboard',      'todos' => true],
        ],
        'Registros' => [
            ['href' => 'lideres.php',        'icon' => 'fa-users',             'label' => 'Líderes',        'todos' => true],
            ['href' => 'simpatizantes.php',  'icon' => 'fa-user-group',        'label' => 'Simpatizantes',  'todos' => true],
            ['href' => 'reuniones.php',      'icon' => 'fa-calendar-days',     'label' => 'Reuniones',      'todos' => true],
            ['href' => 'asistencia.php',     'icon' => 'fa-clipboard-check',   'label' => 'Asistencia',     'todos' => true],
        ],
        'Catálogos' => [
            ['href' => 'comunidades.php',    'icon' => 'fa-map-location-dot',  'label' => 'Comunidades',    'todos' => false],
            ['href' => 'trabajos.php',       'icon' => 'fa-briefcase',         'label' => 'Trabajos',       'todos' => false],
            ['href' => 'profesiones.php',    'icon' => 'fa-graduation-cap',    'label' => 'Profesiones',    'todos' => false],
            ['href' => 'tipolider.php',      'icon' => 'fa-star',              'label' => 'Tipos de Líder', 'todos' => false],
            ['href' => 'campanas.php',       'icon' => 'fa-flag',              'label' => 'Campañas',       'todos' => false],
        ],
        'Votación' => [
            ['href' => 'votacion_inicio.php','icon' => 'fa-vote-yea',          'label' => 'Inicio votación','todos' => false],
            ['href' => 'centros.php',        'icon' => 'fa-building-columns',  'label' => 'Centros y mesas','todos' => false],
            ['href' => 'candidatos.php',     'icon' => 'fa-person-booth',      'label' => 'Candidatos',     'todos' => false],
            ['href' => 'votacion_acta.php',  'icon' => 'fa-clipboard-check',   'label' => 'Capturar actas', 'todos' => false],
            ['href' => 'votacion_verificar.php','icon' => 'fa-user-shield',    'label' => 'Verificar actas','todos' => false],
            ['href' => 'votacion_pantalla.php','icon' => 'fa-chart-bar',       'label' => 'Conteo en vivo', 'todos' => false],
            ['href' => 'votacion_comparar.php','icon' => 'fa-chart-bar',       'label' => 'Votos vs simpatizantes','todos' => false],
        ],
        'Reportes' => [
            ['href' => 'informes.php',       'icon' => 'fa-chart-bar',         'label' => 'Informes',       'todos' => false],
        ],
        'Sistema' => [
            ['href' => 'usuarios.php',       'icon' => 'fa-user-shield',       'label' => 'Usuarios',       'todos' => false],
            ['href' => 'logout.php',         'icon' => 'fa-right-from-bracket','label' => 'Salir',          'todos' => true],
        ],
    ];

    foreach ($menus as $seccion => $items) {
        $visibles = array_filter($items, fn($i) => $admin || $i['todos']);
        if (empty($visibles)) continue;

        echo '<div class="menu-label">' . htmlspecialchars($seccion) . '</div>';
        foreach ($visibles as $item) {
            $activo = basename($paginaActual) === $item['href'] ? ' active' : '';
            $svg    = menuSvg($item['icon']);
            echo '<a href="' . $item['href'] . '" class="menu-item' . $activo . '">'
               . '<span class="menu-ico">' . $svg . '</span> '
               . htmlspecialchars($item['label'])
               . '</a>';
        }
    }
}

function rolJson(): string {
    return json_encode($_SESSION['rol'] ?? 'digitador');
}