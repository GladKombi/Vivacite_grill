<?php

# Paramètres de connexion en local
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "vivacite_grill";
# Paramètres de connexion en ligne
// $servername = "127.0.0.1";
// $username = "vivac2803605";
// $password = "qfveuxvaxr";
// $dbname = "vivac2803605";
# Demarer la session
session_start();
$error_message = "";
try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // En cas d'erreur de connexion ou de requête, stocker le message
    $error_message = "Erreur de connexion à la base de données : " . $e->getMessage(); 
}
