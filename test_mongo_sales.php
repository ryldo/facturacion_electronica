<?php
require_once "vendor/autoload.php";
require_once "Conect/Conexion.php";
require_once "Conect/ConexionMongo.php";
require_once "Modelos/ModeloVentas_Mongo.php";
require_once "Modelos/ModeloProductos_Mongo.php";

echo "--- Prueba de Ventas en MongoDB ---\n";

// 1. Obtener un producto para el detalle
$productos = \Modelos\ModeloProductos_Mongo::mdlMostrarProductos("productos", null, null, 1);
if(empty($productos)) {
    echo "ERROR: No hay productos para vender. Ejecuta test_mongo_products.php primero.\n";
    exit();
}
$prod = $productos[0];

// 2. Definir datos de la venta (Simulado)
$comprobante = [
    'tipodoc' => '01', // Factura
    'idserie' => 1,
    'serie' => 'F001',
    'correlativo' => 50,
    'serie_correlativo' => 'F001-51',
    'fecha_emision' => date("Y-m-d"),
    'moneda' => 'PEN',
    'tipocambio' => 1,
    'metodopago' => 'Efectivo',
    'comentario' => 'PRUEBA MONGO',
    'total_opgravadas' => 100,
    'total_opexoneradas' => 0,
    'total_opinafectas' => 0,
    'total_opgratuitas' => 0,
    'igv_op' => 0,
    'descuento_factor' => 0,
    'descuento' => 0,
    'icbper' => 0,
    'igv' => 18,
    'monto_base' => 100,
    'total' => 118,
    'codcliente' => 1,
    'codvendedor' => 1,
    'codigo_doc_cliente' => 6,
    'bienesSelva' => 'no',
    'serviciosSelva' => 'no',
    'apertura' => 1
];

$codigosSunat = [
    'feestado' => '1',
    'code' => '0',
    'femensajesunat' => 'ACEPTADO',
    'nombrexml' => '20000000000-01-F001-51.XML',
    'xmlbase64' => 'base64xml...',
    'cdrbase64' => 'base64cdr...'
];

$detalle = [
    [
        'id' => $prod['id'],
        'item' => 1,
        'codigo_afectacion_alt' => '10',
        'tipo_precio' => '01',
        'cantidad' => 2,
        'valor_unitario' => 50,
        'precio_unitario' => 59,
        'icbper' => 0,
        'igv' => 9,
        'porcentaje_igv' => 18,
        'descuentos' => ['monto' => 0, 'factor' => 0],
        'valor_total' => 100,
        'importe_total' => 118
    ]
];

// 3. Insertar Venta
$res = \Modelos\ModeloVentas_Mongo::mdlInsertarVenta(1, $comprobante, $codigosSunat, $detalle);
echo "Venta insertada: $res\n";

// 4. Verificar en MongoDB
$ultimaVenta = \Modelos\ModeloVentas_Mongo::mdlObtenerUltimoComprobanteId();
echo "Última venta ID: " . $ultimaVenta['id'] . "\n";
echo "Serie-Correlativo: " . $ultimaVenta['serie_correlativo'] . "\n";
echo "Items en la venta: " . count($ultimaVenta['items']) . "\n";

if($ultimaVenta['serie_correlativo'] == 'F001-51' && count($ultimaVenta['items']) == 1) {
    echo "¡ÉXITO! La venta se guardó correctamente con sus items embebidos.\n";
} else {
    echo "ERROR: Los datos no coinciden.\n";
}

echo "--- Fin de la prueba ---";
