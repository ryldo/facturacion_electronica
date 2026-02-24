<?php

namespace Modelos;

use Conect\ConexionMongo;
use MongoDB\BSON\ObjectId;
use Exception;

class ModeloEmpresa_Mongo
{
    public static function mdlMostrarEmisor($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);

        try {
            if ($item != null) {
                $condicion = [$item => $valor];
                $resultado = $coleccion->findOne($condicion);
            } else {
                $resultado = $coleccion->findOne([]);
            }

            if ($resultado && !isset($resultado['id'])) { $resultado['id'] = (string)$resultado['_id']; }
            return $resultado;

        } catch (Exception $e) {
            error_log("Error en ModeloEmpresa_Mongo::mdlMostrarEmisor: " . $e->getMessage());
            return null;
        }
    }

    public static function mdlActualizarDatosEmpresa($datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('emisor');

        try {
            // Buscar el emisor principal (se actualiza el único documento emisor)
            $filtro = ['rol' => 'principal'];
            $update = ['$set' => [
                'ruc'               => $datos['ruc'] ?? '',
                'razon_social'      => $datos['razon_social'] ?? '',
                'nombre_comercial'  => $datos['nombre_comercial'] ?? '',
                'direccion'         => $datos['direccion'] ?? '',
                'telefono'          => $datos['telefono'] ?? '',
                'pais'              => $datos['pais'] ?? '',
                'departamento'      => $datos['departamento'] ?? '',
                'provincia'         => $datos['provincia'] ?? '',
                'distrito'          => $datos['distrito'] ?? '',
                'ubigeo'            => $datos['ubigeo'] ?? '',
                'usuario_sol'       => $datos['usuario_sol'] ?? '',
                'clave_sol'         => $datos['clave_sol'] ?? '',
                'clave_certificado' => $datos['clave_certificado'] ?? '',
                'certificado'       => $datos['certificado'] ?? '',
                'afectoigv'         => $datos['afectoigv'] ?? 's',
                'correo_ventas'     => $datos['correo_ventas'] ?? '',
                'correo_soporte'    => $datos['correo_soporte'] ?? '',
                'servidor'          => $datos['servidor'] ?? '',
                'contrasena'        => $datos['contrasena'] ?? '',
                'puerto'            => $datos['puerto'] ?? '',
                'seguridad'         => $datos['seguridad'] ?? '',
                'tipo_envio'        => $datos['tipo_envio'] ?? '',
                'igv'               => $datos['igv'] ?? '18%',
                'client_id'         => $datos['client_id'] ?? '',
                'secret_id'         => $datos['secret_id'] ?? '',
                'conexion'          => $datos['conexion'] ?? 'n',
                'clavePublica'      => $datos['clavePublica'] ?? '',
                'clavePrivada'      => $datos['clavePrivada'] ?? '',
                'claveapi'          => $datos['claveapi'] ?? '',
                'caja'              => $datos['caja'] ?? 'n',
                'ipimpresora'       => $datos['ipimpresora'] ?? '',
                'nombreimpresora'   => $datos['nombreimpresora'] ?? '',
                'tipoimpresion'     => $datos['tipoimpresion'] ?? '',
            ]];

            if (!empty($datos['logo'])) {
                $update['$set']['logo'] = $datos['logo'];
            }

            $resultado = $coleccion->updateOne($filtro, $update);
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error en ModeloEmpresa_Mongo::mdlActualizarDatosEmpresa: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlCambiarLogo($datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('emisor');
        try {
            $resultado = $coleccion->updateOne(
                ['rol' => 'principal'],
                ['$set' => ['logo' => $datos['logo'] ?? '']]
            );
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error ModeloEmpresa_Mongo::mdlCambiarLogo: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlCambiarPlantilla($datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('emisor');
        try {
            $resultado = $coleccion->updateOne(
                ['rol' => 'principal'],
                ['$set' => ['plantilla' => $datos['plantilla'] ?? '']]
            );
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error ModeloEmpresa_Mongo::mdlCambiarPlantilla: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlCambiarSeguridad()
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('emisor');
        try {
            $resultado = $coleccion->updateOne(
                ['rol' => 'principal'],
                ['$set' => ['conexion' => 'n']]
            );
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error ModeloEmpresa_Mongo::mdlCambiarSeguridad: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlActualizarModoProduccion($item, $valor, $datos)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('emisor');
        try {
            $resultado = $coleccion->updateOne(
                ['rol' => 'principal'],
                ['$set' => ['modo' => $datos['modo'] ?? 'beta']]
            );
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error ModeloEmpresa_Mongo::mdlActualizarModoProduccion: " . $e->getMessage());
            return 'error';
        }
    }

    public static function mdlActualizarBienesServiciosSelva($item, $valor, $itembs, $valorbs)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection('emisor');
        try {
            $resultado = $coleccion->updateOne(
                ['rol' => 'principal'],
                ['$set' => [$itembs => $valorbs]]
            );
            return ($resultado->getModifiedCount() > 0 || $resultado->getMatchedCount() > 0) ? 'ok' : 'error';
        } catch (Exception $e) {
            error_log("Error ModeloEmpresa_Mongo::mdlActualizarBienesServiciosSelva: " . $e->getMessage());
            return 'error';
        }
    }

    /**
     * Roles - Para MongoDB usamos una coleccion "roles" o retornamos datos básicos
     */
    public static function mdlMostrarRoles($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            if ($item != null) {
                $resultado = $coleccion->findOne([$item => $valor]);
                if ($resultado && !isset($resultado['id'])) $resultado['id'] = (string)$resultado['_id'];
                return $resultado;
            } else {
                $cursor = $coleccion->find();
                $resultados = [];
                foreach ($cursor as $doc) {
                    if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                    $resultados[] = $doc;
                }
                return $resultados;
            }
        } catch (Exception $e) {
            error_log("Error ModeloEmpresa_Mongo::mdlMostrarRoles: " . $e->getMessage());
            return [];
        }
    }

    public static function mdlMostrarAccesos($tabla, $item, $valor)
    {
        $db = ConexionMongo::conectar();
        $coleccion = $db->selectCollection($tabla);
        try {
            if ($item != null) {
                $cursor = $coleccion->find([$item => $valor]);
            } else {
                $cursor = $coleccion->find();
            }
            $resultados = [];
            foreach ($cursor as $doc) {
                if (!isset($doc['id'])) $doc['id'] = (string)$doc['_id'];
                $resultados[] = $doc;
            }
            return $resultados;
        } catch (Exception $e) {
            error_log("Error ModeloEmpresa_Mongo::mdlMostrarAccesos: " . $e->getMessage());
            return [];
        }
    }
}
