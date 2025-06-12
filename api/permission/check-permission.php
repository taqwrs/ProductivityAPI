<?php
include "../config/jwt.php";
$input = json_decode(file_get_contents('php://input'));
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(array("status" => "error", "message" => "post method!!!"));
    die();
}
try {
    $menuPath = $input->menuPath;
    $query = "SELECT * FROM menu LEFT JOIN permission ON menu.id = permission.menu_id WHERE menu.path_name = ? AND permission.role_id = ? AND permission.status = 1" ;

    $stmt = $dbh->prepare($query);
    $stmt->bindParam(1, $menuPath);
    $stmt->bindParam(2, $role_id);
    $stmt->execute();
    if ($stmt->rowCount() > 0) {
        echo json_encode(["status" => "success", "message" => "Access granted"]);
    } else {
        // ไม่มีสิทธิ์: ส่ง HTTP 403 Forbidden
        http_response_code(403); // Forbidden
        echo json_encode(["status" => "error", "message" => "Access denied"]);
    }


} catch (Exception $e) {
    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
}
