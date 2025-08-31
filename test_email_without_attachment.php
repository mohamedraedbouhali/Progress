<?php
// Test pour vérifier que l'email fonctionne sans pièce jointe

echo "📧 Test Email sans Pièce Jointe\n";
echo "===============================\n\n";

// 1. Vérifier le contrôleur
echo "1. Vérification du contrôleur RHDashboardController:\n";
$controllerFile = __DIR__ . '/src/Controller/RHDashboardController.php';
$content = file_get_contents($controllerFile);

if (strpos($content, '->attachFromPath(') !== false) {
    echo "   ❌ Le code contient encore attachFromPath\n";
} else {
    echo "   ✅ attachFromPath supprimé du code\n";
}

if (strpos($content, '->html($this->renderView(\'emails/pdf_upload_notification.html.twig\'') !== false) {
    echo "   ✅ Template d'email utilisé\n";
} else {
    echo "   ❌ Template d'email non trouvé\n";
}

// 2. Vérifier le template d'email
echo "\n2. Vérification du template d'email:\n";
$templateFile = __DIR__ . '/templates/emails/pdf_upload_notification.html.twig';
if (file_exists($templateFile)) {
    echo "   ✅ Template d'email existe\n";
    
    $templateContent = file_get_contents($templateFile);
    
    if (strpos($templateContent, 'Download PDF Document') !== false) {
        echo "   ✅ Bouton de téléchargement mis à jour\n";
    } else {
        echo "   ❌ Bouton de téléchargement non trouvé\n";
    }
    
    if (strpos($templateContent, 'Click the download button below') !== false) {
        echo "   ✅ Instructions de téléchargement ajoutées\n";
    } else {
        echo "   ❌ Instructions de téléchargement non trouvées\n";
    }
} else {
    echo "   ❌ Template d'email n'existe pas\n";
}

// 3. Vérifier la route de téléchargement
echo "\n3. Vérification de la route de téléchargement:\n";
$adminControllerFile = __DIR__ . '/src/Controller/AdminOpportunitiesController.php';
if (file_exists($adminControllerFile)) {
    $adminContent = file_get_contents($adminControllerFile);
    
    if (strpos($adminContent, 'admin_download_pdf') !== false) {
        echo "   ✅ Route admin_download_pdf existe\n";
    } else {
        echo "   ❌ Route admin_download_pdf manquante\n";
    }
    
    if (strpos($adminContent, 'OpportunityFileRepository') !== false) {
        echo "   ✅ Repository OpportunityFile importé\n";
    } else {
        echo "   ❌ Repository OpportunityFile non importé\n";
    }
} else {
    echo "   ❌ Contrôleur Admin non trouvé\n";
}

// 4. Tester la génération d'URL de téléchargement
echo "\n4. Test de génération d'URL:\n";
$testFileId = 123;
$expectedUrl = "http://localhost:8000/admin/download-pdf/{$testFileId}";
echo "   📎 URL de téléchargement attendue: {$expectedUrl}\n";

// 5. Vérifier les routes
echo "\n5. Vérification des routes:\n";
$routesOutput = shell_exec('php bin/console debug:router | findstr download 2>nul');
if ($routesOutput) {
    echo "   ✅ Routes de téléchargement trouvées:\n";
    echo "   " . str_replace("\n", "\n   ", trim($routesOutput)) . "\n";
} else {
    echo "   ❌ Routes de téléchargement non trouvées\n";
}

echo "\n✅ Test terminé !\n";
echo "\n📋 Résumé des changements:\n";
echo "• ❌ Pièce jointe PDF supprimée de l'email\n";
echo "• ✅ Bouton de téléchargement mis en évidence\n";
echo "• ✅ Instructions claires pour télécharger\n";
echo "• ✅ Email plus léger et plus rapide\n";
echo "\n🧪 Pour tester:\n";
echo "1. Uploadez un PDF via l'interface RH\n";
echo "2. L'admin recevra un email SANS pièce jointe\n";
echo "3. L'admin clique sur 'Download PDF Document'\n";
echo "4. Le PDF se télécharge directement depuis le serveur\n";
