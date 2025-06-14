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
    // $dep = $input->dep;
    $query = "
       SELECT 
          *
        FROM 
            intern_productivity.nursing_hours nh
        INNER JOIN 
            intern_productivity.productivity p 
        ON 
            nh.NH_id = p.NH_id
        INNER JOIN ward w 
        ON
        	nh.ward_id = w.ward_id
    ";
    $stmt = $dbh->prepare($query);
    $stmt->execute();
    $data = null;
    while ($result = $stmt->fetchAll(PDO::FETCH_ASSOC)) {
        var_dump($result);
        if ($data == null) {
            $data = [];
        }
        $ward = $result['department'];
        $url = "http://192.168.2.21/productivity/getWardNow.php?ward=" . urlencode($ward);
        $response = @file_get_contents($url);
        $total = is_int($data) ? $data : ($data['TOTAL'] ?? null);

        $TotalHN_dy = $result['NHPWU'] * $total;
        $totalActual = $result['Total_Actual'];

        $productivity = ($TotalHN_dy * 100) / $totalActual;


        echo $ward.' : '.$productivity;
        // $data[] = array(

        // );
    }

    echo json_encode(["status" => "success", "data" => $results]);

    // if (1 == 1) {
    //     // $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    //     echo json_encode(["status" => "success", "data" => $results]);
    // } else {
    //     echo json_encode(["status" => "error", "message" => "No data found"]);
    // }
} catch (Exception $e) {
    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
}


//   SELECT * From history
//           WHERE dat = ?