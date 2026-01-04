<?php
header('Content-Type: application/json');
include "config.php";

$data = json_decode(file_get_contents("php://input"), true);

$score = $data['score'];
$joueur_id = $data['joueur_id'];
$partie_id = $data['partie_id'];

$sql = "UPDATE participants
        SET score=?, statut='termine'
        WHERE joueur_id=? AND partie_id=?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $score, $joueur_id, $partie_id);

$stmt->execute();
echo json_encode(["success" => true]);
