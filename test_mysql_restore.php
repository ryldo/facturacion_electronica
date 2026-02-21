<?php
require_once 'vendor/autoload.php';
use Conect\Conexion;

echo "DB_MOTOR: " . Conexion::DB_MOTOR . PHP_EOL;

$db = Conexion::conectar();
if ($db) {
    echo "✅ Connexion MySQL exitosa a bdsistema" . PHP_EOL;
    $stmt = $db->query("SHOW TABLES");
    $tables = $stmt->fetchAll();
    echo "Tablas encontradas: " . count($tables) . PHP_EOL;
    foreach ($tables as $t) {
        echo "  - " . array_values($t)[0] . PHP_EOL;
    }
} else {
    echo "❌ No se pudo conectar a MySQL" . PHP_EOL;
}
?>
