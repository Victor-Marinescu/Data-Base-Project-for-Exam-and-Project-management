<?php
require __DIR__ . '/db.php';

$id_sala = (int) $_GET['id_sala'];
$date = $_GET['date'];
$start_req_str = $_GET['ora_start'];
$durata_req = (int) $_GET['durata'];

// 1. Calculam intervalul solicitat (in secunde de la inceputul zilei)
$ts_start_req = strtotime($start_req_str);
$ts_end_req = $ts_start_req + ($durata_req * 60);

// 2. Luam toate examenele din acea sala si zi
$sql = "SELECT ora_start, durata_min FROM Examen WHERE id_sala = $id_sala AND CAST(data_examen AS DATE) = '$date'";
$res = $pdo->query($sql);
$exams = $res->fetchAll(PDO::FETCH_ASSOC);

$available = true;
$next_available = "";

foreach ($exams as $ex) {
    // Ora de start si final a examenului existent
    $ts_start_ex = strtotime($ex['ora_start']);
    // Adaugam 30 de minute buffer la finalul examenului existent
    $ts_end_ex_with_buffer = $ts_start_ex + ($ex['durata_min'] * 60) + 1800;

    if ($ts_start_req < $ts_end_ex_with_buffer && ($ts_end_req + 1800) > $ts_start_ex) {
        $available = false;
        // Afisam prima ora libera dupa acest examen
        $next_available = date("H:i", $ts_end_ex_with_buffer);
        break;
    }
}

echo json_encode(['available' => $available, 'next_available' => $next_available]);