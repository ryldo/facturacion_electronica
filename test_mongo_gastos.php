<?php
require_once "vendor/autoload.php";
require_once "Conect/Conexion.php";
require_once "Conect/ConexionMongo.php";
require_once "Modelos/ModeloGastos_Mongo.php";

echo "--- Prueba de Gastos en MongoDB ---\n";

$datos = [
    'monto' => 50.50,
    'descripcion' => 'PAGO DE LUZ OFICINA',
    'fecha' => date("Y-m-d H:i:s"),
    'apertura' => 1,
    'id_usuario' => 1
];

$res = \Modelos\ModeloGastos_Mongo::mdlCrearGasto('gastos', $datos);
echo "Gasto creado: $res\n";

$lista = \Modelos\ModeloGastos_Mongo::mdlMostrarGastos('gastos', null, null);
if(count($lista) > 0) {
    $g = $lista[0];
    echo "Gasto encontrado: " . $g['descripcion'] . " | Monto: " . $g['monto'] . " | ID: " . $g['id'] . "\n";
    
    if($res == 'ok') {
        echo "¡ÉXITO! El módulo de Gastos funciona en MongoDB.\n";
    }
}

echo "--- Fin de la prueba ---";
