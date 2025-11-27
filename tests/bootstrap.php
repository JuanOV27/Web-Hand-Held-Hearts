<?php
/**
 * Bootstrap MÍNIMO - Solo lo esencial
 */

// Cargar Composer
require_once __DIR__ . '/../vendor/autoload.php';

// Iniciar sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Funciones mock para pruebas
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isEmployee() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'employee';
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function isClient() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'client';
}

function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

function redirect($url) {
    // Mock - no redirige en pruebas
}

function setWarningMessage($message) {
    $_SESSION['warning_message'] = $message;
}

function setSuccessMessage($message) {
    $_SESSION['success_message'] = $message;
}

echo "✅ Bootstrap mínimo cargado\n";