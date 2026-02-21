<?php
require_once "vendor/autoload.php";
require_once "Conect/ConexionMongo.php";

$db = \Conect\ConexionMongo::conectar();
echo "--- Estado de la Base de Datos MongoDB ---\n";
echo "Usuarios: " . $db->selectCollection('usuarios')->countDocuments() . "\n";
echo "Emisor: " . $db->selectCollection('emisor')->countDocuments() . "\n";
echo "Sucursales: " . $db->selectCollection('sucursal')->countDocuments() . "\n";
echo "Productos: " . $db->selectCollection('productos')->countDocuments() . "\n";

$admin = $db->selectCollection('usuarios')->findOne(['usuario' => 'admin']);
if($admin) {
    echo "Usuario 'admin' encontrado.\n";
} else {
    echo "¡ADVERTENCIA! No se encontró el usuario 'admin' en MongoDB.\n";
}

$emisor = $db->selectCollection('emisor')->findOne(['rol' => 'principal']);
if($emisor) {
    echo "Emisor principal encontrado: " . $emisor['razon_social'] . "\n";
} else {
    echo "¡ADVERTENCIA! No se encontró el emisor principal en MongoDB.\n";
}
echo "--- Fin del reporte ---\n";
