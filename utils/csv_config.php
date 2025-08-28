<?php
/**
 * Configuración y utilidades para manejo de archivos CSV
 */

class CSVConfig {
    
    // Configuración de archivos CSV
    const MAX_FILE_SIZE = 5242880; // 5MB
    const ALLOWED_MIME_TYPES = ['text/csv', 'application/csv', 'text/plain'];
    const ALLOWED_EXTENSIONS = ['csv'];
    
    // Columnas esperadas en el CSV de administradores
    const ADMIN_CSV_HEADERS = [
        'ID',
        'Nombres', 
        'Apellidos',
        'Usuario',
        'Email',
        'Teléfono',
        'Identificación',
        'Fecha Nacimiento',
        'Edad',
        'Método de Pago',
        'Estado',
        'Fecha Registro',
        'Última Actualización',
        'Total Ventas',
        'Ventas Exitosas',
        'Drops Creados'
    ];
    
    // Columnas obligatorias para importación
    const REQUIRED_FIELDS = [
        'Nombres',
        'Apellidos', 
        'Usuario',
        'Email'
    ];
    
    // Mapeo de columnas CSV a campos de base de datos
    const FIELD_MAPPING = [
        'Nombres' => 'first_name',
        'Apellidos' => 'last_name',
        'Usuario' => 'username',
        'Email' => 'email',
        'Teléfono' => 'phone',
        'Identificación' => 'identification',
        'Fecha Nacimiento' => 'birthdate',
        'Edad' => 'age',
        'Método de Pago' => 'payment_method'
    ];
    
    /**
     * Genera la plantilla CSV para administradores
     */
    public static function generateAdminTemplate() {
        $template = [];
        
        // Header
        $template[] = self::ADMIN_CSV_HEADERS;
        
        // Datos de ejemplo
        $template[] = [
            '', // ID (se genera automáticamente)
            'Juan Carlos',
            'Pérez García', 
            'jperez',
            'juan.perez@email.com',
            '+57 300 123 4567',
            '12345678',
            '15/03/1990',
            '34',
            'Nequi: 300-123-4567 - Bancolombia: 1234567890',
            '', // Estado (se establece automáticamente)
            '', // Fecha Registro (se establece automáticamente)
            '', // Última Actualización
            '0', // Total Ventas
            '0', // Ventas Exitosas
            '0'  // Drops Creados
        ];
        
        $template[] = [
            '',
            'María Elena',
            'González López',
            'mgonzalez', 
            'maria.gonzalez@email.com',
            '+57 310 987 6543',
            '87654321',
            '22/07/1985',
            '39',
            'Daviplata: 310-987-6543',
            '',
            '',
            '',
            '0',
            '0',
            '0'
        ];
        
        return $template;
    }
    
    /**
     * Valida el formato de fecha
     */
    public static function validateDate($dateString) {
        if (empty($dateString)) {
            return ['valid' => true, 'date' => null];
        }
        
        $dateString = trim($dateString);
        $formats = ['d/m/Y', 'Y-m-d', 'm/d/Y', 'd-m-Y'];
        
        foreach ($formats as $format) {
            $date = DateTime::createFromFormat($format, $dateString);
            if ($date && $date->format($format) === $dateString) {
                return [
                    'valid' => true, 
                    'date' => $date->format('Y-m-d')
                ];
            }
        }
        
        return [
            'valid' => false, 
            'error' => "Formato de fecha inválido: {$dateString}. Use DD/MM/AAAA"
        ];
    }
    
    /**
     * Valida el formato de email
     */
    public static function validateEmail($email) {
        $email = trim($email);
        
        if (empty($email)) {
            return ['valid' => false, 'error' => 'Email es obligatorio'];
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['valid' => false, 'error' => "Formato de email inválido: {$email}"];
        }
        
        return ['valid' => true, 'email' => $email];
    }
    
    /**
     * Valida el formato de teléfono
     */
    public static function validatePhone($phone) {
        if (empty($phone)) {
            return ['valid' => true, 'phone' => null];
        }
        
        $phone = trim($phone);
        
        // Remover caracteres no numéricos para validación
        $phoneNumbers = preg_replace('/[^0-9]/', '', $phone);
        
        if (strlen($phoneNumbers) < 10) {
            return [
                'valid' => false, 
                'error' => "Teléfono debe tener al menos 10 dígitos: {$phone}"
            ];
        }
        
        return ['valid' => true, 'phone' => $phone];
    }
    
    /**
     * Valida la identificación
     */
    public static function validateIdentification($identification) {
        if (empty($identification)) {
            return ['valid' => true, 'identification' => null];
        }
        
        $identification = trim($identification);
        
        if (strlen($identification) < 6) {
            return [
                'valid' => false,
                'error' => "Identificación debe tener al menos 6 caracteres: {$identification}"
            ];
        }
        
        return ['valid' => true, 'identification' => $identification];
    }
    
    /**
     * Valida la edad
     */
    public static function validateAge($age, $birthdate = null) {
        if (empty($age) && empty($birthdate)) {
            return ['valid' => true, 'age' => null];
        }
        
        // Si se proporciona fecha de nacimiento, calcular edad
        if (!empty($birthdate)) {
            try {
                $birth = new DateTime($birthdate);
                $now = new DateTime();
                $calculatedAge = $birth->diff($now)->y;
                
                // Si también se proporciona edad, validar que coincida
                if (!empty($age) && abs($calculatedAge - (int)$age) > 1) {
                    return [
                        'valid' => false,
                        'error' => "La edad proporcionada ({$age}) no coincide con la fecha de nacimiento"
                    ];
                }
                
                return ['valid' => true, 'age' => $calculatedAge];
                
            } catch (Exception $e) {
                return ['valid' => false, 'error' => 'Error calculando edad desde fecha de nacimiento'];
            }
        }
        
        // Solo validar edad proporcionada
        $age = (int)$age;
        
        if ($age < 18 || $age > 100) {
            return [
                'valid' => false,
                'error' => "Edad debe estar entre 18 y 100 años: {$age}"
            ];
        }
        
        return ['valid' => true, 'age' => $age];
    }
    
    /**
     * Genera contraseña temporal segura
     */
    public static function generateSecurePassword($length = 12) {
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $numbers = '0123456789';
        $symbols = '!@#$%&*';
        
        $password = '';
        
        // Asegurar que tenga al menos un carácter de cada tipo
        $password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
        $password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];
        $password .= $symbols[random_int(0, strlen($symbols) - 1)];
        
        // Completar el resto
        $allChars = $lowercase . $uppercase . $numbers . $symbols;
        for ($i = 4; $i < $length; $i++) {
            $password .= $allChars[random_int(0, strlen($allChars) - 1)];
        }
        
        // Mezclar caracteres
        return str_shuffle($password);
    }
    
    /**
     * Sanitiza el nombre de usuario
     */
    public static function sanitizeUsername($username) {
        $username = trim($username);
        $username = strtolower($username);
        $username = preg_replace('/[^a-z0-9._]/', '', $username);
        
        return $username;
    }
    
    /**
     * Convierte CSV a array asociativo
     */
    public static function csvToArray($filePath, $delimiter = ',') {
        $result = [];
        
        if (($handle = fopen($filePath, "r")) !== FALSE) {
            $headers = fgetcsv($handle, 1000, $delimiter);
            
            if ($headers) {
                $headers = array_map('trim', $headers);
                
                while (($data = fgetcsv($handle, 1000, $delimiter)) !== FALSE) {
                    $row = [];
                    foreach ($headers as $index => $header) {
                        $row[$header] = isset($data[$index]) ? trim($data[$index]) : '';
                    }
                    $result[] = $row;
                }
            }
            
            fclose($handle);
        }
        
        return $result;
    }
    
    /**
     * Obtiene información del archivo CSV
     */
    public static function getCSVInfo($filePath) {
        $info = [
            'total_rows' => 0,
            'headers' => [],
            'sample_data' => [],
            'encoding' => 'UTF-8'
        ];
        
        if (($handle = fopen($filePath, "r")) !== FALSE) {
            // Leer headers
            $headers = fgetcsv($handle, 1000, ",");
            if ($headers) {
                $info['headers'] = array_map('trim', $headers);
                
                // Leer algunas filas de muestra
                $sampleCount = 0;
                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE && $sampleCount < 3) {
                    $info['sample_data'][] = $data;
                    $sampleCount++;
                }
                
                // Contar total de filas
                $info['total_rows'] = $sampleCount;
                while (fgetcsv($handle, 1000, ",") !== FALSE) {
                    $info['total_rows']++;
                }
            }
            
            fclose($handle);
        }
        
        return $info;
    }
}
?>