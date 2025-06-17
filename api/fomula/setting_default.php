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
    $insertQuery = "
        INSERT INTO `TB_default` (`ward`, `day`, `month`, `year`, `rn`, `na`, `employee_code`)
        VALUES (:ward, :day, :month, :year, :rn, :na, :employee_code)
    ";

    $updateQuery = "
        UPDATE `TB_default`
        SET `rn` = :rn, `na` = :na, `employee_code` = :employee_code
        WHERE `ward` = :ward AND `day` = :day AND `month` = :month AND `year` = :year
    ";

    $selectQuery = "
        SELECT COUNT(*) AS count
        FROM `TB_default`
        WHERE `ward` = :ward AND `day` = :day AND `month` = :month AND `year` = :year
    ";

    $insertStmt = $dbh->prepare($insertQuery);
    $updateStmt = $dbh->prepare($updateQuery);
    $selectStmt = $dbh->prepare($selectQuery);

    $affected = 0;

    foreach ($data as $row) {

        // เช็คว่ามี row นี้หรือยัง
        $selectStmt->execute([
            ':ward' => $row['ward'],
            ':day' => $row['day'],
            ':month' => $row['month'],
            ':year' => $row['year']
        ]);

        $count = $selectStmt->fetch(PDO::FETCH_ASSOC)['count'];

        if ($count > 0) {
            $updateStmt->execute([
                ':ward' => $row['ward'],
                ':day' => $row['day'],
                ':month' => $row['month'],
                ':year' => $row['year'],
                ':rn' => $row['rn'],
                ':na' => $row['na'],
                ':employee_code' => $employee_code
            ]);
        } else {
            $insertStmt->execute([
                ':ward' => $row['ward'],
                ':day' => $row['day'],
                ':month' => $row['month'],
                ':year' => $row['year'],
                ':rn' => $row['rn'],
                ':na' => $row['na'],
                ':employee_code' => $employee_code
            ]);
        }

        $affected++;
    }

    echo json_encode([
        "status" => "success",
        "message" => "Saved $affected rows."
    ]);

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
