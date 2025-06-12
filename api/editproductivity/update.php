<?php
include "../config/jwt.php";
$input = json_decode(file_get_contents('php://input'));
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "POST required"]);
    exit;
}

try {
    $stmt = $dbh->prepare("
        UPDATE productivity
        SET rn_actual = :rn, na_actual = :na, productivity_score = :score
        WHERE ward_id = :ward_id AND date = CURDATE()
    ");

    $stmt->execute([
        ":rn" => $input["rn"],
        ":na" => $input["na"],
        ":score" => $input["productivity_score"],
        ":ward_id" => $input["ward_id"]
    ]);

    echo json_encode(["status" => "success"]);
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}

