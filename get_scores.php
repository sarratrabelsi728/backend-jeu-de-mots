<?php
require_once 'config.php';

header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        "success" => false,
        "message" => "Méthode non autorisée"
    ]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['joueur_id'])) {
    echo json_encode([
        "success" => false,
        "message" => "joueur_id manquant"
    ]);
    exit;
}

$joueur_id = intval($data['joueur_id']);

try {
    $conn = getDBConnection();

    $stmt = $conn->prepare("
        SELECT 
            score,
            mot_trouve,
            tentatives,
            mode_jeu,
            date_partie
        FROM scores
        WHERE joueur_id = ?
        ORDER BY date_partie DESC
    ");

    $stmt->execute([$joueur_id]);
    $scores = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "scores" => $scores
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Erreur serveur"
    ]);
}
