<?php
include "../config/jwt.php";
$input = json_decode(file_get_contents('php://input'));

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(array("status" => "error", "message" => "post method!!!"));
    die();
}
try {
    $employee_code = $input->employee_code ?? '';
    $department = $input->department ?? '';

    // ตรวจสอบค่าที่จำเป็น
    if (!$employee_code || !$department) {
        throw new Exception("Missing employee_code or department");
    }

    // 1. อัปเดตแผนกของผู้ใช้งาน
    $stmt = $dbh->prepare("UPDATE users SET department = ? WHERE employee_code = ?");
    $stmt->bindParam(1, $department);
    $stmt->bindParam(2, $employee_code);

    if (!$stmt->execute()) {
        throw new Exception("ไม่สามารถอัปเดตแผนกได้");
    }

    // 2. ดึงข้อมูลผู้ใช้พร้อมชื่อแผนก (JOIN ward)
    $query = "SELECT u.employee_code, u.full_name, u.department AS department_name
              FROM users u
              LEFT JOIN ward w ON u.department = w.department
              WHERE u.employee_code = ?";

    $stmt = $dbh->prepare($query);
    $stmt->bindParam(1, $employee_code);
    $stmt->execute();

    if ($stmt->rowCount() === 0) {
        throw new Exception("ไม่พบข้อมูลผู้ใช้");
    }

    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "ok",
        "data" => $result
    ]);
    } catch (Exception $e) {
    //    $dbh->rollBack();

    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
    }
