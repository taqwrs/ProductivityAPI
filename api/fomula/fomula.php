<?php
include "../config/jwt.php";
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "POST method required"]);
    exit;
}

try {
    $query = "
    SELECT 
        w.department,
        w.category,
        nh.NHPWU,
        nh.FTE_1,
        nh.date
        FROM nursing_hours nh
        INNER JOIN ward w ON nh.ward_id = w.ward_id
        WHERE nh.active = 1
        AND nh.date = (
        SELECT MAX(nh2.date) 
        FROM nursing_hours nh2 
        WHERE nh2.ward_id = nh.ward_id AND nh2.active = 1
    )
    GROUP BY nh.ward_id
";
    $stmt = $dbh->prepare($query);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(["status" => "success", "data" => $results]);
    } else {
        echo json_encode(["status" => "error", "message" => "No data found"]);
    }

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
