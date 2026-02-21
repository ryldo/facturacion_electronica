<?php

namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloProductos_Mongo
{
    public static function mdlMostrarProductos($tabla, $item, $valor, $idsucursal)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $filtro = [];
            // Filtramos siempre por sucursal si se proporciona
            if ($idsucursal != null) {
                // Soportamos tanto el ID numérico de SQL como el ObjectId si se migra todo
                $filtro['id_sucursal'] = $idsucursal; 
            }

            if ($item != null) {
                if ($item == "id") {
                    $filtro['_id'] = new ObjectId($valor);
                } else {
                    $filtro[$item] = $valor;
                }

                $resultado = $coleccion->findOne($filtro);
                if ($resultado) {
                    $resultado['id'] = (string)$resultado['_id'];
                }
                return $resultado;
            } else {
                $cursor = $coleccion->find($filtro, ['sort' => ['_id' => -1]]);
                $resultados = [];
                foreach ($cursor as $doc) {
                    $doc['id'] = (string)$doc['_id'];
                    $resultados[] = $doc;
                }
                return $resultados;
            }
        } catch (Exception $e) {
            error_log("Error en ModeloProductos_Mongo::mdlMostrarProductos: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlCrearProducto($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            // Transformar datos para MongoDB
            $doc = [
                'id_categoria' => $datos['id_categoria'],
                'id_sucursal' => $datos['id_sucursal'],
                'codigo' => $datos['codigo'],
                'serie' => $datos['serie'] ?? '',
                'descripcion' => $datos['descripcion'],
                'imagen' => $datos['imagen'] ?? '',
                'stock' => (float)$datos['stock'],
                'tipo_precio' => $datos['tipo_precio'],
                'valor_unitario' => (float)$datos['valor_unitario'],
                'precio_pormayor' => (float)$datos['precio_pormayor'],
                'precio_unitario' => (float)$datos['precio_unitario'],
                'precio_compra' => (float)$datos['precio_compra'],
                'igv' => (float)$datos['igv'],
                'codigoafectacion' => $datos['codigoafectacion'],
                'codunidad' => $datos['unidad'],
                'ventas' => 0,
                'activo' => 's',
                'fecha_creacion' => new \MongoDB\BSON\UTCDateTime()
            ];

            $resultado = $coleccion->insertOne($doc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloProductos_Mongo::mdlCrearProducto: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEditarProducto($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $update = [
                '$set' => [
                    'id_categoria' => $datos['id_categoria'],
                    'id_sucursal' => $datos['id_sucursal'],
                    'codigo' => $datos['codigo'],
                    'serie' => $datos['serie'] ?? '',
                    'descripcion' => $datos['descripcion'],
                    'imagen' => $datos['imagen'] ?? '',
                    'stock' => (float)$datos['stock'],
                    'precio_compra' => (float)$datos['precio_compra'],
                    'precio_unitario' => (float)$datos['precio_unitario'],
                    'valor_unitario' => (float)$datos['valor_unitario'],
                    'precio_pormayor' => (float)$datos['precio_pormayor'],
                    'igv' => (float)$datos['igv'],
                    'codigoafectacion' => $datos['codigoafectacion'],
                    'codunidad' => $datos['unidad']
                ]
            ];

            $resultado = $coleccion->updateOne(['_id' => new ObjectId($datos['id'])], $update);
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloProductos_Mongo::mdlEditarProducto: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlActualizarStock($tabla, $detalle, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            foreach ($detalle as $item) {
                if (!empty($item['id'])) {
                    $cantidad = (float)$item['cantidad'];
                    // Si valor es null, es una venta (resta), si no es una compra (suma)
                    $operador = ($valor == null) ? -1 : 1;
                    
                    $coleccion->updateOne(
                        ['_id' => new ObjectId($item['id'])],
                        ['$inc' => ['stock' => ($cantidad * $operador)]]
                    );
                }
            }
            return 'ok';
        } catch (Exception $e) {
            error_log("Error en ModeloProductos_Mongo::mdlActualizarStock: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEliminarProducto($tabla, $id)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $resultado = $coleccion->deleteOne(['_id' => new ObjectId($id)]);
            return ($resultado->getDeletedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloProductos_Mongo::mdlEliminarProducto: " . $e->getMessage());
            return 'error';
        }
    }
}
