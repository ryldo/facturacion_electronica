<?php

namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloProveedores_Mongo
{
    public static function mdlMostrarProveedores($tabla, $item, $valor)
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
            error_log("Error en ModeloProveedores_Mongo::mdlMostrarProveedores: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlGuardarProveedor($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            if (strlen($datos['docIdentidad']) > 8) {
                $ruc = $datos['docIdentidad'];
                $razon_social = $datos['razon_social'];
                $nombre = '';
                $dni = '';
            } else {
                $ruc = '';
                $razon_social = '';
                $nombre = $datos['razon_social'];
                $dni = $datos['docIdentidad'];
            }

            $doc = [
                'nombre' => $nombre,
                'documento' => $dni,
                'ruc' => $ruc,
                'razon_social' => $razon_social,
                'email' => $datos['email'],
                'telefono' => $datos['telefono'],
                'direccion' => $datos['direccion'],
                'ubigeo' => $datos['ubigeo'],
                'fecha_registro' => $datos['fecha_registro'] ? new \MongoDB\BSON\UTCDateTime(strtotime($datos['fecha_registro']) * 1000) : new \MongoDB\BSON\UTCDateTime()
            ];

            $resultado = $coleccion->insertOne($doc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloProveedores_Mongo::mdlGuardarProveedor: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEditarProveedor($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            if (strlen($datos['docIdentidad']) > 8) {
                $ruc = $datos['docIdentidad'];
                $razon_social = $datos['razon_social'];
                $nombre = '';
                $dni = '';
            } else {
                $ruc = '';
                $razon_social = '';
                $nombre = $datos['razon_social'];
                $dni = $datos['docIdentidad'];
            }

            $update = [
                '$set' => [
                    'nombre' => $nombre,
                    'documento' => $dni,
                    'ruc' => $ruc,
                    'razon_social' => $razon_social,
                    'email' => $datos['email'],
                    'telefono' => $datos['telefono'],
                    'direccion' => $datos['direccion'],
                    'ubigeo' => $datos['ubigeo']
                ]
            ];

            $resultado = $coleccion->updateOne(['_id' => new ObjectId($datos['id'])], $update);
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloProveedores_Mongo::mdlEditarProveedor: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlBuscarProveedor($tabla, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $regex = new \MongoDB\BSON\Regex($valor, 'i');
            $condicion = [
                '$or' => [
                    ['nombre' => $regex],
                    ['documento' => $regex],
                    ['ruc' => $regex],
                    ['razon_social' => $regex]
                ]
            ];

            $cursor = $coleccion->find($condicion);
            $resultados = [];
            foreach ($cursor as $doc) {
                if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                $resultados[] = $doc;
            }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error en ModeloProveedores_Mongo::mdlBuscarProveedor: " . $e->getMessage());
            return [];
        }
    }
}
