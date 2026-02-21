<?php
require_once "vendor/autoload.php";
require_once "Conect/Conexion.php";
require_once "Conect\ConexionMongo.php";

$pdo = \Conect\Conexion::conectar();
$db = \Conect\ConexionMongo::conectar();

$users = $pdo->query("SELECT * FROM usuarios")->fetchAll(PDO::FETCH_ASSOC);
if(count($users) > 0) {
    $col = $db->selectCollection('usuarios');
    $col->drop();
    foreach($users as $u) {
        $u['id'] = (int)$u['id'];
        $u['id_sucursal'] = (int)$u['id_sucursal'];
        $u['estado'] = (int)$u['estado'];
        $col->insertOne($u);
    }
    echo "Usuarios migrados: " . count($users) . "\n";
}
