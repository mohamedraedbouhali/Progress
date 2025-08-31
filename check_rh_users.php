<?php

// Configuration de la connexion à la base de données
$host = 'localhost';
$dbname = 'app';
$username = 'root';
$password = '';

try {
    // Connexion à la base de données avec PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Recherche des utilisateurs avec le rôle RH
    $query = "SELECT id, email, roles FROM user WHERE roles LIKE '%ROLE_RH%'";
    $stmt = $pdo->query($query);
    $rhUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Nombre d'utilisateurs RH trouvés: " . count($rhUsers) . "\n";
    
    if (!empty($rhUsers)) {
        echo "Liste des utilisateurs RH restants:\n";
        foreach ($rhUsers as $user) {
            echo "ID: " . $user['id'] . ", Email: " . $user['email'] . "\n";
        }
    } else {
        echo "Tous les utilisateurs RH ont été supprimés avec succès.\n";
    }
    
} catch (PDOException $e) {
    echo "Erreur de connexion à la base de données: " . $e->getMessage() . "\n";
    exit(1);
}