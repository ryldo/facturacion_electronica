<?php
require_once "vendor/autoload.php";
require_once "Conect/Conexion.php";
require_once "Conect/ConexionMongo.php";
require_once "Modelos/ModeloCaja_Mongo.php";

echo "--- Prueba de Gestión de Cajas en MongoDB ---\n";

// 1. Crear una caja física
$caja = [
    'numero_caja' => '001',
    'nombre' => 'CAJA PRINCIPAL MONGO'
];
$resCaja = \Modelos\ModeloCaja_Mongo::mdlCrearCaja('cajas', $caja);
echo "Caja física creada: $resCaja\n";

$listaCajas = \Modelos\ModeloCaja_Mongo::mdlMostrarCajas('cajas', null, null);
$cajaId = $listaCajas[0]['id'];
echo "ID Caja física: $cajaId\n";

// 2. Apertura de Caja
$apertura = [
    'id_caja' => $cajaId,
    'id_usuario' => 1,
    'monto_inicial' => 1000.00,
    'fecha_apertura' => date("Y-m-d H:i:s")
];
$resApertura = \Modelos\ModeloCaja_Mongo::mdlAperturaCaja('arqueo_cajas', $apertura);
echo "Apertura de caja: $resApertura\n";

$arqueo = \Modelos\ModeloCaja_Mongo::mdlMostrarArqueoCajas('arqueo_cajas', 'id_usuario', 1);
echo "Sesión de caja activa encontrada: " . ($arqueo ? 'SÍ' : 'NO') . " | ID Arqueo: " . $arqueo['id'] . "\n";

// 3. Probar totales (Simulados basados en apertura=1)
// Nota: Usamos filtros que el controlador generaría
$filtrosVentas = ['codvendedor' => 1, 'apertura' => 1];
$totalVentas = \Modelos\ModeloCaja_Mongo::mdlSumaCampoPorFiltro('ventas', $filtrosVentas);
echo "Total Ventas de la sesión: " . $totalVentas['total'] . "\n";

// 4. Cierre de Caja
$cierre = [
    'id' => $arqueo['id'],
    'monto_final' => 1200.00,
    'fecha_cierre' => date("Y-m-d H:i:s"),
    'total_ventas' => 5,
    'egresos' => 0,
    'gastos' => 0,
    'estado' => 0
];
$resCierre = \Modelos\ModeloCaja_Mongo::mdlCierreCaja('arqueo_cajas', $cierre);
echo "Cierre de caja: $resCierre\n";

if($resCaja == 'ok' && $resApertura == 'ok' && $resCierre == 'ok') {
    echo "¡ÉXITO! El módulo de Caja funciona correctamente en MongoDB.\n";
}

echo "--- Fin de la prueba ---";
