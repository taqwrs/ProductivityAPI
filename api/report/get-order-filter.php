<?php
include "../config/jwt.php";
$input = json_decode(file_get_contents('php://input'));
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(array("status" => "error", "message" => "post method!!!"));
    die();
}
if (!isset($input->dataStart) || !isset($input->dateEnd)) {
    echo json_encode(array("status" => "error", "message" => "Missing dataStart or dateEnd"));
    die();
}
try {
    $dataStart = $input->dataStart;
    $dateEnd = $input->dateEnd;

    // SQL query
    $query = "
        SELECT
            MONTH(p.date) AS month_number,
            w.department,
            w.category,
            AVG(p.productivity_score) AS avg_productivity
        FROM history p
        LEFT JOIN ward w ON p.ward_id = w.ward_id
        WHERE p.date BETWEEN :dataStart AND :dateEnd
        GROUP BY month_number, w.department, w.category
        ORDER BY month_number ASC, w.department ASC;
    ";

    $stmt = $dbh->prepare($query);
    $stmt->bindParam(':dataStart', $dataStart);
    $stmt->bindParam(':dateEnd', $dateEnd);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // แผนที่เดือนเป็นภาษาไทย
    $thaiMonths = [
        1 => 'มกราคม',
        2 => 'กุมภาพันธ์',
        3 => 'มีนาคม',
        4 => 'เมษายน',
        5 => 'พฤษภาคม',
        6 => 'มิถุนายน',
        7 => 'กรกฎาคม',
        8 => 'สิงหาคม',
        9 => 'กันยายน',
        10 => 'ตุลาคม',
        11 => 'พฤศจิกายน',
        12 => 'ธันวาคม'
    ];

    $formatted = [];

    foreach ($results as $row) {
        $monthNum = (int)$row['month_number'];
        $monthName = $thaiMonths[$monthNum] ?? 'ไม่ทราบเดือน';
        $department = $row['department'];
        $category = strtolower(trim($row['category'])); // ex: "opd", "ipd", "special"
        $avgScore = round(floatval($row['avg_productivity']), 2);

        // สร้างข้อมูลเดือนหากยังไม่มี
        if (!isset($formatted[$monthNum])) {
            $formatted[$monthNum] = [
                'month' => $monthName,
                'opd' => [],
                'ipd' => [],
                'special' => []
            ];
        }

        // ใส่ข้อมูลลงใน category ที่ถูกต้อง
        if (in_array($category, ['opd', 'ipd', 'special'])) {
            $formatted[$monthNum][$category][$department] = $avgScore;
        }
    }

    // เรียงตามเดือน
    ksort($formatted);
    $formatted = array_values($formatted);

    echo json_encode($formatted);
} catch (Exception $e) {
    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
}
