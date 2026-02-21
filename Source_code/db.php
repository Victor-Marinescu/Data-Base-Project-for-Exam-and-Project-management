<?php
/**
 * Fisierul de configurare a conexiunii la baza de date
 * Acesta initializeaza obiectul PDO (PHP Data Objects) utilizat in toata aplicatia
 */
$config = require __DIR__ . '/config.php';

try {
    /**
     * Sirul de conexiune specific pentru driverul SQL Server (sqlsrv)
     * Parametrii inclusi:
     * - Adresa serverului SQL
     * - Numele bazei de date
     * - Encrypt=no
     * - TrustServerCertificate=yes
     */
    $dsn = "sqlsrv:Server={$config['db_host']};Database={$config['db_name']};Encrypt=no;TrustServerCertificate=yes";

    /**
     * Initializarea obiectului PDO
     * Se trimit DSN-ul, utilizatorul si parola
     * Ultimul argument este un array de optiuni pentru configurarea comportamentului bazei de date
     */
    $pdo = new PDO(
        $dsn,
        $config['db_user'],
        $config['db_pass'],
        [
            // PDO::ATTR_ERRMODE => Seteaza modul de raportare a erorilor
            // ERRMODE_EXCEPTION va arunca erori pe care le putem prinde in blocuri try-catch
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

            // PDO::ATTR_DEFAULT_FETCH_MODE => Defineste modul implicit de returnare a datelor
            // FETCH_ASSOC returneaza datele sub forma de array asociativ
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

} catch (PDOException $e) {
    /**
     * in cazul in care conexiunea esueaza (date de acces gresite, server oprit),
     * scriptul se opreste si afiseaza mesajul de eroare
     */
    die("Conexiune DB esuata: " . $e->getMessage());
}
?>