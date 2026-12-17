<?php
// Suprimir warnings y errores para que no interfieran con JSON
error_reporting(0);
ini_set('display_errors', 0);

// Configurar headers primero
header('Content-Type: application/json; charset=utf-8');

// Iniciar buffer de salida para capturar cualquier output no deseado
ob_start();

try {
    // Verificar que el autoload existe (primero en directorio local, luego en votaciones)
    $autoloadPaths = [
        __DIR__ . '/vendor/autoload.php',
        __DIR__ . '/../votaciones/vendor/autoload.php'
    ];
    
    $autoloadPath = null;
    foreach ($autoloadPaths as $path) {
        if (file_exists($path)) {
            $autoloadPath = $path;
            break;
        }
    }
    
    if (!$autoloadPath) {
        throw new Exception('No se encontró el autoload de Composer. Por favor ejecuta: composer install');
    }
    
    require_once $autoloadPath;
} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['error' => 'Error al cargar dependencias: ' . $e->getMessage()]);
    exit;
}

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$excelFile = __DIR__ . '/censo-privado/sorteo.xlsx';
$backupDir = __DIR__ . '/censo-privado/backups';

// Crear directorio de backups si no existe
if (!file_exists($backupDir)) {
    mkdir($backupDir, 0777, true);
}

// Función para crear backup (si falla, no se escribe nada)
function createBackup($file, $backupDir) {
    $base = $backupDir . '/sorteo_' . date('Y-m-d_His');
    $backupFile = $base . '.xlsx';
    // Dos escrituras en el mismo segundo no deben pisarse la copia
    for ($i = 2; file_exists($backupFile); $i++) {
        $backupFile = $base . '_' . $i . '.xlsx';
    }
    if (!copy($file, $backupFile) || !isValidXlsx($backupFile)) {
        throw new Exception('No se pudo crear la copia de seguridad; no se ha modificado el Excel');
    }
    return $backupFile;
}

// Comprueba que un fichero es un .xlsx completo (ZIP con el libro dentro)
function isValidXlsx($file) {
    clearstatcache(true, $file);
    if (!is_file($file) || filesize($file) === 0) {
        return false;
    }
    $zip = new ZipArchive();
    if ($zip->open($file) !== true) {
        return false;
    }
    $ok = $zip->numFiles > 0 && $zip->locateName('xl/workbook.xml') !== false;
    $zip->close();
    return $ok;
}

// Error claro si el Excel está abierto en Microsoft Excel (deja un fichero ~$)
function assertNotOpenInExcel($excelFile) {
    $lockFile = dirname($excelFile) . '/~$' . basename($excelFile);
    if (file_exists($lockFile)) {
        throw new Exception('El Excel está abierto en Microsoft Excel. Ciérralo y vuelve a intentarlo.');
    }
}

// Guardado seguro: nunca se escribe directamente sobre el Excel bueno.
// 1) copia de seguridad, 2) escribir en un temporal, 3) validarlo, 4) sustituir.
function saveSpreadsheet($spreadsheet, $excelFile, $backupDir) {
    assertNotOpenInExcel($excelFile);
    $backupFile = createBackup($excelFile, $backupDir);

    $tmpFile = dirname($excelFile) . '/.sorteo-tmp-' . getmypid() . '.xlsx';
    $writer = new Xlsx($spreadsheet);
    $writer->save($tmpFile);

    if (!isValidXlsx($tmpFile)) {
        @unlink($tmpFile);
        throw new Exception('El fichero generado no es válido; no se ha modificado el Excel');
    }

    if (!@rename($tmpFile, $excelFile)) {
        @unlink($tmpFile);
        throw new Exception('No se pudo sustituir el Excel (¿abierto en otro programa o sincronizándose?). No se ha modificado.');
    }

    if (!isValidXlsx($excelFile)) {
        // Último recurso: volver a dejar la copia de seguridad
        copy($backupFile, $excelFile);
        throw new Exception('El Excel quedó dañado al guardar; se ha restaurado la copia de seguridad');
    }
}

// Función auxiliar para buscar hoja ignorando mayúsculas/minúsculas
function getSheetByNameCaseInsensitive($spreadsheet, $sheetName) {
    // Primero intentar obtener la hoja con el nombre exacto
    $sheet = $spreadsheet->getSheetByName($sheetName);
    if ($sheet) {
        return $sheet;
    }
    
    // Si no existe, buscar ignorando mayúsculas
    foreach ($spreadsheet->getAllSheets() as $sheet) {
        if (strcasecmp($sheet->getTitle(), $sheetName) === 0) {
            return $sheet;
        }
    }
    
    return null;
}

// Función para leer premios desde la hoja "regalos"
function getPrizes($spreadsheet) {
    try {
        $sheet = getSheetByNameCaseInsensitive($spreadsheet, 'regalos');
        if (!$sheet) {
            throw new Exception('No se encontró la hoja "regalos"');
        }

        $prizes = [];
        $highestRow = $sheet->getHighestRow();
        
        // Empezar desde la fila 1 (los datos empiezan directamente sin encabezados)
        for ($row = 1; $row <= $highestRow; $row++) {
            $title = $sheet->getCell('A' . $row)->getValue();
            $image = $sheet->getCell('B' . $row)->getValue();
            $video = $sheet->getCell('C' . $row)->getValue(); // Columna C para video
            $delivered = $sheet->getCell('D' . $row)->getValue(); // Columna D para estado "entregado"
            
            // Solo agregar si ambos campos tienen valor y NO está marcado como entregado
            if (!empty($title) && !empty($image) && strtolower(trim($delivered)) !== 'entregado') {
                // Normalizar nombre de imagen a minúsculas para evitar problemas de case-sensitive
                $image = strtolower(trim($image));
                $video = !empty($video) ? strtolower(trim($video)) : null;
                
                $prizes[] = [
                    'row' => $row,
                    'title' => trim($title),
                    'image' => $image,
                    'video' => $video
                ];
            }
        }
        
        return $prizes;
    } catch (Exception $e) {
        throw new Exception('Error al leer premios: ' . $e->getMessage());
    }
}

// Función para leer participantes desde la hoja "sorteo"
function getParticipants($spreadsheet) {
    try {
        $sheet = getSheetByNameCaseInsensitive($spreadsheet, 'sorteo');
        if (!$sheet) {
            throw new Exception('No se encontró la hoja "sorteo"');
        }

        $participants = [];
        $highestRow = $sheet->getHighestRow();
        
        // Empezar desde la fila 2 (asumiendo que la fila 1 tiene encabezados)
        for ($row = 2; $row <= $highestRow; $row++) {
            $department = $sheet->getCell('B' . $row)->getValue(); // Columna B "Unidad organizativa"
            $company = $sheet->getCell('C' . $row)->getValue(); // Columna C "Sociedad"
            $name = $sheet->getCell('E' . $row)->getValue(); // Columna E "Nombre empleado"
            $prize = $sheet->getCell('H' . $row)->getValue(); // Columna H para premios ya asignados
            
            // Solo agregar participantes que no tengan premio asignado
            if (!empty($name) && empty($prize)) {
                $participants[] = [
                    'id' => $row,
                    'name' => trim($name),
                    'department' => trim($department),
                    'company' => trim($company)
                ];
            }
        }
        
        return $participants;
    } catch (Exception $e) {
        throw new Exception('Error al leer participantes: ' . $e->getMessage());
    }
}

// Premios ya entregados (columna D = "entregado"), cada uno con su ganador.
// El ganador se busca en la hoja "sorteo" por el título del premio en la columna H.
// Si hay varios premios con el mismo título, se reparten en orden de fila.
function getDeliveredPrizes($spreadsheet) {
    try {
        $regalosSheet = getSheetByNameCaseInsensitive($spreadsheet, 'regalos');
        $sorteoSheet = getSheetByNameCaseInsensitive($spreadsheet, 'sorteo');
        if (!$regalosSheet || !$sorteoSheet) {
            throw new Exception('No se encontraron las hojas necesarias');
        }

        // Participantes con premio asignado
        $assigned = [];
        $highestRow = $sorteoSheet->getHighestRow();
        for ($row = 2; $row <= $highestRow; $row++) {
            $name = $sorteoSheet->getCell('E' . $row)->getValue();
            $prize = $sorteoSheet->getCell('H' . $row)->getValue();
            if (!empty($name) && !empty($prize)) {
                $assigned[] = [
                    'id' => $row,
                    'name' => trim($name),
                    'department' => trim((string) $sorteoSheet->getCell('B' . $row)->getValue()),
                    'company' => trim((string) $sorteoSheet->getCell('C' . $row)->getValue()),
                    'prize' => strtolower(trim($prize)),
                    'used' => false
                ];
            }
        }

        $delivered = [];
        $highestRow = $regalosSheet->getHighestRow();
        for ($row = 1; $row <= $highestRow; $row++) {
            $title = $regalosSheet->getCell('A' . $row)->getValue();
            $image = $regalosSheet->getCell('B' . $row)->getValue();
            $video = $regalosSheet->getCell('C' . $row)->getValue();
            $state = $regalosSheet->getCell('D' . $row)->getValue();

            if (empty($title) || empty($image) || strtolower(trim($state)) !== 'entregado') {
                continue;
            }

            $winner = null;
            $key = strtolower(trim($title));
            foreach ($assigned as &$p) {
                if (!$p['used'] && $p['prize'] === $key) {
                    $p['used'] = true;
                    $winner = [
                        'id' => $p['id'],
                        'name' => $p['name'],
                        'department' => $p['department'],
                        'company' => $p['company']
                    ];
                    break;
                }
            }
            unset($p);

            $delivered[] = [
                'row' => $row,
                'title' => trim($title),
                'image' => strtolower(trim($image)),
                'video' => !empty($video) ? strtolower(trim($video)) : null,
                'winner' => $winner
            ];
        }

        return $delivered;
    } catch (Exception $e) {
        throw new Exception('Error al leer premios entregados: ' . $e->getMessage());
    }
}

// Función para guardar ganador en el Excel
function saveWinner($spreadsheet, $participantId, $prizeTitle, $prizeRow, $excelFile, $backupDir) {
    try {
        $sorteoSheet = getSheetByNameCaseInsensitive($spreadsheet, 'sorteo');
        $regalosSheet = getSheetByNameCaseInsensitive($spreadsheet, 'regalos');
        
        if (!$sorteoSheet || !$regalosSheet) {
            throw new Exception('No se encontraron las hojas necesarias');
        }

        // Actualizar la columna H con el premio en la hoja sorteo
        $sorteoSheet->setCellValue('H' . $participantId, $prizeTitle);
        
        // Marcar el premio como entregado en la hoja regalos (columna D)
        $regalosSheet->setCellValue('D' . $prizeRow, 'entregado');

        saveSpreadsheet($spreadsheet, $excelFile, $backupDir);

        return true;
    } catch (Exception $e) {
        throw new Exception('Error al guardar ganador: ' . $e->getMessage());
    }
}

// Función para resetear un premio (volver a sortear)
function resetPrize($spreadsheet, $participantId, $prizeRow, $excelFile, $backupDir) {
    try {
        $sorteoSheet = getSheetByNameCaseInsensitive($spreadsheet, 'sorteo');
        $regalosSheet = getSheetByNameCaseInsensitive($spreadsheet, 'regalos');
        
        if (!$sorteoSheet || !$regalosSheet) {
            throw new Exception('No se encontraron las hojas necesarias');
        }

        // Limpiar la columna H del participante en la hoja sorteo
        $sorteoSheet->setCellValue('H' . $participantId, '');
        
        // Limpiar el estado entregado en la hoja regalos (columna D)
        $regalosSheet->setCellValue('D' . $prizeRow, '');

        saveSpreadsheet($spreadsheet, $excelFile, $backupDir);

        return true;
    } catch (Exception $e) {
        throw new Exception('Error al resetear premio: ' . $e->getMessage());
    }
}

try {
    // Verificar que el archivo existe
    if (!file_exists($excelFile)) {
        throw new Exception('No se encontró el archivo de sorteo');
    }

    // Serializar las escrituras: cada POST lee y reescribe el Excel entero
    $lockHandle = @fopen(dirname($excelFile) . '/.sorteo.lock', 'c');
    if ($lockHandle) {
        flock($lockHandle, $_SERVER['REQUEST_METHOD'] === 'POST' ? LOCK_EX : LOCK_SH);
    }

    if (!isValidXlsx($excelFile)) {
        throw new Exception('El Excel del sorteo está dañado o bloqueado. Restaura la última copia de censo-privado/backups.');
    }

    // Cargar el archivo Excel
    $spreadsheet = IOFactory::load($excelFile);

    // Manejar peticiones POST (guardar ganador o resetear)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Manejar reset de premio
        if (isset($input['action']) && $input['action'] === 'reset') {
            if (!isset($input['participant_id']) || !isset($input['prize_row'])) {
                throw new Exception('Datos incompletos para reset');
            }
            
            $participantId = intval($input['participant_id']);
            $prizeRow = intval($input['prize_row']);
            
            resetPrize($spreadsheet, $participantId, $prizeRow, $excelFile, $backupDir);
            
            // Limpiar buffer y enviar respuesta
            ob_end_clean();
            echo json_encode([
                'success' => true,
                'message' => 'Premio reseteado correctamente'
            ]);
            exit;
        }
        
        // Manejar guardado de ganador
        if (!isset($input['participant_id']) || !isset($input['prize']) || !isset($input['prize_row'])) {
            throw new Exception('Datos incompletos');
        }
        
        $participantId = intval($input['participant_id']);
        $prizeTitle = $input['prize'];
        $prizeRow = intval($input['prize_row']);
        
        saveWinner($spreadsheet, $participantId, $prizeTitle, $prizeRow, $excelFile, $backupDir);
        
        // Limpiar buffer y enviar respuesta
        ob_end_clean();
        echo json_encode([
            'success' => true,
            'message' => 'Ganador guardado correctamente'
        ]);
        exit;
    }

    // Manejar peticiones GET (obtener datos)
    $prizes = getPrizes($spreadsheet);
    $participants = getParticipants($spreadsheet);
    $delivered = getDeliveredPrizes($spreadsheet);

    // Limpiar buffer y enviar respuesta
    ob_end_clean();
    echo json_encode([
        'prizes' => $prizes,
        'participants' => $participants,
        'delivered' => $delivered
    ]);

} catch (Exception $e) {
    // Limpiar buffer en caso de error
    ob_end_clean();
    http_response_code(500);
    echo json_encode([
        'error' => $e->getMessage()
    ]);
}
?>
