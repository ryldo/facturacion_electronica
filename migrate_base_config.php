<?php
require_once "vendor/autoload.php";
require_once "Conect/Conexion.php";
require_once "Conect/ConexionMongo.php";

$pdo = \Conect\Conexion::conectar();
$db = \Conect\ConexionMongo::conectar();

echo "--- Migrando Configuración Base (MySQL -> MongoDB) ---\n";

// 1. Emisor
$emisor = $pdo->query("SELECT * FROM emisor")->fetchAll(PDO::FETCH_ASSOC);
if(count($emisor) > 0) {
    $colEmisor = $db->selectCollection('emisor');
    $colEmisor->drop(); // Limpiamos para evitar duplicados en esta prueba
    foreach($emisor as $e) {
        $e['id'] = (int)$e['id'];
        $colEmisor->insertOne($e);
    }
    echo "Emisor migrado: " . count($emisor) . " registros.\n";
}

// 2. Sucursal
$sucursales = $pdo->query("SELECT * FROM sucursales")->fetchAll(PDO::FETCH_ASSOC);
if(count($sucursales) > 0) {
    $colSucursal = $db->selectCollection('sucursal');
    $colSucursal->drop();
    foreach($sucursales as $s) {
        $s['id'] = (int)$s['id'];
        $colSucursal->insertOne($s);
    }
    echo "Sucursales migradas: " . count($sucursales) . " registros.\n";
}

// 3. Series (Importante para correlativos)
$series = $pdo->query("SELECT * FROM serie")->fetchAll(PDO::FETCH_ASSOC);
if(count($series) > 0) {
    $colSerie = $db->selectCollection('serie');
    $colSerie->drop();
    foreach($series as $ser) {
        $ser['id_sucursal'] = (int)$ser['id_sucursal'];
        $ser['correlativo'] = (int)$ser['correlativo'];
        $colSerie->insertOne($ser);
    }
    echo "Series/Correlativos migrados: " . count($series) . " registros.\n";
}

echo "--- Migración de configuración completada ---\n";
