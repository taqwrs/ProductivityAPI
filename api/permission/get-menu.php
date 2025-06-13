<?php
include "../config/jwt.php";
$input = json_decode(file_get_contents('php://input'));
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(array("status" => "error", "message" => "post method!!!"));
    die();
}
try {
     // ถ้ามี role_id ให้ดึงตามสิทธิ์ role นั้น
    if (!empty($input->role_id)) {
        $role_id = $input->role_id;

        $query = "SELECT menu.id, menu.name, menu.path_name, permission.status
                  FROM menu
                  LEFT JOIN permission ON menu.id = permission.menu_id AND permission.role_id = ?
                  GROUP BY menu.id";

        $stmt = $dbh->prepare($query);
        $stmt->execute([$role_id]);
    } else {
        // ถ้าไม่มี role_id ให้ดึงเมนูทั้งหมด โดยตั้ง status เป็น 0 (default)
        $query = "SELECT id, name, path_name, 0 as status FROM menu";
        $stmt = $dbh->prepare($query);
        $stmt->execute();
    }

    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["status" => "ok", "menus" => $results]);

} catch (Exception $e) {
    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
}
