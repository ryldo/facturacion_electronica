<?php
namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloSucursal_Mongo
{
    public static function mdlMostrarSucursal($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            if ($item != null) {
                if ($item == 'id') {
                    if (is_string($valor) && preg_match('/^[a-f\d]{24}$/i', $valor)) {
                        $condicion = ['_id' => new ObjectId($valor)];
                    } else {
                        $condicion = ['id' => (string)$valor];
                    }
                } else {
                    $condicion = [$item => $valor];
                }
                $resultado = $coleccion->findOne($condicion);
                if ($resultado && !isset($resultado['id'])) $resultado['id'] = (string)$resultado['_id'];
                return $resultado;
            }
            $cursor = $coleccion->find([], ['sort' => ['nombre' => 1]]);
            $resultados = [];
            foreach ($cursor as $doc) { if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id']; $resultados[] = $doc; }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error ModeloSucursal_Mongo::mdlMostrarSucursal: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlCrearSucursal($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        try {
            $doc = [
                'nombre'       => $datos['nombre'] ?? '',
                'direccion'    => $datos['direccion'] ?? '',
                'ubigeo'       => $datos['ubigeo'] ?? '',
                'telefono'     => $datos['telefono'] ?? '',
                'activo'       => 's',
                'fecha'        => new \MongoDB\BSON\UTCDateTime()
            ];
            $resultado = $db->selectCollection($tabla)->insertOne($doc);
            if ($resultado->getInsertedCount() > 0) {
                return ['ok', (string)$resultado->getInsertedId()];
            }
            return 'error';
        } catch (Exception $e) {
            error_log("Error ModeloSucursal_Mongo::mdlCrearSucursal: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlObtenerUltimaSucursalId()
    {
        $db = ConexionMongo::conectar();
        try {
            $resultado = $db->selectCollection('sucursales')->findOne([], ['sort' => ['_id' => -1]]);
            if ($resultado && !isset($resultado['id'])) $resultado['id'] = (string)$resultado['_id'];
            return $resultado;
        } catch (Exception $e) {
            error_log("Error ModeloSucursal_Mongo::mdlObtenerUltimaSucursalId: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlCrearSerieSucursal($tabla, $idsucursal, $datos)
    {
        $db = ConexionMongo::conectar();
        try {
            // Crear series por cada tipo de comprobante
            $series = [];
            if (!empty($datos['serie_factura'])) {
                $series[] = ['tipocomp' => '01', 'serie' => $datos['serie_factura'], 'correlativo' => 0, 'id_sucursal' => $idsucursal];
            }
            if (!empty($datos['serie_boleta'])) {
                $series[] = ['tipocomp' => '03', 'serie' => $datos['serie_boleta'], 'correlativo' => 0, 'id_sucursal' => $idsucursal];
            }
            if (!empty($series)) {
                $db->selectCollection($tabla)->insertMany($series);
            }
            return 'ok';
        } catch (Exception $e) {
            error_log("Error ModeloSucursal_Mongo::mdlCrearSerieSucursal: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEditarSucursal($tabla, $valor, $datos)
    {
        $db = ConexionMongo::conectar();
        try {
            $filtro = !empty($datos['id']) ? ['_id' => new ObjectId($datos['id'])] : [];
            $update = ['$set' => [
                'nombre'    => $datos['nombre'] ?? '',
                'direccion' => $datos['direccion'] ?? '',
                'ubigeo'    => $datos['ubigeo'] ?? '',
                'telefono'  => $datos['telefono'] ?? '',
            ]];
            $resultado = $db->selectCollection($tabla)->updateOne($filtro, $update);
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error ModeloSucursal_Mongo::mdlEditarSucursal: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEditarSucursales($tabla, $datos)
    {
        return self::mdlEditarSucursal($tabla, null, $datos);
    }

    public static function mdlActivarSucursales($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        try {
            $resultado = $db->selectCollection($tabla)->updateOne(
                ['_id' => new ObjectId($datos['id'])],
                ['$set' => ['activo' => $datos['modo']]]
            );
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error ModeloSucursal_Mongo::mdlActivarSucursales: " . $e->getMessage());
            return 'error';
        }
    }
}
