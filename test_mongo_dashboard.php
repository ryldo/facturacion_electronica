<?php
require_once "vendor/autoload.php";
require_once "Conect/Conexion.php";
require_once "Conect/ConexionMongo.php";
require_once "Controladores/ControladorReportes.php";
require_once "Modelos/ModeloReportes.php";
require_once "Modelos/ModeloReportes_Mongo.php";

echo "--- Verificación de Datos del Dashboard (MongoDB) ---\n";

$fechaInicial = date('Y-m-01'); // Inicio de mes
$fechaFinal = date('Y-m-t');   // Fin de mes
$id_sucursal_sql = ""; // Todos

echo "Consultando Facturas...\n";
$facturas = \Controladores\ControladorReportes::ctrSumaFacturas('ventas', '01', $fechaInicial, $fechaFinal, $id_sucursal_sql);
echo "Total Facturas: " . ($facturas['total'] ?? 0) . "\n";

echo "Consultando Boletas...\n";
$boletas = \Controladores\ControladorReportes::ctrSumaFacturas('ventas', '03', $fechaInicial, $fechaFinal, $id_sucursal_sql);
echo "Total Boletas: " . ($boletas['total'] ?? 0) . "\n";

echo "Consultando Ventas para el Gráfico...\n";
$comprobantes = \Controladores\ControladorReportes::ctrReporteVentasDashboard('ventas', $fechaInicial, $fechaFinal, $id_sucursal_sql);
echo "Comprobantes encontrados: " . count($comprobantes) . "\n";

if(count($comprobantes) > 0) {
    echo "¡ÉXITO! El Dashboard puede visualizar datos de MongoDB.\n";
} else {
    echo "Aviso: No se encontraron comprobantes para el periodo actual.\n";
}

echo "--- Fin de la verificación ---";
