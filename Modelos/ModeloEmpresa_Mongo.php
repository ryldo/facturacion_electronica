<?php

namespace Modelos;

use Conect\ConexionMongo;
use Exception;

class ModeloEmpresa_Mongo
{
    public static function mdlMostrarEmisor($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            if ($item != null) {
                $condicion = [$item => $valor];
                $resultado = $coleccion->findOne($condicion);
            } else {
                $resultado = $coleccion->findOne([]);
            }

            if ($resultado) {
                $resultado['id'] = (string)$resultado['_id'];
            }
            return $resultado;

        } catch (Exception $e) {
            error_log("Error en ModeloEmpresa_Mongo::mdlMostrarEmisor: " . $e->getMessage());
            return null;
        }
    }
}
