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
    // $dep = $input->dep ?? '';
    $startDate = $input->startDate ?? '';
    $endDate = $input->endDate ?? '';
    $filterType = $input->filterType ?? 'day';

    if ($filterType === 'day') {
        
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
                h.na_actual_ADJ
            FROM intern_productivity.history h
            INNER JOIN intern_productivity.ward w ON h.ward_id = w.ward_id
        ";

        if (!empty($startDate) && !empty($endDate)) {
            $query .= "Where h.date BETWEEN :startDate AND :endDate";
        }

        $query .= " ORDER BY h.date DESC";

        $stmt = $dbh->prepare($query);

        if (!empty($startDate) && !empty($endDate)) {
            $stmt->bindParam(":startDate", $startDate);
            $stmt->bindParam(":endDate", $endDate);
        }

        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $data = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $rn_actual = $row['rn_actual_ADJ'] ?? $row['rn_actual'];
                $na_actual = $row['na_actual_ADJ'] ?? $row['na_actual'];

                $total_actual = ($na_actual + $rn_actual) * $row['FTE_1'];
                $productivity_score = ($row['TotalHN_dy'] * 100) / ($total_actual ?: 1);

                $data[] = [
                    'date' => $row['date'],
                    'department' => $row['department'],
                    'category' => $row['category'],
                    'visit_count' => $row['visit_count'],
                    'NHPWU' => $row['NHPWU'],
                    'TotalHN_dy' => $row['TotalHN_dy'],
                    'FTE_1' => $row['FTE_1'],
                    'rn_actual' => $rn_actual,
                    'na_actual' => $na_actual,
                    'total_actual' => $total_actual,
                    'productivity_score' => round($productivity_score, 2),
                    'canCalculate' => true,
                    'message' => ''
                ];
            }

            echo json_encode([
                "status" => "success",
                "filterType" => $filterType,
                "startDate" => $startDate,
                "endDate" => $endDate,
                "data" => $data
            ]);
        } else {
            echo json_encode(["status" => "error", "message" => "No data found"]);
        }
    } elseif ($filterType === 'month') {

        $requiredDaysInMonth = 24; // กำหนดจำนวนวันที่ต้องมีในเดือนเพื่อคำนวณ
        $query = "
            SELECT *,
            AVG(productivity_score) AS productivity_score_mth,
            AVG(na_actual_ADJ) AS na_AVG,
            AVG(rn_actual_ADJ) AS rn_AVG,
            SUM(visit_count) AS visit_count_mth,
            SUM(TotalHN_dy) AS TotalHN_mth,
            ward.ward_id AS real_ward_id 
            FROM 
            `history` inner join ward on history.ward_id = ward.ward_id where history.date BETWEEN :startDate AND :endDate GROUP by ward.ward_id
        ";
        $stmt = $dbh->prepare($query);
        $stmt->bindParam(":startDate", $startDate);
        $stmt->bindParam(":endDate", $endDate);


        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $data = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

                $rn_actual = $row['rn_AVG'];
                $na_actual = $row['na_AVG'];
                $total_actual = ($rn_actual + $na_actual) * 24;
                $FTE_1 = $row['FTE_1'] * 24;
                $data[] = [
                    'date' => $row['date'],
                    'department' => $row['department'],
                    'category' => $row['category'],
                    'visit_count' => $row['visit_count_mth'],
                    'NHPWU' => $row['NHPWU'],
                    'TotalHN_dy' => $row['TotalHN_mth'],
                    'FTE_1' => $FTE_1,
                    'rn_actual' => $rn_actual,
                    'na_actual' => $na_actual,
                    'total_actual' => $total_actual,
                    'productivity_score' => $row['productivity_score_mth'],
                    'canCalculate' => true,
                    'message' => ''
                ];
            }

            echo json_encode([
                "status" => "success",
                "filterType" => $filterType,
                "startDate" => $startDate,
                "endDate" => $endDate,
                "data" => $data
            ]);
        } else {
            echo json_encode(["status" => "error", "message" => "No data found"]);
        }
    } elseif ($filterType === 'year') {

        $requiredDaysInYear = 289; // กำหนดจำนวนวันที่ต้องมีในปีเพื่อคำนวณ
        $query = "
            SELECT *,
            AVG(productivity_score) AS productivity_score_yr,
            AVG(na_actual_ADJ) AS na_AVG,
            AVG(rn_actual_ADJ) AS rn_AVG,
            SUM(visit_count) AS visit_count_yr,
            SUM(TotalHN_dy) AS TotalHN_yr,
            ward.ward_id AS real_ward_id 
            FROM 
            `history` inner join ward on history.ward_id = ward.ward_id where history.date BETWEEN :startDate AND :endDate GROUP by ward.ward_id
            ";

         $stmt = $dbh->prepare($query);
        $stmt->bindParam(":startDate", $startDate);
        $stmt->bindParam(":endDate", $endDate);


        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $data = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

                $rn_actual = $row['rn_AVG'];
                $na_actual = $row['na_AVG'];
                $total_actual = ($rn_actual + $na_actual) * 289;
                $FTE_1 = $row['FTE_1'] * 289;
                $data[] = [
                    'date' => $row['date'],
                    'department' => $row['department'],
                    'category' => $row['category'],
                    'visit_count' => $row['visit_count_yr'],
                    'NHPWU' => $row['NHPWU'],
                    'TotalHN_dy' => $row['TotalHN_yr'],
                    'FTE_1' => $FTE_1,
                    'rn_actual' => $rn_actual,
                    'na_actual' => $na_actual,
                    'total_actual' => $total_actual,
                    'productivity_score' => $row['productivity_score_yr'],
                    'canCalculate' => true,
                    'message' => ''
                ];
            }

            echo json_encode([
                "status" => "success",
                "filterType" => $filterType,
                "startDate" => $startDate,
                "endDate" => $endDate,
                "data" => $data
            ]);
        } else {
            echo json_encode(["status" => "error", "message" => "No data found"]);
        }
    }

} catch (Exception $e) {
    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
}
