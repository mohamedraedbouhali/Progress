<?php
// Test script pour vérifier la fonctionnalité PDF

echo "🔍 Test de la fonctionnalité PDF Upload\n";
echo "=====================================\n\n";

// 1. Vérifier les répertoires
echo "1. Vérification des répertoires:\n";
$uploadsDir = __DIR__ . '/public/uploads/pdfs/';
if (is_dir($uploadsDir)) {
    echo "   ✅ Répertoire uploads/pdfs existe\n";
    if (is_writable($uploadsDir)) {
        echo "   ✅ Répertoire uploads/pdfs est accessible en écriture\n";
    } else {
        echo "   ❌ Répertoire uploads/pdfs n'est pas accessible en écriture\n";
    }
} else {
    echo "   ❌ Répertoire uploads/pdfs n'existe pas\n";
}

// 2. Vérifier l'entité OpportunityFile
echo "\n2. Vérification de l'entité OpportunityFile:\n";
$entityFile = __DIR__ . '/src/Entity/OpportunityFile.php';
if (file_exists($entityFile)) {
    echo "   ✅ Entité OpportunityFile existe\n";
    
    $content = file_get_contents($entityFile);
    if (strpos($content, '#[ORM\Table(name: \'opportunity_file\')]') !== false) {
        echo "   ✅ Annotation Table correcte\n";
    } else {
        echo "   ❌ Annotation Table manquante ou incorrecte\n";
    }
    
    if (strpos($content, 'setFileSize') !== false) {
        echo "   ✅ Méthode setFileSize existe\n";
    } else {
        echo "   ❌ Méthode setFileSize manquante\n";
    }
} else {
    echo "   ❌ Entité OpportunityFile n'existe pas\n";
}

// 3. Vérifier le contrôleur
echo "\n3. Vérification du contrôleur RHDashboardController:\n";
$controllerFile = __DIR__ . '/src/Controller/RHDashboardController.php';
if (file_exists($controllerFile)) {
    echo "   ✅ Contrôleur RHDashboardController existe\n";
    
    $content = file_get_contents($controllerFile);
    if (strpos($content, 'uploadPdf') !== false) {
        echo "   ✅ Méthode uploadPdf existe\n";
    } else {
        echo "   ❌ Méthode uploadPdf manquante\n";
    }
    
    if (strpos($content, 'setFileSize') !== false) {
        echo "   ✅ Utilise setFileSize (correct)\n";
    } else {
        echo "   ⚠️  Ne trouve pas setFileSize\n";
    }
    
    if (strpos($content, 'setSize') !== false) {
        echo "   ❌ Utilise encore setSize (incorrect)\n";
    } else {
        echo "   ✅ N'utilise plus setSize (correct)\n";
    }
} else {
    echo "   ❌ Contrôleur RHDashboardController n'existe pas\n";
}

// 4. Vérifier le template
echo "\n4. Vérification du template:\n";
$templateFile = __DIR__ . '/templates/rh_dashboard.html.twig';
if (file_exists($templateFile)) {
    echo "   ✅ Template rh_dashboard.html.twig existe\n";
    
    $content = file_get_contents($templateFile);
    if (strpos($content, 'pdf-upload-section') !== false) {
        echo "   ✅ Section upload PDF existe\n";
    } else {
        echo "   ❌ Section upload PDF manquante\n";
    }
    
    if (strpos($content, 'uploadPdfFile') !== false) {
        echo "   ✅ Fonction JavaScript uploadPdfFile existe\n";
    } else {
        echo "   ❌ Fonction JavaScript uploadPdfFile manquante\n";
    }
} else {
    echo "   ❌ Template rh_dashboard.html.twig n'existe pas\n";
}

echo "\n✅ Test terminé !\n";
echo "\nPour tester l'upload PDF:\n";
echo "1. Connectez-vous en tant que RH\n";
echo "2. Créez une opportunité et attendez qu'elle soit approuvée par l'admin\n";
echo "3. Une fois approuvée, vous verrez la section d'upload PDF\n";
echo "4. Sélectionnez un fichier PDF et cliquez sur 'Send PDF'\n";
