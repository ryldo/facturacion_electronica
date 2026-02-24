<?php

namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloNotaCredito_Mongo
{
    public static function mdlMostrarNotaCredito($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            if ($item != null) {
                if ($item == "id") {
                    $condicion = ['_id' => new ObjectId($valor)];
                } else {
                    $condicion = [$item => $valor];
                }
                $resultado = $coleccion->findOne($condicion);
                if ($resultado && !isset($resultado['id'])) $resultado['id'] = (string)$resultado['_id'];
                return $resultado;
            } else {
                $cursor = $coleccion->find([], ['sort' => ['_id' => -1]]);
                $resultados = [];
                foreach ($cursor as $doc) {
                    if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                    $resultados[] = $doc;
                }
                return $resultados;
            }
        } catch (Exception $e) {
            error_log("Error en ModeloNotaCredito_Mongo::mdlMostrarNotaCredito: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlDetallesNotaCreditoProductos($item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('nota_credito');

        try {
            if ($item == "idnc" || $item == "id") {
                $condicion = ['_id' => new ObjectId($valor)];
                $doc = $coleccion->findOne($condicion);
                return $doc ? (array)$doc['detalles'] : [];
            }
            return [];
        } catch (Exception $e) {
            error_log("Error en ModeloNotaCredito_Mongo::mdlDetallesNotaCreditoProductos: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlInsertarNotaCredito($id_sucursal, $comprobante, $codigosSunat, $detalle)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('nota_credito');

        try {
            $doc = [
                'id_sucursal' => (int)$id_sucursal,
                'tipocomp' => $comprobante['tipodoc'],
                'idserie' => (int)$comprobante['idserie'],
                'serie' => $comprobante['serie'],
                'correlativo' => (int)$comprobante['correlativo'],
                'serie_correlativo' => $comprobante['serie'] . '-' . $comprobante['correlativo'],
                'fecha_emision' => date("Y-m-d"),
                'fechahora' => new \MongoDB\BSON\UTCDateTime(),
                'codmoneda' => $comprobante['moneda'],
                'tipocambio' => (float)$comprobante['tipocambio'],
                'op_gravadas' => (float)$comprobante['total_opgravadas'],
                'op_exoneradas' => (float)$comprobante['total_opexoneradas'],
                'op_inafectas' => (float)$comprobante['total_opinafectas'],
                'op_gratuitas' => (float)$comprobante['total_opgratuitas'],
                'descuento' => (float)$comprobante['descuento'],
                'igv' => (float)$comprobante['igv'],
                'total' => (float)$comprobante['total'],
                'codcliente' => (int)$comprobante['codcliente'],
                'tipocomp_ref' => $comprobante['tipocomp_ref'],
                'serie_ref' => $comprobante['serie_ref'],
                'correlativo_ref' => (int)$comprobante['correlativo_ref'],
                'seriecorrelativo_ref' => $comprobante['seriecorrelativo_ref'],
                'codmotivo' => $comprobante['codmotivo'],
                'feestado' => $codigosSunat['feestado'],
                'fecodigoerror' => $codigosSunat['fecodigoerror'],
                'femensajesunat' => $codigosSunat['femensajesunat'],
                'id_usuario' => (int)$comprobante['codvendedor'],
                'apertura' => (int)$comprobante['apertura'],
                'detalles' => $detalle
            ];

            $resultado = $coleccion->insertOne($doc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloNotaCredito_Mongo::mdlInsertarNotaCredito: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlObtenerUltimaNotaCreditoId()
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('nota_credito');

        try {
            $resultado = $coleccion->findOne([], ['sort' => ['_id' => -1]]);
            if ($resultado && !isset($resultado['id'])) { $resultado['id'] = (string)$resultado['_id']; }
            return $resultado;
        } catch (Exception $e) {
            error_log("Error en ModeloNotaCredito_Mongo::mdlObtenerUltimaNotaCreditoId: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlActualizarVentaNC($idVenta, $idNC, $resumen = 'n')
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('ventas');

        try {
            $update = [
                '$set' => [
                    'id_nc' => $idNC,
                    'resumen' => $resumen
                ]
            ];
            $coleccion->updateOne(['_id' => new ObjectId($idVenta)], $update);
            return 'ok';
        } catch (Exception $e) {
            error_log("Error en ModeloNotaCredito_Mongo::mdlActualizarVentaNC: " . $e->getMessage());
            return 'error';
        }
    }
}
