<?php
// connexion.php - Gestion de la connexion des joueurs

require_once 'config.php';

// Vérifier que c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);
    exit;
}

// Récupérer les données JSON
$data = json_decode(file_get_contents('php://input'), true);

// Validation des données
if (empty($data['pseudo']) || empty($data['mot_de_passe'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Pseudo et mot de passe requis'
    ]);
    exit;
}

$pseudo = trim($data['pseudo']);
$mot_de_passe = $data['mot_de_passe'];
try {
    $conn = getDBConnection();
    // Récupérer le joueur
    $stmt = $conn->prepare(
        "SELECT j.id, j.nom_complet, j.pseudo, j.email, j.mot_de_passe,
                s.parties_jouees, s.parties_gagnees, s.score_total, s.meilleur_score
         FROM joueurs j
         LEFT JOIN statistiques s ON j.id = s.joueur_id
         WHERE j.pseudo = ?"
    );
    $stmt->execute([$pseudo]);
    $joueur = $stmt->fetch();
    
    // Vérifier si le joueur existe
    if (!$joueur) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Pseudo ou mot de passe incorrect'
        ]);
        exit;
    }
    
    // Vérifier le mot de passe
    if (!password_verify($mot_de_passe, $joueur['mot_de_passe'])) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Pseudo ou mot de passe incorrect'
        ]);
        exit;
    }
    
    // Supprimer le mot de passe de la réponse
    unset($joueur['mot_de_passe']);
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Connexion réussie',
        'joueur' => $joueur
    ]);
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la connexion'
    ]);
}
?>