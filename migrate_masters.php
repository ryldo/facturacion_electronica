<?php
require_once "vendor/autoload.php";
require_once "Conect/Conexion.php";
require_once "Conect\ConexionMongo.php";

$pdo = \Conect\Conexion::conectar();
$db = \Conect\ConexionMongo::conectar();

$tablas = ['tabla_parametrica', 'tipo_afectacion', 'tipo_comprobante', 'tipo_documento', 'unidad', 'medio_pago', 'categorias'];

echo "--- Migrando Tablas Maestras a MongoDB ---\n";
foreach($tablas as $t) {
    try {
        $rows = $pdo->query("SELECT * FROM $t")->fetchAll(PDO::FETCH_ASSOC);
        if($rows) {
            $col = $db->selectCollection($t);
            $col->drop();
            foreach($rows as $r) {
                // Limpieza básica si es necesario
                $col->insertOne($r);
            }
            echo "Tabla '$t' migrada: " . count($rows) . " registros.\n";
        }
    } catch(Exception $e) {
        echo "Error en tabla '$t': " . $e->getMessage() . "\n";
    }
}
echo "--- Fin de migración de tablas maestras ---\n";
