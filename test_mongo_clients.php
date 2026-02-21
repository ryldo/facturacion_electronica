<?php
require_once "vendor/autoload.php";
require_once "Conect/Conexion.php";
require_once "Conect/ConexionMongo.php";
require_once "Modelos/ModeloClientes_Mongo.php";

echo "--- Prueba de Clientes en MongoDB ---\n";

// 1. Crear un Cliente
$doc = "7777" . rand(1000, 9999);
$datos = [
    "nombre" => "CLIENTE PRUEBA",
    "documento" => $doc,
    "ruc" => "",
    "razon_social" => "",
    "email" => "test@test.com",
    "telefono" => "999888777",
    "direccion" => "CALLE PRUEBA 123",
    "ubigeo" => "040101",
    "fecha_nacimiento" => "1990-01-01"
];

$res = \Modelos\ModeloClientes_Mongo::mdlCrearCliente("clientes", $datos);
echo "Cliente creado: $doc -> $res\n";

// 2. Buscar Cliente
$clientes = \Modelos\ModeloClientes_Mongo::mdlBuscarCliente("clientes", "CLIENTE");
echo "Búsqueda de 'CLIENTE': Encontrados " . count($clientes) . "\n";

$encontrado = false;
foreach($clientes as $c) {
    if($c['documento'] == $doc) {
        echo "OK: Cliente encontrado en la búsqueda.\n";
        $encontrado = true;
        
        // 3. Editar Cliente
        $datosEdit = $c;
        $datosEdit['nombre'] = "CLIENTE PRUEBA EDITADO";
        $resEdit = \Modelos\ModeloClientes_Mongo::mdlEditarCliente("clientes", $datosEdit);
        echo "Edición de cliente: $resEdit\n";
        
        $cEdit = \Modelos\ModeloClientes_Mongo::mdlMostrarClientes("clientes", "id", $c['id']);
        echo "Nuevo nombre: " . $cEdit['nombre'] . "\n";
        
        if($cEdit['nombre'] == "CLIENTE PRUEBA EDITADO") {
            echo "¡ÉXITO! El cliente se editó correctamente.\n";
        }
    }
}

if(!$encontrado) echo "ERROR: Cliente no encontrado.\n";

echo "--- Fin de la prueba ---";
