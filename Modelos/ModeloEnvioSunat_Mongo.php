<?php

namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloEnvioSunat_Mongo
{
    public static function mdlActualizarVenta($idVenta, $codigosSunat)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('ventas');

        try {
            $update = [
                '$set' => [
                    'feestado' => $codigosSunat['feestado'],
                    'fecodigoerror' => $codigosSunat['fecodigoerror'],
                    'femensajesunat' => $codigosSunat['femensajesunat']
                ]
            ];
            $coleccion->updateOne(['_id' => new ObjectId($idVenta)], $update);
            return 'ok';
        } catch (Exception $e) {
            error_log("Error en ModeloEnvioSunat_Mongo::mdlActualizarVenta: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlInsertarResumenBaja($cabecera, $codigosSunat)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('envio_resumen');

        try {
            $doc = [
                'id_sucursal' => (int)$cabecera['id_sucursal'],
                'fecha_envio' => $cabecera['fecha_envio'],
                'fecha_emision' => $cabecera['fecha_emision'],
                'correlativo' => $cabecera['correlativo'],
                'resumen' => $cabecera['resumen'],
                'baja' => (int)$cabecera['baja'],
                'feestado' => $codigosSunat['feestado'],
                'fecodigoerror' => $codigosSunat['fecodigoerror'],
                'femensajesunat' => $codigosSunat['femensajesunat'],
                'nombrexml' => $codigosSunat['nombrexml'],
                'ticket' => $codigosSunat['ticket']
            ];

            $resultado = $coleccion->insertOne($doc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloEnvioSunat_Mongo::mdlInsertarResumenBaja: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlObtenerUltimoResumenBajaId()
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('envio_resumen');

        try {
            $resultado = $coleccion->findOne([], ['sort' => ['_id' => -1]]);
            if ($resultado) {
                $resultado['idenvio'] = (string)$resultado['_id'];
            }
            return $resultado;
        } catch (Exception $e) {
            return null;
        }
    }

    public static function mdlActualizarVentaBaja($idVenta, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('ventas');

        try {
            $update = [
                '$set' => [
                    'anulado' => $datos['anulado'],
                    'idbaja' => $datos['idbaja']
                ]
            ];
            $coleccion->updateOne(['_id' => new ObjectId($idVenta)], $update);
            return 'ok';
        } catch (Exception $e) {
            return 'error';
        }
    }

    public static function mdlMostrarBajas($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('envio_resumen');

        try {
            if ($item == "idenvio") {
                $condicion = ['_id' => new ObjectId($valor)];
            } else {
                $condicion = [$item => $valor];
            }
            $cursor = $coleccion->find($condicion);
            $resultados = [];
            foreach ($cursor as $doc) {
                $doc['idenvio'] = (string)$doc['_id'];
                $resultados[] = $doc;
            }
            return $resultados;
        } catch (Exception $e) {
            return [];
        }
    }
}
