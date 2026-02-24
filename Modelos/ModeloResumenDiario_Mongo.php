<?php

namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloResumenDiario_Mongo
{
    public static function mdlMostrarComprobantes($fecha, $tipocomp, $estado, $id_sucursal_raw)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('ventas');

        try {
            // id_sucursal viene como string "id_sucursal = X AND" o similar en SQL, 
            // aquí lo manejamos limpio.
            // Extraer el numero de id_sucursal si es posible
            $id_sucursal = null;
            if (preg_match('/(\d+)/', $id_sucursal_raw, $matches)) {
                $id_sucursal = (int)$matches[1];
            }

            $condicion = [
                'fecha_emision' => $fecha,
                'tipocomp' => $tipocomp,
                'feestado' => $estado,
                'resumen' => 'n'
            ];
            if ($id_sucursal) {
                $condicion['id_sucursal'] = $id_sucursal;
            }

            $cursor = $coleccion->find($condicion, ['limit' => 500]);
            $resultados = [];
            foreach ($cursor as $doc) {
                if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                $resultados[] = $doc;
            }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error en ModeloResumenDiario_Mongo::mdlMostrarComprobantes: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlInsertarResumen($cabecera, $codigosSunat, $items)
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
                'ticket' => $codigosSunat['ticket'],
                'items' => $items // Detalles embebidos (condicion, idventa)
            ];

            $resultado = $coleccion->insertOne($doc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloResumenDiario_Mongo::mdlInsertarResumen: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlActualizarVentaResumen($items, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('ventas');

        try {
            $ids = [];
            foreach ($items as $v) {
                $ids[] = new ObjectId($v['id']);
            }

            $coleccion->updateMany(
                ['_id' => ['$in' => $ids]],
                ['$set' => ['resumen' => $datos['resumen']]]
            );
            return 'ok';
        } catch (Exception $e) {
            error_log("Error en ModeloResumenDiario_Mongo::mdlActualizarVentaResumen: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlObtenerUltimoResumenId()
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
            error_log("Error en ModeloResumenDiario_Mongo::mdlObtenerUltimoResumenId: " . $e->getMessage());
            return null;
        }
    }
}
