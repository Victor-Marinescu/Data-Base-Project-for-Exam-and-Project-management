<?php
session_start();
// incarca conexiunea PDO ($pdo)
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

try {
    $sql = "SELECT id_utilizator, username, parola_hash, rol 
           FROM Utilizator 
           WHERE username = ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);


    if ($user && $password === $user['parola_hash']) {

        session_regenerate_id(true);

        // Login reusit
        $_SESSION['user'] = [
            "id" => $user["id_utilizator"],
            "username" => $user["username"],
            "rol" => $user["rol"]
        ];

        header("Location: facultati.php");
        exit;
    } else {
        header("Location: index.php?error=" . urlencode("Date incorecte"));
        exit;
    }
} catch (PDOException $e) {
    error_log("Eroare login SQL: " . $e->getMessage());
    header("Location: index.php?error=" . urlencode("Eroare la baza de date."));
    exit;
}