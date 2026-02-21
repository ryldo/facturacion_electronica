<?php

namespace Modelos;

use Conect\ConexionMongo;
use Exception;

class ModeloSucursal_Mongo
{
    public static function mdlMostrarSucursal($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            if ($item != null) {
                $condicion = [$item => $valor];
                $resultado = $coleccion->findOne($condicion);
            } else {
                $cursor = $coleccion->find();
                $resultado = iterator_to_array($cursor);
                foreach ($resultado as &$res) {
                    $res['id'] = (string)$res['_id'];
                }
                return $resultado;
            }

            if ($resultado) {
                $resultado['id'] = (string)$resultado['_id'];
            }
            return $resultado;

        } catch (Exception $e) {
            error_log("Error en ModeloSucursal_Mongo::mdlMostrarSucursal: " . $e->getMessage());
            return null;
        }
    }
}
