<?php
header('Content-Type: application/json');
require_once 'config.php';

try {
    $conn = getDBConnection();

    // LEFT JOIN pour inclure tous les joueurs, même ceux sans score
    $sql = "
        SELECT j.pseudo, j.id AS joueur_id, COALESCE(SUM(s.score),0) AS score_total
        FROM joueurs j
        LEFT JOIN scores s ON j.id = s.joueur_id
        GROUP BY j.id
        ORDER BY score_total DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute();

    $classement = [];
    $rang = 1;

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $classement[] = [
            "rang" => $rang,
            "nom" => $row["pseudo"] ?: "Joueur inconnu", // <-- on affiche le pseudo
            "score_total" => (int)$row["score_total"]
        ];
        $rang++;
    }

    echo json_encode([
        "success" => true,
        "classement" => $classement
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
