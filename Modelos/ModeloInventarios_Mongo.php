<?php

namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Controladores\ControladorProductos;
use Exception;

class ModeloInventarios_Mongo
{
    private static function registrarMovimiento($id_sucursal, $movimiento, $accion, $cantidad, $id_producto, $id_usuario)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('inventario');

        try {
            $item = 'id';
            $valor = $id_producto;
            $producto = ControladorProductos::ctrMostrarProductosStock($item, $valor);

            $doc = [
                'id_sucursal' => $id_sucursal,
                'movimiento' => $movimiento,
                'accion' => $accion,
                'cantidad' => (float)$cantidad,
                'stock_actual' => (float)($producto['stock'] ?? 0),
                'fecha' => new \MongoDB\BSON\UTCDateTime(),
                'id_producto' => $id_producto,
                'id_usuario' => $id_usuario
            ];

            $resultado = $coleccion->insertOne($doc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloInventarios_Mongo::registrarMovimiento: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlNuevaEntrada($tabla, $detalle, $comprobante, $id_sucursal)
    {
        $movimiento = 'Compra ' . $comprobante['serie'] . '-' . $comprobante['correlativo'];
        foreach ($detalle as $v) {
            if (!empty($v['id'])) {
                self::registrarMovimiento($id_sucursal, $movimiento, 'entrada', $v['cantidad'], $v['id'], $comprobante['codvendedor']);
            }
        }
        return 'ok';
    }

    public static function mdlNuevaSalida($tabla, $detalle, $comprobante, $id_sucursal)
    {
        $movimiento = 'Venta ' . ($comprobante['serie'] ?? '') . '-' . ($comprobante['correlativo'] ?? '');
        foreach ($detalle as $v) {
            if (!empty($v['id'])) {
                self::registrarMovimiento($id_sucursal, $movimiento, 'salida', $v['cantidad'], $v['id'], $comprobante['codvendedor']);
            }
        }
        return 'ok';
    }

    public static function mdlNuevaSalidaGuia($tabla, $detalle, $comprobante, $id_sucursal)
    {
        $movimiento = 'Guía ' . $comprobante['serie'] . '-' . $comprobante['correlativo'];
        foreach ($detalle as $v) {
            if (!empty($v['id'])) {
                self::registrarMovimiento($id_sucursal, $movimiento, 'salida', $v['cantidad'], $v['id'], $comprobante['codvendedor']);
            }
        }
        return 'ok';
    }

    public static function mdlNuevaDevolucionCompra($tabla, $detalle, $comprobante, $id_sucursal)
    {
        $movimiento = 'Devolución Compra ' . $comprobante['serie'] . '-' . $comprobante['correlativo'];
        foreach ($detalle as $v) {
            if (!empty($v['id'])) {
                self::registrarMovimiento($id_sucursal, $movimiento, 'salida', $v['cantidad'], $v['id'], $comprobante['codvendedor']);
            }
        }
        return 'ok';
    }

    public static function mdlNuevaDevolucionVenta($tabla, $detalle, $comprobante, $id_sucursal)
    {
        $movimiento = 'Devolución Venta ' . $comprobante['serie'] . '-' . $comprobante['correlativo'];
        foreach ($detalle as $v) {
            if (!empty($v['id'])) {
                self::registrarMovimiento($id_sucursal, $movimiento, 'entrada', $v['cantidad'], $v['id'], $comprobante['codvendedor']);
            }
        }
        return 'ok';
    }

    public static function mdlNuevoAjusteInventario($tabla, $datos)
    {
        $movimiento = 'Ajuste de inventario: ' . $datos['accion'];
        return self::registrarMovimiento($datos['id_sucursal'], $movimiento, $datos['accion'], $datos['cantidad'], $datos['idproducto'], $datos['id_usuario']);
    }

    public static function mdlMostrarInventarios($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('inventario');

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
                $cursor = $coleccion->find([], ['sort' => ['fecha' => -1]]);
                $resultados = [];
                foreach ($cursor as $doc) {
                    if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                    $resultados[] = $doc;
                }
                return $resultados;
            }
        } catch (Exception $e) {
            error_log("Error en ModeloInventarios_Mongo::mdlMostrarInventarios: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlListarInventariosPaginated($offset, $per_page, $id_sucursal, $fechaini, $fechafin, $searchR)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('inventario');

        $filtro = [];
        if ($id_sucursal) $filtro['id_sucursal'] = (string)$id_sucursal;
        if ($fechaini && $fechafin) {
            $filtro['fecha'] = ['$gte' => "$fechaini 00:00:00", '$lte' => "$fechafin 23:59:59"];
        }

        $pipeline = [];
        $pipeline[] = ['$match' => $filtro];
        $pipeline[] = ['$lookup' => [
            'from' => 'productos',
            'localField' => 'id_producto',
            'foreignField' => 'id',
            'as' => 'producto'
        ]];
        $pipeline[] = ['$unwind' => '$producto'];
        
        if ($searchR) {
            $pipeline[] = ['$match' => [
                '$or' => [
                    ['producto.descripcion' => ['$regex' => $searchR, '$options' => 'i']],
                    ['producto.codigo' => ['$regex' => $searchR, '$options' => 'i']],
                    ['movimiento' => ['$regex' => $searchR, '$options' => 'i']]
                ]
            ]];
        }

        $pipeline[] = ['$sort' => ['fecha' => -1, '_id' => -1]];
        
        $totalPipeline = $pipeline;
        $totalPipeline[] = ['$count' => 'total'];
        $totalResult = $coleccion->aggregate($totalPipeline)->toArray();
        $total = count($totalResult) > 0 ? $totalResult[0]['total'] : 0;

        $pipeline[] = ['$skip' => (int)$offset];
        $pipeline[] = ['$limit' => (int)$per_page];
        
        $cursor = $coleccion->aggregate($pipeline);
        $resultados = [];
        foreach ($cursor as $doc) {
            $row = (array)$doc;
            $row['descripcion'] = $doc['producto']['descripcion'] ?? '';
            $row['codigo'] = $doc['producto']['codigo'] ?? '';
            $row['id'] = (string)$doc['_id'];
            $resultados[] = $row;
        }

        return ['total' => $total, 'datos' => $resultados];
    }

    public static function mdlListarKardexPaginated($offset, $per_page, $id_sucursal, $fechaini, $fechafin, $searchR)
    {
        // En este sistema, Kardex es esencialmente lo mismo que Inventarios pero filtrado o formateado distinto
        // Usamos la misma lógica base
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('inventario');

        $filtro = [];
        if ($id_sucursal) $filtro['id_sucursal'] = (string)$id_sucursal;
        if ($fechaini && $fechafin) {
             $filtro['fecha'] = ['$gte' => "$fechaini 00:00:00", '$lte' => "$fechafin 23:59:59"];
        }
        
        // El Kardex suele ser para un PRODUCTO específico si searchR es un ID
        if ($searchR && is_numeric($searchR)) {
            $filtro['id_producto'] = (string)$searchR;
        }

        $pipeline = [];
        $pipeline[] = ['$match' => $filtro];
        $pipeline[] = ['$lookup' => [
            'from' => 'productos',
            'localField' => 'id_producto',
            'foreignField' => 'id',
            'as' => 'producto'
        ]];
        $pipeline[] = ['$unwind' => '$producto'];

        $pipeline[] = ['$sort' => ['fecha' => -1, '_id' => -1]];

        $totalPipeline = $pipeline;
        $totalPipeline[] = ['$count' => 'total'];
        $totalResult = $coleccion->aggregate($totalPipeline)->toArray();
        $total = count($totalResult) > 0 ? $totalResult[0]['total'] : 0;

        $pipeline[] = ['$skip' => (int)$offset];
        $pipeline[] = ['$limit' => (int)$per_page];

        $cursor = $coleccion->aggregate($pipeline);
        $resultados = [];
        foreach ($cursor as $doc) {
            $row = (array)$doc;
            $row['descripcion'] = $doc['producto']['descripcion'] ?? '';
            $row['codigo'] = $doc['producto']['codigo'] ?? '';
            $row['id'] = (string)$doc['_id'];
            $resultados[] = $row;
        }

        return ['total' => $total, 'datos' => $resultados];
    }
}
