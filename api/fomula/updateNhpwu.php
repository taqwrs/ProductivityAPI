<?php
include "../config/jwt.php"; 
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "POST method required"]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);

// ตรวจสอบ input
if (!isset($input['department']) || !isset($input['NHPWU'])) {
    echo json_encode(["status" => "error", "message" => "กรุณาระบุ department และ NHPWU"]);
    exit;
}

$department = $input['department'];
$NHPWU = floatval($input['NHPWU']);

try {
    // ค้นหา ward_id
    $stmt = $dbh->prepare("SELECT ward_id FROM ward WHERE department = ?");
    $stmt->execute([$department]);
    $ward = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ward) {
        echo json_encode(["status" => "error", "message" => "ไม่พบแผนก: " . $department]);
        exit;
    }

    $ward_id = $ward['ward_id'];

    $stmt = $dbh->prepare("SELECT NH_id FROM nursing_hours WHERE ward_id = ? AND active = 1");
    $stmt->execute([$ward_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {

        $stmt = $dbh->prepare("UPDATE nursing_hours SET NHPWU = ?, employee_code = ? WHERE NH_id = ?");
        $stmt->execute([$NHPWU, $employee_code, $existing['NH_id']]);

        echo json_encode([
            "status" => "success",
            "message" => "อัปเดต NHPWU สำหรับ " . $department . " เรียบร้อย"
        ]);
    } else {
        // ไม่มีข้อมูลให้ update
        echo json_encode([
            "status" => "warning",
            "message" => "ไม่พบข้อมูล nursing_hours ของ " . $department . " ที่ active = 1"
        ]);
    }

} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $e->getMessage()
    ]);
}
