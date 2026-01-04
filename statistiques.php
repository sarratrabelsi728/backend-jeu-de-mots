<?php
header('Content-Type: application/json');
require_once 'config.php'; // contient getDBConnection()

$data = json_decode(file_get_contents("php://input"), true);
$joueur_id = $data['joueur_id'] ?? null;

if (!$joueur_id) {
    echo json_encode(["success" => false, "message" => "Joueur manquant"]);
    exit;
}

try {
    $conn = getDBConnection();

    // Récupérer le pseudo, le nom complet et les stats du joueur
    $stmt = $conn->prepare("
        SELECT j.pseudo, j.nom_complet, 
               COALESCE(s.parties_jouees,0) AS parties_jouees,
               COALESCE(s.parties_gagnees,0) AS parties_gagnees,
               COALESCE(s.score_total,0) AS score_total,
               COALESCE(s.meilleur_score,0) AS meilleur_score
        FROM joueurs j
        LEFT JOIN statistiques s ON j.id = s.joueur_id
        WHERE j.id = ?
    ");
    $stmt->execute([$joueur_id]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$stats) {
        // Si le joueur existe mais pas de stats
        $stmtNom = $conn->prepare("SELECT pseudo, nom_complet FROM joueurs WHERE id = ?");
        $stmtNom->execute([$joueur_id]);
        $joueur = $stmtNom->fetch(PDO::FETCH_ASSOC) ?: ["pseudo"=>"Joueur inconnu", "nom_complet"=>""];
        
        $stats = [
            "pseudo" => $joueur["pseudo"],
            "nom_complet" => $joueur["nom_complet"],
            "parties_jouees" => 0,
            "parties_gagnees" => 0,
            "score_total" => 0,
            "meilleur_score" => 0
        ];
    }

    echo json_encode([
        "success" => true,
        "stats" => $stats
    ]);

} catch(PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
