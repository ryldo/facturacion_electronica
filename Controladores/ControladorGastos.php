<?php

namespace Controladores;

use Modelos\ModeloGastos;
use Modelos\ModeloGastos_Mongo;
use Conect\Conexion;
use Controladores\ControladorCaja;
date_default_timezone_set('America/Lima');
class ControladorGastos
{

    public static function ctrMostrarGastos($item, $valor)
    {

        $tabla = 'gastos';
        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloGastos_Mongo::mdlMostrarGastos($tabla, $item, $valor);
        } else {
            $respuesta = ModeloGastos::mdlMostrarGastos($tabla, $item, $valor);
        }
        return $respuesta;
    }


    public static function ctrCrearGastos()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $item = 'id_usuario';
        $valor = $_SESSION['id'];
        $arqueocajas = ControladorCaja::ctrMostrarArqueoCajasid($item, $valor);
        if ($arqueocajas) {
            $valorapertura = 1;
        } else {
            $valorapertura = 0;
        }
        if (empty($_POST['montogasto']) || empty($_POST['descripciongasto'])) {
            echo "LLENE TODOS LOS CAMPOS";
            exit;
        }
        $tabla = 'gastos';

        $datos = array(
            'descripcion' => strtoupper($_POST['descripciongasto']),
            'monto' => $_POST['montogasto'],
            'fecha' => date('Y-m-d H:i:s'),
            'apertura' => $valorapertura,
            'id_usuario' => $_SESSION['id'],
        );
        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloGastos_Mongo::mdlCrearGasto($tabla, $datos);
        } else {
            $respuesta = ModeloGastos::mdlCrearGasto($tabla, $datos);
        }

        return $respuesta;
    }
    public static function ctrEditarGastos()
    {
        if (empty($_POST['editardescripcion']) || empty($_POST['editarmonto'])) {
            echo "LLENE TODOS LOS CAMPOS";
            exit;
        }
        $tabla = 'gastos';
        $datos = array(
            'id' => $_POST['idGastoe'],
            'descripcion' => strtoupper($_POST['editardescripcion']),
            'monto' => $_POST['editarmonto'],
        );
        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloGastos_Mongo::mdlEditarGastos($tabla, $datos);
        } else {
            // El modelo SQL tiene errores de copy-paste, pero respetamos la llamada si el usuario lo arregla en SQL.
            $respuesta = ModeloGastos::mdlEditarGastos($tabla, $datos);
        }

        return $respuesta;
    }

public static function ctrMostrarEliminarGasto($valor){

    $tabla = 'gastos';
    if (Conexion::DB_MOTOR == 'mongodb') {
        $respuesta = ModeloGastos_Mongo::mdlEliminarGasto($tabla, $valor);
    } else {
        $respuesta = ModeloGastos::mdlEliminarGasto($tabla, $valor);
    }
    return $respuesta;
}



    public  function ctrListarGastos()
    {

        $content = ModeloGastos::mdlListarGastos();
        echo $content;
    }
}
