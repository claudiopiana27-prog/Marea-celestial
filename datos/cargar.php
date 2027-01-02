<?php
/* Carga una sola vez los lotes JSON de productos. Corre al arrancar el contenedor.
   Precio 0 = "Consultar precio"; se completa desde el panel.
   Para sumar productos, agregar el archivo a $lotes: se aplica una sola vez.
   Si un producto ya existe por nombre, el lote actualiza su imagen sin duplicarlo. */
if (PHP_SAPI !== "cli") { http_response_code(403); exit; }
require __DIR__ . "/../config.php";

$lotes = [
    "productos-nuevos.json",
    "productos-2027-01-02.json",
    "productos-2027-01-02-2.json",
    "productos-2027-01-02-3.json",
];

try {
    $pdo = conectar();
    $pdo->exec("CREATE TABLE IF NOT EXISTS cargas (nombre VARCHAR(100) PRIMARY KEY)");
    $marca = $pdo->prepare("INSERT IGNORE INTO cargas (nombre) VALUES (?)");
    $cat = $pdo->prepare("SELECT id FROM categorias WHERE categoria = ? LIMIT 1");
    $existe = $pdo->prepare("SELECT id FROM productos WHERE producto = ? LIMIT 1");
    $alta = $pdo->prepare("INSERT INTO productos (id_categoria, producto, precio, imagen, descripcion, stock) VALUES (?, ?, ?, ?, ?, 1)");
    $actualizaImagen = $pdo->prepare("UPDATE productos SET imagen = ? WHERE id = ?");

    foreach ($lotes as $archivo) {
        $clave = pathinfo($archivo, PATHINFO_FILENAME);
        try {
            $pdo->beginTransaction();
            $marca->execute([$clave]);
            if ($marca->rowCount() === 0) {
                $pdo->rollBack();
                continue;
            }

            $filas = json_decode(file_get_contents(__DIR__ . "/" . $archivo), true, 4, JSON_THROW_ON_ERROR);
            foreach ($filas as [$categoria, $nombre, $precio, $imagen, $descripcion]) {
                $existe->execute([$nombre]);
                $id_existente = $existe->fetchColumn();
                if ($id_existente) {
                    $actualizaImagen->execute([$imagen, $id_existente]);
                    continue;
                }
                $cat->execute([$categoria]);
                $id = $cat->fetchColumn();
                if (!$id) {
                    $pdo->prepare("INSERT INTO categorias (categoria) VALUES (?)")->execute([$categoria]);
                    $id = $pdo->lastInsertId();
                }
                $alta->execute([$id, $nombre, $precio, $imagen, $descripcion]);
            }
            $pdo->commit();
            echo "Lote {$clave} cargado\n";
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            error_log("No se pudo cargar el lote {$clave}: " . $e->getMessage());
        }
    }
} catch (Throwable $e) {
    error_log("No se pudieron cargar los productos nuevos: " . $e->getMessage());
}
