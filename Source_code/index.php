<?php
// Initiem sesiunea pentru a verifica daca utilizatorul este deja logat
session_start();

/**
 * LOGICA DE REDIRECTIONARE:
 * Daca exista deja o sesiune activa (utilizatorul s-a logat anterior si nu a dat logout),
 * il trimitem direct la pagina principala (facultati.php) pentru a nu-i cere sa se logheze din nou
 */
if (isset($_SESSION['user'])) {
    header("Location: facultati.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ro">

<head>
    <meta charset="UTF-8">
    <title>Login Universitate</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            background: #f0f2f5;
        }

        .login-card {
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            width: 320px;
            text-align: center;
        }

        h2 {
            color: #1c1e21;
            margin-bottom: 25px;
        }

        input {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #dddfe2;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 16px;
        }

        input:focus {
            border-color: #1877f2;
            outline: none;
            box-shadow: 0 0 0 2px #e7f3ff;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #1877f2;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
            transition: background 0.3s;
        }

        button:hover {
            background: #166fe5;
        }

        .error {
            background: #ffebe8;
            border: 1px solid #dd3c10;
            color: #dd3c10;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
            font-size: 14px;
        }
    </style>
</head>

<body>

    <div class="login-card">
        <h2>Autentificare</h2>

        <form action="login.php" method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Parola" required>
            <button type="submit">Login</button>
        </form>

        <?php
        /**
         * GESTIONARE ERORI:
         * Daca login.php detecteaza date gresite, ne trimite inapoi cu un parametru 'error' in URL
         * Aici verificam daca acel parametru exista si afisam mesajul corespunzator
         */
        if (isset($_GET['error'])): ?>
            <p style="color:red; margin-top: 15px;">
                <?= htmlspecialchars($_GET['error']) ?>
            </p>
        <?php endif; ?>
    </div>

</body>

</html>