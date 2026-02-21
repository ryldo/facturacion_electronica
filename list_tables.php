<?php
require_once "Conect/Conexion.php";
$pdo = \Conect\Conexion::conectar();
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "Tables in MySQL:\n" . implode("\n", $tables) . "\n";
