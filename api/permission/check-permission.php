<?php
include "../config/jwt.php";
$input = json_decode(file_get_contents('php://input'));
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(array("status" => "error", "message" => "post method!!!"));
    die();
}
try {
    // รับข้อมูล JSON จาก request body แล้วแปลงเป็น object
    $input = json_decode(file_get_contents('php://input'));

    // ตรวจสอบว่ามีการส่ง menuPath และ role_id มาหรือไม่
    if (!isset($input->menuPath) || !isset($input->role_id)) {
        // ถ้าไม่มี menuPath หรือ role_id ให้ส่งข้อความ error กลับและหยุดการทำงาน
        echo json_encode(["status" => "error", "message" => "Missing menuPath or role_id"]);
        exit;
    }

    // ดึงค่าจาก input มาเก็บในตัวแปร
    $menuPath = $input->menuPath;
    $role_id = $input->role_id;

    // เขียน SQL query เพื่อเช็คว่ามีสิทธิ์เข้าถึงเมนูนั้นหรือไม่
    $query = "SELECT * FROM menu 
          LEFT JOIN permission ON menu.id = permission.menu_id 
          WHERE menu.path_name = ?            -- ตรวจสอบ path ของเมนู
          AND permission.role_id = ?          -- ตรวจสอบ role_id
          AND permission.status = 1";         // ตรวจสอบว่า permission เปิดใช้งานอยู่ (active)

    // เตรียมคำสั่ง SQL ด้วย PDO ป้องกัน SQL injection
    $stmt = $dbh->prepare($query);

    // ผูกค่าพารามิเตอร์เข้ากับตำแหน่ง `?` ใน SQL (แบบ positional)
    $stmt->bindParam(1, $menuPath);              // ค่า menuPath ตำแหน่งแรก
    $stmt->bindParam(2, $role_id, PDO::PARAM_INT); // ค่า role_id ตำแหน่งที่สอง แบบ INT

    // รันคำสั่ง SQL
    $stmt->execute();

    // ตรวจสอบว่ามีข้อมูลตรงเงื่อนไขหรือไม่
    if ($stmt->rowCount() > 0) {
        // ถ้ามีข้อมูล แสดงว่า role นี้มีสิทธิ์เข้าถึงเมนูนั้น
        echo json_encode(["status" => "success", "message" => "Access granted"]);
    } else {
        // ถ้าไม่มีข้อมูล แสดงว่าไม่มีสิทธิ์ เข้าถึงเมนูนั้น
        http_response_code(403); // ส่ง HTTP Status Code 403 Forbidden
        echo json_encode(["status" => "error", "message" => "Access denied"]);
    }
} catch (Exception $e) {
    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
}
