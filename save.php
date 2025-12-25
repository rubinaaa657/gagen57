<?php
date_default_timezone_set('Europe/Moscow');
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(["success"=>false,"message"=>"Нет данных"]);
    exit;
}

$file = __DIR__ . "/bookings.csv";
$now = new DateTime();
$bookingDate = new DateTime($data['date'] ?? date("Y-m-d"));
$fromTime = DateTime::createFromFormat("H:i", $data['from']);

if ($bookingDate->format("Y-m-d") === $now->format("Y-m-d")) {
    if ($now > $fromTime) {
        echo json_encode([
            "success"=>false,
            "message"=>"Это время уже недоступно"
        ]);
        exit;
    }
}

$rows = [];
if (file_exists($file)) {
    $rows = array_map("str_getcsv", file($file));
}

$clean = [];
$clean[] = $rows[0]; 

foreach ($rows as $i => $row) {
    if ($i === 0) continue;

    [$date,$table,$from,$to] = $row;

    $end = new DateTime("$date $to");
    if ($end > $now) {
        $clean[] = $row;
    }
}

$newFrom = new DateTime($data['date']." ".$data['from']);
$newTo   = new DateTime($data['date']." ".$data['to']);

foreach ($clean as $i => $row) {
    if ($i === 0) continue;

    [$date,$table,$from,$to] = $row;

    if ($date === $data['date'] && $table == $data['table']) {
        $oldFrom = new DateTime("$date $from");
        $oldTo   = new DateTime("$date $to");

        if ($newFrom < $oldTo && $newTo > $oldFrom) {
            echo json_encode([
                "success"=>false,
                "message"=>"Этот столик уже забронирован, выберите другой."
            ]);
            exit;
        }
    }
}

$clean[] = [
    $data['date'],
    $data['table'],
    $data['from'],
    $data['to'],
    $data['name'],
    $data['surname'],
    $data['phone'],
    $data['comment']
];

// redoing
$fp = fopen($file, "w");
foreach ($clean as $row) {
    fputcsv($fp, $row);
}
fclose($fp);

echo json_encode(["success"=>true]);
