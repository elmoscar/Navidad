<?php
// Solo desde línea de comandos: nunca desde el navegador
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$excelFile = __DIR__ . '/censo-privado/sorteo.xlsx';

try {
    echo "Cargando archivo: $excelFile\n\n";
    
    if (!file_exists($excelFile)) {
        die("ERROR: El archivo no existe\n");
    }
    
    $spreadsheet = IOFactory::load($excelFile);
    
    echo "Archivo cargado correctamente.\n\n";
    echo "Hojas disponibles:\n";
    
    foreach ($spreadsheet->getAllSheets() as $sheet) {
        echo "- " . $sheet->getTitle() . "\n";
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>
