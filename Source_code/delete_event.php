<?php
session_start();
require __DIR__ . '/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $type = $_POST['type'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    try {
        $pdo->beginTransaction();

        if ($type === 'exam') {
            // Pas 1: Stergem participarile
            $pdo->query("DELETE FROM Participare_Examen WHERE id_examen = $id");
            // Pas 2: Stergem examenul
            $pdo->query("DELETE FROM Examen WHERE id_examen = $id");

        } elseif ($type === 'project') {
            // Pas 1: Stergem participarile
            $pdo->query("DELETE FROM Participare_Proiect WHERE id_proiect = $id");            
            // Pas 2: Stergem proiectul
            $pdo->query("DELETE FROM Proiect WHERE id_proiect = $id");
        }

        $pdo->commit();
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        if ($pdo->inTransaction())
            $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}