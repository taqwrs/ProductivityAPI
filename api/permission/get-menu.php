<?php
include "../config/jwt.php";
$input = json_decode(file_get_contents('php://input'));
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(array("status" => "error", "message" => "post method!!!"));
    die();
}
try {
    // รับข้อมูล JSON จาก HTTP request body และแปลงเป็น object
    $input = json_decode(file_get_contents('php://input'));

    // ตรวจสอบว่ามีการส่ง role_id มาหรือไม่
    if (!isset($input->role_id)) {
        // หากไม่มี role_id ส่งกลับข้อความ error เป็น JSON แล้วหยุดการทำงาน
        echo json_encode(["status" => "error", "message" => "Missing role_id."]);
        exit;
    }

    // ดึงค่า role_id จาก input
    $role_id = $input->role_id;

    // เขียน SQL query เพื่อดึงเมนูทั้งหมด พร้อมข้อมูล permission สำหรับ role_id ที่กำหนด
    $query = "SELECT 
            menu.id AS menu_id,           -- ID ของเมนู
            menu.name AS menu_name,       -- ชื่อเมนู
            menu.path_name,               -- path หรือ route ของเมนู
            permission.status           -- สถานะว่าเมนูนี้ active สำหรับ role_id นั้นหรือไม่
          FROM menu 
          LEFT JOIN permission 
            ON menu.id = permission.menu_id   -- เชื่อมเมนูแต่ละรายการกับ permission
            AND permission.role_id = :role_id"; // โดยเฉพาะเฉพาะ role_id ที่รับมา

    // เตรียมคำสั่ง SQL ด้วย PDO เพื่อป้องกัน SQL injection
    $stmt = $dbh->prepare($query);

    // ผูกค่าของ role_id เข้ากับ parameter :role_id
    $stmt->bindParam(':role_id', $role_id, PDO::PARAM_INT);

    // รันคำสั่ง SQL
    $stmt->execute();

    // ดึงผลลัพธ์ทั้งหมดในรูปแบบ associative array
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ส่งข้อมูลกลับในรูปแบบ JSON พร้อมสถานะ success
    echo json_encode(["status" => "success", "data" => $results]);
} catch (Exception $e) {
    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
}
