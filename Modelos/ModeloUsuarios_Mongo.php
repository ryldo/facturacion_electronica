<?php

namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloUsuarios_Mongo
{
    // MOSTRAR USUARIOS
    public static function mdlMostrarUsuarios($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            if ($item != null) {
                // Si el item es 'id', convertimos a ObjectId de MongoDB
                if ($item == "id") {
                    $condicion = ['_id' => new ObjectId($valor)];
                } else {
                    $condicion = [$item => $valor];
                }

                $resultado = $coleccion->findOne($condicion);
                if ($resultado) {
                    $resultado['id'] = (string)$resultado['_id'];
                }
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
            error_log("Error en ModeloUsuarios_Mongo::mdlMostrarUsuarios: " . $e->getMessage());
            return null;
        }
    }

    // REGISTRO DE USUARIOS
    public static function mdlNuevoUsuario($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $insertar = [
                'nombre' => $datos['nombre'],
                'usuario' => $datos['usuario'],
                'password' => $datos['password'],
                'perfil' => $datos['perfil'],
                'dni' => $datos['dni'],
                'email' => $datos['email'],
                'foto' => $datos['foto'],
                'id_sucursal' => (int)$datos['id_sucursal'],
                'estado' => 1,
                'fecha' => new \MongoDB\BSON\UTCDateTime()
            ];

            $resultado = $coleccion->insertOne($insertar);
            
            if ($resultado->getInsertedCount() > 0) {
                return "ok";
            } else {
                return "error";
            }
        } catch (Exception $e) {
            error_log("Error en ModeloUsuarios_Mongo::mdlNuevoUsuario: " . $e->getMessage());
            return "error";
        }
    }
}
