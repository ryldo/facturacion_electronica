<?php
namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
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
                ['$group' => ['_id' => null, 'total' => ['$sum' => '$total']]]
            ];
            $resultado = $coleccion->aggregate($pipeline)->toArray();
            if (!empty($resultado)) {
                $doc = (array)$resultado[0];
                return ['total' => $doc['total'] ?? 0];
            }
            return ['total' => 0];
        } catch (Exception $e) {
            error_log("Error ModeloReportes_Mongo::mdlSumaComprobantes[$coleccionName]: " . $e->getMessage());
            return ['total' => 0];
        }
    }

    public static function mdlReporteVentasDashboard($fechaInicial, $fechaFinal, $id_sucursal_val = null)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('ventas');
        try {
            $filtros = ['anulado' => 'n', 'feestado' => ['$ne' => '2'], 'tipocomp' => ['$ne' => '02']];
            if ($id_sucursal_val != null) $filtros['id_sucursal'] = $id_sucursal_val;
            if ($fechaInicial != null) $filtros['fecha_emision'] = ['$gte' => $fechaInicial, '$lte' => $fechaFinal];
            $cursor = $coleccion->find($filtros);
            $resultados = [];
            foreach ($cursor as $doc) { if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id']; $resultados[] = $doc; }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error ModeloReportes_Mongo::mdlReporteVentasDashboard: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlReporteVentasExcel($fechaInicial, $fechaFinal)
    {
        $db = ConexionMongo::conectar();
        try {
            $filtros = [];
            if ($fechaInicial && $fechaFinal) {
                $filtros['fecha_emision'] = ['$gte' => $fechaInicial, '$lte' => $fechaFinal];
            }
            $cursor = $db->selectCollection('ventas')->find($filtros, ['sort' => ['fecha_emision' => 1]]);
            $resultados = [];
            foreach ($cursor as $doc) {
                if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                $doc['subtotal'] = ($doc['op_gravadas'] ?? 0) + ($doc['op_exoneradas'] ?? 0) + ($doc['op_inafectas'] ?? 0);
                $resultados[] = $doc;
            }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error ModeloReportes_Mongo::mdlReporteVentasExcel: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlReporteComprasExcel($fechaInicial, $fechaFinal)
    {
        $db = ConexionMongo::conectar();
        try {
            $filtros = [];
            if ($fechaInicial && $fechaFinal) {
                $filtros['fecha_emision'] = ['$gte' => $fechaInicial, '$lte' => $fechaFinal];
            }
            $cursor = $db->selectCollection('compras')->find($filtros, ['sort' => ['fecha_emision' => 1]]);
            $resultados = [];
            foreach ($cursor as $doc) {
                if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                $doc['subtotal'] = ($doc['op_gravadas'] ?? 0) + ($doc['op_exoneradas'] ?? 0) + ($doc['op_inafectas'] ?? 0);
                $resultados[] = $doc;
            }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error ModeloReportes_Mongo::mdlReporteComprasExcel: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlReporteVentasNcdExcel($tabla, $fechaInicial, $fechaFinal)
    {
        $db = ConexionMongo::conectar();
        // tabla puede ser 'nota_credito' o 'nota_debito'
        $coleccion = ($tabla == 'nota_credito') ? 'nota_credito' : 'nota_debito';
        try {
            $filtros = [];
            if ($fechaInicial && $fechaFinal) {
                $filtros['fecha_emision'] = ['$gte' => $fechaInicial, '$lte' => $fechaFinal];
            }
            $cursor = $db->selectCollection($coleccion)->find($filtros, ['sort' => ['fecha_emision' => 1]]);
            $resultados = [];
            foreach ($cursor as $doc) {
                if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                $resultados[] = $doc;
            }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error ModeloReportes_Mongo::mdlReporteVentasNcdExcel[$coleccion]: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlMostrarNotasCD($coleccion, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        try {
            if ($item != null) {
                $filtro = ($item == 'id') ? ['_id' => new ObjectId($valor)] : [$item => $valor];
                $resultado = $db->selectCollection($coleccion)->findOne($filtro);
                if ($resultado && !isset($resultado['id'])) $resultado['id'] = (string)$resultado['_id'];
                return $resultado;
            }
            $cursor = $db->selectCollection($coleccion)->find([], ['sort' => ['_id' => -1]]);
            $resultados = [];
            foreach ($cursor as $doc) { if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id']; $resultados[] = $doc; }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error ModeloReportes_Mongo::mdlMostrarNotasCD[$coleccion]: " . $e->getMessage());
            return null;
        }
    }
}
