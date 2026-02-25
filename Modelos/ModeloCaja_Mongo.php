<?php

namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloCaja_Mongo
{
    public static function mdlMostrarCajas($tabla, $item, $valor)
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
                if ($resultado && !isset($resultado['id'])) $resultado['id'] = (string)$resultado['_id'];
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
            error_log("Error en ModeloCaja_Mongo::mdlMostrarCajas: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlMostrarArqueoCajas($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $condicion = ['estado' => 1];
            if ($item != null) {
                if ($item == "id") {
                    if (is_string($valor) && strlen($valor) == 24 && ctype_xdigit($valor)) {
                        $condicion['_id'] = new ObjectId($valor);
                    } else {
                        $condicion['id'] = (string)$valor;
                    }
                } else {
                    $condicion[$item] = $valor;
                }
            }
            
            $resultado = $coleccion->findOne($condicion);
            if ($resultado && !isset($resultado['id'])) $resultado['id'] = (string)$resultado['_id'];
            return $resultado;
        } catch (Exception $e) {
            error_log("Error en ModeloCaja_Mongo::mdlMostrarArqueoCajas: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlCrearCaja($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $doc = [
                'numero_caja' => $datos['numero_caja'],
                'nombre' => $datos['nombre'],
                'activo' => 1,
                'fecha_creacion' => new \MongoDB\BSON\UTCDateTime()
            ];

            $resultado = $coleccion->insertOne($doc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloCaja_Mongo::mdlCrearCaja: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEditarCaja($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $update = [
                '$set' => [
                    'numero_caja' => $datos['numero_caja'],
                    'nombre' => $datos['nombre'],
                    'activo' => (int)$datos['activo'],
                    'fecha_modifica' => new \MongoDB\BSON\UTCDateTime(strtotime($datos['fecha_modifica']) * 1000)
                ]
            ];

            $resultado = $coleccion->updateOne(['_id' => new ObjectId($datos['id'])], $update);
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloCaja_Mongo::mdlEditarCaja: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlEliminarCaja($tabla, $id)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $resultado = $coleccion->deleteOne(['_id' => new ObjectId($id)]);
            return ($resultado->getDeletedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloCaja_Mongo::mdlEliminarCaja: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlAperturaCaja($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $doc = [
                'id_caja' => $datos['id_caja'], // ID relacional o string
                'id_usuario' => $datos['id_usuario'],
                'monto_inicial' => (float)$datos['monto_inicial'],
                'fecha_apertura' => new \MongoDB\BSON\UTCDateTime(strtotime($datos['fecha_apertura']) * 1000),
                'estado' => 1 // Abierto
            ];

            $resultado = $coleccion->insertOne($doc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloCaja_Mongo::mdlAperturaCaja: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlSumaCampoPorFiltro($coleccionName, $filtros, $campo = 'total')
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($coleccionName);

        try {
            $pipeline = [
                ['$match' => $filtros],
                ['$group' => [
                    '_id' => null,
                    'total' => ['$sum' => '$' . $campo]
                ]]
            ];

            $resultado = $coleccion->aggregate($pipeline)->toArray();
            return ['total' => (!empty($resultado)) ? ((array)$resultado[0])['total'] : 0];
        } catch (Exception $e) {
            error_log("Error en ModeloCaja_Mongo::mdlSumaCampoPorFiltro ($coleccionName): " . $e->getMessage());
            return ['total' => 0];
        }
    }

    public static function mdlContarRegistrosPorFiltro($coleccionName, $filtros)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($coleccionName);

        try {
            $count = $coleccion->countDocuments($filtros);
            return [0 => $count]; // Formato compatible con fetch() de SQL COUNT
        } catch (Exception $e) {
            error_log("Error en ModeloCaja_Mongo::mdlContarRegistrosPorFiltro ($coleccionName): " . $e->getMessage());
            return [0 => 0];
        }
    }

    public static function mdlCierreCaja($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            $update = [
                '$set' => [
                    'fecha_cierre' => new \MongoDB\BSON\UTCDateTime(strtotime($datos['fecha_cierre']) * 1000),
                    'monto_final' => (float)$datos['monto_final'],
                    'total_ventas' => (int)$datos['total_ventas'],
                    'egresos' => (float)$datos['egresos'],
                    'gastos' => (float)$datos['gastos'],
                    'estado' => (int)$datos['estado']
                ]
            ];

            $resultado = $coleccion->updateOne(['_id' => new ObjectId($datos['id'])], $update);
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloCaja_Mongo::mdlCierreCaja: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlActualizarAtributoCierre($coleccionName, $filtro, $atributo = 'apertura')
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($coleccionName);

        try {
            $coleccion->updateMany($filtro, ['$set' => [$atributo => '0']]);
            return 'ok';
        } catch (Exception $e) {
            error_log("Error en ModeloCaja_Mongo::mdlActualizarAtributoCierre ($coleccionName): " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlListarArqueoCajasPaginated($offset, $per_page, $id_sucursal, $fechaini, $fechafin, $searchR)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('arqueo_cajas');

        $filtro = [];
        // Arqueo de cajas suele estar ligado a un usuario y caja, filtrado por fecha
        if ($fechaini && $fechafin) {
            $filtro['fecha_apertura'] = ['$gte' => new \MongoDB\BSON\UTCDateTime(strtotime("$fechaini 00:00:00") * 1000), 
                                         '$lte' => new \MongoDB\BSON\UTCDateTime(strtotime("$fechafin 23:59:59") * 1000)];
        }

        $pipeline = [];
        $pipeline[] = ['$match' => $filtro];
        $pipeline[] = ['$lookup' => [
            'from' => 'cajas',
            'localField' => 'id_caja',
            'foreignField' => 'id',
            'as' => 'caja'
        ]];
        $pipeline[] = ['$unwind' => [
            'path' => '$caja',
            'preserveNullAndEmptyArrays' => true
        ]];

        if ($searchR) {
            $pipeline[] = ['$match' => [
                '$or' => [
                    ['caja.nombre' => ['$regex' => $searchR, '$options' => 'i']],
                    ['caja.numero_caja' => ['$regex' => $searchR, '$options' => 'i']]
                ]
            ]];
        }

        $pipeline[] = ['$sort' => ['fecha_apertura' => -1, '_id' => -1]];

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
            $row['idarc'] = (string)$doc['_id'];
            $row['nombre'] = $doc['caja']['nombre'] ?? 'N/A';
            $row['numero_caja'] = $doc['caja']['numero_caja'] ?? 'N/A';
            
            // Convertir fechas para compatibilidad SQL
            if (isset($doc['fecha_apertura'])) $row['fecha_apertura'] = $doc['fecha_apertura']->toDateTime()->format('Y-m-d H:i:s');
            if (isset($doc['fecha_cierre'])) $row['fecha_cierre'] = $doc['fecha_cierre']->toDateTime()->format('Y-m-d H:i:s');
            
            $resultados[] = $row;
        }

        return ['total' => $total, 'datos' => $resultados];
    }
}
