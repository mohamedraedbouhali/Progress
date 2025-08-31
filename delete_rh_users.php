<?php

// Configuration de la connexion à la base de données
$host = 'localhost'; // Hôte de la base de données
$dbname = 'app'; // Nom de la base de données
$username = 'root'; // Nom d'utilisateur de la base de données
$password = ''; // Mot de passe de la base de données

try {
    // Connexion à la base de données avec PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Connexion à la base de données réussie.\n";
    
    // Recherche des utilisateurs avec le rôle RH
    $query = "SELECT id, email FROM user WHERE roles LIKE '%ROLE_RH%'";
    $stmt = $pdo->query($query);
    $rhUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($rhUsers)) {
        echo "Aucun utilisateur RH trouvé.\n";
        exit(0);
    }
    
    echo "Nombre d'utilisateurs RH trouvés: " . count($rhUsers) . "\n";
    
    // Début d'une transaction
    $pdo->beginTransaction();
    
    try {
        // Pour chaque utilisateur RH
        foreach ($rhUsers as $user) {
            $userId = $user['id'];
            echo "Traitement de l'utilisateur RH: " . $user['email'] . " (ID: " . $userId . ")\n";
            
            // 1. Supprimer les fichiers d'opportunités liés aux opportunités créées par cet utilisateur
            echo "  - Suppression des fichiers d'opportunités...\n";
            $deleteOpportunityFilesQuery = "DELETE opportunity_file FROM opportunity_file 
                                          INNER JOIN opportunity ON opportunity_file.opportunity_id = opportunity.id 
                                          WHERE opportunity.created_by_id = :user_id";
            $deleteOpportunityFilesStmt = $pdo->prepare($deleteOpportunityFilesQuery);
            $deleteOpportunityFilesStmt->execute(['user_id' => $userId]);
            
            // 2. Supprimer les notifications liées à cet utilisateur
            echo "  - Suppression des notifications...\n";
            $deleteNotificationsQuery = "DELETE FROM notification WHERE recipient_id = :user_id";
            $deleteNotificationsStmt = $pdo->prepare($deleteNotificationsQuery);
            $deleteNotificationsStmt->execute(['user_id' => $userId]);
            
            // 3. Supprimer les messages liés à cet utilisateur
            echo "  - Suppression des messages...\n";
            $deleteMessagesQuery = "DELETE FROM message WHERE sender_id = :user_id OR receiver_id = :user_id";
            $deleteMessagesStmt = $pdo->prepare($deleteMessagesQuery);
            $deleteMessagesStmt->execute(['user_id' => $userId]);
            
            // 4. Supprimer les opportunités créées par cet utilisateur
            echo "  - Suppression des opportunités...\n";
            $deleteOpportunitiesQuery = "DELETE FROM opportunity WHERE created_by_id = :user_id";
            $deleteOpportunitiesStmt = $pdo->prepare($deleteOpportunitiesQuery);
            $deleteOpportunitiesStmt->execute(['user_id' => $userId]);
            
            // 5. Finalement, supprimer l'utilisateur
            echo "  - Suppression de l'utilisateur...\n";
            $deleteUserQuery = "DELETE FROM user WHERE id = :user_id";
            $deleteUserStmt = $pdo->prepare($deleteUserQuery);
            $deleteUserStmt->execute(['user_id' => $userId]);
            
            echo "Utilisateur RH et toutes ses données associées supprimés avec succès.\n";
        }
        
        // Valider la transaction
        $pdo->commit();
    } catch (Exception $e) {
        // En cas d'erreur, annuler la transaction
        $pdo->rollBack();
        throw $e;
    }
    
    echo "Tous les utilisateurs RH ont été supprimés avec succès.\n";
    
} catch (PDOException $e) {
    echo "Erreur de connexion à la base de données: " . $e->getMessage() . "\n";
    exit(1);
}