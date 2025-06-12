<!-- <?php
include "../config/jwt.php";
$input = json_decode(file_get_contents('php://input'));
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(array("status" => "error", "message" => "post method!!!"));
    die();
}
try {
    $query = "
        SELECT 
            nh.id AS nursing_hour_id,
            nh.ward_id,
            nh.date,
            nh.nurse_count,
            p.id AS productivity_id,
            p.shift,
            p.productivity_score
        FROM 
            intern_productivity.nursing_hours nh
        INNER JOIN 
            intern_productivity.productivity p 
        ON 
            nh.id = p.nursing_hour_id
    ";

    $stmt = $dbh->prepare($query);
//    $stmt->bindParam(1, $menuPath);
//    $stmt->bindParam(2, $role_id);
    $stmt->execute();
    if ($stmt->rowCount() > 0) {
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode($results);
    } else {

        echo json_encode(["status" => "error", "message" => "error"]);
    }


} catch (Exception $e) {
    echo json_encode(array("status" => "error", "message" => $e->getMessage()));
} -->
