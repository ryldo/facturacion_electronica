<?php
require_once "vendor/autoload.php";
require_once "Conect/Conexion.php";
require_once "Conect\ConexionMongo.php";
require_once "Modelos/ModeloNotaCredito_Mongo.php";
require_once "Modelos/ModeloVentas_Mongo.php";

echo "--- Prueba de Notas de Crédito en MongoDB ---\n";

// 1. Necesitamos una venta para referenciar
$db = \Conect\ConexionMongo::conectar();
$venta = $db->selectCollection('ventas')->findOne();

if(!$venta) {
    echo "Aviso: No hay ventas para probar la NC. Creando una rápida...\n";
    // ... crear venta ...
}

$idVenta = (string)$venta['_id'];
echo "Venta encontrada para NC: " . $venta['serie_correlativo'] . " | ID: " . $idVenta . "\n";

$comprobante = [
    'tipodoc' => '07',
    'idserie' => 5,
    'serie' => 'FNC1',
    'correlativo' => 2,
    'moneda' => 'PEN',
    'tipocambio' => 1.0,
    'total_opgravadas' => 50.00,
    'total_opexoneradas' => 0,
    'total_opinafectas' => 0,
    'total_opgratuitas' => 0,
    'descuento' => 0,
    'igv' => 9.00,
    'total' => 59.00,
    'codcliente' => $venta['codcliente'],
    'tipocomp_ref' => $venta['tipocomp'],
    'serie_ref' => $venta['serie'],
    'correlativo_ref' => $venta['correlativo'],
    'seriecorrelativo_ref' => $venta['serie_correlativo'],
    'codmotivo' => '01',
    'codvendedor' => 1,
    'apertura' => 1
];

$codigosSunat = [
    'feestado' => '1',
    'fecodigoerror' => '',
    'femensajesunat' => 'Aceptado'
];

$detalle = [
    [
        'item' => 1,
        'id' => $venta['detalles'][0]['id'] ?? 1,
        'cantidad' => 1,
        'valor_unitario' => 50.00,
        'precio_unitario' => 59.00,
        'igv' => 9.00,
        'valor_total' => 50.00,
        'importe_total' => 59.00
    ]
];

$res = \Modelos\ModeloNotaCredito_Mongo::mdlInsertarNotaCredito(1, $comprobante, $codigosSunat, $detalle);
echo "NC insertada: $res\n";

$nc = \Modelos\ModeloNotaCredito_Mongo::mdlObtenerUltimaNotaCreditoId();
echo "NC encontrada: " . $nc['serie_correlativo'] . " | ID: " . $nc['id'] . "\n";

// Actualizar venta
$resUpd = \Modelos\ModeloNotaCredito_Mongo::mdlActualizarVentaNC($idVenta, $nc['id']);
echo "Venta actualizada con NC: $resUpd\n";

if($res == 'ok' && $resUpd == 'ok') {
    echo "¡ÉXITO! El módulo de Notas de Crédito funciona en MongoDB.\n";
}

echo "--- Fin de la prueba ---";
