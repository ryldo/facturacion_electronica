<?php
namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloProductos_Mongo
{
    public static function mdlMostrarProductos($tabla, $item, $valor, $idsucursal = null)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            $filtro = [];
            if ($idsucursal != null) $filtro['id_sucursal'] = $idsucursal;
            if ($item != null) {
                if ($item == "id") {
                    if (is_string($valor) && strlen($valor) == 24 && ctype_xdigit($valor)) {
                        $filtro['_id'] = new ObjectId($valor);
                    } else {
                        $filtro['id'] = (string)$valor;
                    }
                } else {
                    $filtro[$item] = $valor;
                }
                $resultado = $coleccion->findOne($filtro);
                if ($resultado && !isset($resultado['id'])) $resultado['id'] = (string)$resultado['_id'];
                return $resultado;
            }
            $cursor = $coleccion->find($filtro, ['sort' => ['descripcion' => 1]]);
            $resultados = [];
            foreach ($cursor as $doc) { if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id']; $resultados[] = $doc; }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error ModeloProductos_Mongo::mdlMostrarProductos: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlMostrarProductosTotal($tabla, $item, $valor, $query)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            $filtro = ['activo' => 's'];
            if (!empty($query)) {
                $filtro['$or'] = [
                    ['descripcion' => ['$regex' => $query, '$options' => 'i']],
                    ['codigo' => ['$regex' => $query, '$options' => 'i']]
                ];
            }
            if ($item != null && $valor != null) $filtro[$item] = $valor;
            $cursor = $coleccion->find($filtro, ['sort' => ['descripcion' => 1], 'limit' => 100]);
            $resultados = [];
            foreach ($cursor as $doc) { if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id']; $resultados[] = $doc; }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error ModeloProductos_Mongo::mdlMostrarProductosTotal: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlMostrarProductosMasVendidos($tabla, $item, $valor, $orden)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            $filtro = ['activo' => 's'];
            if ($item != null && $valor != null) $filtro[$item] = $valor;
            $sortDir = ($orden == 'ASC') ? 1 : -1;
            $cursor = $coleccion->find($filtro, ['sort' => ['ventas' => $sortDir], 'limit' => 10]);
            $resultados = [];
            foreach ($cursor as $doc) { if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id']; $resultados[] = $doc; }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error ModeloProductos_Mongo::mdlMostrarProductosMasVendidos: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlMostrarProductosUnidades($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            if ($item != null) {
                $resultado = $coleccion->findOne([$item => $valor]);
                if ($resultado && !isset($resultado['id'])) $resultado['id'] = (string)$resultado['_id'];
                return $resultado;
            }
            $cursor = $coleccion->find([], ['sort' => ['descripcion' => 1]]);
            $resultados = [];
            foreach ($cursor as $doc) { if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id']; $resultados[] = $doc; }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error ModeloProductos_Mongo::mdlMostrarProductosUnidades: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlCrearProducto($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            $doc = [
                'id_categoria'     => $datos['id_categoria'],
                'id_sucursal'      => $datos['id_sucursal'],
                'codigo'           => $datos['codigo'],
                'serie'            => $datos['serie'] ?? '',
                'descripcion'      => $datos['descripcion'],
                'imagen'           => $datos['imagen'] ?? '',
                'stock'            => (float)$datos['stock'],
                'tipo_precio'      => $datos['tipo_precio'],
                'valor_unitario'   => (float)$datos['valor_unitario'],
                'precio_pormayor'  => (float)$datos['precio_pormayor'],
                'precio_unitario'  => (float)$datos['precio_unitario'],
                'precio_compra'    => (float)$datos['precio_compra'],
                'igv'              => (float)$datos['igv'],
                'codigoafectacion' => $datos['codigoafectacion'],
                'codunidad'        => $datos['unidad'],
                'ventas'           => 0,
                'activo'           => 's',
                'fecha_creacion'   => new \MongoDB\BSON\UTCDateTime()
            ];
            $resultado = $db->selectCollection($tabla)->insertOne($doc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error ModeloProductos_Mongo::mdlCrearProducto: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEditarProducto($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            $update = ['$set' => [
                'id_categoria'     => $datos['id_categoria'],
                'id_sucursal'      => $datos['id_sucursal'],
                'codigo'           => $datos['codigo'],
                'serie'            => $datos['serie'] ?? '',
                'descripcion'      => $datos['descripcion'],
                'imagen'           => $datos['imagen'] ?? '',
                'stock'            => (float)$datos['stock'],
                'precio_compra'    => (float)$datos['precio_compra'],
                'precio_unitario'  => (float)$datos['precio_unitario'],
                'valor_unitario'   => (float)$datos['valor_unitario'],
                'precio_pormayor'  => (float)$datos['precio_pormayor'],
                'igv'              => (float)$datos['igv'],
                'codigoafectacion' => $datos['codigoafectacion'],
                'codunidad'        => $datos['unidad']
            ]];
            $resultado = $coleccion->updateOne(['_id' => new ObjectId($datos['id'])], $update);
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error ModeloProductos_Mongo::mdlEditarProducto: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEliminarProducto($tabla, $id)
    {
        $db = ConexionMongo::conectar();
        try {
            $resultado = $db->selectCollection($tabla)->deleteOne(['_id' => new ObjectId($id)]);
            return ($resultado->getDeletedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error ModeloProductos_Mongo::mdlEliminarProducto: " . $e->getMessage());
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
                    $operador = ($valor == null) ? -1 : 1;
                    $coleccion->updateOne(
                        ['_id' => new ObjectId($item['id'])],
                        ['$inc' => ['stock' => ($cantidad * $operador)]]
                    );
                }
            }
            return 'ok';
        } catch (Exception $e) {
            error_log("Error ModeloProductos_Mongo::mdlActualizarStock: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlActualizarStockPorAjuste($datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('productos');
        try {
            $inc = ($datos['accion'] == 'entrada') ? (float)$datos['cantidad'] : -(float)$datos['cantidad'];
            $resultado = $coleccion->updateOne(
                ['_id' => new ObjectId($datos['idproducto'])],
                ['$inc' => ['stock' => $inc]]
            );
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error ModeloProductos_Mongo::mdlActualizarStockPorAjuste: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlActualizarMasVendido($tabla, $detalle, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            foreach ($detalle as $item) {
                if (!empty($item['id'])) {
                    $inc = ($valor == null) ? (float)$item['cantidad'] : -(float)$item['cantidad'];
                    $coleccion->updateOne(
                        ['_id' => new ObjectId($item['id'])],
                        ['$inc' => ['ventas' => $inc]]
                    );
                }
            }
            return 'ok';
        } catch (Exception $e) {
            error_log("Error ModeloProductos_Mongo::mdlActualizarMasVendido: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlActivaDesactivaProducto($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        try {
            $resultado = $db->selectCollection($tabla)->updateOne(
                ['_id' => new ObjectId($datos['id'])],
                ['$set' => ['activo' => $datos['modo']]]
            );
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error ModeloProductos_Mongo::mdlActivaDesactivaProducto: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlActivaDesactivaUnidadMedida($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        try {
            $resultado = $db->selectCollection($tabla)->updateOne(
                ['_id' => new ObjectId($datos['id'])],
                ['$set' => ['activo' => $datos['modo']]]
            );
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error ModeloProductos_Mongo::mdlActivaDesactivaUnidadMedida: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlCambiarFoto($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        try {
            $resultado = $db->selectCollection($tabla)->updateOne(
                ['_id' => new ObjectId($datos['id'])],
                ['$set' => ['imagen' => $datos['imagen']]]
            );
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error ModeloProductos_Mongo::mdlCambiarFoto: " . $e->getMessage());
            return 'error';
        }
    }
}
