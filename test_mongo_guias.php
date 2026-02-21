<?php
require_once "vendor/autoload.php";
require_once "Conect/Conexion.php";
require_once "Conect/ConexionMongo.php";
require_once "Modelos/ModeloGuiaRemision_Mongo.php";

echo "--- Prueba de Guías de Remisión en MongoDB ---\n";

$datosGuia = [
    'id_cliente' => 1,
    'destinatario' => ['tipoDoc' => '6'],
    'guia' => [
        'tipoDoc' => '09',
        'serie' => 'T001',
        'correlativo' => 1,
        'fechaEmision' => date("Y-m-d"),
        'horaEmision' => date("H:i:s")
    ],
    'comp_ref' => 'F001-51',
    'docBaja' => ['nroDoc' => ''],
    'relDoc' => ['nroDoc' => 'F001-51', 'tipoDoc' => '01'],
    'terceros' => ['tipoDoc' => '', 'numDoc' => '', 'nombreRazon' => ''],
    'datosEnvio' => [
        'codTraslado' => '01',
        'pesoTotal' => 10.5,
        'modTraslado' => '01',
        'fechaTraslado' => date("Y-m-d"),
        'tipoVehiculo' => 'M1'
    ],
    'transportista' => ['numDoc' => '20123456789'],
    'partida' => ['ubigeo' => '150101', 'direccion' => 'AV. LIMA 123'],
    'llegada' => ['ubigeo' => '150102', 'direccion' => 'AV. CALLAO 456']
];

$codigosSunat = [
    'feestado' => '1',
    'fecodigoerror' => '',
    'femensajesunat' => 'Ticket aceptado'
];

$detalles = [
    [
        'index' => 1,
        'id_producto' => 1,
        'cantidad' => 5,
        'descripcion' => 'PRODUCTO GUIA',
        'codigo' => 'P001'
    ]
];

$res = \Modelos\ModeloGuiaRemision_Mongo::mdlGuardarGuia(1, $datosGuia, $codigosSunat, 'TICKET123', $detalles);
echo "Guía guardada: $res\n";

$guia = \Modelos\ModeloGuiaRemision_Mongo::mdlObtenerUltimoComprobanteIdGuia();
if($guia) {
    echo "Guía encontrada: " . $guia['serie'] . '-' . $guia['correlativo'] . " | Ticket: " . $guia['ticket'] . "\n";
    echo "Items embebidos: " . count($guia['detalles']) . "\n";
    
    if($res == 'ok' && count($guia['detalles']) > 0) {
        echo "¡ÉXITO! El módulo de Guía de Remisión funciona en MongoDB.\n";
    }
}

echo "--- Fin de la prueba ---";
