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

    $role_id = $input->role_id ?? null;
    $permissions = $input->permissions ?? [];

    if (!$role_id || !is_array($permissions)) {
        throw new Exception("Missing role_id or permissions");
    }

    // ลบสิทธิ์เก่าก่อน
    $stmt = $dbh->prepare("DELETE FROM permission WHERE role_id = ?");
    $stmt->execute([$role_id]);

    // เพิ่มสิทธิ์ใหม่
    $insert = $dbh->prepare("INSERT INTO permission (role_id, menu_id, status) VALUES (?, ?, 1)");
    $getMenuId = $dbh->prepare("SELECT id FROM menu WHERE path_name = ?");

    foreach ($permissions as $path) {
        $getMenuId->execute([$path]);
        $menu = $getMenuId->fetch(PDO::FETCH_ASSOC);
        if ($menu) {
            $insert->execute([$role_id, $menu['id']]);
        }
    }

    echo json_encode(["status" => "ok", "message" => "Permission updated successfully"]);
    
} catch (Exception $e) {
    //    $dbh->rollBack();

    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
}
