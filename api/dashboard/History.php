<!-- <?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

include "../config/jwt.php";

$input = json_decode(file_get_contents('php://input'));

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(array("status" => "error", "message" => "GET method required"));
    die();
}

try {
    $dat = $input->dat;
    $query = "
        SELECT * From history
        WHERE date = ?
    //    SELECT 
    //       *
    //     FROM 
    //         intern_productivity.nursing_hours nh
    //     INNER JOIN 
    //         intern_productivity.productivity p 
    //     ON 
    //         nh.NH_id = p.NH_id
    //     INNER JOIN ward w 
    //     ON
    //     	nh.ward_id = w.ward_id
    //     WHERE w.category = ?
    ";

    $stmt = $dbh->prepare($query);
    $stmt->bindParam(1, $dat);

    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(["status" => "success", "data" => $results]);
    } else {
        echo json_encode(["status" => "error", "message" => "No data found"]);
    }
} catch (Exception $e) {
    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
}
 -->
