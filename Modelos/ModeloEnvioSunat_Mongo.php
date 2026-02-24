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
    public static function mdlMostrarBaja($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        try {
            $coleccion = $db->selectCollection('envio_resumen');
            if ($item != null) {
                $condicion = ($item == 'idenvio') ? ['_id' => new ObjectId($valor)] : [$item => $valor];
                $resultado = $coleccion->findOne($condicion);
                if ($resultado) $resultado['idenvio'] = (string)$resultado['_id'];
                return $resultado;
            }
            $cursor = $coleccion->find([], ['sort' => ['_id' => -1]]);
            $resultados = [];
            foreach ($cursor as $doc) { $doc['idenvio'] = (string)$doc['_id']; $resultados[] = $doc; }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error ModeloEnvioSunat_Mongo::mdlMostrarBaja: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlActualizarBajaFactura($datos)
    {
        $db = ConexionMongo::conectar();
        try {
            if (empty($datos['idenvio'])) return 'error';
            $db->selectCollection('envio_resumen')->updateOne(
                ['_id' => new ObjectId($datos['idenvio'])],
                ['$set' => ['feestado' => $datos['feestado'] ?? '1', 'ticket' => $datos['ticket'] ?? '']]
            );
            return 'ok';
        } catch (Exception $e) {
            error_log("Error ModeloEnvioSunat_Mongo::mdlActualizarBajaFactura: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlActualizarResumenPorBaja($datos)
    {
        $db = ConexionMongo::conectar();
        try {
            if (empty($datos['idenvio'])) return 'error';
            $db->selectCollection('envio_resumen')->updateOne(
                ['_id' => new ObjectId($datos['idenvio'])],
                ['$set' => [
                    'feestado'       => $datos['feestado'] ?? '1',
                    'fecodigoerror'  => $datos['fecodigoerror'] ?? '',
                    'femensajesunat' => $datos['femensajesunat'] ?? ''
                ]]
            );
            return 'ok';
        } catch (Exception $e) {
            error_log("Error ModeloEnvioSunat_Mongo::mdlActualizarResumenPorBaja: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlMostrarDetallesResumenes($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        try {
            // Los detalles están embebidos en envio_resumen
            $filtro = ($item == 'idventa') ? ['items.idventa' => $valor] : [$item => $valor];
            $doc = $db->selectCollection('envio_resumen')->findOne($filtro);
            return $doc ? (array)($doc['items'] ?? []) : [];
        } catch (Exception $e) {
            error_log("Error ModeloEnvioSunat_Mongo::mdlMostrarDetallesResumenes: " . $e->getMessage());
            return [];
        }
    }
}
