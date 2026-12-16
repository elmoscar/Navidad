<?php
// Solo desde línea de comandos: nunca desde el navegador
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
/**
 * Script de prueba para verificar la configuración del sorteo
 * Ejecutar desde línea de comandos: php test_setup.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=================================================\n";
echo "   TEST DE CONFIGURACIÓN - SORTEO NAVIDEÑO\n";
echo "=================================================\n\n";

$errors = [];
$warnings = [];
$success = [];

// 1. Verificar estructura de directorios
echo "1. Verificando estructura de directorios...\n";

$requiredDirs = [
    __DIR__ . '/img' => 'Carpeta de imágenes',
    __DIR__ . '/censo-privado' => 'Carpeta de datos privados'
];

foreach ($requiredDirs as $dir => $description) {
    if (is_dir($dir)) {
        $success[] = "✓ $description existe";
        
        // Verificar permisos de escritura para censo-privado
        if ($dir === __DIR__ . '/censo-privado') {
            if (is_writable($dir)) {
                $success[] = "✓ Carpeta censo-privado tiene permisos de escritura";
            } else {
                $warnings[] = "⚠ Carpeta censo-privado puede no tener permisos de escritura";
            }
        }
    } else {
        $errors[] = "✗ $description no existe: $dir";
    }
}

// 2. Verificar archivo Excel
echo "\n2. Verificando archivo Excel...\n";

$excelFile = __DIR__ . '/censo-privado/sorteo.xlsx';
if (file_exists($excelFile)) {
    $success[] = "✓ Archivo sorteo.xlsx encontrado";
    
    if (is_readable($excelFile)) {
        $success[] = "✓ Archivo sorteo.xlsx es legible";
    } else {
        $errors[] = "✗ Archivo sorteo.xlsx no tiene permisos de lectura";
    }
    
    if (is_writable($excelFile)) {
        $success[] = "✓ Archivo sorteo.xlsx tiene permisos de escritura";
    } else {
        $warnings[] = "⚠ Archivo sorteo.xlsx puede no tener permisos de escritura";
    }
} else {
    $errors[] = "✗ No se encontró el archivo sorteo.xlsx en censo-privado/";
}

// 3. Verificar PhpSpreadsheet
echo "\n3. Verificando dependencias PHP...\n";

$vendorPath = __DIR__ . '/../votaciones/vendor/autoload.php';
if (file_exists($vendorPath)) {
    $success[] = "✓ Autoload de Composer encontrado";
    require_once $vendorPath;
    
    if (class_exists('PhpOffice\PhpSpreadsheet\IOFactory')) {
        $success[] = "✓ PhpSpreadsheet está disponible";
        
        // 4. Intentar leer el archivo Excel
        if (file_exists($excelFile)) {
            echo "\n4. Analizando contenido del Excel...\n";
            
            try {
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($excelFile);
                $success[] = "✓ Archivo Excel cargado correctamente";
                
                // Verificar hoja "regalos"
                $sheetRegalos = $spreadsheet->getSheetByName('regalos');
                if ($sheetRegalos) {
                    $success[] = "✓ Hoja 'regalos' encontrada";
                    
                    $prizes = [];
                    $highestRow = $sheetRegalos->getHighestRow();
                    
                    for ($row = 2; $row <= $highestRow; $row++) {
                        $title = $sheetRegalos->getCell('A' . $row)->getValue();
                        $image = $sheetRegalos->getCell('B' . $row)->getValue();
                        
                        if (!empty($title) && !empty($image)) {
                            $prizes[] = ['title' => $title, 'image' => $image];
                            
                            // Verificar si existe la imagen
                            $imagePath = __DIR__ . '/img/' . $image;
                            if (!file_exists($imagePath)) {
                                $warnings[] = "⚠ Imagen no encontrada: $image (referenciada para: $title)";
                            }
                        }
                    }
                    
                    $success[] = "✓ Se encontraron " . count($prizes) . " premios definidos";
                    
                    if (count($prizes) > 0) {
                        echo "\n   Premios configurados:\n";
                        foreach ($prizes as $idx => $prize) {
                            echo "   " . ($idx + 1) . ". {$prize['title']} → {$prize['image']}\n";
                        }
                    } else {
                        $errors[] = "✗ No hay premios definidos en la hoja 'regalos'";
                    }
                } else {
                    $errors[] = "✗ No se encontró la hoja 'regalos' en el Excel";
                }
                
                // Verificar hoja "sorteo"
                $sheetSorteo = $spreadsheet->getSheetByName('sorteo');
                if ($sheetSorteo) {
                    $success[] = "✓ Hoja 'sorteo' encontrada";
                    
                    $participants = [];
                    $withPrizes = 0;
                    $highestRow = $sheetSorteo->getHighestRow();
                    
                    for ($row = 2; $row <= $highestRow; $row++) {
                        $name = $sheetSorteo->getCell('A' . $row)->getValue();
                        $department = $sheetSorteo->getCell('B' . $row)->getValue();
                        $prize = $sheetSorteo->getCell('F' . $row)->getValue();
                        
                        if (!empty($name)) {
                            if (empty($prize)) {
                                $participants[] = ['name' => $name, 'dept' => $department];
                            } else {
                                $withPrizes++;
                            }
                        }
                    }
                    
                    $success[] = "✓ Se encontraron " . count($participants) . " participantes disponibles";
                    
                    if ($withPrizes > 0) {
                        $warnings[] = "⚠ Hay $withPrizes participante(s) que ya tienen premio asignado";
                    }
                    
                    if (count($participants) === 0) {
                        $errors[] = "✗ No hay participantes disponibles para el sorteo";
                    } else {
                        echo "\n   Primeros 5 participantes:\n";
                        for ($i = 0; $i < min(5, count($participants)); $i++) {
                            echo "   " . ($i + 1) . ". {$participants[$i]['name']} - {$participants[$i]['dept']}\n";
                        }
                        if (count($participants) > 5) {
                            echo "   ... y " . (count($participants) - 5) . " más\n";
                        }
                    }
                } else {
                    $errors[] = "✗ No se encontró la hoja 'sorteo' en el Excel";
                }
                
            } catch (Exception $e) {
                $errors[] = "✗ Error al leer el Excel: " . $e->getMessage();
            }
        }
        
    } else {
        $errors[] = "✗ PhpSpreadsheet no está instalado";
    }
} else {
    $errors[] = "✗ No se encontró vendor/autoload.php";
    echo "   Ruta buscada: $vendorPath\n";
}

// 5. Verificar imágenes disponibles
echo "\n5. Verificando imágenes disponibles...\n";

$imgDir = __DIR__ . '/img';
if (is_dir($imgDir)) {
    $images = array_diff(scandir($imgDir), ['.', '..']);
    $imageFiles = array_filter($images, function($file) use ($imgDir) {
        return is_file($imgDir . '/' . $file) && preg_match('/\.(jpg|jpeg|png|gif)$/i', $file);
    });
    
    $success[] = "✓ Se encontraron " . count($imageFiles) . " imágenes en la carpeta img/";
    
    if (count($imageFiles) > 0) {
        echo "   Imágenes disponibles: " . implode(', ', $imageFiles) . "\n";
    }
} else {
    $errors[] = "✗ No se pudo acceder a la carpeta img/";
}

// 6. Verificar archivos web
echo "\n6. Verificando archivos web...\n";

$webFiles = [
    __DIR__ . '/index.html' => 'Página principal',
    __DIR__ . '/sorteo.php' => 'Backend PHP'
];

foreach ($webFiles as $file => $description) {
    if (file_exists($file)) {
        $success[] = "✓ $description existe";
    } else {
        $errors[] = "✗ $description no existe: $file";
    }
}

// 7. Verificar .htaccess
echo "\n7. Verificando seguridad...\n";

$htaccess = __DIR__ . '/censo-privado/.htaccess';
if (file_exists($htaccess)) {
    $success[] = "✓ Archivo .htaccess encontrado para proteger censo-privado";
} else {
    $warnings[] = "⚠ No se encontró .htaccess en censo-privado (los datos podrían ser accesibles)";
}

// Resumen final
echo "\n=================================================\n";
echo "                  RESUMEN\n";
echo "=================================================\n\n";

if (count($success) > 0) {
    echo "✓ ÉXITOS (" . count($success) . "):\n";
    foreach ($success as $msg) {
        echo "  $msg\n";
    }
    echo "\n";
}

if (count($warnings) > 0) {
    echo "⚠ ADVERTENCIAS (" . count($warnings) . "):\n";
    foreach ($warnings as $msg) {
        echo "  $msg\n";
    }
    echo "\n";
}

if (count($errors) > 0) {
    echo "✗ ERRORES (" . count($errors) . "):\n";
    foreach ($errors as $msg) {
        echo "  $msg\n";
    }
    echo "\n";
}

// Conclusión
echo "=================================================\n";
if (count($errors) === 0) {
    echo "✓ SISTEMA LISTO PARA EL SORTEO\n";
    echo "\nPuedes abrir index.html en tu navegador para comenzar.\n";
} else {
    echo "✗ REQUIERE CORRECCIONES\n";
    echo "\nPor favor, corrige los errores antes de iniciar el sorteo.\n";
}
echo "=================================================\n";

exit(count($errors) > 0 ? 1 : 0);
?>
