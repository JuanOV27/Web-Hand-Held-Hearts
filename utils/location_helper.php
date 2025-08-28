<?php
/**
 * Helper para manejar departamentos y municipios de Colombia
 */

class LocationHelper {
    private static $csvPath = 'data/colombia_departamentos_municipios.csv';
    private static $data = null;

    /**
     * Cargar datos del CSV
     */
    private static function loadData() {
        if (self::$data !== null) {
            return self::$data;
        }

        self::$data = [];
        $csvFile = ROOT_PATH . '/' . self::$csvPath;
        
        if (!file_exists($csvFile)) {
            error_log("Archivo CSV no encontrado: " . $csvFile);
            return self::$data;
        }

        try {
            $handle = fopen($csvFile, 'r');
            if ($handle === false) {
                error_log("No se pudo abrir el archivo CSV: " . $csvFile);
                return self::$data;
            }

            // Leer la primera línea (encabezados)
            $headers = fgetcsv($handle, 1000, ',');
            
            if ($headers === false || count($headers) < 2) {
                error_log("Formato de CSV inválido: " . $csvFile);
                fclose($handle);
                return self::$data;
            }

            // Leer datos
            while (($row = fgetcsv($handle, 1000, ',')) !== false) {
                if (count($row) >= 2) {
                    $departamento = trim($row[0]);
                    $municipio = trim($row[1]);
                    
                    if (!empty($departamento) && !empty($municipio)) {
                        if (!isset(self::$data[$departamento])) {
                            self::$data[$departamento] = [];
                        }
                        
                        if (!in_array($municipio, self::$data[$departamento])) {
                            self::$data[$departamento][] = $municipio;
                        }
                    }
                }
            }
            fclose($handle);

            // Ordenar departamentos y municipios
            ksort(self::$data);
            foreach (self::$data as $dept => $municipios) {
                sort(self::$data[$dept]);
            }

        } catch (Exception $e) {
            error_log("Error al leer CSV: " . $e->getMessage());
            self::$data = [];
        }

        return self::$data;
    }

    /**
     * Obtener todos los departamentos
     */
    public static function getDepartments() {
        $data = self::loadData();
        return array_keys($data);
    }

    /**
     * Obtener municipios de un departamento
     */
    public static function getMunicipalities($department) {
        $data = self::loadData();
        $department = trim($department);
        
        return isset($data[$department]) ? $data[$department] : [];
    }

    /**
     * Verificar si un departamento existe
     */
    public static function departmentExists($department) {
        $departments = self::getDepartments();
        return in_array(trim($department), $departments);
    }

    /**
     * Verificar si un municipio existe en un departamento
     */
    public static function municipalityExists($department, $municipality) {
        $municipalities = self::getMunicipalities($department);
        return in_array(trim($municipality), $municipalities);
    }

    /**
     * Obtener todos los datos como JSON
     */
    public static function getAllDataAsJson() {
        $data = self::loadData();
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Buscar departamento por municipio
     */
    public static function findDepartmentByMunicipality($municipality) {
        $data = self::loadData();
        $municipality = trim($municipality);
        
        foreach ($data as $department => $municipalities) {
            if (in_array($municipality, $municipalities)) {
                return $department;
            }
        }
        
        return null;
    }

    /**
     * Obtener estadísticas
     */
    public static function getStats() {
        $data = self::loadData();
        $totalMunicipalities = 0;
        
        foreach ($data as $municipalities) {
            $totalMunicipalities += count($municipalities);
        }
        
        return [
            'total_departments' => count($data),
            'total_municipalities' => $totalMunicipalities,
            'avg_municipalities_per_department' => $totalMunicipalities > 0 ? round($totalMunicipalities / count($data), 2) : 0
        ];
    }

    /**
     * Obtener datos para select HTML
     */
    public static function getDepartmentsForSelect() {
        $departments = self::getDepartments();
        $options = ['<option value="">Seleccione un departamento</option>'];
        
        foreach ($departments as $dept) {
            $options[] = '<option value="' . htmlspecialchars($dept) . '">' . htmlspecialchars($dept) . '</option>';
        }
        
        return implode("\n", $options);
    }

    /**
     * Obtener municipios para select HTML
     */
    public static function getMunicipalitiesForSelect($department) {
        $municipalities = self::getMunicipalities($department);
        $options = ['<option value="">Seleccione un municipio</option>'];
        
        foreach ($municipalities as $mun) {
            $options[] = '<option value="' . htmlspecialchars($mun) . '">' . htmlspecialchars($mun) . '</option>';
        }
        
        return implode("\n", $options);
    }
}

/**
 * Funciones helper globales
 */

/**
 * Obtener departamentos como array
 */
function getDepartments() {
    return LocationHelper::getDepartments();
}

/**
 * Obtener municipios de un departamento
 */
function getMunicipalities($department) {
    return LocationHelper::getMunicipalities($department);
}

/**
 * Validar ubicación
 */
function validateLocation($department, $municipality) {
    return LocationHelper::departmentExists($department) && 
           LocationHelper::municipalityExists($department, $municipality);
}
?>