<?php

namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloVentas_Mongo
{
    public static function mdlMostrarVentas($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            if ($item != null) {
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
                $cursor = $coleccion->find([], ['sort' => ['_id' => -1]]);
                $resultados = [];
                foreach ($cursor as $doc) {
                    $doc['id'] = (string)$doc['_id'];
                    $resultados[] = $doc;
                }
                return $resultados;
            }
        } catch (Exception $e) {
            error_log("Error en ModeloVentas_Mongo::mdlMostrarVentas: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlInsertarVenta($id_sucursal, $comprobante, $codigosSunat, $detalle = [])
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('ventas');

        try {
            $fechahora = $comprobante['fecha_emision'] . ' ' . date("H:i:s");
            
            // Construir el documento de venta con detalles embebidos
            $doc = [
                'id_sucursal' => $id_sucursal,
                'tipocomp' => $comprobante['tipodoc'],
                'idserie' => $comprobante['idserie'],
                'serie' => $comprobante['serie'],
                'correlativo' => (int)$comprobante['correlativo'],
                'serie_correlativo' => $comprobante['serie_correlativo'],
                'fecha_emision' => $comprobante['fecha_emision'],
                'fechahora' => $fechahora,
                'codmoneda' => $comprobante['moneda'],
                'tipocambio' => $comprobante['tipocambio'],
                'metodopago' => $comprobante['metodopago'],
                'comentario' => $comprobante['comentario'],
                'op_gravadas' => (float)$comprobante['total_opgravadas'],
                'op_exoneradas' => (float)$comprobante['total_opexoneradas'],
                'op_inafectas' => (float)$comprobante['total_opinafectas'],
                'op_gratuitas' => (float)$comprobante['total_opgratuitas'],
                'igv_op' => (float)$comprobante['igv_op'],
                'descuento_factor' => (float)$comprobante['descuento_factor'],
                'descuento' => (float)$comprobante['descuento'],
                'icbper' => (float)$comprobante['icbper'],
                'igv' => (float)$comprobante['igv'],
                'subtotal' => (float)$comprobante['monto_base'],
                'total' => (float)$comprobante['total'],
                'codcliente' => $comprobante['codcliente'], // Puede ser ID de SQL o ObjectId
                'codvendedor' => $comprobante['codvendedor'],
                'tipodoc_cliente' => $comprobante['codigo_doc_cliente'],
                'feestado' => $codigosSunat['feestado'],
                'fecodigoerror' => $codigosSunat['code'],
                'femensajesunat' => $codigosSunat['femensajesunat'],
                'nombrexml' => $codigosSunat['nombrexml'],
                'xmlbase64' => $codigosSunat['xmlbase64'],
                'cdrbase64' => $codigosSunat['cdrbase64'],
                'bienesSelva' => $comprobante['bienesSelva'],
                'serviciosSelva' => $comprobante['serviciosSelva'],
                'apertura' => $comprobante['apertura'],
                'anulado' => 'n',
                'resumen' => 'n',
                // Detalles embebidos
                'items' => []
            ];

            foreach ($detalle as $item) {
                $doc['items'][] = [
                    'idproducto' => $item['id'],
                    'item' => $item['item'],
                    'codigo_afectacion' => $item['codigo_afectacion_alt'],
                    'tipo_precio' => $item['tipo_precio'],
                    'cantidad' => (float)$item['cantidad'],
                    'valor_unitario' => (float)$item['valor_unitario'],
                    'precio_unitario' => (float)$item['precio_unitario'],
                    'icbper' => (float)$item['icbper'],
                    'igv' => (float)$item['igv'],
                    'porcentaje_igv' => (float)$item['porcentaje_igv'],
                    'descuento' => (float)$item['descuentos']['monto'],
                    'descuento_factor' => (float)$item['descuentos']['factor'],
                    'valor_total' => (float)$item['valor_total'],
                    'importe_total' => (float)$item['importe_total']
                ];
            }

            $resultado = $coleccion->insertOne($doc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloVentas_Mongo::mdlInsertarVenta: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlObtenerUltimoComprobanteId()
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('ventas');

        try {
            $resultado = $coleccion->findOne([], ['sort' => ['_id' => -1]]);
            if ($resultado) {
                $resultado['id'] = (string)$resultado['_id'];
            }
            return $resultado;
        } catch (Exception $e) {
            error_log("Error en ModeloVentas_Mongo::mdlObtenerUltimoComprobanteId: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlMostrarDetallesProductos($item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('ventas');

        try {
            if ($item == "idventa") {
                $condicion = ['_id' => new ObjectId($valor)];
            } else {
                $condicion = [$item => $valor];
            }

            $venta = $coleccion->findOne($condicion);
            return $venta['items'] ?? [];
        } catch (Exception $e) {
            error_log("Error en ModeloVentas_Mongo::mdlMostrarDetallesProductos: " . $e->getMessage());
            return [];
        }
    }
}
