<?php
require_once "Conect/Conexion.php";
$pdo = \Conect\Conexion::conectar();
$users = $pdo->query("SELECT usuario FROM usuarios")->fetchAll(PDO::FETCH_COLUMN);
echo "Users in MySQL: " . implode(", ", $users) . "\n";
