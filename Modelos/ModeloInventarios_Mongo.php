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
                    $condicion = ['_id' => new ObjectId($valor)];
                } else {
                    $condicion = [$item => $valor];
                }
                $resultado = $coleccion->findOne($condicion);
                if ($resultado) $resultado['id'] = (string)$resultado['_id'];
                return $resultado;
            } else {
                $cursor = $coleccion->find([], ['sort' => ['fecha' => -1]]);
                $resultados = [];
                foreach ($cursor as $doc) {
                    $doc['id'] = (string)$doc['_id'];
                    $resultados[] = $doc;
                }
                return $resultados;
            }
        } catch (Exception $e) {
            error_log("Error en ModeloInventarios_Mongo::mdlMostrarInventarios: " . $e->getMessage());
            return null;
        }
    }
}
