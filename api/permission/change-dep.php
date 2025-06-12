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

     // อัปเดตฟิลด์ department ในตาราง users
    $stmt = $dbh->prepare("UPDATE `users` SET `department` = ? WHERE `employee_code` = ?");
    $stmt->bindParam(1, $div);
    $stmt->bindParam(2, $employee_code);
    if (!$stmt->execute()) {
        throw new Exception("UPDATE department failed");
    }

    // ดึงข้อมูลผู้ใช้พร้อมข้อมูลแผนกจากตาราง department (JOIN ผ่าน users.department = department.code)
    $query = "SELECT users.*, department.name AS department_name 
              FROM users 
              LEFT JOIN department ON users.department = department.code 
              WHERE users.employee_code = ?";
    $stmt = $dbh->prepare($query);
    $stmt->bindParam(1, $employee_code);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $users = [
            [
                "employee_code" => $results[0]['employee_code'],
                "name" => $results[0]['full_name'],
                "department" => $results[0]['department'],              // รหัสแผนก
                "department_name" => $results[0]['department_name'] ?? '', // ชื่อแผนก
                "role_id" => $results[0]['userLevel'],                  // ระดับสิทธิ์
                "first_login" => $results[0]['first_login'],
                "last_login" => $results[0]['last_login']
            ]
        ];

        // กำหนดเวลา token
        $issued_at = time();
        $expiration_time = $issued_at + (60 * 24 * 60);         // 1 วัน
        $expiration_time2 = $issued_at + (60 * 7 * 24 * 60);    // 7 วัน

        // เตรียมข้อมูล Token
        $token = [
            "iat" => $issued_at,
            "exp" => $expiration_time,
            "data" => $users
        ];
        $tokenRefreshToken = [
            "iat" => $issued_at,
            "exp" => $expiration_time2,
            "data" => $users
        ];

        // Secret Key
        $secret_key1 = "shirtTsh";
        $secret_keyRefreshToken1 = "RefreshTokenShirtTsh";

        // สร้าง JWT และ Refresh Token
        $jwt = JWT::encode($token, $secret_key1, 'HS256');
        $RefreshToken = JWT::encode($tokenRefreshToken, $secret_keyRefreshToken1, 'HS256');

        // บันทึกเวลาล็อกอินล่าสุด
        $stmt = $dbh->prepare("UPDATE users SET last_login = current_timestamp WHERE employee_code = ?");
        $stmt->bindParam(1, $employee_code);
        $stmt->execute();

        // ส่งข้อมูลกลับ
        echo json_encode([
            "status" => "ok",
            "message" => "Logged in",
            "accessToken" => $jwt,
            "refreshToken" => $RefreshToken,
            "user" => $users,
            "expiration_time" => $expiration_time
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "User not found"]);
    }
    
} catch (Exception $e) {
    //    $dbh->rollBack();

    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
}
