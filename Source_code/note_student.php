<?php
session_start();
require __DIR__ . '/db.php';

// Verificam daca utilizatorul este logat si daca are rolul de 'student'
if (!isset($_SESSION['user']) || $_SESSION['user']['rol'] !== 'student') {
    header("Location: facultati.php");
    exit;
}

// Preluam datele de identificare ale studentului din sesiune
$user_id = $_SESSION['user']['id']; // ID-ul unic al utilizatorului
$username = $_SESSION['user']['username'];

try {
    /*
      Navigam prin structura bazei de date pentru a gasi materiile specifice programului de studiu al studentului
      Calea: Utilizator -> Student -> Grupa -> Program Studiu -> Disciplina
     */
    $sql = "SELECT 
                D.denumire as materie, 
                PE.nota_finala as nota_examen, 
                PP.nota_finala as nota_proiect
            FROM Disciplina D
            JOIN Program_studiu PS ON D.id_program = PS.id_program
            JOIN Grupa G ON PS.id_program = G.id_program
            JOIN Student S ON G.id_grupa = S.id_grupa
            JOIN Utilizator U ON S.id_utilizator = U.id_utilizator
        
            --  Folosim LEFT JOIN pentru note (Examen si Proiect)
            LEFT JOIN Examen E ON D.id_disciplina = E.id_disciplina
            LEFT JOIN Participare_Examen PE ON E.id_examen = PE.id_examen AND PE.id_student = S.id_student
            
            LEFT JOIN Proiect P ON D.id_disciplina = P.id_disciplina
            LEFT JOIN Participare_Proiect PP ON P.id_proiect = PP.id_proiect AND PP.id_student = S.id_student
            
            -- Filtram rezultatele doar pentru studentul curent
            WHERE U.id_utilizator = $user_id";

    // Executam interogarea si preluam toate randurile
    $res = $pdo->query($sql);
    $note = $res->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // in caz de eroare, afisam mesajul si oprim executia
    die("Eroare la preluarea notelor: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Notele Mele</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f4f7f6;
            padding: 40px;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            max-width: 900px;
            margin: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 12px;
            border: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #9b59b6;
            color: white;
        }

        .nota-box {
            font-weight: bold;
            color: #2ecc71; 
        }
    </style>
</head>

<body>
    <div class="card">
        <h2> Situatie scolara: <?= htmlspecialchars($username) ?></h2>
        
        <table>
            <thead>
                <tr>
                    <th>Materie</th>
                    <th>Nota Examen</th>
                    <th>Nota Proiect</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($note as $n): ?>
                    <tr>
                        <td><?= htmlspecialchars($n['materie']) ?></td>
                        <td class="nota-box"><?= $n['nota_examen'] ?? '-' ?></td>
                        <td class="nota-box"><?= $n['nota_proiect'] ?? '-' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <br><a href="facultati.php" style="text-decoration:none; color:#3498db;">« inapoi la Portal</a>
    </div>
</body>

</html>