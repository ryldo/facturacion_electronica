<?php
require_once "vendor/autoload.php";
require_once "Conect/Conexion.php";
require_once "Conect/ConexionMongo.php";
require_once "Modelos/ModeloCategorias_Mongo.php";
require_once "Modelos/ModeloProductos_Mongo.php";

echo "--- Prueba de Productos en MongoDB ---\n";

// 1. Crear una Categoría
$nombreCat = "TECNOLOGÍA " . rand(100, 999);
$resCat = \Modelos\ModeloCategorias_Mongo::mdlCrearCategoria("categorias", $nombreCat);
echo "Categoría creada: $nombreCat -> $resCat\n";

// 2. Obtener la Categoría
$cat = \Modelos\ModeloCategorias_Mongo::mdlMostrarCategorias("categorias", "categoria", $nombreCat);
$idCat = $cat['id'];
echo "ID de Categoría: $idCat\n";

// 3. Crear un Producto
$codProd = "TEST-" . rand(1000, 9999);
$datosProd = [
    "id_categoria" => $idCat,
    "id_sucursal" => 1,
    "codigo" => $codProd,
    "descripcion" => "PRODUCTO DE PRUEBA MONGO",
    "stock" => 100,
    "tipo_precio" => "01",
    "valor_unitario" => 10,
    "precio_pormayor" => 12,
    "precio_unitario" => 15,
    "precio_compra" => 8,
    "igv" => 1.8,
    "codigoafectacion" => "10",
    "unidad" => "NIU",
    "imagen" => "vistas/img/productos/default/anonymous.png"
];

$resProd = \Modelos\ModeloProductos_Mongo::mdlCrearProducto("productos", $datosProd);
echo "Producto creado: $codProd -> $resProd\n";

// 4. Listar Productos
$productos = \Modelos\ModeloProductos_Mongo::mdlMostrarProductos("productos", null, null, 1);
echo "Total de productos en sucursal 1: " . count($productos) . "\n";

foreach($productos as $p) {
    if($p['codigo'] == $codProd) {
        echo "OK: Producto encontrado en la lista.\n";
        echo "Stock inicial: " . $p['stock'] . "\n";
        
        // 5. Probar actualización de stock
        $detalle = [['id' => $p['id'], 'cantidad' => 5]];
        \Modelos\ModeloProductos_Mongo::mdlActualizarStock("productos", $detalle, 'restar');
        
        $pActualizado = \Modelos\ModeloProductos_Mongo::mdlMostrarProductos("productos", "id", $p['id'], 1);
        echo "Stock después de restar 5: " . $pActualizado['stock'] . "\n";
        
        if($pActualizado['stock'] == 95) {
            echo "¡ÉXITO! El stock se actualizó correctamente.\n";
        }
    }
}

echo "--- Fin de la prueba ---";
