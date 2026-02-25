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
                    if (is_string($valor) && strlen($valor) == 24 && ctype_xdigit($valor)) {
                        $condicion = ['_id' => new ObjectId($valor)];
                    } else {
                        $condicion = ['id' => (string)$valor];
                    }
                } else {
                    $condicion = [$item => $valor];
                }
                $resultado = $coleccion->findOne($condicion);
                if ($resultado && !isset($resultado['id'])) { $resultado['id'] = (string)$resultado['_id']; }
                return $resultado;
            } else {
                $cursor = $coleccion->find([], ['sort' => ['_id' => -1]]);
                $resultados = [];
                foreach ($cursor as $doc) {
                    if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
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

            $doc = [
                'id_sucursal'       => $id_sucursal,
                'tipocomp'          => $comprobante['tipodoc'],
                'idserie'           => $comprobante['idserie'],
                'serie'             => $comprobante['serie'],
                'correlativo'       => (int)$comprobante['correlativo'],
                'serie_correlativo' => $comprobante['serie_correlativo'],
                'fecha_emision'     => $comprobante['fecha_emision'],
                'fechahora'         => $fechahora,
                'codmoneda'         => $comprobante['moneda'],
                'tipocambio'        => $comprobante['tipocambio'],
                'metodopago'        => $comprobante['metodopago'],
                'comentario'        => $comprobante['comentario'],
                'op_gravadas'       => (float)$comprobante['total_opgravadas'],
                'op_exoneradas'     => (float)$comprobante['total_opexoneradas'],
                'op_inafectas'      => (float)$comprobante['total_opinafectas'],
                'op_gratuitas'      => (float)$comprobante['total_opgratuitas'],
                'igv_op'            => (float)$comprobante['igv_op'],
                'descuento_factor'  => (float)$comprobante['descuento_factor'],
                'descuento'         => (float)$comprobante['descuento'],
                'icbper'            => (float)$comprobante['icbper'],
                'igv'               => (float)$comprobante['igv'],
                'subtotal'          => (float)$comprobante['monto_base'],
                'total'             => (float)$comprobante['total'],
                'codcliente'        => $comprobante['codcliente'],
                'codvendedor'       => $comprobante['codvendedor'],
                'tipodoc_cliente'   => $comprobante['codigo_doc_cliente'],
                'feestado'          => $codigosSunat['feestado'],
                'fecodigoerror'     => $codigosSunat['code'],
                'femensajesunat'    => $codigosSunat['femensajesunat'],
                'nombrexml'         => $codigosSunat['nombrexml'],
                'xmlbase64'         => $codigosSunat['xmlbase64'],
                'cdrbase64'         => $codigosSunat['cdrbase64'],
                'bienesSelva'       => $comprobante['bienesSelva'],
                'serviciosSelva'    => $comprobante['serviciosSelva'],
                'apertura'          => $comprobante['apertura'],
                'anulado'           => 'n',
                'resumen'           => 'n',
                'items'             => []
            ];

            foreach ($detalle as $item) {
                $doc['items'][] = [
                    'idproducto'        => $item['id'],
                    'item'              => $item['item'],
                    'descripcion'       => $item['descripcion'] ?? '',
                    'codigo'            => $item['codigo'] ?? '',
                    'unidad'            => $item['unidad'] ?? '',
                    'codigo_afectacion' => $item['codigo_afectacion_alt'],
                    'tipo_precio'       => $item['tipo_precio'],
                    'cantidad'          => (float)$item['cantidad'],
                    'valor_unitario'    => (float)$item['valor_unitario'],
                    'precio_unitario'   => (float)$item['precio_unitario'],
                    'icbper'            => (float)$item['icbper'],
                    'igv'               => (float)$item['igv'],
                    'porcentaje_igv'    => (float)$item['porcentaje_igv'],
                    'descuento'         => (float)$item['descuentos']['monto'],
                    'descuento_factor'  => (float)$item['descuentos']['factor'],
                    'valor_total'       => (float)$item['valor_total'],
                    'importe_total'     => (float)$item['importe_total']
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
            if ($resultado && !isset($resultado['id'])) { $resultado['id'] = (string)$resultado['_id']; }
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
                if (is_string($valor) && strlen($valor) == 24 && ctype_xdigit($valor)) {
                    $condicion = ['_id' => new ObjectId($valor)];
                } else {
                    $condicion = ['id' => $valor];
                }
            } else {
                $condicion = [$item => $valor];
            }
            $venta = $coleccion->findOne($condicion);
            if ($venta && isset($venta['items'])) {
                $items = [];
                foreach ($venta['items'] as $it) {
                    $it['id'] = $it['idproducto'];
                    $items[] = $it;
                }
                return $items;
            }
            return [];
        } catch (Exception $e) {
            error_log("Error en ModeloVentas_Mongo::mdlMostrarDetallesProductos: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Comprobantes pendientes de envío SUNAT (feestado vacío o error)
     */
    public static function mdlComprobantesNoEnviados()
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('ventas');
        try {
            $filtro = [
                'anulado' => 'n',
                '$or' => [
                    ['feestado' => ''],
                    ['feestado' => null],
                    ['feestado' => ['$exists' => false]]
                ]
            ];
            // Excluir boletas (tipocomp=03) que van al resumen diario
            $filtro['tipocomp'] = ['$ne' => '03'];

            $cursor = $coleccion->find($filtro, [
                'sort' => ['_id' => -1],
                'limit' => 100
            ]);
            $resultados = [];
            foreach ($cursor as $doc) {
                if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                $resultados[] = $doc;
            }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error en ModeloVentas_Mongo::mdlComprobantesNoEnviados: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlActualizarRechazadoVenta($idventa)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('ventas');
        try {
            $resultado = $coleccion->updateOne(
                ['_id' => new ObjectId($idventa)],
                ['$set' => [
                    'op_gravadas'   => 0,
                    'op_exoneradas' => 0,
                    'op_inafectas'  => 0,
                    'op_gratuitas'  => 0,
                    'igv'           => 0,
                    'subtotal'      => 0,
                    'total'         => 0,
                    'anulado'       => 'n',
                    'feestado'      => 'RECHAZADO'
                ]]
            );
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error mdlActualizarRechazadoVenta: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlActualizarRechazadoDetalles($idventa, $detalles)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('ventas');
        try {
            // En MongoDB los detalles son embebidos — ponemos todo en cero
            $itemsCero = array_map(function($item) {
                return array_merge($item, [
                    'precio_unitario' => 0,
                    'valor_unitario'  => 0,
                    'igv'             => 0,
                    'descuento'       => 0,
                    'descuento_factor'=> 0,
                    'valor_total'     => 0,
                    'importe_total'   => 0,
                ]);
            }, $detalles ?? []);

            $resultado = $coleccion->updateOne(
                ['_id' => new ObjectId($idventa)],
                ['$set' => ['items' => $itemsCero]]
            );
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error mdlActualizarRechazadoDetalles: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlActualizarVentaCDR($idComprobante, $codigosSunat)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('ventas');
        try {
            $resultado = $coleccion->updateOne(
                ['_id' => new ObjectId($idComprobante)],
                ['$set' => [
                    'feestado'       => $codigosSunat['feestado'] ?? '',
                    'fecodigoerror'  => $codigosSunat['fecodigoerror'] ?? '',
                    'femensajesunat' => $codigosSunat['femensajesunat'] ?? '',
                    'xmlbase64'      => $codigosSunat['xmlbase64'] ?? '',
                    'cdrbase64'      => $codigosSunat['cdrbase64'] ?? '',
                    'nombrexml'      => $codigosSunat['nombrexml'] ?? '',
                ]]
            );
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error mdlActualizarVentaCDR: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlListarVentas()
    {
        // El listado de ventas se carga via AJAX/DataTables - retornamos tbody vacío
        return "<tbody class='body-ventas'></tbody>";
    }
}
