<?php
declare(strict_types=1);

use Taller\Controlador;
use Taller\RepositorioPDO;

require __DIR__.'/../vendor/autoload.php';
$config = require is_file(__DIR__.'/../config/local.php') ? __DIR__.'/../config/local.php' : __DIR__.'/../config/ejemplo.php';
try {
    $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4";
    $pdo = new PDO($dsn,$config['user'],$config['password'],[
        PDO::ATTR_EMULATE_PREPARES=>false, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
    ]);
    (new Controlador(new RepositorioPDO($pdo)))->atender();
} catch (Throwable $error) {
    error_log((string)$error);
    http_response_code(500);
    echo 'Error al abrir el portal. Verifica la instalación de la base y la configuración local.';
}
