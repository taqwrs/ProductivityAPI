<?php
include "../config/jwt.php";
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "POST method required"]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);

if (!isset($input['data']) || !is_array($input['data'])) {
    echo json_encode(["status" => "error", "message" => "Data array is required"]);
    exit;
}

$data = $input['data'];

try {
    // Start transaction
    $dbh->beginTransaction();
    
    $insertQuery = "
        INSERT INTO `TB_default` (`ward`, `day`, `month`, `year`, `rn`, `na`, `employee_code`)
        VALUES (:ward, :day, :month, :year, :rn, :na, :employee_code)
    ";

    $insertStmt = $dbh->prepare($insertQuery);
    $affected = 0;
    $processed = 0;
    $errors = [];

    foreach ($data as $index => $row) {
        $processed++;
        
        // Validate required fields
        if (!isset($row['ward']) || !isset($row['day']) || !isset($row['month']) || !isset($row['year'])) {
            $errors[] = "Row $index: Missing required fields (ward, day, month, year)";
            continue;
        }

        $ward = $row['ward'];
        $day = (int)$row['day'];
        $month = (int)$row['month'];
        $year = (int)$row['year'];
        $rn = isset($row['rn']) ? $row['rn'] : null;
        $na = isset($row['na']) ? $row['na'] : null;
        
        try {
            $success = $insertStmt->execute([
                ':ward' => $ward,
                ':day' => $day,
                ':month' => $month,
                ':year' => $year,
                ':rn' => $rn,
                ':na' => $na,
                ':employee_code' => $employee_code,
            ]);
            
            if ($success && $insertStmt->rowCount() > 0) {
                $affected++;
            }
            
        } catch (PDOException $e) {
            $errors[] = "Row $index error: " . $e->getMessage();
        }
    }

    $dbh->commit();

    $response = [
        "status" => "success", 
        "message" => "Inserted $processed rows, affected $affected rows.",
        "details" => [
            "processed" => $processed,
            "affected" => $affected,
            "errors" => $errors
        ]
    ];
    
    echo json_encode($response);

} catch (Exception $e) {
    if ($dbh->inTransaction()) {
        $dbh->rollback();
    }
    echo json_encode([
        "status" => "error", 
        "message" => "Database error: " . $e->getMessage(),
        "trace" => $e->getTraceAsString()
    ]);
}
?>