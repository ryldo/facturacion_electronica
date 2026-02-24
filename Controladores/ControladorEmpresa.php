<?php

namespace Controladores;

use Modelos\ModeloEmpresa;
use Modelos\ModeloEmpresa_Mongo;
use Conect\Conexion;
use Controladores\ControladorSucursal;
use api\ApiFacturacion;


class ControladorEmpresa
{


    public static function ctrEmisorPrincipal($item, $valor)
    {
        $tabla = "emisor";

        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloEmpresa_Mongo::mdlMostrarEmisor($tabla, $item, $valor);
        } else {
            $respuesta = ModeloEmpresa::mdlMostrarEmisor($tabla, $item, $valor);
        }
        return $respuesta;
    }
    public static function ctrEmisor()
    {
        $tabla = "emisor";
        $respuesta = null;
        if (Conexion::DB_MOTOR == 'mongodb') {
            // En MongoDB el emisor se busca directamente por rol 'principal'
            $respuesta = ModeloEmpresa_Mongo::mdlMostrarEmisor($tabla, 'rol', 'principal');
            // Si no tiene rol definido, traer el primero disponible
            if (!$respuesta) {
                $respuesta = ModeloEmpresa_Mongo::mdlMostrarEmisor($tabla, null, null);
            }
        } else {
            $sucursal = ControladorSucursal::ctrSucursal();
            $item = 'id';
            $valor = (isset($sucursal['id_empresa'])) ? $sucursal['id_empresa'] : null;
            $respuesta = ModeloEmpresa::mdlMostrarEmisor($tabla, $item, $valor);
        }

        if (!$respuesta || !is_array($respuesta)) {
            return [
                'id' => 0,
                'ruc' => '',
                'razon_social' => '',
                'afectoigv' => 's',
                'igv' => 18,
                'modo' => 'beta',
                'claveapi' => '',
                'logo' => ''
            ];
        }
        return $respuesta;
    }
    public static function ctrEmisorConexion($item, $valor)
    {
        $tabla = "emisor";
        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloEmpresa_Mongo::mdlMostrarEmisor($tabla, $item, $valor);
        } else {
            $respuesta = ModeloEmpresa::mdlMostrarEmisor($tabla, $item, $valor);
        }
        return $respuesta;
    }
    public static function ctrActualizarEmpresa()
    {
        if (isset($_POST["ruc"])) {
            $directorio = "api/certificado/";

            $nombre_cerificado = $_FILES['certificado']['name'];

            move_uploaded_file($_FILES['certificado']['tmp_name'], $directorio . "/" . $nombre_cerificado);

            if ($_POST['logoBD'] != "") {
                $logo = $_POST['logoBD'];
            } else {
                $logo = "";
            }
            if (empty($nombre_cerificado)) {
                $nombre_cerificado = $_POST['certificadobd'];
            }
            if ($_POST["claveapi"] != "" && strlen($_POST["claveapi"]) > 18) {
                $claveapi = trim($_POST["claveapi"]);
            } else {
                $emisor = ControladorEmpresa::ctrEmisor();
                $claveapi = $emisor['claveapi'];
            }
            $datos = array(
                "id" => $_POST["id_sucursal"],
                "ruc" => $_POST["ruc"],
                "razon_social" => $_POST["razon_sociale"],
                "nombre_comercial" => $_POST["nombre_comercial"],
                "direccion" => $_POST["direccione"],
                "telefono" => $_POST["telefono"],
                "pais" => $_POST["pais"],
                "departamento" => $_POST["departamento"],
                "provincia" => $_POST["provincia"],
                "distrito" => $_POST["distrito"],
                "ubigeo" => $_POST["ubigeoe"],
                "usuario_sol" => trim($_POST["usuario_sol"]),
                "clave_sol" => trim($_POST["clave_sol"]),
                "clave_certificado" => trim($_POST["clave_certificado"]),
                "certificado" => $nombre_cerificado,
                "afectoigv" => $_POST["afectoigv"],
                "correo_ventas" => trim($_POST["correo_ventas"]),
                "correo_soporte" => trim($_POST["correo_soporte"]),
                "servidor" => trim($_POST["servidor"]),
                "contrasena" => trim($_POST["contrasena"]),
                "puerto" => $_POST["puerto"],
                "seguridad" => $_POST["seguridad"],
                "tipo_envio" => $_POST["tipo_envio"],
                "logo" => $logo,
                "igv" => $_POST["igvp"],
                "client_id" => trim($_POST["client_id"]),
                "secret_id" => trim($_POST["secret_id"]),
                'conexion' => $_POST["rseguridad"],
                'clavePublica' => trim($_POST["clavePublica"]),
                'clavePrivada' => trim($_POST["clavePrivada"]),
                'claveapi' => $claveapi,
                'caja' => $_POST["caja"],
                'ipimpresora' => trim($_POST["ipimpresora"]),
                'nombreimpresora' => trim($_POST["nombreimpresora"]),
                'tipoimpresion' => trim($_POST["tipoimpresion"]),
                'rol' => $_POST['rol_empresa'],
            );

            $tabla = 'emisor';
            if (Conexion::DB_MOTOR == 'mongodb') {
                $respuesta = ModeloEmpresa_Mongo::mdlActualizarDatosEmpresa($datos);
            } else {
                $respuesta = ModeloEmpresa::mdlActualizarDatosEmpresa($datos);
            }
            if ($respuesta == 'ok') {

                $actualizarSucursal = ControladorSucursal::ctrEditarSucursal($datos);
                echo "<script>
                    Swal.fire({
                        title: '¡Datos de la empresa han sido actualizados corréctamente!',
                        text: '...',
                        icon: 'success',
                        showCancelButton: false,
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Cerrar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                        window.location = 'empresa';
                        }
                    })</script>";
            } else {
            }
        }
    }
    public static function ctrActualizarModoProduccion($datos)
    {
        $tabla = "empresa";
        $item = 'id';
        $valor = $datos['id'];
        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloEmpresa_Mongo::mdlActualizarModoProduccion($item, $valor, $datos);
        } else {
            $respuesta = ModeloEmpresa::mdlActualizarModoProduccion($item, $valor, $datos);
        }
        return $respuesta;
    }

    public static function ctrModoProduccion()
    {
        $tabla = "emisor";
        $item = "id";
        $valor = $_SESSION['id_sucursal'];
        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloEmpresa_Mongo::mdlMostrarEmisor($tabla, $item, $valor);
        } else {
            $respuesta = ModeloEmpresa::mdlMostrarEmisor($tabla, $item, $valor);
        }
        return $respuesta['modo'] ?? 'beta';
    }
    public static function ctrConsultarComprobante($comprobante)
    {

        $emisor = ControladorEmpresa::ctrEmisor();
        $objapi = new ApiFacturacion();
        $objapi->consultarComprobante($emisor, $comprobante);
        return $objapi;
    }


    // BUSCAR RUC SUNAT=========================
    public static function ctrBuscarRucEmpresa($ruc)
    {
        function test_input($data)
        {
            $data = trim($data);
            $data = stripslashes($data);
            $data = htmlspecialchars($data);
            return $data;
        }

        $numDoc = test_input($ruc);
        $emisor = ControladorEmpresa::ctrEmisor();
        $token =  $emisor['claveapi'];

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://api.apifacturacion.com/ruc/' . $numDoc,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS  => array('token' => $token),
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_CAINFO => dirname(__FILE__) . "/../api/cacert.pem" //Comentar si sube a un hosting 
            //para ejecutar los procesos de forma local en windows
            //enlace de descarga del cacert.pem https://curl.haxx.se/docs/caextract.html
        ));

        $response = curl_exec($curl);

        curl_close($curl);

        $empresa = json_decode($response);
        // var_dump($empresa);
        if (isset($empresa->ruc)) {
            $datos = array(
                "ruc" => $empresa->ruc,
                "razon_social" => $empresa->razon_social,
                "estado" => $empresa->estado,
                "condicion" => $empresa->condicion,
                "direccion" => $empresa->direccion,
                "ubigeo" => $empresa->ubigeo,
                "departamento" => $empresa->departamento,
                "provincia" => $empresa->provincia,
                "distrito" => $empresa->distrito,
                "token" => $empresa->token

            );

            echo json_encode($datos, JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode('error');
        }
    }

    public static function ctrCambiarLogo($datos)
    {
        if (Conexion::DB_MOTOR == 'mongodb') {
            $resultado = ModeloEmpresa_Mongo::mdlCambiarLogo($datos);
        } else {
            $resultado = ModeloEmpresa::mdlCambiarLogo($datos);
        }
        return $resultado;
    }
    public static function ctrEliminarLogo($datos)
    {
        if (Conexion::DB_MOTOR == 'mongodb') {
            $resultado = ModeloEmpresa_Mongo::mdlCambiarLogo($datos);
        } else {
            $resultado = ModeloEmpresa::mdlCambiarLogo($datos);
        }
        return $resultado;
    }

    public static function ctrCambiarPlantilla($datos)
    {
        if (Conexion::DB_MOTOR == 'mongodb') {
            $resultado = ModeloEmpresa_Mongo::mdlCambiarPlantilla($datos);
        } else {
            $resultado = ModeloEmpresa::mdlCambiarPlantilla($datos);
        }
        return $resultado;
    }

    public static function ctrBienesServiciosSelva($item, $valor, $itembs, $valorbs)
    {
        if (Conexion::DB_MOTOR == 'mongodb') {
            $resultado = ModeloEmpresa_Mongo::mdlActualizarBienesServiciosSelva($item, $valor, $itembs, $valorbs);
        } else {
            $resultado = ModeloEmpresa::mdlActualizarBienesServiciosSelva($item, $valor, $itembs, $valorbs);
        }
        return $resultado;
    }

    // PASAR A MODO PRODUCCIÓN EL SISTEMA
    public static function ctrProduccion()
    {
        if (Conexion::DB_MOTOR == 'mongodb') {
            // En MongoDB no aplica modo producción de la misma manera
            // Se gestiona mediante el campo 'modo' en la colección emisor
            echo 'ok';
        } else {
            $resultado = ModeloEmpresa::mdlProduccion();
            echo $resultado;
            $tablas = ModeloEmpresa::mdlProduccionTablas();
        }
    }

    public $igv_uno;
    public $igv_dos;
    public  function ctrEmisorIgv()
    {

        $emisor = ControladorEmpresa::ctrEmisor();

        $this->igv_uno = ($emisor['igv'] / 100) + 1;
        $this->igv_dos = round($emisor['igv'] / 100, 2);
    }

    public static function ctrCambiarSeguridad()
    {
        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloEmpresa_Mongo::mdlCambiarSeguridad();
        } else {
            $respuesta = ModeloEmpresa::mdlCambiarSeguridad();
        }
        return $respuesta;
    }

    public static function ctrRoles($item, $valor)
    {
        $tabla = 'roles';
        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloEmpresa_Mongo::mdlMostrarRoles($tabla, $item, $valor);
        } else {
            $respuesta = ModeloEmpresa::mdlMostrarRoles($tabla, $item, $valor);
        }
        return $respuesta;
    }
    public static function ctrAccesos($item, $valor)
    {
        $tabla = 'rol_acceso';
        if (Conexion::DB_MOTOR == 'mongodb') {
            $respuesta = ModeloEmpresa_Mongo::mdlMostrarAccesos($tabla, $item, $valor);
        } else {
            $respuesta = ModeloEmpresa::mdlMostrarAccesos($tabla, $item, $valor);
        }
        return $respuesta;
    }
}
