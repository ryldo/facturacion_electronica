<?php

namespace Conect;

use MongoDB\Client;
use Exception;

/**
 * Clase ConexionMongo
 * Proporciona una conexión persistente y segura a MongoDB.
 * Desarrollado para la arquitectura NoSQL del sistema de facturación.
 */
class ConexionMongo
{
    // Parámetros de configuración
    private const HOST = 'localhost';
    private const PORT = '27017';
    private const DBNAME = 'facturacion_nosql';
    private const USER = ''; // Opcional: configurar si existe autenticación
    private const PASS = '';

    private static $instancia = null;
    private static $cliente = null;

    /**
     * Retorna el objeto de la base de datos seleccionada.
     * Implementa el patrón Singleton para optimizar recursos.
     */
    public static function conectar()
    {
        if (self::$instancia === null) {
            try {
                // Construcción de la URI de conexión
                $auth = (!empty(self::USER) && !empty(self::PASS)) ? self::USER . ":" . self::PASS . "@" : "";
                $uri = "mongodb://" . $auth . self::HOST . ":" . self::PORT;

                // Inicializar cliente con opciones de persistencia
                self::$cliente = new Client($uri, [], [
                    'typeMap' => [
                        'root' => 'array',
                        'document' => 'array',
                        'array' => 'array',
                    ],
                ]);

                // Seleccionar base de datos
                self::$instancia = self::$cliente->selectDatabase(self::DBNAME);

            } catch (Exception $e) {
                // Registro de errores robusto
                error_log("Error de conexión a MongoDB: " . $e->getMessage());
                die("Error crítico: No se pudo establecer conexión con el motor NoSQL.");
            }
        }

        return self::$instancia;
    }

    /**
     * Permite acceder al cliente original para operaciones de administración
     */
    public static function getCliente()
    {
        if (self::$cliente === null) {
            self::conectar();
        }
        return self::$cliente;
    }
}
