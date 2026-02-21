<?php
require_once "vendor/autoload.php";
require_once "Conect/Conexion.php";
require_once "Conect\ConexionMongo.php";

$pdo = \Conect\Conexion::conectar();
$db = \Conect\ConexionMongo::conectar();

$user = $pdo->query("SELECT * FROM usuarios WHERE usuario = 'admin'")->fetch(PDO::FETCH_ASSOC);
if($user) {
    $col = $db->selectCollection('usuarios');
    $col->deleteMany(['usuario' => 'admin']); // Evitar duplicados
    $user['id'] = (int)$user['id'];
    $user['id_sucursal'] = (int)$user['id_sucursal'];
    $user['estado'] = (int)$user['estado'];
    $col->insertOne($user);
    echo "Usuario admin migrado con éxito.\n";
} else {
    echo "No se encontró usuario admin en MySQL.\n";
}
