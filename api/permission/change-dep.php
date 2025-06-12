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

    // รับค่าจาก input JSON ที่ถูก decode ไว้ก่อนหน้านี้
    $div = $input->newDep;                 // department ใหม่ที่ต้องการอัปเดต
    $employee_code = $input->employee_code; // รหัสพนักงาน

    // 🔄 อัปเดต department_id ของผู้ใช้ในตาราง users
    $stmt = $dbh->prepare("UPDATE `users` SET department_id = ? WHERE `employee_code` = ?");
    $stmt->bindParam(1, $div);               // ค่าที่จะอัปเดต (department_id ใหม่)
    $stmt->bindParam(2, $employee_code);     // ระบุพนักงานที่จะอัปเดตตาม employee_code
    if (!$stmt->execute()) {
        // ถ้า update ไม่สำเร็จ ให้หยุดการทำงานด้วย error
        throw new Exception("UPDATE department failed");
    }

    // 📥 ดึงข้อมูลผู้ใช้ที่เพิ่งอัปเดต พร้อมข้อมูล department ด้วย LEFT JOIN
    $query = "SELECT * FROM users 
          LEFT JOIN department ON users.department_id = department.id 
          WHERE users.employee_code = ?";
    $stmt = $dbh->prepare($query);
    $stmt->bindParam(1, $employee_code);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        // หากพบข้อมูลผู้ใช้
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 🧾 เตรียมข้อมูลผู้ใช้เพื่อใช้ใน token
        $users = [
            "employee_code" => $results[0]['employee_code'],
            "name" => $results[0]['full_name'],
            "div" => $results[0]['code'],              // รหัสแผนก
            "department_id" => $results[0]['department_id'],
            "role_id" => $results[0]['userLevel'],     // ระดับสิทธิ์
            "job_grade" => $results[0]['job_grade'],   // ระดับตำแหน่ง
        ];

        // ⏱ ตั้งค่าเวลาสำหรับ token
        $issued_at = time();                                 // เวลาที่ token ถูกออก
        $expiration_time = $issued_at + (60 * 24 * 60);      // หมดอายุใน 1 วัน (1,440 นาที)
        $expiration_time2 = $issued_at + (60 * 7 * 24 * 60); // หมดอายุใน 7 วัน

        // 🔐 เตรียมข้อมูลสำหรับ JWT access token
        $token = [
            "iat" => $issued_at,
            "exp" => $expiration_time,
            "data" => $users
        ];

        // 🔁 เตรียมข้อมูลสำหรับ Refresh Token
        $tokenRefreshToken = [
            "iat" => $issued_at,
            "exp" => $expiration_time2,
            "data" => $users
        ];

        // 🔑 Secret key สำหรับเข้ารหัส JWT
        $secret_key1 = "shirtTsh";
        $secret_keyRefreshToken1 = "RefreshTokenShirtTsh";

        // 🔧 สร้าง JWT และ Refresh Token ด้วย HS256
        $jwt = JWT::encode($token, $secret_key1, 'HS256');
        $RefreshToken = JWT::encode($tokenRefreshToken, $secret_keyRefreshToken1, 'HS256');

        // 📦 เตรียมข้อมูล response กลับไปยัง client
        $data = [
            "status" => "ok",
            "message" => "Logged in",
            "accessToken" => $jwt,
            "refreshToken" => $RefreshToken,
            "user" => $users,
            "expiration_time" => $expiration_time,
        ];

        // 🕒 บันทึกเวลาที่ผู้ใช้ล็อกอินล่าสุด
        $stmt = $dbh->prepare("UPDATE users SET last_login = current_timestamp WHERE employee_code = ?");
        $stmt->bindParam(1, $employee_code);
        $stmt->execute();

        // 📤 ส่งข้อมูลทั้งหมดกลับไปในรูปแบบ JSON
        echo json_encode($data);
    }
} catch (Exception $e) {
    //    $dbh->rollBack();

    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
}
