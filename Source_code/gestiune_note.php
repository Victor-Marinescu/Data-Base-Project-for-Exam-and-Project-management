<?php
session_start();
require __DIR__ . '/db.php';


// Verificam daca utilizatorul este logat si daca are rolul de 'profesor'
if (!isset($_SESSION['user']) || $_SESSION['user']['rol'] !== 'profesor') {
    header("Location: facultati.php");
    exit;
}

// Preluam ID-ul utilizatorului din sesiune
$user_id = $_SESSION['user']['id'];

// 1. IDENTIFICARE PROFESOR
$resP = $pdo->query("SELECT id_profesor FROM Profesor WHERE id_utilizator = $user_id");
$id_prof = $resP->fetchColumn();

// 2. LOGICa SALVARE NOTA
if (isset($_POST['save_grade'])) {
    $val = (int) $_POST['nota'];          // Nota introdusa (1-10)
    $sid = (int) $_POST['stud_id'];       // ID-ul studentului selectat
    $did = (int) $_POST['disciplina_id']; // ID-ul materiei alese din dropdown
    $type = $_POST['type'];               // 'exam' sau 'project'

    if ($type === 'exam') {
        // Gasim examenul aferent materiei si profesorului logat
        $sql_ex = "SELECT TOP 1 id_examen FROM Examen WHERE id_disciplina = $did AND id_profesor = $id_prof";
        $res_ex = $pdo->query($sql_ex);
        $examen = $res_ex->fetch();

        if ($examen) {
            $id_ev = $examen['id_examen'];
            // Verificam daca exista deja o intrare pentru student in tabelul de legatura
            $check = $pdo->query("SELECT * FROM Participare_Examen WHERE id_student = $sid AND id_examen = $id_ev")->fetch();

            if ($check) {
                // Actualizam nota existenta
                $pdo->query("UPDATE Participare_Examen SET nota_finala = $val WHERE id_student = $sid AND id_examen = $id_ev");
            } else {
                // Inseram o nota noua daca nu s-a gasit inregistrarea
                $pdo->query("INSERT INTO Participare_Examen (id_student, id_examen, nota_finala) VALUES ($sid, $id_ev, $val)");
            }
            $msg = "Nota la Examen a fost salvata!";
        } else {
            $msg = "Eroare: Nu exista un Examen creat pentru aceasta materie!";
        }
    } else {
        // Gasim proiectul aferent materiei selectate
        $sql_pr = "SELECT TOP 1 id_proiect FROM Proiect WHERE id_disciplina = $did";
        $res_pr = $pdo->query($sql_pr);
        $proiect = $res_pr->fetch();

        if ($proiect) {
            $id_ev = $proiect['id_proiect'];
            // Verificam existenta inregistrarii in tabelul Participare_Proiect
            $check = $pdo->query("SELECT * FROM Participare_Proiect WHERE id_student = $sid AND id_proiect = $id_ev")->fetch();
        
            if ($check) {
                // Actualizam nota la proiect
                $pdo->query("UPDATE Participare_Proiect SET nota_finala = $val WHERE id_student = $sid AND id_proiect = $id_ev");
            } else {
                // Inseram nota la proiect
                $pdo->query("INSERT INTO Participare_Proiect (id_student, id_proiect, nota_finala) VALUES ($sid, $id_ev, $val)");
            }
            $msg = "Nota la Proiect a fost salvata!";
        } else {
            $msg = "Eroare: Nu exista un Proiect creat pentru aceasta materie!";
        }
    }
}

// 3. COLECTARE DATE PENTRU INTERFATA
// Preluam materiile predate de profesor pentru a popula listele de selectie
$materiile_mele = $pdo->query("SELECT id_disciplina, denumire FROM Disciplina WHERE id_profesor = $id_prof")->fetchAll(PDO::FETCH_ASSOC);

// Preluam lista de studenti folosind relatii intre tabele:
// Utilizator -> Student -> Grupa -> Disciplina (programul de studiu corespunzator profesorului)
$sql_studenti = "SELECT DISTINCT U.id_utilizator, U.username, G.cod_grupa
                 FROM Utilizator U
                 JOIN Student S ON U.id_utilizator = S.id_utilizator
                 JOIN Grupa G ON S.id_grupa = G.id_grupa
                 JOIN Disciplina D ON G.id_program = D.id_program
                 WHERE D.id_profesor = $id_prof";
$studenti = $pdo->query($sql_studenti)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ro">

<head>
    <meta charset="UTF-8">
    <title>Gestiune Note - Profesor</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f4f7f6;
            padding: 20px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #e67e22;
            color: white;
        }
        select,
        input[type="number"] {
            padding: 8px;
            border-radius: 4px;
            border: 1px solid #ccc;
        }

        .btn-save {
            background: #27ae60;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
        }

        .btn-save:hover {
            background: #219150;
        }

        .alert {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 4px;
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
    </style>
</head>

<body>
    <div class="container">
        <h2> Gestiune Note (Examen / Proiect)</h2>

        <?php if (isset($msg)): ?>
            <div class="alert"><?= $msg ?></div>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Grupa</th>
                    <th>Materia</th>
                    <th>Tip Evaluare</th>
                    <th>Nota</th>
                    <th>Actiune</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($studenti as $s): ?>
                    <tr>
                        <form method="POST">
                            <td><strong><?= htmlspecialchars($s['username']) ?></strong></td>
                            <td><?= htmlspecialchars($s['cod_grupa']) ?></td>
                            <td>
                                <select name="disciplina_id" required>
                                    <option value="">-- Materie --</option>
                                    <?php foreach ($materiile_mele as $m): ?>
                                        <option value="<?= $m['id_disciplina'] ?>"><?= htmlspecialchars($m['denumire']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <select name="type" required>
                                    <option value="exam">Examen</option>
                                    <option value="project">Proiect</option>
                                </select>
                            </td>
                            <td>
                                <input type="number" name="nota" min="1" max="10" required style="width: 60px;">
                                <input type="hidden" name="stud_id" value="<?= $s['id_utilizator'] ?>">
                            </td>
                            <td>
                                <button type="submit" name="save_grade" class="btn-save">Salveaza</button>
                            </td>
                        </form>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <br>
        <a href="facultati.php" style="text-decoration:none; color:#e67e22; font-weight:bold;">« inapoi la Portal</a>
    </div>
</body>

</html>