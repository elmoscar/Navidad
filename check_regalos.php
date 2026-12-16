<?php
// Solo desde línea de comandos: nunca desde el navegador
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$excelFile = __DIR__ . '/censo-privado/sorteo.xlsx';

try {
    echo "=== VERIFICACIÓN DE LA HOJA 'regalos' ===\n\n";
    
    if (!file_exists($excelFile)) {
        die("ERROR: El archivo no existe\n");
    }
    
    $spreadsheet = IOFactory::load($excelFile);
    
    // Buscar la hoja (case insensitive)
    $sheet = null;
    foreach ($spreadsheet->getAllSheets() as $s) {
        if (strcasecmp($s->getTitle(), 'regalos') === 0) {
            $sheet = $s;
            break;
        }
    }
    
    if (!$sheet) {
        die("ERROR: No se encontró la hoja 'regalos'\n");
    }
    
    echo "Hoja encontrada: '" . $sheet->getTitle() . "'\n\n";
    
    $highestRow = $sheet->getHighestRow();
    $highestCol = $sheet->getHighestColumn();
    
    echo "Dimensiones: {$highestRow} filas x {$highestCol} columnas\n\n";
    
    echo "Primeras 10 filas:\n";
    echo str_repeat("-", 100) . "\n";
    printf("%-5s | %-50s | %-40s\n", "Fila", "Columna A (Título)", "Columna B (Imagen)");
    echo str_repeat("-", 100) . "\n";
    
    for ($row = 1; $row <= min(10, $highestRow); $row++) {
        $colA = $sheet->getCell('A' . $row)->getValue();
        $colB = $sheet->getCell('B' . $row)->getValue();
        
        $colA = $colA ?? '(vacío)';
        $colB = $colB ?? '(vacío)';
        
        // Truncar si es muy largo
        if (strlen($colA) > 50) $colA = substr($colA, 0, 47) . '...';
        if (strlen($colB) > 40) $colB = substr($colB, 0, 37) . '...';
        
        printf("%-5s | %-50s | %-40s\n", $row, $colA, $colB);
    }
    
    echo str_repeat("-", 100) . "\n\n";
    
    // Contar premios válidos
    $validPrizes = 0;
    for ($row = 2; $row <= $highestRow; $row++) {
        $title = $sheet->getCell('A' . $row)->getValue();
        $image = $sheet->getCell('B' . $row)->getValue();
        
        if (!empty($title) && !empty($image)) {
            $validPrizes++;
        }
    }
    
    echo "Total de premios válidos (con título e imagen): $validPrizes\n\n";
    
    if ($validPrizes === 0) {
        echo "⚠️  PROBLEMA: No hay premios configurados.\n";
        echo "   Necesitas agregar datos en:\n";
        echo "   - Columna A: Título del premio\n";
        echo "   - Columna B: Nombre de la imagen (ej: 1.jpg)\n";
        echo "   - Empezando desde la fila 2\n";
    } else {
        echo "✓ OK: Hay $validPrizes premios configurados.\n";
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>
