<?php
namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloGuiaRemision_Mongo
{
    // Método genérico de buscar/listar en cualquier colección
    public static function mdlMostrar($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            if ($item != null) {
                $condicion = ($item == 'id') ? ['_id' => new ObjectId($valor)] : [$item => $valor];
                $resultado = $coleccion->findOne($condicion);
                if ($resultado && !isset($resultado['id'])) $resultado['id'] = (string)$resultado['_id'];
                return $resultado;
            }
            $cursor = $coleccion->find([], ['sort' => ['_id' => -1]]);
            $resultados = [];
            foreach ($cursor as $doc) { if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id']; $resultados[] = $doc; }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error ModeloGuiaRemision_Mongo::mdlMostrar[$tabla]: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlMostrarDetalles($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        try {
            if ($item == "id_guia" || $item == "id") {
                $doc = $db->selectCollection('guia')->findOne(['_id' => new ObjectId($valor)]);
                return $doc ? (array)$doc['detalles'] : [];
            }
            return [];
        } catch (Exception $e) {
            error_log("Error ModeloGuiaRemision_Mongo::mdlMostrarDetalles: " . $e->getMessage());
            return [];
        }
    }

    // Ubigeo: están en colección 'ubigeo_distrito' / 'ubigeo_provincia' / 'ubigeo_departamento'
    public static function mdlMostrarUbigeo($item, $valor)
    {
        $db = ConexionMongo::conectar();
        try {
            // Busca en las tres colecciones de ubigeo
            $colecciones = ['ubigeo_distrito', 'ubigeo_provincia', 'ubigeo_departamento'];
            foreach ($colecciones as $col) {
                if ($item != null) {
                    $resultado = $db->selectCollection($col)->findOne([$item => $valor]);
                    if ($resultado) {
                        $resultado['id'] = (string)$resultado['_id'];
                        return $resultado;
                    }
                } else {
                    $cursor = $db->selectCollection('ubigeo_distrito')->find([], ['limit' => 100]);
                    $resultados = [];
                    foreach ($cursor as $doc) { if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id']; $resultados[] = $doc; }
                    return $resultados;
                }
            }
            return null;
        } catch (Exception $e) {
            error_log("Error ModeloGuiaRemision_Mongo::mdlMostrarUbigeo: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlMostrarUbigeoSolo($item, $valor)
    {
        return self::mdlMostrarUbigeo($item, $valor);
    }

    public static function mdlBuscarSerieCorrelativo($tabla, $valor, $idsucursal)
    {
        $db = ConexionMongo::conectar();
        try {
            $filtro = ['serie' => ['$regex' => $valor, '$options' => 'i']];
            if ($idsucursal) $filtro['id_sucursal'] = (int)$idsucursal;
            $cursor = $db->selectCollection('guia')->find($filtro, ['sort' => ['_id' => -1], 'limit' => 10]);
            $resultados = [];
            foreach ($cursor as $doc) { if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id']; $resultados[] = $doc; }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error ModeloGuiaRemision_Mongo::mdlBuscarSerieCorrelativo: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlMostrarDetallesProductosGuia($item, $valor)
    {
        $db = ConexionMongo::conectar();
        try {
            $filtro = ($item == 'id') ? ['_id' => new ObjectId($valor)] : [$item => $valor];
            $doc = $db->selectCollection('guia')->findOne($filtro);
            return $doc ? (array)($doc['detalles'] ?? []) : [];
        } catch (Exception $e) {
            error_log("Error ModeloGuiaRemision_Mongo::mdlMostrarDetallesProductosGuia: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlDesactivarRetorno($tabla, $datos)
    {
        $db = ConexionMongo::conectar();
        try {
            $resultado = $db->selectCollection('guia')->updateOne(
                ['_id' => new ObjectId($datos['id'])],
                ['$set' => ['retorno' => 'n']]
            );
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error ModeloGuiaRemision_Mongo::mdlDesactivarRetorno: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlActualizarcdr($idGuia, $codigosSunat)
    {
        $db = ConexionMongo::conectar();
        try {
            $update = ['$set' => [
                'feestado'       => $codigosSunat['feestado'],
                'fecodigoerror'  => $codigosSunat['fecodigoerror'],
                'femensajesunat' => $codigosSunat['femensajesunat']
            ]];
            $resultado = $db->selectCollection('guia')->updateOne(
                ['_id' => new ObjectId($idGuia)],
                $update
            );
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error ModeloGuiaRemision_Mongo::mdlActualizarcdr: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlGuardarGuia($id_sucursal, $datosGuia, $codigosSunat, $ticket, $detalles)
    {
        $db = ConexionMongo::conectar();
        try {
            $doc = [
                'id_sucursal'      => (int)$id_sucursal,
                'id_cliente'       => (int)($datosGuia['id_cliente'] ?? 0),
                'cli_tipodoc'      => $datosGuia['destinatario']['tipoDoc'] ?? '',
                'tipodoc'          => $datosGuia['guia']['tipoDoc'] ?? '',
                'serie'            => $datosGuia['guia']['serie'] ?? '',
                'correlativo'      => (int)($datosGuia['guia']['correlativo'] ?? 0),
                'fecha_emision'    => $datosGuia['guia']['fechaEmision'] ?? date('Y-m-d'),
                'hora'             => $datosGuia['guia']['horaEmision'] ?? '',
                'comp_ref'         => $datosGuia['comp_ref'] ?? '',
                'baja_numdoc'      => $datosGuia['docBaja']['nroDoc'] ?? '',
                'rel_numdoc'       => $datosGuia['relDoc']['nroDoc'] ?? '',
                'cod_traslado'     => $datosGuia['datosEnvio']['codTraslado'] ?? '',
                'pesoTotal'        => (float)($datosGuia['datosEnvio']['pesoTotal'] ?? 0),
                'modTraslado'      => $datosGuia['datosEnvio']['modTraslado'] ?? '',
                'fechaTraslado'    => $datosGuia['datosEnvio']['fechaTraslado'] ?? '',
                'transp_numDoc'    => $datosGuia['transportista']['numDoc'] ?? '',
                'ubigeoPartida'    => $datosGuia['partida']['ubigeo'] ?? '',
                'direccionPartida' => $datosGuia['partida']['direccion'] ?? '',
                'ubigeoLlegada'    => $datosGuia['llegada']['ubigeo'] ?? '',
                'direccionLlegada' => $datosGuia['llegada']['direccion'] ?? '',
                'feestado'         => $codigosSunat['feestado'] ?? '',
                'fecodigoerror'    => $codigosSunat['fecodigoerror'] ?? '',
                'femensajesunat'   => $codigosSunat['femensajesunat'] ?? '',
                'ticket'           => $ticket,
                'detalles'         => $detalles,
                'retorno'          => 'n',
                'fechahora'        => new \MongoDB\BSON\UTCDateTime()
            ];
            $resultado = $db->selectCollection('guia')->insertOne($doc);
            return ($resultado->getInsertedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error ModeloGuiaRemision_Mongo::mdlGuardarGuia: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlObtenerUltimoComprobanteIdGuia()
    {
        $db = ConexionMongo::conectar();
        try {
            $resultado = $db->selectCollection('guia')->findOne([], ['sort' => ['_id' => -1]]);
            if ($resultado && !isset($resultado['id'])) $resultado['id'] = (string)$resultado['_id'];
            return $resultado;
        } catch (Exception $e) {
            error_log("Error ModeloGuiaRemision_Mongo::mdlObtenerUltimoComprobanteIdGuia: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlListarGuiasPaginated($offset, $per_page, $fechaini, $fechafin, $search)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('guia');

        $filtro = [];
        if ($fechaini && $fechafin) {
            $filtro['fecha_emision'] = ['$gte' => $fechaini, '$lte' => $fechafin];
        }

        $pipeline = [];
        $pipeline[] = ['$match' => $filtro];
        
        // Lookup Cliente
        $pipeline[] = ['$lookup' => [
            'from' => 'clientes',
            'localField' => 'id_cliente',
            'foreignField' => 'id',
            'as' => 'cliente'
        ]];
        $pipeline[] = ['$unwind' => [
            'path' => '$cliente',
            'preserveNullAndEmptyArrays' => true
        ]];

        if ($search) {
            $pipeline[] = ['$match' => [
                '$or' => [
                    ['serie' => ['$regex' => $search, '$options' => 'i']],
                    ['correlativo' => ['$regex' => $search, '$options' => 'i']],
                    ['cliente.nombre' => ['$regex' => $search, '$options' => 'i']],
                    ['cliente.razon_social' => ['$regex' => $search, '$options' => 'i']],
                    ['cliente.ruc' => ['$regex' => $search, '$options' => 'i']]
                ]
            ]];
        }

        $pipeline[] = ['$sort' => ['fecha_emision' => -1, '_id' => -1]];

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
            $row['id'] = (string)$doc['_id'];
            $row['nombrexml'] = $doc['nombrexml'] ?? ($doc['serie'].'-'.$doc['correlativo'].'.XML');
            $row['xmlbase64'] = $doc['xmlbase64'] ?? '';
            $resultados[] = $row;
        }

        return ['total' => $total, 'datos' => $resultados];
    }

    public static function mdlListarGuiasRetornoPaginated($offset, $per_page, $fechaini, $fechafin, $search)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('guia');

        $filtro = ['retorno' => 's'];
        if ($fechaini && $fechafin) {
            $filtro['fecha_emision'] = ['$gte' => $fechaini, '$lte' => $fechafin];
        }

        $pipeline = [];
        $pipeline[] = ['$match' => $filtro];
        
        // Lookup Cliente
        $pipeline[] = ['$lookup' => [
            'from' => 'clientes',
            'localField' => 'id_cliente',
            'foreignField' => 'id',
            'as' => 'cliente'
        ]];
        $pipeline[] = ['$unwind' => [
            'path' => '$cliente',
            'preserveNullAndEmptyArrays' => true
        ]];

        if ($search) {
            $pipeline[] = ['$match' => [
                '$or' => [
                    ['serie' => ['$regex' => $search, '$options' => 'i']],
                    ['correlativo' => ['$regex' => $search, '$options' => 'i']],
                    ['cliente.nombre' => ['$regex' => $search, '$options' => 'i']],
                    ['cliente.razon_social' => ['$regex' => $search, '$options' => 'i']],
                    ['cliente.ruc' => ['$regex' => $search, '$options' => 'i']]
                ]
            ]];
        }

        $pipeline[] = ['$sort' => ['fecha_emision' => -1, '_id' => -1]];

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
            $row['id'] = (string)$doc['_id'];
            $resultados[] = $row;
        }

        return ['total' => $total, 'datos' => $resultados];
    }
}
