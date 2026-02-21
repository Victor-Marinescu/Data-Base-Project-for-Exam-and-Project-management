<?php
session_start();
require __DIR__ . '/db.php';

$date = $_GET['date'];
$f_id = (int) $_GET['faculty_id'];
// Identificam rolul pentru a sti daca permitem afisarea butonului de stergere
$user_role = $_SESSION['user']['rol'] ?? 'student';
$html = "";

try {
    $pdo->exec("SET DATEFORMAT ymd");

    // 1. PRELUARE EXAMENE
    // Interogare complexa cu JOIN pentru a aduce toate detaliile necesare unui examen
    $sql_exams = "SELECT E.id_examen, E.ora_start, E.durata_min, D.denumire as disciplina, 
                         S.cod_sala, G.cod_grupa, (Pr.nume + ' ' + Pr.prenume) as prof_full
                  FROM Examen E
                  JOIN Disciplina D ON E.id_disciplina = D.id_disciplina
                  JOIN Program_studiu PS ON D.id_program = PS.id_program
                  JOIN Departament DEP ON PS.id_departament = DEP.id_departament
                  JOIN Profesor Pr ON E.id_profesor = Pr.id_profesor
                  LEFT JOIN Sala S ON E.id_sala = S.id_sala
                  LEFT JOIN Grupa G ON E.id_grupa = G.id_grupa
                  WHERE DEP.id_facultate = $f_id AND CAST(E.data_examen AS DATE) = '$date'
                  ORDER BY E.ora_start ASC";

    $res = $pdo->query($sql_exams);
    $exams = $res->fetchAll(PDO::FETCH_ASSOC);

    // Generam HTML-ul pentru sectiunea de examene
    if ($exams) {
        $html .= "<h4 style='color: #2980b9; border-bottom: 1px solid #eee; padding-bottom: 5px;'>🔵 Examene</h4>";
        foreach ($exams as $ex) {
            $html .= "<div style='border-left: 4px solid #3498db; background: #f0f7ff; padding: 12px; margin-bottom: 10px; position: relative; border-radius: 0 8px 8px 0;'>";
            $html .= "<strong>{$ex['disciplina']}</strong><br>";
            $html .= "<small> Ora: " . date("H:i", strtotime($ex['ora_start'])) .
                " | Durata: " . ($ex['durata_min'] ?? 'N/A') . " min" .
                " | Sala: " . ($ex['cod_sala'] ?? 'N/A') . "</small><br>";
            $html .= "<small> Grupa: " . ($ex['cod_grupa'] ?? 'N/A') . " |  Prof: {$ex['prof_full']}</small>";
            // Daca utilizatorul nu este student, afisam butonul de stergere
            if ($user_role !== 'student') {
                $html .= "<button onclick='deleteEvent(\"exam\", {$ex['id_examen']})' 
                          style='position:absolute; right:10px; top:10px; border:none; background:none; cursor:pointer; font-size: 16px;' title='Sterge'>❌</button>";
            }
            $html .= "</div>";
        }
    }

    // 2. PRELUARE PROIECTE
    // Verificam daca data selectata este fie data de start, fie data limita a unui proiect
    $sql_projs = "SELECT P.id_proiect, P.titlu, D.denumire as disciplina, G.cod_grupa,
                         CAST(P.data_start AS DATE) as ds, CAST(P.data_final AS DATE) as df
                  FROM Proiect P
                  JOIN Disciplina D ON P.id_disciplina = D.id_disciplina
                  JOIN Program_studiu PS ON D.id_program = PS.id_program
                  JOIN Departament DEP ON PS.id_departament = DEP.id_departament
                  LEFT JOIN Grupa G ON P.id_grupa = G.id_grupa
                  WHERE DEP.id_facultate = $f_id AND (CAST(P.data_start AS DATE) = '$date' OR CAST(P.data_final AS DATE) = '$date')";

    $res_p = $pdo->query($sql_projs);
    $projs = $res_p->fetchAll(PDO::FETCH_ASSOC);

    if ($projs) {
        foreach ($projs as $p) {
            // Decidem tipul de eveniment: Lansare sau Deadline
            $is_start = ($p['ds'] === $date);
            $label = $is_start ? "Lansare Proiect" : "Deadline Proiect";
            $color = $is_start ? "#2ecc71" : "#e74c3c"; // Verde pentru start, rosu pentru final

            $html .= "<h4 style='color: $color; border-bottom: 1px solid #eee; padding-bottom: 5px; margin-top: 20px;'>" . ($is_start ? "🟢" : "🔴") . " $label</h4>";
            $html .= "<div style='border-left:4px solid $color; background:#fafafa; padding:12px; margin-bottom:10px; position:relative; border-radius: 0 8px 8px 0;'>";
            $html .= "<strong>{$p['titlu']}</strong> ({$p['disciplina']})<br>";
            $html .= "<small> Grupa: " . ($p['cod_grupa'] ?? 'N/A') . "</small>";

            // Buton stergere proiect
            if ($user_role !== 'student') {
                $html .= "<button onclick='deleteEvent(\"project\", {$p['id_proiect']})' 
                          style='position:absolute; right:10px; top:10px; border:none; background:none; cursor:pointer; font-size: 16px;' title='Sterge'>❌</button>";
            }
            $html .= "</div>";
        }
    }

    // Daca nu am gasit niciun eveniment
    echo $html ?: "<p style='text-align:center; color: #7f8c8d; padding: 20px;'>Niciun eveniment programat pentru aceasta zi.</p>";

} catch (Exception $e) {
    // Returnam eroarea pentru a fi vizibila in consola browserului
    echo "<p style='color:red;'>Eroare: " . $e->getMessage() . "</p>";
}