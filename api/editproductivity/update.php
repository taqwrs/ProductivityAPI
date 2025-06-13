<?php
include "../config/jwt.php";
$input = json_decode(file_get_contents("php://input"), true);

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode([
        "status" => "error",
        "message" => "POST method required"
    ]);
    exit;
}

$department     = $input["department"] ?? null;
$rn_actual      = $input["rn_actual"] ?? null;
$na_actual      = $input["na_actual"] ?? null;

if (!$department || $rn_actual === null || $na_actual === null) {
    echo json_encode([
        "status" => "error",
        "message" => "ข้อมูลไม่ครบ: ต้องมี department, rn_actual, na_actual"
    ]);
    exit;
}

try {
    // แปลง department → ward_id
    $wardStmt = $dbh->prepare("SELECT ward_id FROM ward WHERE department = :department");
    $wardStmt->bindParam(":department", $department);
    $wardStmt->execute();
    $ward = $wardStmt->fetch(PDO::FETCH_ASSOC);

    if (!$ward) {
        echo json_encode([
            "status" => "error",
            "message" => "ไม่พบ ward ที่ชื่อ $department"
        ]);
        exit;
    }

    $ward_id = $ward["ward_id"];

    // ดึงข้อมูล productivity ล่าสุด
    $query = "
        SELECT 
            p.p_id, 
            p.visit_count, 
            nh.NHPWU, 
            nh.FTE_1
        FROM productivity p
        JOIN nursing_hours nh ON p.NH_id = nh.NH_id
        WHERE p.ward_id = :ward_id
        ORDER BY p.date DESC
        LIMIT 1
    ";
    $stmt = $dbh->prepare($query);
    $stmt->bindParam(':ward_id', $ward_id, PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->rowCount() === 0) {
        echo json_encode([
            "status" => "error",
            "message" => "ไม่พบข้อมูล productivity ที่จะอัปเดต"
        ]);
        exit;
    }

    $row              = $stmt->fetch(PDO::FETCH_ASSOC);
    $visit_count      = floatval($row['visit_count']);
    $NHPWU            = floatval($row['NHPWU']);
    $FTE_1            = floatval($row['FTE_1']);
    $productivity_id  = intval($row['p_id']);

    if ($FTE_1   <= 0) {
        echo json_encode([
            "status" => "error",
            "message" => "ค่า 1FTE ไม่ถูกต้อง"
        ]);
        exit;
    }

    // คำนวณ productivity score
    $totalActual        = ($rn_actual + $na_actual) * $FTE_1 ;
    $requiredHours      = $visit_count * $NHPWU;
    $productivity       = ($totalActual > 0) ? ($requiredHours * 100) / $totalActual : 0;
    $productivity_score = round($productivity, 2);

    // อัปเดตข้อมูลและฟิลด์ Date (วันที่แก้ไขล่าสุด)
    $update = "
        UPDATE productivity
        SET 
            rn_actual = :rn_actual,
            na_actual = :na_actual,
            Total_Actual = :Total_Actual,
            productivity_score = :productivity_score,
            `Date` = NOW()
        WHERE p_id = :p_id
    ";
    $updateStmt = $dbh->prepare($update);
    $updateStmt->bindParam(':rn_actual', $rn_actual, PDO::PARAM_INT);
    $updateStmt->bindParam(':na_actual', $na_actual, PDO::PARAM_INT);
    $updateStmt->bindParam(':productivity_score', $productivity_score);
    $updateStmt->bindParam(':Total_Actual', $totalActual);
    $updateStmt->bindParam(':p_id', $productivity_id, PDO::PARAM_INT);

    if ($updateStmt->execute()) {
        // ดึงวันที่ล่าสุดที่อัปเดตมาแสดง
        $dateStmt = $dbh->prepare("SELECT `Date` FROM productivity WHERE p_id = :p_id");
        $dateStmt->bindParam(':p_id', $productivity_id, PDO::PARAM_INT);
        $dateStmt->execute();
        $dateRow = $dateStmt->fetch(PDO::FETCH_ASSOC);
        $updatedDate = $dateRow ? $dateRow['Date'] : null;

        echo json_encode([
            "status" => "success",
            "message" => "อัปเดตข้อมูลสำเร็จ",
            "productivity_score" => $productivity_score,
            "Date" => $updatedDate
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "ไม่สามารถอัปเดตข้อมูลได้"
        ]);
    }

} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Exception: " . $e->getMessage()
    ]);
}
