<?php
include "../config/jwt.php";
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "POST method required"]);
    exit;
}

$inputs = json_decode(file_get_contents("php://input"), true);

if (!is_array($inputs)) {
    echo json_encode(["status" => "error", "message" => "รูปแบบข้อมูลไม่ถูกต้อง (ต้องเป็น array)"]);
    exit;
}

$today = date('Y-m-d');

try {
    foreach ($inputs as $input) {
        $department = $input['department'] ?? '';
        $NHPWU = isset($input['NHPWU']) ? floatval($input['NHPWU']) : null;
        $employee_code = $input['employee_code'] ?? null;

        if (!$department || $NHPWU === null || !$employee_code) {
            continue; // ข้ามรายการที่ข้อมูลไม่ครบ
        }

        // หา ward_id
        $stmt = $dbh->prepare("SELECT ward_id FROM ward WHERE department = ?");
        $stmt->execute([$department]);
        $ward = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ward) {
            continue; // ข้ามถ้าไม่พบแผนก
        }

        $ward_id = $ward['ward_id'];

        // หา record วันนี้
        $stmt = $dbh->prepare("SELECT NH_id, FTE_1 FROM nursing_hours WHERE ward_id = ? AND date = ? AND active = 1");
        $stmt->execute([$ward_id, $today]);
        $exists = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($exists) {
            // update
            $stmt = $dbh->prepare("UPDATE nursing_hours SET NHPWU = ?, employee_code = ? WHERE NH_id = ?");
            $stmt->execute([$NHPWU, $employee_code, $exists['NH_id']]);
        } else {
            // หา FTE_1 ล่าสุด
            $stmt = $dbh->prepare("
                SELECT FTE_1 
                FROM nursing_hours 
                WHERE ward_id = ? AND date < ? AND active = 1 
                ORDER BY date DESC LIMIT 1
            ");
            $stmt->execute([$ward_id, $today]);
            $last = $stmt->fetch(PDO::FETCH_ASSOC);
            $FTE_1 = $last ? $last['FTE_1'] : null;

            // insert พร้อม employee_code
            $stmt = $dbh->prepare("INSERT INTO nursing_hours (ward_id, date, NHPWU, FTE_1, active, employee_code) VALUES (?, ?, ?, ?, 1, ?)");
            $stmt->execute([$ward_id, $today, $NHPWU, $FTE_1, $employee_code]);
        }
    }

    echo json_encode(["status" => "success", "message" => "บันทึกข้อมูลทั้งหมดเรียบร้อย"]);
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => "เกิดข้อผิดพลาด: " . $e->getMessage()]);
}
