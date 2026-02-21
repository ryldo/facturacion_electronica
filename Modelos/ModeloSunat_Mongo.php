<?php

namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloSunat_Mongo
{
    public static function mdlMostrarSerie($tabla, $item, $valor, $id_sucursal)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $condicion = [$item => $valor];
            if ($id_sucursal != null) {
                $condicion['id_sucursal'] = (int)$id_sucursal;
            }
            $cursor = $coleccion->find($condicion, ['sort' => ['id' => 1]]);
            $resultados = [];
            foreach ($cursor as $doc) {
                $doc['id'] = (string)$doc['_id'];
                $resultados[] = $doc;
            }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error en ModeloSunat_Mongo::mdlMostrarSerie: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlMostrarCorrelativo($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            if ($item == "id") {
                $condicion = ['_id' => new ObjectId($valor)];
            } else {
                $condicion = [$item => $valor];
            }
            $resultado = $coleccion->findOne($condicion);
            if ($resultado) $resultado['id'] = (string)$resultado['_id'];
            return $resultado;
        } catch (Exception $e) {
            error_log("Error en ModeloSunat_Mongo::mdlMostrarCorrelativo: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlEditarCorrelativo($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $coleccion->updateOne(
                ['_id' => new ObjectId($datos['id'])],
                ['$set' => ['correlativo' => (int)$datos['correlativo']]]
            );
            return 'ok';
        } catch (Exception $e) {
            error_log("Error en ModeloSunat_Mongo::mdlEditarCorrelativo: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEditarSerieResumen($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $coleccion->updateOne(
                ['_id' => new ObjectId($datos['id'])],
                ['$set' => ['serie' => $datos['serie']]]
            );
            return 'ok';
        } catch (Exception $e) {
            error_log("Error en ModeloSunat_Mongo::mdlEditarSerieResumen: " . $e->getMessage());
            return 'error';
        }
    }

    // Método genérico para mostrar tablas paramétricas/maestras si están en Mongo
    public static function mdlMostrarMaestra($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            if ($item != null) {
                $condicion = [$item => $valor];
                $resultado = $coleccion->findOne($condicion);
                if ($resultado) $resultado['id'] = (string)$resultado['_id'];
                return $resultado;
            } else {
                $cursor = $coleccion->find();
                $resultados = [];
                foreach ($cursor as $doc) {
                    $doc['id'] = (string)$doc['_id'];
                    $resultados[] = $doc;
                }
                return $resultados;
            }
        } catch (Exception $e) {
            return null;
        }
    }
}
