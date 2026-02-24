<?php

namespace Controladores;

use Modelos\ModeloCaja;
use Modelos\ModeloCaja_Mongo;
use Conect\Conexion;

date_default_timezone_set('America/Lima');

class ControladorCaja
{

    public static function ctrMostrarCajas($item, $valor)
    {

        $tabla = 'cajas';
        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloCaja_Mongo::mdlMostrarCajas($tabla, $item, $valor);
        } else {
            $respuesta = ModeloCaja::mdlMostrarCajas($tabla, $item, $valor);
        }
        return $respuesta;
    }

    public static function ctrCrearCaja()
    {
        if (empty($_POST['nuevonombre']) || empty($_POST['nuevonumero'])) {
            echo "LLENE TODOS LOS CAMPOS";
            exit;
        }
        $tabla = 'cajas';
        $datos = array(
            'nombre' => strtoupper($_POST['nuevonombre']),
            'numero_caja' => $_POST['nuevonumero'],
        );
        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloCaja_Mongo::mdlCrearCaja($tabla, $datos);
        } else {
            $respuesta = ModeloCaja::mdlCrearCaja($tabla, $datos);
        }

        return $respuesta;
    }
    public static function ctrEditarCaja()
    {
        if (empty($_POST['editarnombre']) || empty($_POST['editarnumero'])) {
            echo "LLENE TODOS LOS CAMPOS";
            exit;
        }
        $tabla = 'cajas';
        $fechamodifica = date("Y-m-d H:i:s");
        $datos = array(
            'id' => $_POST['idCajae'],
            'nombre' => strtoupper($_POST['editarnombre']),
            'numero_caja' => $_POST['editarnumero'],
            'activo' => $_POST['cajaactiva'],
            'fecha_modifica' => $fechamodifica,
        );
        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloCaja_Mongo::mdlEditarCaja($tabla, $datos);
        } else {
            $respuesta = ModeloCaja::mdlEditarCaja($tabla, $datos);
        }

        return $respuesta;
    }

    //ARQUEO DE CAJAS=====================================================
    public static function ctrMostrarArqueoCajas($item, $valor)
    {

        $tabla = 'arqueo_cajas';

        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloCaja_Mongo::mdlMostrarCajas($tabla, $item, $valor);
        } else {
            $respuesta = ModeloCaja::mdlMostrarCajas($tabla, $item, $valor);
        }
        return $respuesta;
    }
    public static function ctrMostrarArqueoCajasid($item, $valor)
    {

        $tabla = 'arqueo_cajas';

        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloCaja_Mongo::mdlMostrarArqueoCajas($tabla, $item, $valor);
        } else {
            $respuesta = ModeloCaja::mdlMostrarArqueoCajas($tabla, $item, $valor);
        }
        return $respuesta;
    }
    public static function ctrAperturaCaja()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_POST['cajaid'])) {
            echo "DEBE ESCOGER UNA CAJA";
            exit;
        }
        if (empty($_POST['montoapertura'])) {
            echo "INGRESE UN MONTO DE APERTURA";
            exit;
        }
        $tabla = 'arqueo_cajas';
        $fechaapertura = date("Y-m-d H:i:s");
        $datos = array(
            'id_caja' => $_POST['cajaid'],
            'id_usuario' => $_SESSION['id'],
            'monto_inicial' => $_POST['montoapertura'],
            'fecha_apertura' => $fechaapertura,
        );
        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloCaja_Mongo::mdlAperturaCaja($tabla, $datos);
        } else {
            $respuesta = ModeloCaja::mdlAperturaCaja($tabla, $datos);
        }

        return $respuesta;
    }

    public static function ctrCierreCaja()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_POST['idCajaCierre'])) {
            echo "ERROR EN CIERRE";
            exit;
        }

        $tabla = 'arqueo_cajas';
        $fechacierre = date("Y-m-d H:i:s");
        $datos = array(
            'id' => $_POST['idCajaCierre'],
            'monto_final' => $_POST['monto_final'],
            'fecha_cierre' => $fechacierre,
            'total_ventas' => $_POST['total_ventas'],
            'egresos' => $_POST['egresos'],
            'gastos' => $_POST['gastos'],
            'estado' => 0,
        );
        
        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloCaja_Mongo::mdlCierreCaja($tabla, $datos);
        } else {
            $respuesta = ModeloCaja::mdlCierreCaja($tabla, $datos);
        }

        $id_usuario = $_POST['idusuariocaja'];
        if ($respuesta == 'ok') {
            if (Conexion::DB_MOTOR == 'mongodb') {
                $filtroVenta = ['codvendedor' => (int)$id_usuario, 'apertura' => 1];
                ModeloCaja_Mongo::mdlActualizarAtributoCierre('ventas', $filtroVenta);
                
                $filtroCompra = ['codvendedor' => (int)$id_usuario, 'apertura' => 1];
                ModeloCaja_Mongo::mdlActualizarAtributoCierre('compras', $filtroCompra);
                
                $filtroGasto = ['id_usuario' => (int)$id_usuario, 'apertura' => 1];
                ModeloCaja_Mongo::mdlActualizarAtributoCierre('gastos', $filtroGasto);
            } else {
                $tabla = 'venta';
                $updatev = ModeloCaja::mdlActualizarVentaCierre($tabla, $id_usuario);
                $tabla = 'compra';
                $updatec = ModeloCaja::mdlActualizarVentaCierre($tabla, $id_usuario);
                $tabla = 'gastos';
                $updatega = ModeloCaja::mdlActualizarGastoCierre($tabla, $id_usuario);
                $tabla = 'nota_credito';
                $updatenc = ModeloCaja::mdlActualizarNotasCierre($tabla, $id_usuario);
                $tabla = 'nota_debito';
                $updatend = ModeloCaja::mdlActualizarNotasCierre($tabla, $id_usuario);
            }
        }
        return $respuesta;
    }
    public function ctrListarArqueoCajas()
    {
        if (Conexion::DB_MOTOR == 'mongodb') {
            echo "<tbody class='body-arqueo-cajas'></tbody>";
        } else {
            $content = ModeloCaja::mdlListarArqueoCajas();
            echo $content;
        }
    }

    public static function ctrTotalVentas($where_sql)
    {
        if (Conexion::DB_MOTOR == 'mongodb') {
            $filtros = ['apertura' => 1];
            if (preg_match('/codvendedor\s*=\s*(\d+)/', $where_sql, $matches)) {
                $filtros['codvendedor'] = (int)$matches[1];
            }
            return ModeloCaja_Mongo::mdlSumaCampoPorFiltro('ventas', $filtros, 'total');
        } else {
            $tabla = 'venta';
            $respuesta = ModeloCaja::mdlTotalVentas($tabla, $where_sql);
            return $respuesta;
        }
    }

    public static function ctrTotalRegistrosVentas($where_sql)
    {
        if (Conexion::DB_MOTOR == 'mongodb') {
            $filtros = ['apertura' => 1];
            if (preg_match('/codvendedor\s*=\s*(\d+)/', $where_sql, $matches)) {
                $filtros['codvendedor'] = (int)$matches[1];
            }
            return ModeloCaja_Mongo::mdlContarRegistrosPorFiltro('ventas', $filtros);
        } else {
            $tabla = 'venta';
            $respuesta = ModeloCaja::mdlTotalRegistrosVentas($tabla, $where_sql);
            return $respuesta;
        }
    }
    public static function ctrTotalNotas($tabla, $where_sql)
    {
        if (Conexion::DB_MOTOR == 'mongodb') {
            $filtros = ['apertura' => 1];
            // Para notas se usa id_usuario segun legacy
            if (preg_match('/id_usuario\s*=\s*(\d+)/', $where_sql, $matches)) {
                $filtros['id_usuario'] = (int)$matches[1];
            }
            return ModeloCaja_Mongo::mdlSumaCampoPorFiltro('ventas', $filtros, 'total');
        } else {
            $respuesta = ModeloCaja::mdlTotalNotas($tabla, $where_sql);
            return $respuesta;
        }
    }


    public static function ctrTotalCompras($where_sql)
    {
        if (Conexion::DB_MOTOR == 'mongodb') {
            $filtros = ['apertura' => 1];
            if (preg_match('/codvendedor\s*=\s*(\d+)/', $where_sql, $matches)) {
                $filtros['codvendedor'] = (int)$matches[1];
            }
            return ModeloCaja_Mongo::mdlSumaCampoPorFiltro('compras', $filtros, 'total');
        } else {
            $tabla = 'compra';
            $respuesta = ModeloCaja::mdlTotalCompras($tabla, $where_sql);
            return $respuesta;
        }
    }
    public static function ctrTotalGastos($where_sql)
    {
        if (Conexion::DB_MOTOR == 'mongodb') {
            $filtros = ['apertura' => 1];
            if (preg_match('/id_usuario\s*=\s*(\d+)/', $where_sql, $matches)) {
                $filtros['id_usuario'] = (int)$matches[1];
            }
            return ModeloCaja_Mongo::mdlSumaCampoPorFiltro('gastos', $filtros, 'monto');
        } else {
            $tabla = 'gastos';
            $respuesta = ModeloCaja::mdlTotalGastos($tabla, $where_sql);
            return $respuesta;
        }
    }

    // public static function ctrActualizarVentaCierre($tabla, $datos)
    // {
    //     $respuesta = ModeloCaja::mdlActualizarVentaCierre($tabla, $datos);
    //     return $respuesta;
    // }

    public static function ctrMostrarArqueoCajasDatos($offset, $per_page, $id_sucursal = null, $fechaini = null, $fechafin = null, $searchR = null)
    {
        return ModeloCaja_Mongo::mdlListarArqueoCajasPaginated($offset, $per_page, $id_sucursal, $fechaini, $fechafin, $searchR);
    }
}
