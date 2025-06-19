<?php
include "../config/jwt.php";
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "POST method required"]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);

if (isset($input['data']) && is_array($input['data'])) {
    $data = $input['data'];
    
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
                    ':employee_code' => isset($row['employee_code']) ? $row['employee_code'] : null
                ]);
            } else {
                $insertStmt->execute([
                    ':ward' => $row['ward'],
                    ':day' => $row['day'],
                    ':month' => $row['month'],
                    ':year' => $row['year'],
                    ':rn' => $row['rn'],
                    ':na' => $row['na'],
                    ':employee_code' => isset($row['employee_code']) ? $row['employee_code'] : null
                ]);
            }

            $affected++;
        }

        echo json_encode(["status" => "success", "message" => "Updated $affected rows."]);

    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
} else {
    try {
        $query = "SELECT * FROM `TB_default` ORDER BY year DESC, month ASC, day ASC";
        $stmt = $dbh->prepare($query);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(["status" => "ok", "data" => $results]);
        } else {
            echo json_encode(["status" => "ok", "data" => []]);
        }

    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}