<?php
include "../config/jwt.php";
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "POST method required"]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);
$department = $input['department'] ?? '';
$NHPWU = isset($input['NHPWU']) ? floatval($input['NHPWU']) : null;

if (!$department || $NHPWU === null) {
    echo json_encode(["status" => "error", "message" => "ข้อมูลไม่ครบถ้วน"]);
    exit;
}

try {
    $stmt = $dbh->prepare("SELECT ward_id FROM ward WHERE department = ?");
    $stmt->execute([$department]);
    $ward = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$ward) {
        echo json_encode(["status" => "error", "message" => "ไม่พบแผนกนี้"]);
        exit;
    }
    $ward_id = $ward['ward_id'];

    $today = date('Y-m-d');
    $stmt = $dbh->prepare("SELECT NH_id, `FTE_1` FROM nursing_hours WHERE ward_id = ? AND date = ? AND active = 1");
    $stmt->execute([$ward_id, $today]);
    $exists = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($exists) {
        $stmt = $dbh->prepare("UPDATE nursing_hours SET NHPWU = ? WHERE NH_id = ?");
        $stmt->execute([$NHPWU, $exists['NH_id']]);
    } else {
        $stmt = $dbh->prepare("INSERT INTO nursing_hours (ward_id, date, NHPWU, `FTE_1`, active) VALUES (?, ?, ?, NULL, 1)");
        $stmt->execute([$ward_id, $today, $NHPWU]);
    }

    echo json_encode(["status" => "success", "message" => "บันทึกข้อมูลเรียบร้อย"]);
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => "เกิดข้อผิดพลาด: " . $e->getMessage()]);
}
