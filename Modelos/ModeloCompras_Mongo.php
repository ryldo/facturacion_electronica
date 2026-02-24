<?php

namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloCompras_Mongo
{
    public static function mdlMostrarCompras($tabla, $item, $valor)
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
                if ($resultado && !isset($resultado['id'])) { $resultado['id'] = (string)$resultado['_id']; }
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
            error_log("Error en ModeloCompras_Mongo::mdlMostrarCompras: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlInsertarCompra($id_sucursal, $comprobante, $detalle = [])
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('compras');

        try {
            $fechahora = date("Y-m-d H:i:s");
            
            $doc = [
                'id_sucursal' => $id_sucursal,
                'tipocomp' => $comprobante['tipocomp'],
                'serie' => $comprobante['serie'],
                'correlativo' => (int)$comprobante['correlativo'],
                'serie_correlativo' => $comprobante['serie_correlativo'],
                'fecha_emision' => $comprobante['fecha_emision'] ?? date("Y-m-d"),
                'fechahora' => $fechahora,
                'codmoneda' => $comprobante['moneda'],
                'metodopago' => $comprobante['metodopago'],
                'comentario' => $comprobante['comentario'],
                'op_gravadas' => (float)$comprobante['op_gravadas'],
                'op_exoneradas' => (float)$comprobante['op_exoneradas'],
                'op_inafectas' => (float)$comprobante['op_inafectas'],
                'op_gratuitas' => (float)$comprobante['op_gratuitas'],
                'descuento' => (float)$comprobante['descuento'],
                'icbper' => (float)$comprobante['icbper'],
                'igv' => (float)$comprobante['igv'],
                'subtotal' => (float)$comprobante['subtotal'],
                'total' => (float)$comprobante['total'],
                'codproveedor' => $comprobante['codproveedor'],
                'codvendedor' => $comprobante['codvendedor'],
                'tipodoc' => $comprobante['tipodoc'],
                'apertura' => $comprobante['apertura'],
                'anulado' => 'n',
                'items' => []
            ];

            foreach ($detalle as $item) {
                $doc['items'][] = [
                    'idproducto' => $item['id'],
                    'cod_producto' => $item['codigo'],
                    'descripcion' => $item['descripcion'],
                    'item' => $item['item'],
                    'codigo_afectacion' => $item['codigo_afectacion'],
                    'cantidad' => (float)$item['cantidad'],
                    'valor_unitario' => (float)$item['valor_unitario'],
                    'precio_unitario' => (float)$item['precio_unitario'],
                    'icbper' => (float)$item['icbper'],
                    'igv' => (float)$item['igv'],
                    'descuento' => (float)$item['descuento'],
                    'valor_total' => (float)$item['valor_total'],
                    'importe_total' => (float)$item['importe_total']
                ];
            }

            $resultado = $coleccion->insertOne($doc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloCompras_Mongo::mdlInsertarCompra: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlObtenerUltimoComprobanteId()
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('compras');

        try {
            $resultado = $coleccion->findOne([], ['sort' => ['_id' => -1]]);
            if ($resultado && !isset($resultado['id'])) { $resultado['id'] = (string)$resultado['_id']; }
            return $resultado;
        } catch (Exception $e) {
            error_log("Error en ModeloCompras_Mongo::mdlObtenerUltimoComprobanteId: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlMostrarDetallesCompras($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('compras');

        try {
            if ($item == "idcompra") {
                $condicion = ['_id' => new ObjectId($valor)];
            } else {
                $condicion = [$item => $valor];
            }

            $compra = $coleccion->findOne($condicion);
            return $compra['items'] ?? [];
        } catch (Exception $e) {
            error_log("Error en ModeloCompras_Mongo::mdlMostrarDetallesCompras: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlListarComprasPaginated($offset, $per_page, $fechaini, $fechafin, $search)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('compras');

        $filtro = [];
        if ($fechaini && $fechafin) {
            $filtro['fecha_emision'] = ['$gte' => $fechaini, '$lte' => $fechafin];
        }

        $pipeline = [];
        $pipeline[] = ['$match' => $filtro];
        
        // Lookup Proveedor
        $pipeline[] = ['$lookup' => [
            'from' => 'proveedores',
            'localField' => 'codproveedor',
            'foreignField' => 'id',
            'as' => 'proveedor'
        ]];
        $pipeline[] = ['$unwind' => [
            'path' => '$proveedor',
            'preserveNullAndEmptyArrays' => true
        ]];

        if ($search) {
            $pipeline[] = ['$match' => [
                '$or' => [
                    ['serie_correlativo' => ['$regex' => $search, '$options' => 'i']],
                    ['proveedor.nombre' => ['$regex' => $search, '$options' => 'i']],
                    ['proveedor.razon_social' => ['$regex' => $search, '$options' => 'i']],
                    ['proveedor.ruc' => ['$regex' => $search, '$options' => 'i']]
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
            $row['nombre'] = $doc['proveedor']['nombre'] ?? '';
            $row['razon_social'] = $doc['proveedor']['razon_social'] ?? '';
            $row['ruc'] = $doc['proveedor']['ruc'] ?? '';
            $row['documento'] = $doc['proveedor']['documento'] ?? '';
            $resultados[] = $row;
        }

        return ['total' => $total, 'datos' => $resultados];
    }
}
