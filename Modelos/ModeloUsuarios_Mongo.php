<?php

namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloUsuarios_Mongo
{
    // ==========================================
    // USUARIOS
    // ==========================================

    public static function mdlMostrarUsuarios($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            if ($item != null) {
                if ($item == "id") {
                    if (is_string($valor) && preg_match('/^[a-f\d]{24}$/i', $valor)) {
                        $condicion = ['_id' => new ObjectId($valor)];
                    } else {
                        $condicion = ['id' => (string)$valor];
                    }
                } else {
                    $condicion = [$item => $valor];
                }
                $resultado = $coleccion->findOne($condicion);
                if ($resultado && !isset($resultado['id'])) {
                    $resultado['id'] = (string)$resultado['_id'];
                }
                return $resultado;
            } else {
                $cursor = $coleccion->find();
                $resultados = [];
                foreach ($cursor as $doc) {
                    if (!isset($doc['id'])) if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                    $resultados[] = $doc;
                }
                return $resultados;
            }
        } catch (Exception $e) {
            error_log("Error en ModeloUsuarios_Mongo::mdlMostrarUsuarios: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlNuevoUsuario($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $insertar = [
                'nombre'      => $datos['nombre'],
                'usuario'     => $datos['usuario'],
                'password'    => $datos['password'],
                'perfil'      => $datos['perfil'],
                'dni'         => $datos['dni'],
                'email'       => $datos['email'],
                'foto'        => $datos['foto'],
                'id_sucursal' => (int)($datos['id_sucursal'] ?? 1),
                'estado'      => 1,
                'fecha'       => new \MongoDB\BSON\UTCDateTime()
            ];

            $resultado = $coleccion->insertOne($insertar);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloUsuarios_Mongo::mdlNuevoUsuario: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEditarUsuario($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $update = ['$set' => [
                'nombre'      => $datos['nombre'],
                'perfil'      => $datos['perfil'],
                'dni'         => $datos['dni'] ?? '',
                'email'       => $datos['email'] ?? '',
                'id_sucursal' => (int)($datos['id_sucursal'] ?? 1),
            ]];
            if (!empty($datos['password'])) {
                $update['$set']['password'] = $datos['password'];
            }
            if (!empty($datos['foto'])) {
                $update['$set']['foto'] = $datos['foto'];
            }

            $resultado = $coleccion->updateOne(
                ['_id' => new ObjectId($datos['id'])],
                $update
            );
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloUsuarios_Mongo::mdlEditarUsuario: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEliminarUsuario($tabla, $id)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            $resultado = $coleccion->deleteOne(['_id' => new ObjectId($id)]);
            return ($resultado->getDeletedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloUsuarios_Mongo::mdlEliminarUsuario: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlActualizarLastLogin($id)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('usuarios');
        try {
            $coleccion->updateOne(
                ['_id' => new ObjectId($id)],
                ['$set' => ['ultimo_login' => new \MongoDB\BSON\UTCDateTime()]]
            );
            return 'ok';
        } catch (Exception $e) {
            error_log("Error mdlActualizarLastLogin: " . $e->getMessage());
            return 'error';
        }
    }

    // ==========================================
    // ACCESOSY ROLES - Stored in MongoDB
    // En MongoDB almacenamos roles como documentos
    // ==========================================

    public static function mdlMostrarAccesos($tabla, $item, $valor, $valor2)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            if ($item != null) {
                $condicion = [$item => $valor, 'linkacceso' => $valor2];
                $resultado = $coleccion->findOne($condicion);
                if ($resultado && !isset($resultado['id'])) $resultado['id'] = (string)$resultado['_id'];
                return $resultado;
            } else {
                $cursor = $coleccion->find();
                $resultados = [];
                foreach ($cursor as $doc) {
                    if (!isset($doc['id'])) if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                    $resultados[] = $doc;
                }
                return $resultados;
            }
        } catch (Exception $e) {
            error_log("Error mdlMostrarAccesos Mongo: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlMostrarAccesosid($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            if ($item != null) {
                $cursor = $coleccion->find([$item => $valor]);
            } else {
                $cursor = $coleccion->find();
            }
            $resultados = [];
            foreach ($cursor as $doc) {
                if (!isset($doc['id'])) if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                $resultados[] = $doc;
            }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error mdlMostrarAccesosid Mongo: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlCrearRol($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            $doc = [
                'nombre' => $datos['nombre'] ?? '',
                'descripcion' => $datos['descripcion'] ?? '',
                'fecha_creacion' => new \MongoDB\BSON\UTCDateTime()
            ];
            $resultado = $coleccion->insertOne($doc);
            if ($resultado->getInsertedCount() > 0) {
                return (string)$resultado->getInsertedId();
            }
            return 'error';
        } catch (Exception $e) {
            error_log("Error mdlCrearRol Mongo: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlCrearAccesos($tabla, $datos, $idRol)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            $doc = [
                'id_rol'     => $idRol,
                'linkacceso' => $datos['linkacceso'] ?? '',
                'activo'     => $datos['activo'] ?? 's',
                'fecha'      => new \MongoDB\BSON\UTCDateTime()
            ];
            $resultado = $coleccion->insertOne($doc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error mdlCrearAccesos Mongo: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEditarAccesos($tabla, $item, $valor, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            $resultado = $coleccion->updateOne(
                [$item => $valor],
                ['$set' => [
                    'linkacceso' => $datos['linkacceso'] ?? '',
                    'activo'     => $datos['activo'] ?? 's'
                ]]
            );
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error mdlEditarAccesos Mongo: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEliminarRol($tabla, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            $resultado = $coleccion->deleteOne(['_id' => new ObjectId($valor)]);
            return ($resultado->getDeletedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error mdlEliminarRol Mongo: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEliminarAccesos($tabla, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            $resultado = $coleccion->deleteMany(['id_rol' => $valor]);
            return ($resultado->getDeletedCount() >= 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error mdlEliminarAccesos Mongo: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlCrearLinkAccesos($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            $doc = [
                'id_rol'     => $datos['id_rol'] ?? '',
                'linkacceso' => $datos['linkacceso'] ?? '',
                'activo'     => 's',
                'fecha'      => new \MongoDB\BSON\UTCDateTime()
            ];
            $resultado = $coleccion->insertOne($doc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error mdlCrearLinkAccesos Mongo: " . $e->getMessage());
            return 'error';
        }
    }
}
