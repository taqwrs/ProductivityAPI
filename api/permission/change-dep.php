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

      $div = $input->department ?? '';
    $employee_code = $input->employee_code ?? '';

    if (!$div || !$employee_code) {
        throw new Exception("Missing department or employee_code");
    }

    // Update department
    $stmt = $dbh->prepare("UPDATE `users` SET `department` = ? WHERE `employee_code` = ?");
    $stmt->bindParam(1, $div);
    $stmt->bindParam(2, $employee_code);
    if (!$stmt->execute()) {
        throw new Exception("UPDATE department failed");
    }

    // Query updated user data
    $query = "SELECT users.*, ward.full_name AS department_name 
              FROM users 
              LEFT JOIN ward ON users.department = ward.department 
              WHERE users.employee_code = ?";
    $stmt = $dbh->prepare($query);
    $stmt->bindParam(1, $employee_code);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        $user = [
            "employee_code" => $result['employee_code'],
            "name" => $result['full_name'],
            "department" => $result['department'],
            "department_name" => $result['department_name'] ?? '',
            "role_id" => $result['userLevel'],
            "first_login" => $result['first_login'],
            "last_login" => $result['last_login']
        ];

        $issued_at = time();
        $expiration_time = $issued_at + (60 * 24 * 60); // 1 day
        $expiration_time2 = $issued_at + (60 * 7 * 24 * 60); // 1 week

        $token = [
            "iat" => $issued_at,
            "exp" => $expiration_time,
            "data" => $user
        ];
        $tokenRefreshToken = [
            "iat" => $issued_at,
            "exp" => $expiration_time2,
            "data" => $user
        ];

        $secret_key1 = "shirtTsh";
        $secret_keyRefreshToken1 = "RefreshTokenShirtTsh";

        $jwt = JWT::encode($token, $secret_key1, 'HS256');
        $RefreshToken = JWT::encode($tokenRefreshToken, $secret_keyRefreshToken1, 'HS256');

        // Update login timestamp
        $stmt = $dbh->prepare("UPDATE users SET last_login = current_timestamp WHERE employee_code = ?");
        $stmt->bindParam(1, $employee_code);
        $stmt->execute();

        echo json_encode([
            "status" => "ok",
            "message" => "Logged in",
            "accessToken" => $jwt,
            "refreshToken" => $RefreshToken,
            "user" => $user,
            "expiration_time" => $expiration_time
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "User not found"]);
    }
    
} catch (Exception $e) {
    //    $dbh->rollBack();

    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
}
