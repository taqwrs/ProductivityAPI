<?php
include "../config/jwt.php";
$input = json_decode(file_get_contents('php://input'));
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(array("status" => "error", "message" => "post method!!!"));
    die();
}
try {
    // รับ action ที่ต้องการทำงานจาก input, ถ้าไม่มีให้ใช้ค่าเริ่มต้นเป็น 'get_roles'
$action = $input->action ?? 'get_roles';

switch ($action) {

    // ====== CASE 1: ตรวจสอบสิทธิ์เข้าถึงเมนู ======
    case 'check_permission':
        // ตรวจสอบว่าได้รับ path_name และ role_id มาครบหรือไม่
        if (!isset($input->path_name) || !isset($input->role_id)) {
            echo json_encode(["status" => "error", "message" => "Missing parameters"]);
            exit;
        }

        // ตรวจสอบว่า role_id นั้นมีสิทธิ์เข้าถึง path_name (เมนู) นี้หรือไม่
        $stmt = $dbh->prepare("
            SELECT menu.id 
            FROM menu 
            LEFT JOIN permission ON menu.id = permission.menu_id 
            WHERE menu.path_name = ? 
              AND permission.role_id = ? 
              AND permission.status = 1
        ");
        $stmt->execute([$input->path_name, $input->role_id]);

        // ถ้ามีสิทธิ์ ให้ตอบว่าเข้าถึงได้
        if ($stmt->rowCount() > 0) {
            echo json_encode(["status" => "ok", "message" => "Access granted"]);
        } else {
            // ถ้าไม่มีสิทธิ์ ส่ง HTTP 403 และแจ้งว่าเข้าถึงไม่ได้
            http_response_code(403);
            echo json_encode(["status" => "error", "message" => "Access denied"]);
        }
        break;

    // ====== CASE 2: เพิ่มบทบาทใหม่ ======
    case 'add_role':
        if (empty($input->role_name)) {
            echo json_encode(["status" => "error", "message" => "Missing role_name"]);
            exit;
        }

        // เพิ่ม role ใหม่เข้าไปในตาราง role
        $stmt = $dbh->prepare("INSERT INTO role (role_name) VALUES (?)");
        $stmt->execute([$input->role_name]);

        // ดึง ID ที่เพิ่มใหม่กลับมา
        $newRoleId = $dbh->lastInsertId();

        echo json_encode(["status" => "ok", "message" => "Role added", "role_id" => $newRoleId]);
        break;

    // ====== CASE 3: แก้ไขชื่อบทบาท ======
    case 'edit_role':
        if (empty($input->role_id) || empty($input->new_name)) {
            echo json_encode(["status" => "error", "message" => "Missing role_id or new_name"]);
            exit;
        }

        // อัปเดตชื่อ role
        $stmt = $dbh->prepare("UPDATE role SET role_name = ? WHERE role_id = ?");
        $stmt->execute([$input->new_name, $input->role_id]);

        echo json_encode(["status" => "ok", "message" => "Role updated"]);
        break;

    // ====== CASE 4: ลบบทบาท ======
    case 'delete_role':
        if (empty($input->role_id)) {
            echo json_encode(["status" => "error", "message" => "Missing role_id"]);
            exit;
        }

        // ลบสิทธิ์ทั้งหมดของ role นั้นออกก่อน
        $dbh->prepare("DELETE FROM permission WHERE role_id = ?")->execute([$input->role_id]);

        // ลบ role ออก
        $dbh->prepare("DELETE FROM role WHERE role_id = ?")->execute([$input->role_id]);

        echo json_encode(["status" => "ok", "message" => "Role deleted"]);
        break;

    // ====== CASE 5: ดึง role ทั้งหมด  ======
    case 'get_roles':
    default:
        // ดึงรายการ role ทั้งหมด พร้อมนับจำนวนผู้ใช้งาน และ path_name ที่แต่ละ role เข้าถึงได้
        $sql = "
            SELECT 
                r.role_id, 
                r.role_name, 
                COUNT(DISTINCT u.employee_code) AS user_count, 
                m.path_name 
            FROM role r 
            LEFT JOIN users u ON u.role_id = r.role_id 
            LEFT JOIN permission p ON p.role_id = r.role_id AND p.status = 1 
            LEFT JOIN menu m ON m.id = p.menu_id 
            GROUP BY r.role_id, m.path_name 
            ORDER BY r.role_id ASC
        ";

        $stmt = $dbh->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // รวมผลลัพธ์ให้แสดงเป็นแบบกลุ่ม role ละ 1 record
        $grouped = [];
        foreach ($rows as $row) {
            $roleId = $row['role_id'];
            if (!isset($grouped[$roleId])) {
                $grouped[$roleId] = [
                    "role_id" => $roleId,
                    "role_name" => $row['role_name'],
                    "user_count" => $row['user_count'],
                    "menus" => []
                ];
            }

            // ถ้า role นี้มีเมนู ให้ใส่เมนูเข้าไปในรายการ
            if (!empty($row['path_name'])) {
                $grouped[$roleId]["menus"][] = ["path_name" => $row['path_name']];
            }
        }

        // ส่ง response กลับในรูปแบบ JSON
        echo json_encode([
            "status" => "ok",
            "roles" => array_values($grouped) // แปลง associative array เป็น list ธรรมดา
        ]);
        break;
}

} catch (Exception $e) {
    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
}

// ตรวจสอบว่าสิทธิ์ (role_id) สามารถเข้าถึงเมนู (path_name) ได้หรือไม่

// เพิ่ม, แก้ไข, หรือลบบทบาท

// ดึงรายการบทบาททั้งหมด พร้อมนับจำนวนผู้ใช้ในแต่ละบทบาท และเมนูที่แต่ละบทบาทเข้าถึงได้