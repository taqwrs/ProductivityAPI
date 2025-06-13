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
        throw new Exception("Missing role_id or permissions array");
    }

    // ดึง path_name ทั้งหมดในเมนู
    $stmt = $dbh->prepare("SELECT id, path_name FROM menu");
    $stmt->execute();
    $menus = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $menuMap = [];
    foreach ($menus as $menu) {
        $menuMap[$menu['path_name']] = $menu['id'];
    }

    foreach ($menuMap as $path => $menu_id) {
        $status = in_array($path, $permissions) ? 1 : 0;

        // ตรวจสอบว่ามี record เดิมอยู่หรือยัง
        $check = $dbh->prepare("SELECT * FROM permission WHERE role_id = ? AND menu_id = ?");
        $check->execute([$role_id, $menu_id]);

        if ($check->rowCount() > 0) {
            // ถ้ามีแล้ว -> update status
            $update = $dbh->prepare("UPDATE permission SET status = ? WHERE role_id = ? AND menu_id = ?");
            $update->execute([$status, $role_id, $menu_id]);
        } else {
            // ถ้ายังไม่มี -> insert ใหม่
            $insert = $dbh->prepare("INSERT INTO permission (role_id, menu_id, status) VALUES (?, ?, ?)");
            $insert->execute([$role_id, $menu_id, $status]);
        }
    }

    echo json_encode(["status" => "ok", "message" => "Permission updated successfully"]);
    
} catch (Exception $e) {
    //    $dbh->rollBack();

    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
}
