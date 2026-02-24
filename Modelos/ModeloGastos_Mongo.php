<?php

namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloGastos_Mongo
{
    public static function mdlMostrarGastos($tabla, $item, $valor)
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
            error_log("Error en ModeloGastos_Mongo::mdlMostrarGastos: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlCrearGasto($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $doc = [
                'monto' => (float)$datos['monto'],
                'descripcion' => $datos['descripcion'],
                'fecha' => new \MongoDB\BSON\UTCDateTime(strtotime($datos['fecha']) * 1000),
                'apertura' => (int)$datos['apertura'],
                'id_usuario' => (int)$datos['id_usuario']
            ];

            $resultado = $coleccion->insertOne($doc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloGastos_Mongo::mdlCrearGasto: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEditarGastos($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $update = [
                '$set' => [
                    'monto' => (float)$datos['monto'],
                    'descripcion' => $datos['descripcion']
                ]
            ];

            $resultado = $coleccion->updateOne(['_id' => new ObjectId($datos['id'])], $update);
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloGastos_Mongo::mdlEditarGastos: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEliminarGasto($tabla, $id)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $resultado = $coleccion->deleteOne(['_id' => new ObjectId($id)]);
            return ($resultado->getDeletedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloGastos_Mongo::mdlEliminarGasto: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlListarGastosPaginated($offset, $per_page, $id_sucursal, $fechaini, $fechafin, $searchR)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('gastos');

        $filtro = [];
        // Gastos no tienen id_sucursal directamente pero podemos agregarlo si es necesario.
        // Por ahora seguimos la lógica SQL que no filtra por sucursal en Gastos
        if ($fechaini && $fechafin) {
            $filtro['fecha'] = ['$gte' => "$fechaini 00:00:00", '$lte' => "$fechafin 23:59:59"];
        }
        if ($searchR) {
            $filtro['$or'] = [
                ['descripcion' => ['$regex' => $searchR, '$options' => 'i']],
                ['monto' => ['$regex' => $searchR, '$options' => 'i']]
            ];
        }

        $total = $coleccion->countDocuments($filtro);
        $cursor = $coleccion->find($filtro, [
            'skip' => (int)$offset,
            'limit' => (int)$per_page,
            'sort' => ['fecha' => -1, '_id' => -1]
        ]);

        $resultados = [];
        foreach ($cursor as $doc) {
            $row = (array)$doc;
            $row['id'] = (string)$doc['_id'];
            $resultados[] = $row;
        }

        return ['total' => $total, 'datos' => $resultados];
    }
}
