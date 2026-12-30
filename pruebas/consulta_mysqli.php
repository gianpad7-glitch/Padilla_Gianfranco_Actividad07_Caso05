<?php
declare(strict_types=1);

if (PHP_SAPI!=='cli') {
    exit(1);
}
$config = require is_file(__DIR__.'/../config/local.php') ? __DIR__.'/../config/local.php' : __DIR__.'/../config/ejemplo.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = new mysqli($config['host'],$config['user'],$config['password'],$config['database'],(int)$config['port']);
    $db->set_charset('utf8mb4');
    $db->begin_transaction(MYSQLI_TRANS_START_READ_ONLY | MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT);
    $consultas = [
        'suscripciones'=>'SELECT * FROM suscripcion ORDER BY id',
        'solicitudes'=>'SELECT * FROM solicitud ORDER BY id',
        'revisiones'=>'SELECT * FROM revision ORDER BY solicitud_id,version',
        'resultados'=>'SELECT * FROM resultado ORDER BY id',
        'periodos'=>'SELECT * FROM detalle_renovacion ORDER BY resultado_id,periodo_numero',
        'confirmaciones'=>'SELECT cuenta_id,solicitud_id,resultado_id FROM confirmacion ORDER BY resultado_id',
        'historial'=>'SELECT m.solicitud_id,c.usuario,m.fecha,m.accion,m.detalle
            FROM movimiento m JOIN cuenta c ON c.id=m.cuenta_id ORDER BY m.id',
    ];
    $salida = ['base'=>$config['database']];
    foreach ($consultas as $nombre=>$sql) {
        $salida[$nombre] = $db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }
    $db->commit();
    echo json_encode($salida,JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR,'Error MySQLi: '.$error->getMessage().PHP_EOL);
    exit(1);
}
