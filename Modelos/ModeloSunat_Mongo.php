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
            $condicion = [];
            if ($item != null) {
                $condicion[$item] = $valor;
            }
            if ($id_sucursal != null) {
                $condicion['id_sucursal'] = (int)$id_sucursal;
            }
            $cursor = $coleccion->find($condicion, ['sort' => ['serie' => 1]]);
            $resultados = [];
            foreach ($cursor as $doc) {
                if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                $resultados[] = $doc;
            }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error en ModeloSunat_Mongo::mdlMostrarSerie: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlMostrarSerieNotas($tabla, $item, $valor, $valor2, $id_sucursal)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            $condicion = [
                '$or' => [[$item => $valor], [$item => $valor2]],
                'id_sucursal' => (int)$id_sucursal
            ];
            $cursor = $coleccion->find($condicion, ['sort' => ['serie' => 1]]);
            $resultados = [];
            foreach ($cursor as $doc) {
                if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                $resultados[] = $doc;
            }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error en ModeloSunat_Mongo::mdlMostrarSerieNotas: " . $e->getMessage());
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
            if ($resultado && !isset($resultado['id'])) $resultado['id'] = (string)$resultado['_id'];
            return $resultado;
        } catch (Exception $e) {
            error_log("Error en ModeloSunat_Mongo::mdlMostrarCorrelativo: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlMostrarCorrelativoPos($tabla, $item, $valor, $id_sucursal)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            $condicion = [$item => $valor, 'id_sucursal' => (int)$id_sucursal];
            $resultado = $coleccion->findOne($condicion);
            if ($resultado && !isset($resultado['id'])) $resultado['id'] = (string)$resultado['_id'];
            return $resultado;
        } catch (Exception $e) {
            error_log("Error en ModeloSunat_Mongo::mdlMostrarCorrelativoPos: " . $e->getMessage());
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

    // Método genérico para tablas maestras (tipo_afectacion, tipo_documento, unidad, etc.)
    public static function mdlMostrarMaestra($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            if ($item != null) {
                $condicion = [$item => $valor];
                $resultado = $coleccion->findOne($condicion);
                if ($resultado && !isset($resultado['id'])) $resultado['id'] = (string)$resultado['_id'];
                return $resultado;
            } else {
                $cursor = $coleccion->find([], ['sort' => ['_id' => 1]]);
                $resultados = [];
                foreach ($cursor as $doc) {
                    if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                    $resultados[] = $doc;
                }
                return $resultados;
            }
        } catch (Exception $e) {
            error_log("Error en ModeloSunat_Mongo::mdlMostrarMaestra[$tabla]: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlBuscarSerieCorrelativo($tabla, $valor, $tipocomp)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('ventas');
        try {
            $cursor = $coleccion->find(
                ['serie_correlativo' => ['$regex' => $valor, '$options' => 'i']],
                ['sort' => ['_id' => -1], 'limit' => 10]
            );
            $resultados = [];
            foreach ($cursor as $doc) {
                if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                $resultados[] = $doc;
            }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error en ModeloSunat_Mongo::mdlBuscarSerieCorrelativo: " . $e->getMessage());
            return [];
        }
    }
}
