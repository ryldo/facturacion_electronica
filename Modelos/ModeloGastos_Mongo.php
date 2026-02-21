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
                    $condicion = ['_id' => new ObjectId($valor)];
                } else {
                    $condicion = [$item => $valor];
                }
                $resultado = $coleccion->findOne($condicion);
                if ($resultado) $resultado['id'] = (string)$resultado['_id'];
                return $resultado;
            } else {
                $cursor = $coleccion->find([], ['sort' => ['_id' => -1]]);
                $resultados = [];
                foreach ($cursor as $doc) {
                    $doc['id'] = (string)$doc['_id'];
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
}
