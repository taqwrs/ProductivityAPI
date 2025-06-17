<?php
include "../config/jwt.php";
$input = json_decode(file_get_contents("php://input"), true);

$category = $input["category"] ?? "IPD";
$div = $input["div"] ?? ""; // <<== เพิ่มบรรทัดนี้เพื่อให้ $div มีค่า
$date = $input["date"] ?? date("Y-m-d");

try {
    // ดึง role_id กับ department ของ user นี้มาก่อน
    $query_user = "SELECT * FROM users WHERE employee_code = :employee_code";
    $stmt1 = $dbh->prepare($query_user);
    $stmt1->bindParam(":employee_code", $employee_code);
    $stmt1->execute();

    while ($row = $stmt1->fetch(PDO::FETCH_ASSOC)) {
        $dep = $row['department'];
        $r_id = $row['role_id'];
    }

    // query หลัก
    $query = "
        SELECT 
            w.department,
            w.ward_id,
            p.date,
            p.rn_actual,
            p.rn_actual_ADJ,
            p.na_actual,
            p.na_actual_ADJ,
            p.visit_count,
            nh.NHPWU,
            u.employee_code
        FROM productivity p
        JOIN ward w ON p.ward_id = w.ward_id
        JOIN nursing_hours nh ON p.NH_id = nh.NH_id
        JOIN users u ON p.employee_code = u.employee_code
        WHERE 1 = 1
    ";

    // filter category
    if ($category !== "" && strtoupper($category) !== "ALL") {
        $query .= " AND w.category = :category";
    }

    // ถ้าไม่ใช่ role 9 หรือ 6 จะ filter ตาม department
    if ($r_id !== 9 && $r_id !== 6) {
        $query .= " AND w.department = :div";
    }

    $query .= " ORDER BY w.department, p.date DESC";

    // prepare query
    $stmt = $dbh->prepare($query);

    // bind param
    if ($category !== "" && strtoupper($category) !== "ALL") {
        $stmt->bindParam(":category", $category);
    }

    if ($r_id !== 9 && $r_id !== 6) {
        $stmt->bindParam(":div", $dep);
    }

    $stmt->execute();

    // เตรียม array data
    $data = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $ward = $row['department'];

        // ไปดึง visit_count ล่าสุดจาก API
        $response = @file_get_contents("http://192.168.2.21/productivity/getWardNow.php?IOPD=" . urlencode($category) . "&ward=" . urlencode($ward));
        $total = json_decode($response, true);

        // build array
        $data[] = array(
            'NHPWU' => $row['NHPWU'],
            'date' => $row['date'],
            'department' => $row['department'],
            'employee_code' => $row['employee_code'],
            'na_actual' => ($row['na_actual_ADJ'] !== null ? (int)$row['na_actual_ADJ'] : (int)$row['na_actual']),
            'rn_actual' => ($row['rn_actual_ADJ'] !== null ? (int)$row['rn_actual_ADJ'] : (int)$row['rn_actual']),
            'visit_count' => $total,
            'ward_id' => $row['ward_id']
        );
    }

    // return json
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
