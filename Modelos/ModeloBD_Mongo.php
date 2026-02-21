<?php

namespace Modelos;

use Conect\ConexionMongo;
use Exception;

/**
 * Clase ModeloBD_Mongo
 * Encargada de la inicialización de colecciones e índices en MongoDB.
 * Define la estructura documental para el sistema de facturación.
 */
class ModeloBD_Mongo
{
    /**
     * Inicializa todas las colecciones necesarias para el sistema.
     * En MongoDB las colecciones se crean al insertar, pero definimos índices
     * para garantizar la integridad y velocidad de búsqueda.
     */
    public static function mdlInicializarColecciones()
    {
        $db = ConexionMongo::conectar();
        $resultados = [];

        try {
            // 1. Colección de USUARIOS
            // Índice único para el nombre de usuario
            $db->usuarios->createIndex(['usuario' => 1], ['unique' => true]);
            $resultados[] = "Colección 'usuarios' inicializada con índices.";

            // 2. Colección de PRODUCTOS
            // Índice único para código de barras/serie y búsqueda por descripción
            $db->productos->createIndex(['codigo' => 1], ['unique' => true]);
            $db->productos->createIndex(['descripcion' => 'text']);
            $resultados[] = "Colección 'productos' inicializada.";

            // 3. Colección de CLIENTES
            // Índice único para el documento (DNI/RUC)
            $db->clientes->createIndex(['documento' => 1], ['unique' => true]);
            $resultados[] = "Colección 'clientes' inicializada.";

            // 4. Colección de VENTAS (Core NoSQL)
            // Aquí guardaremos la venta y sus productos embebidos
            $db->ventas->createIndex(['serie_correlativo' => 1], ['unique' => true]);
            $db->ventas->createIndex(['fecha_emision' => -1]);
            $db->ventas->createIndex(['codcliente' => 1]);
            $resultados[] = "Colección 'ventas' (Esquema Embebido) inicializada.";

            // 5. Colección de COMPRAS
            $db->compras->createIndex(['codigo_compra' => 1]);
            $resultados[] = "Colección 'compras' inicializada.";

            // 6. Colección de INVENTARIO (Kardex)
            // Registro histórico de movimientos
            $db->inventario->createIndex(['id_producto' => 1, 'fecha' => -1]);
            $resultados[] = "Colección 'inventario' (Kardex) inicializada.";

            // 7. Colección de CAJA Y ARQUEOS
            $db->cajas->createIndex(['id_usuario' => 1, 'fecha_cierre' => -1]);
            $resultados[] = "Colección 'cajas' inicializada.";

            // 8. Colección de CONFIGURACIÓN (Emisor)
            // Guardamos los datos de la empresa y certificados
            $db->configuracion->createIndex(['ruc' => 1], ['unique' => true]);
            $resultados[] = "Colección 'configuracion' inicializada.";

            // 9. Colección de CATEGORÍAS
            $db->categorias->createIndex(['categoria' => 1], ['unique' => true]);
            $resultados[] = "Colección 'categorias' inicializada.";

            return [
                "status" => "success",
                "message" => "Base de datos NoSQL inicializada correctamente.",
                "detalles" => $resultados
            ];

        } catch (Exception $e) {
            return [
                "status" => "error",
                "message" => "Error al inicializar NoSQL: " . $e->getMessage()
            ];
        }
    }

    /**
     * Carga de datos iniciales (Seeders)
     * Inserta el usuario administrador por defecto si no existe.
     */
    public static function mdlCargarDatosIniciales()
    {
        $db = ConexionMongo::conectar();
        
        // Verificar si existe el admin
        $adminExistente = $db->usuarios->findOne(['usuario' => 'admin']);
        
        if (!$adminExistente) {
            $db->usuarios->insertOne([
                'nombre' => 'Administrador',
                'usuario' => 'admin',
                'password' => crypt('admin', '$2a$07$asxx54ahjkh21432t34h5678$'), // Hash compatible con tu login actual
                'perfil' => 'Administrador',
                'estado' => 1,
                'id_sucursal' => 1,
                'fecha_creacion' => new \MongoDB\BSON\UTCDateTime()
            ]);
        }

        // 2. Configuración de Empresa (Emisor)

        $confExistente = $db->configuracion->findOne(['ruc' => '20000000000']);
        if (!$confExistente) {
            $db->configuracion->insertOne([
                'id' => 1,
                'ruc' => '20000000000',
                'razon_social' => 'IMPORTADORA SOFTJHEY E.I.R.L.',
                'nombre_comercial' => 'SOFTJHEY',
                'direccion' => 'AREQUIPA - PERÚ',
                'logo' => 'logo.png',
                'plantilla' => 'plantilla.css',
                'clavePrivada' => 'recaptcha_secret_key',
                'conexion' => 'n'
            ]);
        }

        // 3. Sucursal por defecto
        $sucExistente = $db->sucursales->findOne(['id' => 1]);
        if (!$sucExistente) {
            $db->sucursales->insertOne([
                'id' => 1,
                'nombre' => 'Sucursal Central',
                'direccion' => 'Av. Principal 123',
                'telefono' => '987654321',
                'correo' => 'ventas@softjhey.com'
            ]);
        }
        
        return "Datos iniciales (Admin, Empresa, Sucursal) procesados.";
    }
}

