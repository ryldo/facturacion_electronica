<?php
require_once "vendor/autoload.php";
require_once "Conect/Conexion.php";
require_once "Conect/ConexionMongo.php";
require_once "Modelos/ModeloProveedores_Mongo.php";

echo "--- Prueba de Proveedores en MongoDB ---\n";

$datos = [
    'docIdentidad' => '20123456789',
    'razon_social' => 'PROVEEDOR TECH S.A.C.',
    'email' => 'ventas@tech.com',
    'telefono' => '987654321',
    'direccion' => 'Av. NoSQL 456',
    'ubigeo' => '150101',
    'fecha_registro' => date("Y-m-d H:i:s")
];

$res = \Modelos\ModeloProveedores_Mongo::mdlGuardarProveedor('proveedores', $datos);
echo "Proveedor guardado: $res\n";

$lista = \Modelos\ModeloProveedores_Mongo::mdlMostrarProveedores('proveedores', null, null);
if(count($lista) > 0) {
    $p = $lista[0];
    echo "Proveedor encontrado: " . ($p['razon_social'] ?: $p['nombre']) . " | ID: " . $p['id'] . "\n";
    
    // Probar búsqueda
    $busqueda = \Modelos\ModeloProveedores_Mongo::mdlBuscarProveedor('proveedores', 'TECH');
    echo "Búsqueda 'TECH': " . count($busqueda) . " encontrados.\n";
    
    if($res == 'ok' && count($busqueda) > 0) {
        echo "¡ÉXITO! El módulo de Proveedores funciona en MongoDB.\n";
    }
}

echo "--- Fin de la prueba ---";
