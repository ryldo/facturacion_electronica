<?php

namespace Controladores;

use Modelos\ModeloSucursal;
use Modelos\ModeloSucursal_Mongo;
use Conect\Conexion;
use api\ApiFacturacion;

class ControladorSucursal
{


    public static function ctrSucursalPrincipal($item, $valor)
    {
        $tabla = "sucursales";

        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloSucursal_Mongo::mdlMostrarSucursal($tabla, $item, $valor);
        } else {
            $respuesta = ModeloSucursal::mdlMostrarSucursal($tabla, $item, $valor);
        }
        return $respuesta;
    }

    public static function ctrMostrarSucursalTotal($item, $valor)
    {
        $tabla = "sucursales";

        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloSucursal_Mongo::mdlMostrarSucursal($tabla, $item, $valor);
        } else {
            $respuesta = ModeloSucursal::mdlMostrarSucursalTotal($tabla, $item, $valor);
        }
        return $respuesta;
    }

    public static function ctrMostrarSerie($item, $valor)
    {
        $tabla = "serie";

        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloSucursal_Mongo::mdlMostrarSucursal($tabla, $item, $valor);
        } else {
            $respuesta = ModeloSucursal::mdlMostrarSucursalSerie($tabla, $item, $valor);
        }
        return $respuesta;
    }
    public static function ctrSucursal()
    {
        $tabla = "sucursales";
        $item = 'id';
        $valor = $_SESSION['id_sucursal'] ?? null;
        $respuesta = null;

        if ($valor) {
            if (Conexion::DB_MOTOR == 'mongodb') {
                try {
                    $respuesta = ModeloSucursal_Mongo::mdlMostrarSucursal($tabla, $item, $valor);
                } catch (\Exception $e) {
                    $respuesta = null;
                }
            } else {
                $respuesta = ModeloSucursal::mdlMostrarSucursalTotal($tabla, $item, $valor);
            }
        }

        if (!$respuesta || !is_array($respuesta)) {
            return [
                'id' => 0,
                'nombre' => '',
                'direccion' => '',
                'ubigeo' => '',
                'telefono' => '',
                'activo' => 'n'
            ];
        }
        return $respuesta;
    }
    public static function ctrSucursalConexion($item, $valor)
    {
        $tabla = "sucursales";
        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloSucursal_Mongo::mdlMostrarSucursal($tabla, $item, $valor);
        } else {
            $respuesta = ModeloSucursal::mdlMostrarSucursal($tabla, $item, $valor);
        }
        return $respuesta;
    }


    public static function ctrCrearSucursal($datos)
    {
        $tabla = 'sucursales';
        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloSucursal_Mongo::mdlCrearSucursal($tabla, $datos);
        } else {
            $respuesta = ModeloSucursal::mdlCrearSucursal($tabla, $datos);
        }
        return ($respuesta == 'ok' || (is_array($respuesta) && $respuesta[0] == 'ok')) ? 'ok' : 'error';
    }
    public static function ctrCrearSerie($datos)
    {
        if (Conexion::DB_MOTOR == 'mongodb') {
            $id_sucursal = ModeloSucursal_Mongo::mdlObtenerUltimaSucursalId();
            $idsucursal = $id_sucursal['id'];
            $tabla = 'serie';
            ModeloSucursal_Mongo::mdlCrearSerieSucursal($tabla, $idsucursal, $datos);
        } else {
            $id_sucursal = ModeloSucursal::mdlObtenerUltimaSucursalId();
            $idsucursal = $id_sucursal['id'];
            $tabla = 'serie';
            ModeloSucursal::mdlCrearSerieSucursal($tabla, $idsucursal, $datos);
        }
    }

    public static function ctrEditarSucursal($datos)
    {
        $tabla = 'sucursales';
        $valor = '0000';
        if (Conexion::DB_MOTOR == 'mongodb') {
            ModeloSucursal_Mongo::mdlEditarSucursal($tabla, $valor, $datos);
        } else {
            ModeloSucursal::mdlEditarSucursal($tabla, $valor, $datos);
        }
    }

    public static function ctrEditarSucursales($datos)
    {
        $tabla = 'sucursales';
        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloSucursal_Mongo::mdlEditarSucursales($tabla, $datos);
        } else {
            $respuesta = ModeloSucursal::mdlEditarSucursales($tabla, $datos);
        }
        return $respuesta;
    }

    public static function ctrActivarSucursal($datos)
    {
        $tabla = 'sucursales';
        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloSucursal_Mongo::mdlActivarSucursales($tabla, $datos);
        } else {
            $respuesta = ModeloSucursal::mdlActivarSucursales($tabla, $datos);
        }
        return $respuesta;
    }
}
