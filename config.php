<?php
// config.php - Fichier de configuration de la base de données

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_USER', 'root'); // Ou votre utilisateur si différent  
define('DB_PASS', ''); // IMPORTANT: Changez selon votre config MySQL
define('DB_NAME', 'jeu_de_mots'); // Nom de votre base de données
define('DB_PORT', '3306'); // Port MySQL visible dans votre netstat
 
// Créer la connexion
function getDBConnection() {
    try {
        $conn = new PDO(
            "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
        return $conn;
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Erreur de connexion à la base de données'
        ]);
        exit;
    }
}

// Headers pour permettre les requêtes depuis Android
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');
?>