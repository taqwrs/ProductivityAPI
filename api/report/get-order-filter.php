<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

include "../config/jwt.php";

$input = json_decode(file_get_contents('php://input'));

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(array("status" => "error", "message" => "POST method required"));
    die();
}

try {
     $dep = $input->dep ?? '';
    $startDate = $input->startDate ?? '';
    $endDate = $input->endDate ?? '';

    $query = "
        SELECT 
            h.date,
            h.employee_code,
            h.history_id,
            h.ward_id,
            w.department,
            w.category,
            h.visit_count,
            h.NHPWU,
            h.TotalHN_dy,
            h.FTE_1,
            h.rn_actual,
            h.rn_actual_ADJ,
            h.na_actual,
            h.na_actual_ADJ,
            h.total_actual,
            h.productivity_score
        FROM intern_productivity.history h
        INNER JOIN intern_productivity.ward w ON h.ward_id = w.ward_id
        WHERE w.category = :dep
    ";

    // เพิ่มกรองวันที่ ถ้ามีการส่งค่ามา
    if (!empty($startDate) && !empty($endDate)) {
        $query .= " AND h.date BETWEEN :startDate AND :endDate";
    }

    $query .= " ORDER BY h.date DESC";

    $stmt = $dbh->prepare($query);
    $stmt->bindParam(":dep", $dep);

    if (!empty($startDate) && !empty($endDate)) {
        $stmt->bindParam(":startDate", $startDate);
        $stmt->bindParam(":endDate", $endDate);
    }

    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $data = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            error_log("visit_count: " . var_export($row['visit_count'], true)); 
            $data[] = [
                'date' => $row['date'],
                'department' => $row['department'],
                'category' => $row['category'],
                'visit_count' => $row['visit_count'],
                'NHPWU' => $row['NHPWU'],
                'TotalHN_dy' => $row['TotalHN_dy'],
                'FTE_1' => $row['FTE_1'],
                'rn_actual' => ($row['rn_actual_ADJ'] !== null ? $row['rn_actual_ADJ'] : $row['rn_actual']),
                'na_actual' => ($row['na_actual_ADJ'] !== null ? $row['na_actual_ADJ'] : $row['na_actual']),
                // 'na_actual' => $row['na_actual'],
                // 'na_actual_ADJ' => $row['na_actual_ADJ'],
                'total_actual' => $row['total_actual'],
                'productivity_score' => $row['productivity_score'],
            ];
        }

        echo json_encode(["status" => "success", "data" => $data]);
    } else {
        echo json_encode(["status" => "error", "message" => "No data found"]);
    }
} catch (Exception $e) {
    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
}
