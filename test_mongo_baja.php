<?php
require_once "vendor/autoload.php";
require_once "Conect/Conexion.php";
require_once "Conect/ConexionMongo.php";
require_once "Modelos/ModeloEnvioSunat_Mongo.php";

echo "--- Prueba de Comunicación de Baja en MongoDB ---\n";

// 1. Necesitamos una factura enviada para anular
$db = \Conect\ConexionMongo::conectar();
$colVentas = $db->selectCollection('ventas');
$factura = $colVentas->findOne(['tipocomp' => '01', 'feestado' => '1']);

if($factura) {
    $idVenta = (string)$factura['_id'];
    echo "Factura encontrada para baja: " . $factura['serie_correlativo'] . " | ID: " . $idVenta . "\n";
    
    $cabecera = [
        'id_sucursal' => 1,
        'fecha_envio' => date("Y-m-d"),
        'fecha_emision' => $factura['fecha_emision'],
        'correlativo' => 2,
        'resumen' => 0,
        'baja' => 3
    ];
    
    $codigosSunat = [
        'feestado' => '1',
        'fecodigoerror' => '',
        'femensajesunat' => 'Baja aceptada',
        'nombrexml' => '20123456789-RA-20231027-2',
        'ticket' => '987654321'
    ];
    
    $res = \Modelos\ModeloEnvioSunat_Mongo::mdlInsertarResumenBaja($cabecera, $codigosSunat);
    echo "Baja insertada: $res\n";
    
    $obtBaja = \Modelos\ModeloEnvioSunat_Mongo::mdlObtenerUltimoResumenBajaId();
    $idBaja = $obtBaja['idenvio'];
    
    $resUpd = \Modelos\ModeloEnvioSunat_Mongo::mdlActualizarVentaBaja($idVenta, ['anulado' => 's', 'idbaja' => $idBaja]);
    echo "Venta anulada: $resUpd\n";
    
    if($res == 'ok' && $resUpd == 'ok') {
        echo "¡ÉXITO! El módulo de Comunicación de Baja funciona en MongoDB.\n";
    }
} else {
    echo "No hay facturas enviadas para la prueba de baja.\n";
}

echo "--- Fin de la prueba ---";
