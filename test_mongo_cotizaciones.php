<?php
require_once "vendor/autoload.php";
require_once "Conect/Conexion.php";
require_once "Conect/ConexionMongo.php";
require_once "Modelos/ModeloCotizaciones_Mongo.php";

echo "--- Prueba de Cotizaciones en MongoDB ---\n";

$comprobante = [
    'tipodoc' => '99',
    'idserie' => 10,
    'serie' => 'COT1',
    'correlativo' => 5,
    'serie_correlativo' => 'COT1-5',
    'fecha_emision' => date("Y-m-d"),
    'moneda' => 'PEN',
    'tipocambio' => 1.0,
    'metodopago' => 'Efectivo',
    'comentario' => 'COTIZACIÓN DE PRUEBA',
    'total_opgravadas' => 100.00,
    'total_opexoneradas' => 0,
    'total_opinafectas' => 0,
    'total_opgratuitas' => 0,
    'igv_op' => 0,
    'descuento_factor' => 0,
    'descuento' => 0,
    'icbper' => 0,
    'igv' => 18.00,
    'monto_base' => 100.00,
    'total' => 118.00,
    'codcliente' => 1,
    'codvendedor' => 1,
    'codigo_doc_cliente' => 6,
    'bienesSelva' => 'no',
    'serviciosSelva' => 'no'
];

$detalles = [
    [
        'item' => 1,
        'codigo' => 'P001',
        'descripcion' => 'PRODUCTO COTIZADO',
        'cantidad' => 1,
        'precio_unitario' => 118.00,
        'valor_unitario' => 100.00,
        'igv' => 18.00,
        'importe_total' => 118.00
    ]
];

$res = \Modelos\ModeloCotizaciones_Mongo::mdlInsertarCotizacion(1, $comprobante, $detalles);
echo "Cotización insertada: $res\n";

$cotiza = \Modelos\ModeloCotizaciones_Mongo::mdlObtenerUltimoComprobanteId();
if($cotiza) {
    echo "Cotización encontrada: " . $cotiza['serie_correlativo'] . " | Total: " . $cotiza['total'] . "\n";
    echo "Items detectados: " . count($cotiza['detalles']) . "\n";
    
    if($res == 'ok' && count($cotiza['detalles']) > 0) {
        echo "¡ÉXITO! El módulo de Cotizaciones funciona en MongoDB.\n";
    }
}

echo "--- Fin de la prueba ---";
