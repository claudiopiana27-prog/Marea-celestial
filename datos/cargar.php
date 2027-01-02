<?php
/* Carga una sola vez los productos de productos-nuevos.json. Corre al arrancar el contenedor.
   Precio 0 = "Consultar precio"; se completa desde el panel. */
if (PHP_SAPI !== "cli") { http_response_code(403); exit; }
require __DIR__ . "/../config.php";

try {
    $pdo = conectar();
    $pdo->exec("CREATE TABLE IF NOT EXISTS cargas (nombre VARCHAR(100) PRIMARY KEY)");
    $pdo->beginTransaction();
    $marca = $pdo->prepare("INSERT IGNORE INTO cargas (nombre) VALUES (?)");
    $marca->execute(["productos-nuevos"]);
    if ($marca->rowCount() === 0) { $pdo->rollBack(); exit(0); }

    $cat = $pdo->prepare("SELECT id FROM categorias WHERE categoria = ? LIMIT 1");
    $existe = $pdo->prepare("SELECT id FROM productos WHERE producto = ? LIMIT 1");
    $alta = $pdo->prepare("INSERT INTO productos (id_categoria, producto, precio, imagen, descripcion, stock) VALUES (?, ?, ?, ?, ?, 1)");
    $filas = json_decode(file_get_contents(__DIR__ . "/productos-nuevos.json"), true, 4, JSON_THROW_ON_ERROR);
    foreach ($filas as [$categoria, $nombre, $precio, $imagen, $descripcion]) {
        $existe->execute([$nombre]);
        if ($existe->fetch()) { continue; }
        $cat->execute([$categoria]);
        $id = $cat->fetchColumn();
        if (!$id) {
            $pdo->prepare("INSERT INTO categorias (categoria) VALUES (?)")->execute([$categoria]);
            $id = $pdo->lastInsertId();
        }
        $alta->execute([$id, $nombre, $precio, $imagen, $descripcion]);
    }
    $pdo->commit();
    echo "Productos nuevos cargados\n";
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    error_log("No se pudieron cargar los productos nuevos: " . $e->getMessage());
}

/* Limpieza única: quitar del catálogo el producto A-01 Tote Bag y su imagen. */
try {
    $pdo = conectar();
    $pdo->exec("CREATE TABLE IF NOT EXISTS cargas (nombre VARCHAR(100) PRIMARY KEY)");
    $pdo->beginTransaction();
    $marca = $pdo->prepare("INSERT IGNORE INTO cargas (nombre) VALUES (?)");
    $marca->execute(["quitar-a-01-tote-bag"]);
    if ($marca->rowCount() > 0) {
        $borrar = $pdo->prepare("DELETE FROM productos WHERE imagen LIKE ? OR producto = ?");
        $borrar->execute(["%mc-36-a-01-tote-bag-28-x-26-cm%", "A-01 Tote Bag 28 x 26 cm"]);
        $pdo->commit();
        echo "Producto A-01 Tote Bag quitado del catálogo\n";
    } else {
        $pdo->rollBack();
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    error_log("No se pudo quitar el producto A-01 Tote Bag: " . $e->getMessage());
}
