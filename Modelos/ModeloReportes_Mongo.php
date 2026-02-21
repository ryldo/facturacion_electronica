<?php

namespace Modelos;

use Conect\ConexionMongo;
use Exception;

class ModeloReportes_Mongo
{
    public static function mdlSumaComprobantes($coleccionName, $filtros)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($coleccionName);

        try {
            $pipeline = [
                ['$match' => $filtros],
                ['$group' => [
                    '_id' => null,
                    'total' => ['$sum' => '$total']
                ]]
            ];

            $resultado = $coleccion->aggregate($pipeline)->toArray();
            if (!empty($resultado)) {
                $doc = (array)$resultado[0];
                return ['total' => $doc['total'] ?? 0];
            }
            return ['total' => 0];
        } catch (Exception $e) {
            error_log("Error en ModeloReportes_Mongo::mdlSumaComprobantes: " . $e->getMessage());
            return ['total' => 0];
        }
    }

    public static function mdlReporteVentasDashboard($fechaInicial, $fechaFinal, $id_sucursal_val = null)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('ventas');

        try {
            $filtros = [
                'anulado' => 'n',
                'feestado' => ['$ne' => '2'],
                'tipocomp' => ['$ne' => '02']
            ];

            if ($id_sucursal_val != null) {
                $filtros['id_sucursal'] = $id_sucursal_val;
            }

            if ($fechaInicial != null) {
                $filtros['fecha_emision'] = [
                    '$gte' => $fechaInicial,
                    '$lte' => $fechaFinal
                ];
            }

            $cursor = $coleccion->find($filtros);
            $resultados = [];
            foreach ($cursor as $doc) {
                $doc['id'] = (string)$doc['_id'];
                $resultados[] = $doc;
            }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error en ModeloReportes_Mongo::mdlReporteVentasDashboard: " . $e->getMessage());
            return [];
        }
    }
}
