<?php
spl_autoload_register(function ($class) {
    $prefix = 'Jaybizzle\\CrawlerDetect\\';
    $base_dir = __DIR__ . '/Crawler/src/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

use Jaybizzle\CrawlerDetect\CrawlerDetect;

$crawlerDetect = new CrawlerDetect();
if ($crawlerDetect->isCrawler()) {
    header('Location: /terms.php');
    exit;
}
session_start();
$ip = $_SERVER['REMOTE_ADDR'];
$ahora = microtime(true);

if (!isset($_SESSION['ultima_ip'])) {
    $_SESSION['ultima_ip'] = $ip;
    $_SESSION['ultimo_envio'] = $ahora;
} elseif ($_SESSION['ultima_ip'] === $ip) {
    $diferencia = $ahora - $_SESSION['ultimo_envio'];
  if ($diferencia < 1) {
    echo '<!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Intenta de nuevo</title>
          <link rel="shortcut icon" href="favicon.svg" type="image/x-icon">
        <style>
            body {
                background: #da418aba;
                display: flex;
                justify-content: center;
                align-items: center;
                height: 100vh;
                margin: 0;
                font-family: sans-serif;
            }
            .card {
                background: white;
                color: #333;
                padding: 30px;
                border-radius: 16px;
                max-width: 350px;
                text-align: center;
                box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            }
            .card h2 {
                color: #b1005d;
                font-size: 22px;
                margin-bottom: 10px;
            }
            .card p {
                color: #555;
                font-size: 15px;
                margin-bottom: 25px;
            }
            .card button {
                background-color: #b1005d;
                color: white;
                border: none;
                padding: 12px 28px;
                font-weight: bold;
                border-radius: 8px;
                cursor: pointer;
                font-size: 14px;
            }
        </style>
    </head>
    <body style="#ffd5e982">
        <div class="card">
            <h2>Intenta de nuevo</h2>
            <p>No fue posible recargar tu Nequi, pero no te preocupes, puedes intentarlo nuevamente.</p>
            <button onclick="location.href=\'index.php\'">Reintentar</button>
        </div>
    </body>
    </html>';
    exit;
}
    $_SESSION['ultimo_envio'] = $ahora;
}
