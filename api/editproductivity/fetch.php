<?php
include "../config/jwt.php";
$input = json_decode(file_get_contents("php://input"), true);


$category = $input["category"] ?? "IPD";
$div = $input["div"] ?? ""; // <<== เพิ่มบรรทัดนี้เพื่อให้ $div มีค่า
$date = $input["date"] ?? date("Y-m-d");

try {
    $query = "
        SELECT 
            w.department,
            w.ward_id,
            p.date,
            p.rn_actual,
            p.na_actual,
            p.visit_count,
            nh.NHPWU,
            u.employee_code
        FROM productivity p
        JOIN ward w ON p.ward_id = w.ward_id
        JOIN nursing_hours nh ON p.NH_id = nh.NH_id
        JOIN users u ON p.employee_code = u.employee_code
        WHERE w.category = :category
        AND w.department = :div
        ORDER BY w.department, p.date DESC
    ";

    $stmt = $dbh->prepare($query);
    $stmt->bindParam(":category", $category);
    $stmt->bindParam(":div", $div);
    $stmt->execute();
    $data = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $ward = $row['department'];

        $response = @file_get_contents("http://192.168.2.21/productivity/getWardNow.php?IOPD=$category&ward=" . urlencode($ward));
        $total = json_decode($response, true);

        $data[] = array(
            'NHPWU' => $row['NHPWU'],
            'date' => $row['date'],
            'department' => $row['department'],
            'employee_code' => $row['employee_code'],
            'na_actual' => (int)$row['na_actual'],
            'rn_actual' => (int)$row['rn_actual'],
            'visit_count' => $total,
            'ward_id' => $row['ward_id']
        );
    }

    echo json_encode([
        "status" => "success",
        "data" => $data
    ]);

} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
// 55