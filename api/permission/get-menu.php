<?php
include "../config/jwt.php";
$input = json_decode(file_get_contents('php://input'));
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(array("status" => "error", "message" => "post method!!!"));
    die();
}
try {
     $role_id = $input->role_id; // ต้องแน่ใจว่า React ส่ง role_id มาด้วย

    $query = "SELECT menu.id, menu.name, menu.path_name 
              FROM menu 
              LEFT JOIN permission ON menu.id = permission.menu_id 
              WHERE permission.role_id = ? AND permission.status = 1";

    $stmt = $dbh->prepare($query);
    $stmt->execute([$role_id]);

    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["status" => "ok", "menus" => $results]);

} catch (Exception $e) {
    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
}
