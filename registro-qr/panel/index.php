<?php
declare(strict_types=1);

// registro-qr/panel/index.php
// Mini-panel privado para Marketing: métricas por origen, listado y exportación CSV segura.

define('GW_APP', true);
require_once __DIR__ . '/../../includes/db_captacion.php';

enviarCabecerasSeguridad(false);
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, no-cache, must-revalidate, private');
header('Pragma: no-cache');
header('Expires: 0');
iniciarSesionSegura();

const PANEL_LOGIN_VENTANA_MINUTOS = 15;
const PANEL_LOGIN_MAX_FALLOS_IP   = 5;
const PANEL_DUMMY_HASH            = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
const PANEL_POR_PAGINA            = 25;

$rawBaseUrl = (string) ($baseUrl ?? '');

function leerConfigPanel(string $constName, string $envName): string
{
    if (defined($constName)) {
        $val = constant($constName);
        if (is_string($val) && trim($val) !== '') {
            return trim($val);
        }
    }

    $env = getenv($envName);
    return ($env !== false && trim($env) !== '') ? trim($env) : '';
}

function verificarCsrfFormularioPanel(): bool
{
    $httpHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $source   = (string) ($_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? ''));
    if ($source !== '' && $httpHost !== '') {
        $parsed = parse_url($source);
        $host   = strtolower((string) ($parsed['host'] ?? ''));
        $port   = isset($parsed['port']) ? ':' . (int) $parsed['port'] : '';
        if ($host === '' || ($host . $port) !== $httpHost) {
            return false;
        }
    }

    $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
    $postToken    = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';

    return $sessionToken !== '' && $postToken !== '' && hash_equals($sessionToken, $postToken);
}

function estaAutenticadoPanel(string $expectedUser): bool
{
    $auth = $_SESSION['qr_panel_auth'] ?? null;
    if (!is_array($auth) || !is_string($auth['user'] ?? null)) {
        return false;
    }

    return hash_equals($expectedUser, $auth['user']);
}

function sanearCeldaCsv(?string $valor): string
{
    if ($valor === null || $valor === '') {
        return '';
    }

    $sinEspacios = ltrim($valor, ' ');
    $primerChar  = $sinEspacios !== '' ? $sinEspacios[0] : $valor[0];

    if (
        in_array($primerChar, ['=', '+', '-', '@', "\t", "\r"], true)
        || in_array($valor[0], ["\t", "\r"], true)
    ) {
        return "'" . $valor;
    }

    return $valor;
}

function construirFiltrosPanel(array $source): array
{
    $qRaw      = isset($source['q']) && is_string($source['q']) ? trim($source['q']) : '';
    $q         = mb_substr($qRaw, 0, 120);
    $origenRaw = isset($source['origen']) && is_string($source['origen']) ? trim($source['origen']) : '';
    $avisoRaw  = isset($source['aviso']) && is_string($source['aviso']) ? trim($source['aviso']) : '';

    $origenFilter = '';
    if ($origenRaw === '__directo__') {
        $origenFilter = '__directo__';
    } elseif ($origenRaw !== '') {
        $norm = normalizarOrigenQr($origenRaw);
        if ($norm !== null) {
            $origenFilter = $norm;
        }
    }

    $avisoFilter = in_array($avisoRaw, ['1', '0'], true) ? $avisoRaw : '';

    $conditions = [];
    $params     = [];

    if ($q !== '') {
        $likeEscaped  = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
        $likePattern  = '%' . $likeEscaped . '%';
        $conditions[] = '(nombre LIKE ? OR apellidos LIKE ? OR email LIKE ? OR nickname LIKE ?)';
        $params[]     = $likePattern;
        $params[]     = $likePattern;
        $params[]     = $likePattern;
        $params[]     = $likePattern;
    }

    if ($origenFilter === '__directo__') {
        $conditions[] = "(origen IS NULL OR origen = '')";
    } elseif ($origenFilter !== '') {
        $conditions[] = 'origen = ?';
        $params[]     = $origenFilter;
    }

    if ($avisoFilter === '1') {
        $conditions[] = 'acepta_aviso_lanzamiento = 1';
    } elseif ($avisoFilter === '0') {
        $conditions[] = 'acepta_aviso_lanzamiento = 0';
    }

    $whereSql = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';

    return [
        'filtros' => [
            'q'      => $q,
            'origen' => $origenFilter,
            'aviso'  => $avisoFilter,
        ],
        'where'  => $whereSql,
        'params' => $params,
    ];
}

function construirQueryStringPanel(array $params): string
{
    $limpios = [];
    foreach ($params as $k => $v) {
        if ($v !== '' && $v !== null) {
            $limpios[$k] = $v;
        }
    }

    return $limpios !== [] ? '?' . http_build_query($limpios, '', '&', PHP_QUERY_RFC3986) : './';
}

$panelUser     = leerConfigPanel('QR_PANEL_USER', 'GW_QR_PANEL_USER');
$panelPassHash = leerConfigPanel('QR_PANEL_PASS_HASH', 'GW_QR_PANEL_PASS_HASH');
$panelNoConfig = ($panelUser === '' || $panelPassHash === '');

if ($panelNoConfig) {
    http_response_code(503);
    releaseSessionLock();
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <title>Panel Captación QR · No configurado</title>
  <link rel="stylesheet" href="<?= e(assetUrl($rawBaseUrl, 'css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(assetUrl($rawBaseUrl, 'css/panel-qr.css')) ?>">
</head>
<body class="panel-page">
  <main class="panel-auth-wrap">
    <section class="panel-card panel-auth-card">
      <div class="brand panel-brand">
        <img src="<?= e(assetUrl($rawBaseUrl, 'assets/img/logo.png')) ?>" alt="Gaming Week by CCC" width="144" height="30">
      </div>
      <h1 class="d">Panel no configurado</h1>
      <p class="panel-muted">
        El acceso al panel privado de Marketing está deshabilitado por seguridad hasta definir
        <code>QR_PANEL_USER</code> y <code>QR_PANEL_PASS_HASH</code> en <code>includes/config.local.php</code>.
      </p>
    </section>
  </main>
</body>
</html>
    <?php
    exit;
}

$method     = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$postAction = ($method === 'POST' && isset($_POST['action']) && is_string($_POST['action']))
    ? $_POST['action']
    : '';
$errorMsg   = '';

if ($method === 'POST') {
    if (!verificarCsrfFormularioPanel()) {
        $errorMsg = 'La sesión de seguridad ha caducado o el origen no es válido. Recarga la página e inténtalo de nuevo.';
    } elseif ($postAction === 'logout') {
        unset($_SESSION['qr_panel_auth']);
        session_regenerate_id(true);
        rotateCsrfToken();
        header('Location: ./', true, 303);
        exit;
    } elseif ($postAction === 'login') {
        $inputUser = isset($_POST['username']) && is_string($_POST['username']) ? trim($_POST['username']) : '';
        $inputPass = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

        $pdo    = dbCaptacion();
        $ip     = obtenerIpClienteQr();
        $espera = segundosEsperaQr(
            $pdo,
            'panel_login',
            $ip,
            null,
            PANEL_LOGIN_MAX_FALLOS_IP,
            PANEL_LOGIN_VENTANA_MINUTOS
        );

        if ($espera > 0) {
            $minutos  = (int) ceil($espera / 60);
            $errorMsg = $minutos <= 1
                ? 'Demasiados intentos fallidos. Espera un minuto antes de volver a intentarlo.'
                : "Demasiados intentos fallidos. Espera {$minutos} minutos antes de volver a intentarlo.";
        } else {
            $userOk     = $inputUser !== '' && hash_equals($panelUser, $inputUser);
            $targetHash = $userOk ? $panelPassHash : PANEL_DUMMY_HASH;
            $passOk     = $inputPass !== '' && strlen($inputPass) <= 255 && password_verify($inputPass, $targetHash);

            if ($userOk && $passOk) {
                session_regenerate_id(true);
                $_SESSION['qr_panel_auth'] = [
                    'user'     => $panelUser,
                    'login_at' => time(),
                ];
                rotateCsrfToken();
                header('Location: ./', true, 303);
                exit;
            }

            registrarIntentoQr($pdo, 'panel_login', $ip, null);
            $errorMsg = 'Usuario o contraseña incorrectos.';
        }
    } elseif ($postAction === 'export_csv') {
        if (!estaAutenticadoPanel($panelUser)) {
            $errorMsg = 'Debes iniciar sesión para exportar el listado.';
        } else {
            $pdo    = dbCaptacion();
            $dbName = dbCaptacionName();
            $scope  = isset($_POST['scope']) && $_POST['scope'] === 'filtered' ? 'filtered' : 'all';

            $whereSql = '';
            $params   = [];
            if ($scope === 'filtered') {
                $built    = construirFiltrosPanel($_POST);
                $whereSql = $built['where'];
                $params   = $built['params'];
            }

            // Selección explícita de columnas seguras (NUNCA password_hash)
            $sql = "SELECT id, fecha_registro, nombre, apellidos, email, telefono, fecha_nacimiento, nickname, origen, acepta_privacidad, acepta_aviso_lanzamiento
                    FROM `{$dbName}`.`registros_qr`
                    {$whereSql}
                    ORDER BY fecha_registro DESC, id DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            releaseSessionLock();

            $filename = 'gamingweek-ccc-2027-registros-qr-' . date('Y-m-d') . '.csv';
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');

            $out = fopen('php://output', 'wb');
            if ($out !== false) {
                // BOM UTF-8 para que Excel en Windows respete tildes y eñes
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, [
                    'ID',
                    'Fecha registro',
                    'Nombre',
                    'Apellidos',
                    'Email',
                    'Teléfono',
                    'Fecha nacimiento',
                    'Nickname',
                    'Origen',
                    'Acepta privacidad',
                    'Acepta aviso lanzamiento',
                ], ';', '"', '');

                while ($row = $stmt->fetch()) {
                    fputcsv($out, [
                        (string) $row['id'],
                        sanearCeldaCsv((string) $row['fecha_registro']),
                        sanearCeldaCsv((string) $row['nombre']),
                        sanearCeldaCsv((string) $row['apellidos']),
                        sanearCeldaCsv((string) $row['email']),
                        sanearCeldaCsv($row['telefono'] !== null ? (string) $row['telefono'] : ''),
                        sanearCeldaCsv((string) $row['fecha_nacimiento']),
                        sanearCeldaCsv($row['nickname'] !== null ? (string) $row['nickname'] : ''),
                        sanearCeldaCsv($row['origen'] !== null && $row['origen'] !== '' ? (string) $row['origen'] : 'directo'),
                        ((int) $row['acepta_privacidad'] === 1) ? 'Sí' : 'No',
                        ((int) $row['acepta_aviso_lanzamiento'] === 1) ? 'Sí' : 'No',
                    ], ';', '"', '');
                }

                fclose($out);
            }
            exit;
        }
    }
}

$autenticado = estaAutenticadoPanel($panelUser);
$csrfToken   = getCsrfToken();

if (!$autenticado) {
    releaseSessionLock();
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <title>Acceso Marketing · Captación QR · Gaming Week by CCC 2027</title>
  <link rel="preload" as="font" type="font/ttf" crossorigin href="<?= e(assetUrl($rawBaseUrl, 'assets/fonts/Barlow/BarlowCondensed-ExtraBold.ttf')) ?>">
  <link rel="preload" as="font" type="font/ttf" crossorigin href="<?= e(assetUrl($rawBaseUrl, 'assets/fonts/Barlow/Barlow-Regular.ttf')) ?>">
  <link rel="stylesheet" href="<?= e(assetUrl($rawBaseUrl, 'css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(assetUrl($rawBaseUrl, 'css/panel-qr.css')) ?>">
</head>
<body class="panel-page">
  <main class="panel-auth-wrap">
    <section class="panel-card panel-auth-card" aria-labelledby="panel-login-title">
      <div class="brand panel-brand">
        <img src="<?= e(assetUrl($rawBaseUrl, 'assets/img/logo.png')) ?>" alt="Gaming Week by CCC" width="144" height="30">
      </div>
      <span class="panel-badge d">Uso interno · Marketing</span>
      <h1 id="panel-login-title" class="d">Panel de Captación QR</h1>
      <p class="panel-muted">Introduce tus credenciales autorizadas para consultar métricas y exportar registros.</p>

      <?php if ($errorMsg !== ''): ?>
        <div class="panel-alert panel-alert--error" role="alert"><?= e($errorMsg) ?></div>
      <?php endif; ?>

      <form method="post" action="./" class="panel-form">
        <input type="hidden" name="action" value="login">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="panel-field">
          <label for="panel-user">Usuario</label>
          <input type="text" id="panel-user" name="username" autocomplete="username" required>
        </div>

        <div class="panel-field">
          <label for="panel-pass">Contraseña</label>
          <input type="password" id="panel-pass" name="password" autocomplete="current-password" required>
        </div>

        <button type="submit" class="panel-btn panel-btn--primary panel-btn--full">Entrar al panel</button>
      </form>
    </section>
  </main>
</body>
</html>
    <?php
    exit;
}

// Vista autenticada (solo lectura SELECT sobre columnas seguras, NUNCA password_hash)
$pdo    = dbCaptacion();
$dbName = dbCaptacionName();

$stmtKpi = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN fecha_registro >= NOW() - INTERVAL 24 HOUR THEN 1 ELSE 0 END) AS ultimas_24h,
        SUM(CASE WHEN acepta_aviso_lanzamiento = 1 THEN 1 ELSE 0 END) AS con_aviso
     FROM `{$dbName}`.`registros_qr`"
);
$kpis = $stmtKpi->fetch() ?: ['total' => 0, 'ultimas_24h' => 0, 'con_aviso' => 0];

$totalGlobal    = (int) ($kpis['total'] ?? 0);
$ultimas24h     = (int) ($kpis['ultimas_24h'] ?? 0);
$totalConAviso  = (int) ($kpis['con_aviso'] ?? 0);
$porcentajeAviso = $totalGlobal > 0 ? (int) round(($totalConAviso / $totalGlobal) * 100) : 0;

$stmtOrigenes = $pdo->query(
    "SELECT COALESCE(NULLIF(origen, ''), 'directo') AS origen_label, COUNT(*) AS total
     FROM `{$dbName}`.`registros_qr`
     GROUP BY origen_label
     ORDER BY total DESC, origen_label ASC"
);
$desgloseOrigen = $stmtOrigenes->fetchAll();

$built    = construirFiltrosPanel($_GET);
$filtros  = $built['filtros'];
$whereSql = $built['where'];
$params   = $built['params'];

$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM `{$dbName}`.`registros_qr` {$whereSql}");
$stmtCount->execute($params);
$totalFiltrados = (int) $stmtCount->fetchColumn();

$totalPaginas = max(1, (int) ceil($totalFiltrados / PANEL_POR_PAGINA));
$paginaActual = isset($_GET['p']) ? max(1, min($totalPaginas, (int) $_GET['p'])) : 1;
$offset       = ($paginaActual - 1) * PANEL_POR_PAGINA;

// Selección explícita de columnas seguras (NUNCA password_hash)
$stmtLista = $pdo->prepare(
    "SELECT id, fecha_registro, nombre, apellidos, email, telefono, fecha_nacimiento, nickname, origen, acepta_aviso_lanzamiento
     FROM `{$dbName}`.`registros_qr`
     {$whereSql}
     ORDER BY fecha_registro DESC, id DESC
     LIMIT ? OFFSET ?"
);
$listaParams   = $params;
$listaParams[] = PANEL_POR_PAGINA;
$listaParams[] = $offset;
$stmtLista->execute($listaParams);
$registros = $stmtLista->fetchAll();

releaseSessionLock();

$hayFiltrosActivos = $filtros['q'] !== '' || $filtros['origen'] !== '' || $filtros['aviso'] !== '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <title>Panel Captación QR · Gaming Week by CCC 2027</title>
  <link rel="preload" as="font" type="font/ttf" crossorigin href="<?= e(assetUrl($rawBaseUrl, 'assets/fonts/Barlow/BarlowCondensed-ExtraBold.ttf')) ?>">
  <link rel="preload" as="font" type="font/ttf" crossorigin href="<?= e(assetUrl($rawBaseUrl, 'assets/fonts/Barlow/Barlow-Regular.ttf')) ?>">
  <link rel="stylesheet" href="<?= e(assetUrl($rawBaseUrl, 'css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(assetUrl($rawBaseUrl, 'css/panel-qr.css')) ?>">
</head>
<body class="panel-page">
  <header class="panel-header">
    <div class="panel-header-inner">
      <div class="panel-header-left">
        <div class="brand" aria-label="Gaming Week by CCC">
          <img src="<?= e(assetUrl($rawBaseUrl, 'assets/img/logo.png')) ?>" alt="Gaming Week by CCC" width="144" height="30">
        </div>
        <span class="panel-badge d">Panel Marketing · QR</span>
      </div>

      <div class="panel-header-actions">
        <span class="panel-user-label">Sesión: <strong><?= e($panelUser) ?></strong></span>
        <form method="post" action="./" class="panel-inline-form">
          <input type="hidden" name="action" value="logout">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
          <button type="submit" class="panel-btn panel-btn--ghost">Cerrar sesión</button>
        </form>
      </div>
    </div>
  </header>

  <main class="panel-main">
    <?php if ($errorMsg !== ''): ?>
      <div class="panel-alert panel-alert--error" role="alert"><?= e($errorMsg) ?></div>
    <?php endif; ?>

    <section class="panel-kpis" aria-label="Resumen de captación">
      <article class="panel-card panel-kpi">
        <span class="panel-kpi-label d">Total registrados</span>
        <strong class="panel-kpi-value d"><?= e((string) $totalGlobal) ?></strong>
      </article>
      <article class="panel-card panel-kpi">
        <span class="panel-kpi-label d">Últimas 24 horas</span>
        <strong class="panel-kpi-value d"><?= e((string) $ultimas24h) ?></strong>
      </article>
      <article class="panel-card panel-kpi">
        <span class="panel-kpi-label d">Quieren aviso de lanzamiento</span>
        <strong class="panel-kpi-value d"><?= e((string) $totalConAviso) ?> <small>(<?= e((string) $porcentajeAviso) ?>%)</small></strong>
      </article>
    </section>

    <section class="panel-card panel-section" aria-labelledby="panel-origenes-title">
      <div class="panel-section-head">
        <h2 id="panel-origenes-title" class="d">Desglose por origen</h2>
      </div>
      <?php if ($desgloseOrigen === []): ?>
        <p class="panel-muted">Todavía no hay registros captados por QR.</p>
      <?php else: ?>
        <ul class="panel-origen-list">
          <?php foreach ($desgloseOrigen as $item): ?>
            <?php
              $etiqueta = (string) $item['origen_label'];
              $valorFiltro = $etiqueta === 'directo' ? '__directo__' : $etiqueta;
            ?>
            <li>
              <a class="panel-origen-chip" href="<?= e(construirQueryStringPanel(['origen' => $valorFiltro])) ?>">
                <span><?= e($etiqueta) ?></span>
                <strong><?= e((string) $item['total']) ?></strong>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="panel-card panel-section" aria-labelledby="panel-listado-title">
      <div class="panel-section-head panel-section-head--split">
        <div>
          <h2 id="panel-listado-title" class="d">Registros captados (<?= e((string) $totalFiltrados) ?>)</h2>
          <p class="panel-muted">Las contraseñas están cifradas y nunca se muestran ni se exportan.</p>
        </div>

        <div class="panel-export-group">
          <?php if ($hayFiltrosActivos): ?>
            <form method="post" action="./" class="panel-inline-form">
              <input type="hidden" name="action" value="export_csv">
              <input type="hidden" name="scope" value="filtered">
              <input type="hidden" name="q" value="<?= e($filtros['q']) ?>">
              <input type="hidden" name="origen" value="<?= e($filtros['origen']) ?>">
              <input type="hidden" name="aviso" value="<?= e($filtros['aviso']) ?>">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
              <button type="submit" class="panel-btn panel-btn--secondary">Exportar CSV (filtrados)</button>
            </form>
          <?php endif; ?>

          <form method="post" action="./" class="panel-inline-form">
            <input type="hidden" name="action" value="export_csv">
            <input type="hidden" name="scope" value="all">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <button type="submit" class="panel-btn panel-btn--primary">Exportar CSV (todos)</button>
          </form>
        </div>
      </div>

      <form method="get" action="./" class="panel-filters">
        <div class="panel-field">
          <label for="filtro-q">Buscar</label>
          <input type="search" id="filtro-q" name="q" value="<?= e($filtros['q']) ?>" placeholder="Nombre, apellidos, email o nickname">
        </div>

        <div class="panel-field">
          <label for="filtro-origen">Origen</label>
          <select id="filtro-origen" name="origen">
            <option value="">Todos</option>
            <option value="__directo__" <?= $filtros['origen'] === '__directo__' ? 'selected' : '' ?>>directo (sin parámetro)</option>
            <?php foreach ($desgloseOrigen as $item): ?>
              <?php $label = (string) $item['origen_label']; ?>
              <?php if ($label !== 'directo'): ?>
                <option value="<?= e($label) ?>" <?= $filtros['origen'] === $label ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endif; ?>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="panel-field">
          <label for="filtro-aviso">Aviso lanzamiento</label>
          <select id="filtro-aviso" name="aviso">
            <option value="">Todos</option>
            <option value="1" <?= $filtros['aviso'] === '1' ? 'selected' : '' ?>>Sí quiere aviso</option>
            <option value="0" <?= $filtros['aviso'] === '0' ? 'selected' : '' ?>>No marcó aviso</option>
          </select>
        </div>

        <div class="panel-filter-actions">
          <button type="submit" class="panel-btn panel-btn--secondary">Filtrar</button>
          <?php if ($hayFiltrosActivos): ?>
            <a href="./" class="panel-btn panel-btn--ghost">Limpiar</a>
          <?php endif; ?>
        </div>
      </form>

      <?php if ($registros === []): ?>
        <p class="panel-empty">No hay registros que coincidan con los filtros actuales.</p>
      <?php else: ?>
        <div class="panel-table-wrap">
          <table class="panel-table">
            <thead>
              <tr>
                <th>Fecha</th>
                <th>Nombre completo</th>
                <th>Email</th>
                <th>Teléfono</th>
                <th>Nacimiento</th>
                <th>Nickname</th>
                <th>Origen</th>
                <th>Aviso</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($registros as $fila): ?>
                <tr>
                  <td class="panel-nowrap"><?= e((string) $fila['fecha_registro']) ?></td>
                  <td><?= e((string) $fila['nombre'] . ' ' . (string) $fila['apellidos']) ?></td>
                  <td><?= e((string) $fila['email']) ?></td>
                  <td><?= e($fila['telefono'] !== null && $fila['telefono'] !== '' ? (string) $fila['telefono'] : '—') ?></td>
                  <td class="panel-nowrap"><?= e((string) $fila['fecha_nacimiento']) ?></td>
                  <td><?= e($fila['nickname'] !== null && $fila['nickname'] !== '' ? (string) $fila['nickname'] : '—') ?></td>
                  <td><span class="panel-tag"><?= e($fila['origen'] !== null && $fila['origen'] !== '' ? (string) $fila['origen'] : 'directo') ?></span></td>
                  <td>
                    <?php if ((int) $fila['acepta_aviso_lanzamiento'] === 1): ?>
                      <span class="panel-tag panel-tag--yes">Sí</span>
                    <?php else: ?>
                      <span class="panel-tag panel-tag--no">No</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <?php if ($totalPaginas > 1): ?>
          <nav class="panel-pagination" aria-label="Paginación de registros">
            <?php if ($paginaActual > 1): ?>
              <a class="panel-btn panel-btn--ghost" href="<?= e(construirQueryStringPanel(['q' => $filtros['q'], 'origen' => $filtros['origen'], 'aviso' => $filtros['aviso'], 'p' => $paginaActual - 1])) ?>">← Anterior</a>
            <?php endif; ?>
            <span>Página <?= e((string) $paginaActual) ?> de <?= e((string) $totalPaginas) ?></span>
            <?php if ($paginaActual < $totalPaginas): ?>
              <a class="panel-btn panel-btn--ghost" href="<?= e(construirQueryStringPanel(['q' => $filtros['q'], 'origen' => $filtros['origen'], 'aviso' => $filtros['aviso'], 'p' => $paginaActual + 1])) ?>">Siguiente →</a>
            <?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
