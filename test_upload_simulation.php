<?php
// Script pour tester l'upload PDF sans interface web

echo "🧪 Test de simulation d'upload PDF\n";
echo "==================================\n\n";

// 1. Vérifier que le fichier PDF de test existe
$testPdfPath = __DIR__ . '/test_document.pdf';
if (!file_exists($testPdfPath)) {
    echo "❌ Fichier PDF de test non trouvé. Exécutez d'abord create_test_pdf.php\n";
    exit(1);
}

echo "✅ Fichier PDF de test trouvé\n";
echo "📄 Taille : " . filesize($testPdfPath) . " bytes\n";
echo "🔍 Type MIME : " . mime_content_type($testPdfPath) . "\n\n";

// 2. Vérifier les répertoires
$uploadsDir = __DIR__ . '/public/uploads/pdfs/';
if (!is_dir($uploadsDir)) {
    mkdir($uploadsDir, 0777, true);
    echo "📁 Répertoire d'upload créé\n";
} else {
    echo "✅ Répertoire d'upload existe\n";
}

// 3. Simuler le déplacement du fichier
$filename = uniqid() . '_test_document.pdf';
$destinationPath = $uploadsDir . $filename;

if (copy($testPdfPath, $destinationPath)) {
    echo "✅ Fichier copié vers : " . $destinationPath . "\n";
    
    // 4. Vérifier que le fichier est accessible
    if (file_exists($destinationPath)) {
        echo "✅ Fichier accessible à la destination\n";
        echo "📄 Taille finale : " . filesize($destinationPath) . " bytes\n";
        
        // 5. Tester la lecture du fichier
        $content = file_get_contents($destinationPath);
        if ($content !== false && strlen($content) > 0) {
            echo "✅ Fichier lisible\n";
        } else {
            echo "❌ Fichier non lisible\n";
        }
        
        // 6. Nettoyer le fichier de test
        unlink($destinationPath);
        echo "🧹 Fichier de test nettoyé\n";
    } else {
        echo "❌ Fichier non accessible à la destination\n";
    }
} else {
    echo "❌ Échec de la copie du fichier\n";
}

echo "\n🔍 Vérification des routes d'upload...\n";

// 7. Vérifier que les routes existent
$routesOutput = shell_exec('php bin/console debug:router | findstr upload 2>nul');
if ($routesOutput) {
    echo "✅ Routes d'upload trouvées :\n";
    echo $routesOutput;
} else {
    echo "❌ Routes d'upload non trouvées\n";
}

echo "\n📧 Configuration email...\n";

// 8. Vérifier la configuration email
$envContent = file_get_contents(__DIR__ . '/.env');
if (strpos($envContent, 'MAILER_DSN=smtp://') !== false) {
    echo "✅ Configuration SMTP trouvée\n";
} elseif (strpos($envContent, 'MAILER_DSN=null://') !== false) {
    echo "⚠️  Configuration email en mode simulation (null)\n";
} else {
    echo "❌ Configuration email non trouvée\n";
}

echo "\n✅ Test de simulation terminé !\n";
echo "\nPour tester l'upload complet :\n";
echo "1. Ouvrez http://localhost:8000 dans votre navigateur\n";
echo "2. Connectez-vous en tant que RH\n";
echo "3. Créez une opportunité et attendez l'approbation admin\n";
echo "4. Utilisez le fichier test_document.pdf pour l'upload\n";
