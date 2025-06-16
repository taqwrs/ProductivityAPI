<?php
include "../config/jwt.php";
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "POST method required"]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);
$data = isset($input['data']) ? $input['data'] : null;

if (!$data || !is_array($data)) {
    echo json_encode(["status" => "error", "message" => "Missing or invalid data"]);
    exit;
}

try {
    $query = "
        INSERT INTO `TB_default` (`ward`, `day`, `month`, `year`, `rn`, `na`, `employee_code`)
        VALUES (:ward, :day, :month, :year, :rn, :na, :employee_code)
    ";

    $stmt = $dbh->prepare($query);
    $inserted = 0;

    foreach ($data as $row) {
        $stmt->execute([
            ':ward' => $row['ward'],
            ':day' => $row['day'],
            ':month' => $row['month'],
            ':year' => $row['year'],
            ':rn' => $row['rn'],
            ':na' => $row['na'],
            ':employee_code' => $employee_code
        ]);
        $inserted++;
    }

    echo json_encode(["status" => "success", "message" => "Inserted $inserted rows."]);

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
