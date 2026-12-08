<?php
/**
 * Consulta y registro de envíos - Logística Integral Perú
 * Autor: Juan César Retuerto Ibañez
 *
 * Las credenciales se obtienen de variables de entorno definidas en compose.yaml,
 * que a su vez las toma del archivo .env. El host "mysql" es el nombre del servicio
 * de base de datos dentro de la red Docker logistica-network.
 *
 * Uso:
 *   envios.php                -> tabla HTML con indicadores y formulario de registro
 *   envios.php?formato=json   -> listado de envíos en formato JSON
 */

declare(strict_types=1);

$dbHost = getenv('DB_HOST') ?: 'mysql';
$dbPort = (int) (getenv('DB_PORT') ?: 3306);
$dbName = getenv('DB_NAME') ?: '';
$dbUser = getenv('DB_USER') ?: '';
$dbPass = getenv('DB_PASSWORD') ?: '';

$formatoJson = (($_GET['formato'] ?? '') === 'json');
$estados     = ['Pendiente', 'En tránsito', 'Entregado'];
$mensaje     = $_GET['msg'] ?? '';
$error       = '';
$envios      = [];

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conexion = new mysqli($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
    $conexion->set_charset('utf8mb4');

    // Registro de un nuevo envío (POST -> redirección para evitar reenvíos)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $codigo  = strtoupper(trim($_POST['codigo'] ?? ''));
        $cliente = trim($_POST['cliente'] ?? '');
        $origen  = trim($_POST['origen'] ?? '');
        $destino = trim($_POST['destino'] ?? '');
        $peso    = (float) ($_POST['peso'] ?? 0);
        $costo   = (float) ($_POST['costo'] ?? 0);
        $estado  = $_POST['estado'] ?? 'Pendiente';
        $fecha   = $_POST['fecha_envio'] ?? '';

        if ($codigo === '' || $cliente === '' || $origen === '' || $destino === ''
            || $peso <= 0 || $costo <= 0 || $fecha === '' || !in_array($estado, $estados, true)) {
            $error = 'Completa todos los campos con valores válidos.';
        } else {
            try {
                $sql  = 'INSERT INTO envios (codigo, cliente, origen, destino, peso, costo, estado, fecha_envio)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
                $stmt = $conexion->prepare($sql);
                $stmt->bind_param('ssssddss', $codigo, $cliente, $origen, $destino, $peso, $costo, $estado, $fecha);
                $stmt->execute();
                $stmt->close();
                header('Location: envios.php?msg=' . urlencode("Envío $codigo registrado correctamente."));
                exit;
            } catch (mysqli_sql_exception $e) {
                $error = ($e->getCode() === 1062)
                    ? "El código $codigo ya existe."
                    : 'No se pudo registrar el envío: ' . $e->getMessage();
            }
        }
    }

    $resultado = $conexion->query(
        'SELECT id, codigo, cliente, origen, destino, peso, costo, estado, fecha_envio
         FROM envios ORDER BY id'
    );
    $envios = $resultado->fetch_all(MYSQLI_ASSOC);
    $resultado->free();
    $versionMysql = $conexion->server_info;
    $conexion->close();
} catch (mysqli_sql_exception $e) {
    $error = 'Error de conexión con MySQL (' . $dbHost . '): ' . $e->getMessage();
    $versionMysql = 'no disponible';
}

// Salida JSON
if ($formatoJson) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
        $error === ''
            ? ['empresa' => 'Logística Integral Perú', 'total' => count($envios), 'envios' => $envios]
            : ['error' => $error],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );
    exit;
}

// Indicadores
$total      = count($envios);
$conteo     = array_count_values(array_column($envios, 'estado'));
$entregados = $conteo['Entregado'] ?? 0;
$transito   = $conteo['En tránsito'] ?? 0;
$pendientes = $conteo['Pendiente'] ?? 0;

function e(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

function claseEstado(string $estado): string
{
    return match ($estado) {
        'Entregado'   => 'entregado',
        'En tránsito' => 'transito',
        default       => 'pendiente',
    };
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Juan César Retuerto Ibañez">
    <title>Consulta de envíos | Logística Integral Perú</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: "Segoe UI", Arial, sans-serif; background: #f1f4f8; color: #1f2937; }
        header { background: #0b3d91; color: #fff; padding: 22px 40px; display: flex; justify-content: space-between; align-items: center; }
        header h1 { font-size: 1.6rem; }
        header p  { opacity: .85; }
        header a  { color: #fff; text-decoration: none; border: 1px solid #fff; padding: 8px 14px; border-radius: 6px; }
        main { max-width: 1150px; margin: 30px auto; padding: 0 24px; }
        .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 26px; }
        .kpi { background: #fff; border-radius: 10px; padding: 18px; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .kpi span   { font-size: .9rem; color: #6b7280; }
        .kpi strong { display: block; font-size: 2rem; margin-top: 4px; }
        .card { background: #fff; border-radius: 10px; padding: 24px; box-shadow: 0 2px 8px rgba(0,0,0,.08); margin-bottom: 26px; }
        .card h2 { color: #0b3d91; margin-bottom: 14px; font-size: 1.25rem; }
        table { width: 100%; border-collapse: collapse; font-size: .92rem; }
        th, td { padding: 10px 8px; text-align: left; border-bottom: 1px solid #e5e7eb; }
        th { background: #f8fafc; color: #374151; }
        td.num { text-align: right; }
        .badge { padding: 3px 10px; border-radius: 12px; font-size: .8rem; font-weight: 600; }
        .entregado { background: #dcfce7; color: #166534; }
        .transito  { background: #dbeafe; color: #1e40af; }
        .pendiente { background: #fef3c7; color: #92400e; }
        form { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
        label { font-size: .82rem; color: #4b5563; display: flex; flex-direction: column; gap: 4px; }
        input, select { padding: 8px; border: 1px solid #d1d5db; border-radius: 6px; font-size: .92rem; }
        button { grid-column: span 4; background: #f59e0b; border: none; padding: 11px; border-radius: 6px; font-weight: 600; cursor: pointer; }
        button:hover { background: #d97706; color: #fff; }
        .alerta { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; }
        .ok    { background: #dcfce7; color: #166534; }
        .fallo { background: #fee2e2; color: #991b1b; }
        footer { text-align: center; padding: 16px; color: #6b7280; font-size: .82rem; }
        @media (max-width: 800px) { .kpis, form { grid-template-columns: 1fr 1fr; } button { grid-column: span 2; } }
    </style>
</head>
<body>
<header>
    <div>
        <h1>Logística Integral Perú</h1>
        <p>Sistema de gestión de envíos</p>
    </div>
    <a href="index.html">&larr; Inicio</a>
</header>

<main>
    <?php if ($mensaje !== ''): ?>
        <div class="alerta ok"><?= e($mensaje) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alerta fallo"><?= e($error) ?></div>
    <?php endif; ?>

    <section class="kpis">
        <div class="kpi"><span>Total</span><strong><?= $total ?></strong></div>
        <div class="kpi"><span>Entregados</span><strong><?= $entregados ?></strong></div>
        <div class="kpi"><span>En tránsito</span><strong><?= $transito ?></strong></div>
        <div class="kpi"><span>Pendientes</span><strong><?= $pendientes ?></strong></div>
    </section>

    <section class="card">
        <h2>Consulta de envíos</h2>
        <table>
            <thead>
            <tr>
                <th>Código</th><th>Cliente</th><th>Origen</th><th>Destino</th>
                <th>Peso (kg)</th><th>Costo (S/)</th><th>Estado</th><th>Fecha</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($envios as $envio): ?>
                <tr>
                    <td><?= e($envio['codigo']) ?></td>
                    <td><?= e($envio['cliente']) ?></td>
                    <td><?= e($envio['origen']) ?></td>
                    <td><?= e($envio['destino']) ?></td>
                    <td class="num"><?= number_format((float) $envio['peso'], 2) ?></td>
                    <td class="num"><?= number_format((float) $envio['costo'], 2) ?></td>
                    <td><span class="badge <?= claseEstado($envio['estado']) ?>"><?= e($envio['estado']) ?></span></td>
                    <td><?= e(date('d/m/Y', strtotime($envio['fecha_envio']))) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($total === 0): ?>
                <tr><td colspan="8">No hay envíos registrados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </section>

    <section class="card">
        <h2>Registrar nuevo envío</h2>
        <form method="post" action="envios.php">
            <label>Código <input name="codigo" maxlength="20" placeholder="ENV011" required></label>
            <label>Cliente <input name="cliente" maxlength="100" required></label>
            <label>Origen <input name="origen" maxlength="100" required></label>
            <label>Destino <input name="destino" maxlength="100" required></label>
            <label>Peso (kg) <input name="peso" type="number" step="0.01" min="0.01" required></label>
            <label>Costo (S/) <input name="costo" type="number" step="0.01" min="0.01" required></label>
            <label>Estado
                <select name="estado">
                    <?php foreach ($estados as $opcion): ?>
                        <option value="<?= e($opcion) ?>"><?= e($opcion) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Fecha de envío <input name="fecha_envio" type="date" required></label>
            <button type="submit">Registrar envío</button>
        </form>
    </section>
</main>

<footer>
    PHP <?= PHP_VERSION ?> &middot;
    mysqli <?= extension_loaded('mysqli') ? 'habilitado' : 'NO habilitado' ?> &middot;
    MySQL <?= e($versionMysql) ?> (host: <?= e($dbHost) ?>) &middot;
    Contenedor web: <?= e(gethostname() ?: 'web-logistica') ?> &middot;
    <a href="envios.php?formato=json">Ver JSON</a>
</footer>
</body>
</html>
