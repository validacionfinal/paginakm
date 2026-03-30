<?php
/**
 * Zip Controller - Gestión de códigos postales
 */

namespace App\Controllers;

class ZipController {
    private $csvPath;

    public function __construct() {
        $this->csvPath = __DIR__ . '/../../data/geo-data.csv';
    }

    /**
     * GET /api/zip/{zip}
     * Obtener todos los condados para un código postal
     */
    public function getCounties($zip) {
        try {
            // Validar código postal
            $zip = trim($zip);

            if (empty($zip)) {
                return $this->jsonError('Código postal requerido', 400);
            }

            // Validar que el archivo CSV existe
            if (!file_exists($this->csvPath)) {
                error_log('[ZIP ERROR] Archivo CSV no encontrado: ' . $this->csvPath);
                return $this->jsonError('Archivo de datos no encontrado', 500);
            }

            // Leer CSV
            $results = $this->searchInCsv($zip);

            if (empty($results)) {
                return $this->jsonError('ZIP no encontrado', 404);
            }

            return $this->jsonResponse($results);

        } catch (\Exception $e) {
            error_log('[ZIP ERROR] ' . $e->getMessage());
            return $this->jsonError('Error procesando ZIP', 500);
        }
    }

    /**
     * GET /api/zip/search
     * Buscar ZIP codes por término
     */
    public function search() {
        try {
            $term = trim($_GET['q'] ?? '');

            if (empty($term) || strlen($term) < 2) {
                return $this->jsonError('Término de búsqueda inválido', 400);
            }

            if (!file_exists($this->csvPath)) {
                error_log('[ZIP ERROR] Archivo CSV no encontrado');
                return $this->jsonError('Archivo de datos no encontrado', 500);
            }

            $results = $this->searchInCsv($term);

            // Limitar resultados
            $results = array_slice($results, 0, 50);

            return $this->jsonResponse($results);

        } catch (\Exception $e) {
            error_log('[ZIP SEARCH ERROR] ' . $e->getMessage());
            return $this->jsonError('Error en búsqueda', 500);
        }
    }

    /**
     * GET /api/zip/estado/{estado}
     * Obtener todos los ZIP codes de un estado
     */
    public function getByEstado($estado) {
        try {
            $estado = trim($estado);

            if (empty($estado) || strlen($estado) < 2) {
                return $this->jsonError('Estado inválido', 400);
            }

            if (!file_exists($this->csvPath)) {
                error_log('[ZIP ERROR] Archivo CSV no encontrado');
                return $this->jsonError('Archivo de datos no encontrado', 500);
            }

            $results = [];
            $handle = fopen($this->csvPath, 'r');

            if ($handle === false) {
                error_log('[ZIP ERROR] No se pudo abrir CSV');
                return $this->jsonError('Error leyendo datos', 500);
            }

            // Leer encabezados
            $headers = fgetcsv($handle);

            if ($headers === false) {
                fclose($handle);
                return $this->jsonError('Formato CSV inválido', 500);
            }

            // Buscar filas
            while (($row = fgetcsv($handle)) !== false) {
                $rowData = array_combine($headers, $row);

                $estadoValue = $rowData['estado_1'] ?? $rowData['estado'] ?? '';

                if (strtoupper($estadoValue) === strtoupper($estado)) {
                    $results[] = [
                        'zip' => $rowData['zip'] ?? '',
                        'county' => $rowData['county'] ?? '',
                        'estado' => $estadoValue,
                    ];
                }
            }

            fclose($handle);

            if (empty($results)) {
                return $this->jsonError('No hay ZIP codes para ese estado', 404);
            }

            // Eliminar duplicados
            $results = array_values(array_map('unserialize', array_unique(array_map('serialize', $results))));

            return $this->jsonResponse($results);

        } catch (\Exception $e) {
            error_log('[ZIP BY ESTADO ERROR] ' . $e->getMessage());
            return $this->jsonError('Error interno', 500);
        }
    }

    /**
     * Buscar en CSV por ZIP o término
     */
    private function searchInCsv($searchTerm) {
        $results = [];

        try {
            $handle = fopen($this->csvPath, 'r');

            if ($handle === false) {
                error_log('[ZIP ERROR] No se pudo abrir CSV');
                return [];
            }

            // Leer encabezados
            $headers = fgetcsv($handle);

            if ($headers === false) {
                fclose($handle);
                return [];
            }

            // Buscar filas
            while (($row = fgetcsv($handle)) !== false) {
                $rowData = array_combine($headers, $row);

                $zip = $rowData['zip'] ?? '';
                $county = $rowData['county'] ?? '';
                $estado = $rowData['estado_1'] ?? $rowData['estado'] ?? '';

                // Buscar por ZIP exacto o por término
                if ($zip === $searchTerm || 
                    stripos($county, $searchTerm) !== false || 
                    stripos($estado, $searchTerm) !== false) {
                    
                    $results[] = [
                        'zip' => $zip,
                        'county' => $county,
                        'estado' => $estado,
                    ];
                }
            }

            fclose($handle);

            // Eliminar duplicados
            $results = array_values(array_map('unserialize', array_unique(array_map('serialize', $results))));

            return $results;

        } catch (\Exception $e) {
            error_log('[SEARCH IN CSV ERROR] ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Validar formato de código postal
     */
    private function isValidZip($zip) {
        // Validar formato básico (5 dígitos)
        return preg_match('/^\d{5}$/', $zip) === 1;
    }

    /**
     * Respuesta JSON exitosa
     */
    protected function jsonResponse($data, $code = 200) {
        http_response_code($code);
        echo json_encode($data);
        exit;
    }

    /**
     * Respuesta JSON con error
     */
    protected function jsonError($message, $code = 500) {
        http_response_code($code);
        echo json_encode(['error' => $message]);
        exit;
    }
}
?>