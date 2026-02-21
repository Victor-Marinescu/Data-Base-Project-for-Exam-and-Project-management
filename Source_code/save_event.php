<?php
session_start();
require __DIR__ . '/db.php';
header('Content-Type: application/json');

// 1. Verificam drepturile de acces
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['rol'], ['admin', 'profesor'])) {
    echo json_encode(['status' => 'error', 'message' => 'Acces interzis.']);
    exit;
}

$type = $_POST['event_type'] ?? '';

try {
    $pdo->beginTransaction();

    if ($type === 'exam') {
        // Preluam datele
        $user_id = $_SESSION['user']['id'];
        $date = $_POST['date'];
        $ora = $_POST['ora_start'];
        $durata = (int) $_POST['durata_min'];
        $disc = (int) $_POST['id_disciplina'];
        $sala = (int) $_POST['id_sala'];
        $grupa = (int) $_POST['id_grupa'];

        // Validare: Limitare la un singur examen per grupa la aceasta materie
        $checkSql = "SELECT COUNT(*) FROM Examen WHERE id_disciplina = $disc AND id_grupa = $grupa";
        $exists = $pdo->query($checkSql)->fetchColumn();

        if ($exists > 0) {
            throw new Exception("Aceasta grupa are deja un examen programat la materia selectata!");
        }

        // Obtinem id_profesor
        $resP = $pdo->query("SELECT id_profesor FROM Profesor WHERE id_utilizator = $user_id");
        $id_prof = $resP->fetchColumn();
        if (!$id_prof)
            throw new Exception("Eroare: Nu s-a identificat profilul de profesor.");

        // Inseram examenul
        $sqlEx = "INSERT INTO Examen (data_examen, ora_start, durata_min, id_disciplina, id_sala, id_profesor, id_grupa) 
                  VALUES ('$date', '$ora', $durata, $disc, $sala, $id_prof, $grupa)";
        $pdo->query($sqlEx);

        $examen_id = $pdo->lastInsertId();

        // Inscriem automat studentii
        $sqlSub = "INSERT INTO Participare_Examen (id_examen, id_student) 
                   SELECT $examen_id, id_utilizator FROM Student WHERE id_grupa = $grupa";
        $pdo->query($sqlSub);

    } elseif ($type === 'project') {
        $titlu = $_POST['nume'];
        $ds = $_POST['date_start'];
        $df = $_POST['data_deadline'];
        $disc = (int) $_POST['id_disciplina'];
        $grupa = (int) $_POST['id_grupa'];

        // Validare: Limitare la un singur proiect per grupa la aceasta materie
        $checkSqlP = "SELECT COUNT(*) FROM Proiect WHERE id_disciplina = $disc AND id_grupa = $grupa";
        $existsP = $pdo->query($checkSqlP)->fetchColumn();

        if ($existsP > 0) {
            throw new Exception("Aceasta grupa are deja un proiect activ la materia selectata!");
        }

        // Inseram proiectul
        $sqlPr = "INSERT INTO Proiect (titlu, data_start, data_final, id_disciplina, id_grupa) 
                  VALUES ('$titlu', '$ds', '$df', $disc, $grupa)";
        $pdo->query($sqlPr);

        $proiect_id = $pdo->lastInsertId();

        // Inscriem studentii in Participare_Proiect
        $sqlSubP = "INSERT INTO Participare_Proiect (id_proiect, id_student) 
                    SELECT $proiect_id, id_utilizator FROM Student WHERE id_grupa = $grupa";
        $pdo->query($sqlSubP);

    } else {
        throw new Exception("Tip de eveniment necunoscut.");
    }

    $pdo->commit();
    echo json_encode(['status' => 'success']);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Returnam eroarea pentru a fi afisata
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}