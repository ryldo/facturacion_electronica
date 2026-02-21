<?php
require_once "vendor/autoload.php";
require_once "Conect/ConexionMongo.php";
require_once "Modelos/ModeloUsuarios_Mongo.php";

echo "--- Prueba de Login en MongoDB ---\n";

$usuario = "admin";
// La contraseña es 'admin'. El hash usado en el seeder fue: crypt('admin', '$2a$07$asxx54ahjkh21432t34h5678$')
// Ojo: En el controlador original se usa salt '$2a$07$usesomesillystringforsalt$'
// Vamos a verificar qué salt se usó en el seeder de ModeloBD_Mongo.php
$pass_a_probar = "admin";
$salt_seeder = '$2a$07$asxx54ahjkh21432t34h5678$';
$encriptar_prueba = crypt($pass_a_probar, $salt_seeder);

echo "Usuario a buscar: $usuario\n";
echo "Password (texto plano): $pass_a_probar\n";
echo "Hash generado para prueba: $encriptar_prueba\n";

$respuesta = \Modelos\ModeloUsuarios_Mongo::mdlMostrarUsuarios("usuarios", "usuario", $usuario);

if ($respuesta) {
    echo "OK: Usuario encontrado en MongoDB.\n";
    echo "Nombre: " . $respuesta['nombre'] . "\n";
    echo "Perfil: " . $respuesta['perfil'] . "\n";
    echo "Hash en DB: " . $respuesta['password'] . "\n";

    if ($respuesta['password'] == $encriptar_prueba) {
        echo "¡ÉXITO! Las credenciales coinciden. El login sería exitoso.\n";
    } else {
        echo "ERROR: Las contraseñas no coinciden.\n";
    }
} else {
    echo "ERROR: Usuario no encontrado.\n";
}

echo "--- Fin de la prueba ---";
