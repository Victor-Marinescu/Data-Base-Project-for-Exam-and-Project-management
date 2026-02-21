<?php
session_start();
require __DIR__ . '/db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user']['id'];
$user_role = $_SESSION['user']['rol'];
$username = $_SESSION['user']['username'];

$faculty_id = filter_input(INPUT_GET, 'faculty_id', FILTER_VALIDATE_INT);
$faculty_name = filter_input(INPUT_GET, 'faculty_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

if (!$faculty_id) {
    header("Location: facultati.php");
    exit;
}

$current_month = (int) ($_GET['month'] ?? date('n'));
$current_year = (int) ($_GET['year'] ?? date('Y'));
$date_focus = strtotime("{$current_year}-{$current_month}-01");
$days_in_month = date('t', $date_focus);

$romanian_months = [1 => 'Ianuarie', 2 => 'Februarie', 3 => 'Martie', 4 => 'Aprilie', 5 => 'Mai', 6 => 'Iunie', 7 => 'Iulie', 8 => 'August', 9 => 'Septembrie', 10 => 'Octombrie', 11 => 'Noiembrie', 12 => 'Decembrie'];

// Preluare Grupe
$sqlG = "SELECT G.id_grupa, G.cod_grupa FROM Grupa G 
         JOIN Program_studiu PS ON G.id_program = PS.id_program 
         JOIN Departament DEP ON PS.id_departament = DEP.id_departament 
         WHERE DEP.id_facultate = $faculty_id";
$groups = $pdo->query($sqlG)->fetchAll(PDO::FETCH_ASSOC);

// Preluare Sali
$rooms = $pdo->query("SELECT id_sala, cod_sala, capacitate FROM Sala ORDER BY cod_sala ASC")->fetchAll(PDO::FETCH_ASSOC);

// Preluare Evenimente 
function fetch_calendar_data($pdo, $m, $y, $f_id)
{
    $data = [];
    $first_day = "$y-$m-01";
    $last_day = date('Y-m-t', strtotime($first_day));
    //1.PRELUCRARE EXAMENE
    $sqlEx = "SELECT DAY(E.data_examen) as zi FROM Examen E
              JOIN Disciplina D ON E.id_disciplina = D.id_disciplina
              JOIN Program_studiu PS ON D.id_program = PS.id_program
              JOIN Departament DEP ON PS.id_departament = DEP.id_departament
              WHERE DEP.id_facultate = $f_id AND MONTH(E.data_examen) = $m AND YEAR(E.data_examen) = $y";
    $resEx = $pdo->query($sqlEx);
    while ($row = $resEx->fetch(PDO::FETCH_ASSOC)) {
        // Marcam ziua respectiva cu un flag pentru examen
        $data[$row['zi']]['has_exam'] = true;
    }
    // 2. PRELUARE PROIECTE
    // Selectam proiectele care au intersectie cu luna curenta
    $sqlPr = "SELECT DAY(P.data_start) as start, DAY(P.data_final) as final, MONTH(P.data_start) as m_s, MONTH(P.data_final) as m_f
              FROM Proiect P JOIN Disciplina D ON P.id_disciplina = D.id_disciplina
              JOIN Program_studiu PS ON D.id_program = PS.id_program
              JOIN Departament DEP ON PS.id_departament = DEP.id_departament
              WHERE DEP.id_facultate = $f_id AND (CAST(P.data_start AS DATE) <= '$last_day' AND CAST(P.data_final AS DATE) >= '$first_day')";
    $resPr = $pdo->query($sqlPr);
    while ($row = $resPr->fetch(PDO::FETCH_ASSOC)) {
        // Daca proiectul incepe in luna curenta, punem bulina de start
        if ($row['m_s'] == $m)
            $data[$row['start']]['has_proj_start'] = true;
        // Daca proiectul se termina in luna curenta, punem bulina de deadline
        if ($row['m_f'] == $m)
            $data[$row['final']]['has_proj_deadline'] = true;
        $s = ($row['m_s'] == $m) ? $row['start'] : 1;
        $e = ($row['m_f'] == $m) ? $row['final'] : date('t', strtotime($first_day));
        for ($i = $s; $i <= $e; $i++) {
            $data[$i]['in_progress'] = true;
        }
    }
    return $data;
}
// Apelam functia si salvam rezultatele pentru a fi randate in grid-ul HTML al calendarului
$monthly_events = fetch_calendar_data($pdo, $current_month, $current_year, $faculty_id);
// 3. GESTIUNE PERMISIUNI SI DISCIPLINE
// Verificam daca utilizatorul are drept de editare (Admin sau Profesor)
$is_editable = ($user_role === 'admin' || $user_role === 'profesor');
$disciplines = [];
if ($is_editable) {
    // Interogare pentru a lista materiile disponibile in formularele de adaugare din acea facultate
    $sqlD = "SELECT D.id_disciplina, D.denumire FROM Disciplina D
             JOIN Program_studiu PS ON D.id_program = PS.id_program
             JOIN Departament DEP ON PS.id_departament = DEP.id_departament
             WHERE DEP.id_facultate = $faculty_id";
    // Daca este profesor, filtram materiile astfel incat sa le vada DOAR pe cele predate de el
    if ($user_role === 'profesor') {
        $sqlD .= " AND D.id_profesor = (SELECT id_profesor FROM Profesor WHERE id_utilizator = $user_id)";
    }
    $disciplines = $pdo->query($sqlD)->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Calendar - <?= htmlspecialchars($faculty_name) ?></title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            margin: 0;
            background: #f4f7f6;
        }

        .sidebar {
            width: 260px;
            background: #2c3e50;
            color: white;
            height: 100vh;
            padding: 25px;
            position: fixed;
        }

        .main {
            margin-left: 310px;
            padding: 40px;
            flex-grow: 1;
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
            background: white;
            padding: 15px;
            border-radius: 12px;
        }

        .day-cell {
            border: 1px solid #edf2f7;
            min-height: 100px;
            padding: 10px;
            cursor: pointer;
            position: relative;
            background: #fff;
            border-radius: 8px;
        }

        .day-header {
            text-align: center;
            font-weight: bold;
            padding: 10px;
            color: #7f8c8d;
        }

        .today {
            border: 2px solid #3498db;
            background: #e0f2fe !important;
        }

        .dots {
            display: flex;
            gap: 4px;
            margin-top: 5px;
        }

        .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
        }

        .dot-exam {
            background: #3498db;
        }

        .dot-start {
            background: #2ecc71;
        }

        .dot-deadline {
            background: #e74c3c;
        }

        .proj-bar {
            position: absolute;
            bottom: 8px;
            left: 0;
            right: 0;
            height: 4px;
            background: rgba(46, 204, 113, 0.15);
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
        }

        .modal-content {
            background: white;
            margin: 5vh auto;
            padding: 25px;
            width: 450px;
            border-radius: 16px;
            position: relative;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        /* Formuri si Label-uri */
        .form-container {
            display: none;
            margin-top: 15px;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }

        .form-container label {
            display: block;
            text-align: left;
            font-weight: bold;
            margin-top: 10px;
            font-size: 14px;
            color: #34495e;
        }

        input,
        select {
            width: 100%;
            padding: 10px;
            margin: 5px 0;
            border: 1px solid #ddd;
            border-radius: 6px;
            box-sizing: border-box;
        }

        .btn {
            padding: 12px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            width: 100%;
            margin-top: 10px;
        }

        .btn-blue {
            background: #3498db;
            color: white;
        }

        .action-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 10px;
        }
    </style>
</head>

<body>

    <div class="sidebar">
        <h3><?= htmlspecialchars($username) ?></h3>
        <p style="color:#f1c40f"><?= ucfirst($user_role) ?></p>
        <hr>
        <form method="GET">
            <input type="hidden" name="faculty_id" value="<?= $faculty_id ?>">
            <input type="hidden" name="faculty_name" value="<?= htmlspecialchars($faculty_name) ?>">
            <select name="month" onchange="this.form.submit()">
                <?php foreach ($romanian_months as $n => $m): ?>
                    <option value="<?= $n ?>" <?= $n == $current_month ? 'selected' : '' ?>><?= $m ?></option>
                <?php endforeach; ?>
            </select>
            <select name="year" onchange="this.form.submit()">
                <option value="2025" <?= $current_year == 2025 ? 'selected' : '' ?>>2025</option>
                <option value="2026" <?= $current_year == 2026 ? 'selected' : '' ?>>2026</option>
            </select>
        </form>
        <br><a href="facultati.php" style="color:#bdc3c7; text-decoration:none;">« Inapoi la Facultati</a>
    </div>

    <div class="main">
        <h2><?= htmlspecialchars($faculty_name) ?> - <?= $romanian_months[$current_month] ?></h2>
        <div class="calendar-grid">
            <?php
            foreach (['Lun', 'Mar', 'Mie', 'Joi', 'Vin', 'Sam', 'Dum'] as $h)
                echo "<div class='day-header'>$h</div>";
            $offset = date('N', $date_focus);
            for ($i = 1; $i < $offset; $i++)
                echo "<div></div>";
            for ($day = 1; $day <= $days_in_month; $day++) {
                $ds = sprintf("%04d-%02d-%02d", $current_year, $current_month, $day);
                $cls = ($ds == date('Y-m-d')) ? 'today' : '';
                echo "<div class='day-cell $cls' onclick='showDayDetails(\"$ds\")'><strong>$day</strong>";
                if (isset($monthly_events[$day])) {
                    echo "<div class='dots'>";
                    if (isset($monthly_events[$day]['has_exam']))
                        echo "<div class='dot dot-exam'></div>";
                    if (isset($monthly_events[$day]['has_proj_start']))
                        echo "<div class='dot dot-start'></div>";
                    if (isset($monthly_events[$day]['has_proj_deadline']))
                        echo "<div class='dot dot-deadline'></div>";
                    echo "</div>";
                    if (isset($monthly_events[$day]['in_progress']))
                        echo "<div class='proj-bar'></div>";
                }
                echo "</div>";
            }
            ?>
        </div>
    </div>

    <div id="day-details-modal" class="modal">
        <div class="modal-content">
            <h3 id="modal-date-title" style="margin-top:0;">Detalii Zi</h3>
            <div id="event-list"></div>

            <?php if ($is_editable): ?>
                <div id="action-buttons" class="action-grid">
                    <button class="btn btn-blue" onclick="showForm('exam')">+ Examen</button>
                    <button class="btn btn-blue" onclick="showForm('project')" style="background:#2ecc71">+ Proiect</button>
                </div>

                <form id="add-exam-form" class="form-container">
                    <input type="hidden" name="date" id="exam-date">

                    <label>Disciplina:</label>
                    <select name="id_disciplina" required>
                        <option value="">Alege Materia...</option>
                        <?php foreach ($disciplines as $d): ?>
                            <option value="<?= $d['id_disciplina'] ?>"><?= htmlspecialchars($d['denumire']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label>Grupa:</label>
                    <select name="id_grupa" required>
                        <option value="">Alege Grupa...</option>
                        <?php foreach ($groups as $g): ?>
                            <option value="<?= $g['id_grupa'] ?>"><?= $g['cod_grupa'] ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label>Sala:</label>
                    <select name="id_sala" id="room-select" required onchange="checkRoomAvailability()">
                        <option value="">Alege Sala...</option>
                        <?php foreach ($rooms as $r): ?>
                            <option value="<?= $r['id_sala'] ?>"><?= $r['cod_sala'] ?> (cap. <?= $r['capacitate'] ?>)</option>
                        <?php endforeach; ?>
                    </select>

                    <label>Ora Start:</label>
                    <input type="time" name="ora_start" id="exam-start" required onchange="checkRoomAvailability()">

                    <label>Durata (minute):</label>
                    <input type="number" name="durata_min" id="exam-duration" placeholder="Ex: 90" required
                        onchange="checkRoomAvailability()">

                    <div id="availability-msg"></div>
                    <div class="action-grid">
                        <button type="submit" id="save-exam-btn" class="btn btn-blue">Salvare</button>
                        <button type="button" class="btn" onclick="hideForms()"
                            style="background:#eee; color:black;">Anulare</button>
                    </div>
                </form>

                <form id="add-project-form" class="form-container">
                    <input type="hidden" name="date_start" id="proj-date">

                    <label>Titlu Proiect:</label>
                    <input type="text" name="nume" placeholder="Introdu titlul" required>

                    <label>Disciplina:</label>
                    <select name="id_disciplina" required>
                        <option value="">Alege Materia...</option>
                        <?php foreach ($disciplines as $d): ?>
                            <option value="<?= $d['id_disciplina'] ?>"><?= htmlspecialchars($d['denumire']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label>Grupa:</label>
                    <select name="id_grupa" required>
                        <option value="">Alege Grupa...</option>
                        <?php foreach ($groups as $g): ?>
                            <option value="<?= $g['id_grupa'] ?>"><?= $g['cod_grupa'] ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label>Data Limita (Deadline):</label>
                    <input type="date" name="data_deadline" required>

                    <div class="action-grid">
                        <button type="submit" class="btn btn-blue" style="background:#2ecc71">Salvare</button>
                        <button type="button" class="btn" onclick="hideForms()"
                            style="background:#eee; color:black;">Anulare</button>
                    </div>
                </form>
            <?php endif; ?>
            <button class="btn" onclick="closeModal()"
                style="background:#edf2f7; color:black; margin-top:15px;">Inchide</button>
        </div>
    </div>

    <script>
        const modal = document.getElementById('day-details-modal');

        function showDayDetails(d) {
            document.getElementById('modal-date-title').innerText = d;
            <?php if ($is_editable): ?>
                document.getElementById('exam-date').value = d;
                document.getElementById('proj-date').value = d;
                hideForms();
            <?php endif; ?>
            fetch(`get_day_details.php?date=${d}&faculty_id=<?= $faculty_id ?>`)
                .then(r => r.text()).then(h => {
                    document.getElementById('event-list').innerHTML = h;
                    modal.style.display = 'block';
                });
        }

        function checkRoomAvailability() {
            const sala = document.getElementById('room-select').value;
            const data = document.getElementById('exam-date').value;
            const ora = document.getElementById('exam-start').value;
            const dur = document.getElementById('exam-duration').value;
            const msg = document.getElementById('availability-msg');
            const btn = document.getElementById('save-exam-btn');
            if (!sala || !ora || !dur) return;

            fetch(`check_room.php?id_sala=${sala}&date=${data}&ora_start=${ora}&durata=${dur}`)
                .then(r => r.json()).then(res => {
                    if (res.available) {
                        msg.innerHTML = "<span style='color:green; font-size:13px;'>✅ Sala este libera</span>";
                        btn.disabled = false;
                    } else {
                        msg.innerHTML = `<span style='color:red; font-size:13px;'>❌ Ocupata pana la ${res.next_available}</span>`;
                        btn.disabled = true;
                    }
                });
        }

        function saveEvent(form, type) {
            const fd = new FormData(form);
            fd.append('event_type', type);
            fetch('save_event.php', { method: 'POST', body: fd })
                .then(r => r.json()).then(d => {
                    if (d.status === 'success') location.reload(); else alert(d.message);
                });
        }

        document.getElementById('add-exam-form')?.addEventListener('submit', function (e) { e.preventDefault(); saveEvent(this, 'exam'); });
        document.getElementById('add-project-form')?.addEventListener('submit', function (e) { e.preventDefault(); saveEvent(this, 'project'); });

        function showForm(t) {
            document.getElementById('event-list').style.display = 'none';
            document.getElementById('action-buttons').style.display = 'none';
            document.getElementById('add-' + t + '-form').style.display = 'block';
        }

        function hideForms() {
            document.getElementById('event-list').style.display = 'block';
            document.getElementById('action-buttons').style.display = 'grid';
            document.querySelectorAll('.form-container').forEach(f => f.style.display = 'none');
        }

        function closeModal() { modal.style.display = 'none'; }

        function deleteEvent(t, id) {
            if (!confirm("Sigur doresti sa stergi?")) return;
            const fd = new FormData();
            fd.append('action', 'delete');
            fd.append('type', t);
            fd.append('id', id);
            fetch('delete_event.php', { method: 'POST', body: fd })
                .then(r => r.json()).then(d => d.status === 'success' ? location.reload() : alert(d.message));
        }
    </script>
</body>

</html>