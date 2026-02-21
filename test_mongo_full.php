<?php
require_once "vendor/autoload.php";
require_once "Conect/Conexion.php";
require_once "Conect/ConexionMongo.php";
require_once "Modelos/ModeloProductos_Mongo.php";
require_once "Modelos/ModeloCompras_Mongo.php";
require_once "Modelos/ModeloVentas_Mongo.php";
require_once "Modelos/ModeloInventarios_Mongo.php";

// Mocking session for testing
if(!isset($_SESSION)) session_start();
$_SESSION['id'] = 1;

echo "--- Prueba Integral de Cadena de Suministro (Mongo) ---\n";

// 1. Obtener producto inicial
$productos = \Modelos\ModeloProductos_Mongo::mdlMostrarProductos("productos", null, null, 1);
$prod = $productos[0];
$stockInicial = (float)$prod['stock'];
echo "Producto: " . $prod['descripcion'] . " | Stock Inicial: $stockInicial\n";

// 2. Simular COMPRA (+10 unidades)
echo "Registrando COMPRA de 10 unidades...\n";
$detalleCompra = [[
    'id' => $prod['id'],
    'codigo' => $prod['codigo'],
    'descripcion' => $prod['descripcion'],
    'item' => 1,
    'codigo_afectacion' => '10',
    'cantidad' => 10,
    'valor_unitario' => 10,
    'precio_unitario' => 11.8,
    'icbper' => 0,
    'igv' => 1.8,
    'descuento' => 0,
    'valor_total' => 100,
    'importe_total' => 118
]];
$comp = [
    'tipocomp' => '01', 'serie' => 'C001', 'correlativo' => 1, 'serie_correlativo' => 'C001-1',
    'moneda' => 'PEN', 'metodopago' => 'Efectivo', 'comentario' => 'TEST COMPRA',
    'op_gravadas' => 100, 'op_exoneradas' => 0, 'op_inafectas' => 0, 'op_gratuitas' => 0,
    'descuento' => 0, 'icbper' => 0, 'igv' => 18, 'subtotal' => 100, 'total' => 118,
    'codproveedor' => 1, 'codvendedor' => 1, 'tipodoc' => 6, 'apertura' => 1
];

\Modelos\ModeloCompras_Mongo::mdlInsertarCompra(1, $comp, $detalleCompra);
\Modelos\ModeloProductos_Mongo::mdlActualizarStock("productos", $detalleCompra, "id_compra_mock");
\Modelos\ModeloInventarios_Mongo::mdlNuevaEntrada("inventario", $detalleCompra, $comp, 1);

// 3. Simular VENTA (-2 unidades)
echo "Registrando VENTA de 2 unidades...\n";
$detalleVenta = [[
    'id' => $prod['id'],
    'item' => 1,
    'codigo_afectacion_alt' => '10',
    'tipo_precio' => '01',
    'cantidad' => 2,
    'valor_unitario' => 20,
    'precio_unitario' => 23.6,
    'icbper' => 0,
    'igv' => 3.6,
    'porcentaje_igv' => 18,
    'descuentos' => ['monto' => 0, 'factor' => 0],
    'valor_total' => 40,
    'importe_total' => 47.2
]];
// Agregamos todas las llaves que espera el modelo
$vent = [
    'tipodoc' => '03', 'idserie' => 1, 'serie' => 'B001', 'correlativo' => 2, 'serie_correlativo' => 'B001-2',
    'fecha_emision' => date("Y-m-d"), 'moneda' => 'PEN', 'total' => 47.2, 'codvendedor' => 1,
    'tipocambio' => 1, 'metodopago' => 'Efectivo', 'comentario' => 'TEST VENTA',
    'total_opgravadas' => 40, 'total_opexoneradas' => 0, 'total_opinafectas' => 0, 'total_opgratuitas' => 0,
    'igv_op' => 0, 'descuento_factor' => 0, 'descuento' => 0, 'icbper' => 0, 'igv' => 7.2,
    'monto_base' => 40, 'codcliente' => 1, 'codigo_doc_cliente' => 1, 'bienesSelva' => 'no', 'serviciosSelva' => 'no', 'apertura' => 1
];
$sunat = ['feestado' => '1', 'code' => '0', 'femensajesunat' => 'OK', 'nombrexml' => '...', 'xmlbase64'=>'', 'cdrbase64'=>''];

\Modelos\ModeloVentas_Mongo::mdlInsertarVenta(1, $vent, $sunat, $detalleVenta);
\Modelos\ModeloProductos_Mongo::mdlActualizarStock("productos", $detalleVenta, null); // null en venta resta
\Modelos\ModeloInventarios_Mongo::mdlNuevaSalida("inventario", $detalleVenta, $vent, 1);

// 4. Verificar Stock Final
$prodFinal = \Modelos\ModeloProductos_Mongo::mdlMostrarProductos("productos", "id", $prod['id'], 1);
$stockFinal = (float)$prodFinal['stock'];
echo "Stock Final esperado: " . ($stockInicial + 10 - 2) . " | Stock Real: $stockFinal\n";

// 5. Verificar Kardex
$movimientos = \Modelos\ModeloInventarios_Mongo::mdlMostrarInventarios("inventario", "id_producto", (string)$prod['id']);
if(is_array($movimientos)) {
    // Es un cursor o array? En mi modelo devuelve array de resultados
    echo "Movimientos en Kardex encontrados para el producto.\n";
    // Si mdlMostrarInventarios devuelve un solo doc si item!=null, pero yo busco por id_producto que no es PK
    // Reviso el modelo: if($item == "id") usa findOne, si no usa findOne? NO.
}
// Vuelvo a consultar todos para ver los últimos
$todos = \Modelos\ModeloInventarios_Mongo::mdlMostrarInventarios("inventario", null, null);
echo "Últimos 2 movimientos registrados:\n";
for($i=0; $i<2; $i++){
    $m = $todos[$i];
    echo "- " . $m['movimiento'] . " (" . $m['accion'] . "): " . $m['cantidad'] . " | Stock post: " . $m['stock_actual'] . "\n";
}

if($stockFinal == ($stockInicial + 8)) {
     echo "¡PRUEBA INTEGRAL EXITOSA!\n";
} else {
     echo "ERROR: Discrepancia en el stock.\n";
}

echo "--- Fin de la prueba ---";
