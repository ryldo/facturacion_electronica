<?php

namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloCategorias_Mongo
{
    public static function mdlCrearCategoria($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $nuevoDoc = [
                'categoria' => $datos,
                'fecha_creacion' => new \MongoDB\BSON\UTCDateTime()
            ];

            $resultado = $coleccion->insertOne($nuevoDoc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloCategorias_Mongo::mdlCrearCategoria: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlMostrarCategorias($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            if ($item != null) {
                if ($item == "id") {
                    if (is_string($valor) && strlen($valor) == 24 && ctype_xdigit($valor)) {
                        $condicion = ['_id' => new ObjectId($valor)];
                    } else {
                        $condicion = ['id' => (string)$valor];
                    }
                } else {
                    $condicion = [$item => $valor];
                }

                $resultado = $coleccion->findOne($condicion);
                if ($resultado && !isset($resultado['id'])) { $resultado['id'] = (string)$resultado['_id']; }
                return $resultado;
            } else {
                $cursor = $coleccion->find([], ['sort' => ['categoria' => 1]]);
                $resultados = [];
                foreach ($cursor as $doc) {
                    if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                    $resultados[] = $doc;
                }
                return $resultados;
            }
        } catch (Exception $e) {
            error_log("Error en ModeloCategorias_Mongo::mdlMostrarCategorias: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlEditarCategoria($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $resultado = $coleccion->updateOne(
                ['_id' => new ObjectId($datos['id'])],
                ['$set' => ['categoria' => $datos['categoria']]]
            );
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloCategorias_Mongo::mdlEditarCategoria: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEliminarCategoria($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $resultado = $coleccion->deleteOne(['_id' => new ObjectId($datos)]);
            return ($resultado->getDeletedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloCategorias_Mongo::mdlEliminarCategoria: " . $e->getMessage());
            return 'error';
        }
    }
}
