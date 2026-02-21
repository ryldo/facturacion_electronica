<?php

namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloGuiaRemision_Mongo
{
    public static function mdlMostrar($tabla, $item, $valor)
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
                if ($resultado) $resultado['id'] = (string)$resultado['_id'];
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
            error_log("Error en ModeloGuiaRemision_Mongo::mdlMostrar: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlMostrarDetalles($tabla, $item, $valor)
    {
        // En Mongo, los detalles están embebidos.
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('guia');

        try {
            if ($item == "id_guia" || $item == "id") {
                $condicion = ['_id' => new ObjectId($valor)];
                $doc = $coleccion->findOne($condicion);
                return $doc ? (array)$doc['detalles'] : [];
            }
            return [];
        } catch (Exception $e) {
            error_log("Error en ModeloGuiaRemision_Mongo::mdlMostrarDetalles: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlGuardarGuia($id_sucursal, $datosGuia, $codigosSunat, $ticket, $detalles)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('guia');

        try {
            $doc = [
                'id_sucursal' => (int)$id_sucursal,
                'id_cliente' => (int)$datosGuia['id_cliente'],
                'cli_tipodoc' => $datosGuia['destinatario']['tipoDoc'],
                'tipodoc' => $datosGuia['guia']['tipoDoc'],
                'serie' => $datosGuia['guia']['serie'],
                'correlativo' => (int)$datosGuia['guia']['correlativo'],
                'fecha_emision' => $datosGuia['guia']['fechaEmision'],
                'hora' => $datosGuia['guia']['horaEmision'],
                'comp_ref' => $datosGuia['comp_ref'],
                'baja_numdoc' => $datosGuia['docBaja']['nroDoc'] ?? '',
                'rel_numdoc' => $datosGuia['relDoc']['nroDoc'] ?? '',
                'cod_traslado' => $datosGuia['datosEnvio']['codTraslado'],
                'pesoTotal' => (float)$datosGuia['datosEnvio']['pesoTotal'],
                'modTraslado' => $datosGuia['datosEnvio']['modTraslado'],
                'fechaTraslado' => $datosGuia['datosEnvio']['fechaTraslado'],
                'transp_numDoc' => $datosGuia['transportista']['numDoc'] ?? '',
                'ubigeoPartida' => $datosGuia['partida']['ubigeo'],
                'direccionPartida' => $datosGuia['partida']['direccion'],
                'ubigeoLlegada' => $datosGuia['llegada']['ubigeo'],
                'direccionLlegada' => $datosGuia['llegada']['direccion'],
                'feestado' => $codigosSunat['feestado'],
                'fecodigoerror' => $codigosSunat['fecodigoerror'],
                'femensajesunat' => $codigosSunat['femensajesunat'],
                'ticket' => $ticket,
                'detalles' => $detalles // Embebidos
            ];

            $resultado = $coleccion->insertOne($doc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloGuiaRemision_Mongo::mdlGuardarGuia: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlObtenerUltimoComprobanteIdGuia()
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('guia');

        try {
            $resultado = $coleccion->findOne([], ['sort' => ['_id' => -1]]);
            if ($resultado) {
                $resultado['id'] = (string)$resultado['_id'];
            }
            return $resultado;
        } catch (Exception $e) {
            error_log("Error en ModeloGuiaRemision_Mongo::mdlObtenerUltimoComprobanteIdGuia: " . $e->getMessage());
            return null;
        }
    }
}
