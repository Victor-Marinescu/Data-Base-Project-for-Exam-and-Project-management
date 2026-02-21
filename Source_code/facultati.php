<?php
session_start();
// Verifica daca utilizatorul este logat
if (!isset($_SESSION['user'])) {
    header("Location: index.php?error=" . urlencode("Te rog autentifica-te."));
    exit;
}

// incarca conexiunea PDO ($pdo)
require __DIR__ . '/db.php';

$user_role = $_SESSION['user']['rol'];
$username = $_SESSION['user']['username'];

$facultati = [];
try {
    $stmt = $pdo->query("SELECT id_facultate, nume_facultate FROM Facultate ORDER BY nume_facultate");
    $facultati = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Eroare la preluarea facultatilor: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="ro">

<head>
    <meta charset="UTF-8">
    <title>Portal Universitar - Dashboard</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            background: #f4f7f6;
            color: #333;
        }

        header {
            background: #2c3e50;
            color: white;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .container {
            padding: 40px;
            max-width: 1200px;
            margin: auto;
        }

        .welcome-msg {
            margin-bottom: 30px;
        }

        .action-grid {
            display: flex;
            gap: 25px;
            margin-bottom: 40px;
        }

        .action-card {
            flex: 1;
            max-width: 400px;
            padding: 25px;
            border-radius: 12px;
            color: white;
            text-decoration: none;
            transition: transform 0.3s;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .action-card:hover {
            transform: translateY(-5px);
        }

        .btn-note-student {
            background: #9b59b6;
        }

        .btn-note-profesor {
            background: #e67e22;
        }


        .action-card h3 {
            margin: 0 0 10px 0;
        }

        .action-card p {
            margin: 0;
            opacity: 0.9;
            font-size: 0.9rem;
        }

        .grid-facultati {
            display: flex;
            flex-wrap: wrap;
            gap: 25px;
        }

        .facultate-card {
            background: white;
            border: none;
            padding: 30px 20px;
            border-radius: 12px;
            width: 250px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .facultate-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 20px rgba(0, 0, 0, 0.1);
        }

        .facultate-card h4 {
            margin: 0 0 20px 0;
            font-size: 1.2rem;
            color: #2c3e50;
            min-height: 3rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-acces {
            display: inline-block;
            padding: 10px 20px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            transition: background 0.2s;
        }

        .btn-acces:hover {
            background: #2980b9;
        }

        .logout-link {
            color: #ecf0f1;
            text-decoration: none;
            font-weight: bold;
            padding: 8px 15px;
            border: 1px solid #e74c3c;
            border-radius: 5px;
            background: #e74c3c;
            transition: 0.3s;
        }

        .logout-link:hover {
            background: transparent;
            color: #e74c3c;
        }

        hr {
            border: 0;
            border-top: 1px solid #ddd;
            margin: 40px 0;
        }
    </style>
</head>

<body>

    <header>
        <div>
            <strong style="font-size: 1.5rem;">Portal Universitar</strong>
        </div>
        <a href="logout.php" class="logout-link">Logout</a>
    </header>

    <div class="container">
        <div class="welcome-msg">
            <h2>Bun venit, <?= htmlspecialchars($username) ?>!</h2>
            <p>Esti logat cu rolul de <strong><?= ucfirst(htmlspecialchars($user_role)) ?></strong>.</p>
        </div>

        <div class="action-grid">
            <?php if ($user_role === 'student'): ?>
                <a href="note_student.php" class="action-card btn-note-student">
                    <h3>Notele Mele</h3>
                    <p>Consulta situatia ta scolara si rezultatele la examene/proiecte.</p>
                </a>
            <?php elseif ($user_role === 'profesor'): ?>
                <a href="gestiune_note.php" class="action-card btn-note-profesor">
                    <h3>Gestiune Note</h3>
                    <p>Introdu sau modifica notele studentilor la materiile predate.</p>
                </a>
            <?php endif; ?>
        </div>

        <hr>

        <h3>Selecteaza Facultatea pentru vizualizare calendar:</h3>

        <div class="grid-facultati">
            <?php if (empty($facultati)): ?>
                <p>Nu s-au putut prelua facultatile.</p>
            <?php else: ?>
                <?php foreach ($facultati as $f): ?>
                    <div class="facultate-card">
                        <h4><?= htmlspecialchars($f['nume_facultate']) ?></h4>
                        <a href="calendar.php?faculty_id=<?= (int) $f['id_facultate'] ?>&faculty_name=<?= urlencode($f['nume_facultate']) ?>"
                            class="btn-acces">Acceseaza Calendar</a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</body>

</html>