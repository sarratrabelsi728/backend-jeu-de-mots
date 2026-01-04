<?php
// save_score.php - Sauvegarder le score d'une partie

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

// Validation des données
if (empty($data['joueur_id']) || !isset($data['score'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Données manquantes'
    ]);
    exit;
}

$joueur_id = intval($data['joueur_id']);
$score = intval($data['score']);
$mot_trouve = isset($data['mot_trouve']) ? trim($data['mot_trouve']) : null;
$tentatives = isset($data['tentatives']) ? intval($data['tentatives']) : 0;
$mode_jeu = isset($data['mode_jeu']) ? $data['mode_jeu'] : 'normal';
$partie_gagnee = isset($data['partie_gagnee']) ? (bool)$data['partie_gagnee'] : false;

try {
    $conn = getDBConnection();
    $conn->beginTransaction();
    
    // Insérer le score de la partie
    $stmt = $conn->prepare(
        "INSERT INTO scores (joueur_id, score, mot_trouve, tentatives, mode_jeu) 
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$joueur_id, $score, $mot_trouve, $tentatives, $mode_jeu]);
    
    // Mettre à jour les statistiques
    $stmt = $conn->prepare(
        "UPDATE statistiques 
         SET parties_jouees = parties_jouees + 1,
             parties_gagnees = parties_gagnees + ?,
             score_total = score_total + ?,
             meilleur_score = GREATEST(meilleur_score, ?)
         WHERE joueur_id = ?"
    );
    $stmt->execute([
        $partie_gagnee ? 1 : 0,
        $score,
        $score,
        $joueur_id
    ]);
    
    // Récupérer les statistiques mises à jour
    $stmt = $conn->prepare(
        "SELECT parties_jouees, parties_gagnees, score_total, meilleur_score
         FROM statistiques WHERE joueur_id = ?"
    );
    $stmt->execute([$joueur_id]);
    $stats = $stmt->fetch();
    
    $conn->commit();
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Score enregistré',
        'statistiques' => $stats
    ]);
    
} catch(PDOException $e) {
    $conn->rollBack();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de l\'enregistrement du score'
    ]);
}
?>