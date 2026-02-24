<?php

namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloClientes_Mongo
{
    public static function mdlMostrarClientes($tabla, $item, $valor)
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
                $cursor = $coleccion->find([], ['sort' => ['nombre' => 1]]);
                $resultados = [];
                foreach ($cursor as $doc) {
                    if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                    $resultados[] = $doc;
                }
                return $resultados;
            }
        } catch (Exception $e) {
            error_log("Error en ModeloClientes_Mongo::mdlMostrarClientes: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlCrearCliente($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $doc = [
                'nombre' => $datos['nombre'],
                'documento' => $datos['documento'],
                'ruc' => $datos['ruc'],
                'razon_social' => $datos['razon_social'],
                'email' => $datos['email'],
                'telefono' => $datos['telefono'],
                'direccion' => $datos['direccion'],
                'ubigeo' => $datos['ubigeo'],
                'fecha_nacimiento' => $datos['fecha_nacimiento'],
                'activo' => 's',
                'fecha_creacion' => new \MongoDB\BSON\UTCDateTime()
            ];

            $resultado = $coleccion->insertOne($doc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloClientes_Mongo::mdlCrearCliente: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEditarCliente($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $update = [
                '$set' => [
                    'nombre' => $datos['nombre'],
                    'documento' => $datos['documento'],
                    'ruc' => $datos['ruc'],
                    'razon_social' => $datos['razon_social'],
                    'email' => $datos['email'],
                    'telefono' => $datos['telefono'],
                    'direccion' => $datos['direccion'],
                    'ubigeo' => $datos['ubigeo'] ?? '',
                    'fecha_nacimiento' => $datos['fecha_nacimiento']
                ]
            ];

            $resultado = $coleccion->updateOne(['_id' => new ObjectId($datos['id'])], $update);
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloClientes_Mongo::mdlEditarCliente: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEliminarCliente($tabla, $id)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $resultado = $coleccion->deleteOne(['_id' => new ObjectId($id)]);
            return ($resultado->getDeletedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloClientes_Mongo::mdlEliminarCliente: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlBuscarCliente($tabla, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            // Búsqueda con regex (equivalente a LIKE)
            $regex = new \MongoDB\BSON\Regex($valor, 'i');
            $filtro = [
                'activo' => ['$ne' => 'n'],
                '$or' => [
                    ['nombre' => $regex],
                    ['documento' => $regex],
                    ['razon_social' => $regex],
                    ['ruc' => $regex]
                ]
            ];

            $cursor = $coleccion->find($filtro, ['limit' => 50]);
            $resultados = [];
            foreach ($cursor as $doc) {
                if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                $resultados[] = $doc;
            }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error en ModeloClientes_Mongo::mdlBuscarCliente: " . $e->getMessage());
            return [];
        }
    }
}
