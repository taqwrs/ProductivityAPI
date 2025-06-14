<?php
include "../config/jwt.php";
$input = json_decode(file_get_contents('php://input'));
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(array("status" => "error", "message" => "post method!!!"));
    die();
}
try {
    // ถ้ามี role_id ให้ดึงเมนูทั้งหมด และดูว่าบทบาทนี้มีสิทธิ์ (status) หรือไม่ในแต่ละเมนู
    if (!empty($input->role_id)) {
        $role_id = $input->role_id;

        // สร้างคำสั่ง SQL:
        // - ดึงข้อมูลเมนูทั้งหมดจากตาราง menu
        // - ใช้ LEFT JOIN กับ permission เพื่อตรวจสอบว่า role_id นี้มีสิทธิ์เข้าถึงเมนูหรือไม่
        // - หากไม่มีสิทธิ์ใน permission จะได้ status = null
        $query = "SELECT menu.id, menu.name, menu.path_name, permission.status
              FROM menu
              LEFT JOIN permission ON menu.id = permission.menu_id AND permission.role_id = ?
              GROUP BY menu.id";

        $stmt = $dbh->prepare($query);
        $stmt->execute([$role_id]);
    } else {
        // ถ้าไม่มีการส่ง role_id มา แสดงว่าใช้สำหรับตอนสร้าง role ใหม่
        // ดังนั้นให้ดึงเมนูทั้งหมด และใส่ status = 0 เป็นค่า default (ยังไม่มีสิทธิ์)
        $query = "SELECT id, name, path_name, 0 as status FROM menu";
        $stmt = $dbh->prepare($query);
        $stmt->execute();
    }

    // แปลงผลลัพธ์ให้อยู่ในรูปแบบ array
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ส่งผลลัพธ์กลับในรูปแบบ JSON
    echo json_encode(["status" => "ok", "menus" => $results]);
} catch (Exception $e) {
    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
}

// โค้ดนี้มีหน้าที่ในการ ดึงรายการเมนูทั้งหมดในระบบ พร้อมกับสถานะ status ที่แสดงว่า บทบาท (role) 
// ที่ระบุ (role_id) มีสิทธิ์เข้าถึงเมนูแต่ละรายการหรือไม่ (1 = มีสิทธิ์, 0 = ไม่มีสิทธิ์)