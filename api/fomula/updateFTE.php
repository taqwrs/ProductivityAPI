<?php
include "../config/jwt.php";
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "POST method required"]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);
$newFTE = isset($input['FTE_1']) ? floatval($input['FTE_1']) : null;

if (!$newFTE) {
    echo json_encode(["status" => "error", "message" => "Missing FTE_1"]);
    exit;
}

try {
    // อัปเดตค่า FTE_1 ของทุกแถวใน nursing_hours
    $update = $dbh->prepare("
        UPDATE nursing_hours 
        SET FTE_1 = ?, active = 1
    ");
    $update->execute([$newFTE]);

    echo json_encode(["status" => "success", "message" => "FTE_1 updated for all wards"]);

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
