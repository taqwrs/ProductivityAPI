<?php
include "../config/jwt.php";
$input = json_decode(file_get_contents("php://input"), true);


$category = $input["category"] ?? "IPD";
$date     = $input["date"] ?? date("Y-m-d"); 

try {
    $query = "
        SELECT 
            w.department,
            w.ward_id,
            p.date,
            p.rn_actual,
            p.na_actual,
            p.productivity_score,
            p.visit_count,
            nh.NHPWU,
            u.employee_code
        FROM productivity p
        JOIN ward w ON p.ward_id = w.ward_id
        JOIN nursing_hours nh ON p.NH_id = nh.NH_id
        JOIN users u ON p.employee_code = u.employee_code
        WHERE w.category = :category
        ORDER BY w.department, p.date DESC
    ";
    
    $stmt = $dbh->prepare($query);
    $stmt->bindParam(":category", $category);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "success",
        "data" => $result
    ]);

} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
