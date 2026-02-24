<?php

namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloCotizaciones_Mongo
{
    public static function mdlMostrarCotizacion($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            if ($item != null) {
                if ($item == "id") {
                    if (is_string($valor) && strlen($valor) == 24 && ctype_xdigit($valor)) {
                        $condicion = ['_id' => new ObjectId($valor)];
                    } else {
                        $condicion = ['id' => $valor];
                    }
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
            error_log("Error en ModeloCotizaciones_Mongo::mdlMostrarCotizacion: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlMostrarDetallesCotizaciones($tabla, $item, $valor)
    {
        // En Mongo, los detalles están embebidos. Si piden detalles por ID de cotización,
        // devolvemos el array 'detalles' del documento.
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('cotizaciones');

        try {
            if ($item == "idventa" || $item == "id") {
                $condicion = ['_id' => new ObjectId($valor)];
                $doc = $coleccion->findOne($condicion);
                return $doc ? (array)$doc['detalles'] : [];
            }
            return [];
        } catch (Exception $e) {
            error_log("Error en ModeloCotizaciones_Mongo::mdlMostrarDetallesCotizaciones: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlInsertarCotizacion($id_sucursal, $comprobante, $detalles)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('cotizaciones');

        try {
            $doc = [
                'id_sucursal' => (int)$id_sucursal,
                'tipocomp' => $comprobante['tipodoc'],
                'idserie' => (int)$comprobante['idserie'],
                'serie' => $comprobante['serie'],
                'correlativo' => (int)$comprobante['correlativo'],
                'serie_correlativo' => $comprobante['serie_correlativo'],
                'fecha_emision' => $comprobante['fecha_emision'],
                'fechahora' => new \MongoDB\BSON\UTCDateTime(),
                'codmoneda' => $comprobante['moneda'],
                'tipocambio' => (float)$comprobante['tipocambio'],
                'metodopago' => $comprobante['metodopago'],
                'comentario' => $comprobante['comentario'],
                'op_gravadas' => (float)$comprobante['total_opgravadas'],
                'op_exoneradas' => (float)$comprobante['total_opexoneradas'],
                'op_inafectas' => (float)$comprobante['total_opinafectas'],
                'op_gratuitas' => (float)$comprobante['total_opgratuitas'],
                'igv_op' => (float)$comprobante['igv_op'],
                'descuento_factor' => (float)$comprobante['descuento_factor'],
                'descuento' => (float)$comprobante['descuento'],
                'icbper' => (float)$comprobante['icbper'],
                'igv' => (float)$comprobante['igv'],
                'subtotal' => (float)$comprobante['monto_base'],
                'total' => (float)$comprobante['total'],
                'codcliente' => (int)$comprobante['codcliente'],
                'codvendedor' => (int)$comprobante['codvendedor'],
                'tipodoc_cliente' => (int)$comprobante['codigo_doc_cliente'],
                'bienesSelva' => $comprobante['bienesSelva'],
                'serviciosSelva' => $comprobante['serviciosSelva'],
                'detalles' => $detalles // Array de items embebidos
            ];

            $resultado = $coleccion->insertOne($doc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloCotizaciones_Mongo::mdlInsertarCotizacion: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlObtenerUltimoComprobanteId()
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('cotizaciones');

        try {
            $resultado = $coleccion->findOne([], ['sort' => ['_id' => -1]]);
            if ($resultado && !isset($resultado['id'])) { $resultado['id'] = (string)$resultado['_id']; }
            return $resultado;
        } catch (Exception $e) {
            error_log("Error en ModeloCotizaciones_Mongo::mdlObtenerUltimoComprobanteId: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlListarCotizacionesPaginated($offset, $per_page, $fechaini, $fechafin, $search)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('cotizaciones');

        $filtro = [];
        if ($fechaini && $fechafin) {
            $filtro['fecha_emision'] = ['$gte' => $fechaini, '$lte' => $fechafin];
        }

        $pipeline = [];
        $pipeline[] = ['$match' => $filtro];
        
        if ($search) {
            $pipeline[] = ['$match' => [
                '$or' => [
                    ['serie' => ['$regex' => $search, '$options' => 'i']],
                    ['correlativo' => ['$regex' => $search, '$options' => 'i']]
                ]
            ]];
        }

        $pipeline[] = ['$sort' => ['fecha_emision' => -1, '_id' => -1]];

        $totalPipeline = $pipeline;
        $totalPipeline[] = ['$count' => 'total'];
        $totalResult = $coleccion->aggregate($totalPipeline)->toArray();
        $total = count($totalResult) > 0 ? $totalResult[0]['total'] : 0;

        $pipeline[] = ['$skip' => (int)$offset];
        $pipeline[] = ['$limit' => (int)$per_page];

        $cursor = $coleccion->aggregate($pipeline);
        $resultados = [];
        foreach ($cursor as $doc) {
            $row = (array)$doc;
            $row['id'] = (string)$doc['_id'];
            $resultados[] = $row;
        }

        return ['total' => $total, 'datos' => $resultados];
    }
}
