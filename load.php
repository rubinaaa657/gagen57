<?php
date_default_timezone_set('Europe/Moscow');
header('Content-Type: application/json');

$file = __DIR__ . "/bookings.csv";
$now = new DateTime();

$result = [
    "busyTables" => [],
    "busySlots" => []
];

if (!file_exists($file)) {
    echo json_encode($result);
    exit;
}
$rows = array_map('str_getcsv', file($file));
if (count($rows) === 0) {
    echo json_encode($result);
    exit;
}

$clean = [];
$clean[] = $rows[0];

foreach ($rows as $i => $row) {
    if ($i === 0) continue;

    $date  = trim($row[0], " \"");
    $table = trim($row[1], " \"");
    $from  = trim($row[2], " \"");
    $to    = trim($row[3], " \"");

    $start = DateTime::createFromFormat('Y-m-d H:i', "$date $from");
    $end   = DateTime::createFromFormat('Y-m-d H:i', "$date $to");

    if (!$start || !$end) continue;

    if ($end <= $now) continue;

    $clean[] = $row;

    if ($date === $now->format('Y-m-d') && $now >= $start && $now < $end) {
        $result['busyTables'][] = $table;
    }
    $result['busySlots'][$date][$table][] = [
        "from" => $from,
        "to"   => $to
    ];
}

$fp = fopen($file, 'w');
foreach ($clean as $row) {
    fputcsv($fp, $row);
}
fclose($fp);
echo json_encode(['message'=>'redoing','rows'=>count($clean)]);

echo json_encode($result);
