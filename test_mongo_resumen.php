<?php
require_once "vendor/autoload.php";
require_once "Conect/Conexion.php";
require_once "Conect/ConexionMongo.php";
require_once "Modelos/ModeloResumenDiario_Mongo.php";

echo "--- Prueba de Resumen Diario en MongoDB ---\n";

// 1. Necesitamos boletas no enviadas
$db = \Conect\ConexionMongo::conectar();
$colVentas = $db->selectCollection('ventas');
$boletas = $colVentas->find(['tipocomp' => '03', 'resumen' => 'n'])->toArray();

echo "Boletas encontradas para resumen: " . count($boletas) . "\n";

if(count($boletas) > 0) {
    $cabecera = [
        'id_sucursal' => 1,
        'fecha_envio' => date("Y-m-d"),
        'fecha_emision' => $boletas[0]['fecha_emision'],
        'correlativo' => 1,
        'resumen' => 1,
        'baja' => 0
    ];
    
    $codigosSunat = [
        'feestado' => '1',
        'fecodigoerror' => '',
        'femensajesunat' => 'Procesado',
        'nombrexml' => '20123456789-RC-20231027-1',
        'ticket' => '123456789'
    ];
    
    $items = [];
    foreach($boletas as $b) {
        $items[] = [
            'id' => (string)$b['_id'],
            'condicion' => 1
        ];
    }
    
    $res = \Modelos\ModeloResumenDiario_Mongo::mdlInsertarResumen($cabecera, $codigosSunat, $items);
    echo "Resumen insertado: $res\n";
    
    $resUpd = \Modelos\ModeloResumenDiario_Mongo::mdlActualizarVentaResumen($items, ['resumen' => 's']);
    echo "Ventas actualizadas: $resUpd\n";
    
    if($res == 'ok' && $resUpd == 'ok') {
        echo "¡ÉXITO! El módulo de Resumen Diario funciona en MongoDB.\n";
    }
} else {
    echo "No hay boletas pendientes para la prueba.\n";
}

echo "--- Fin de la prueba ---";
