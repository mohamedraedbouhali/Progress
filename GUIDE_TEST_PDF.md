# Guide de Test - Fonctionnalité Upload PDF

## ✅ Problèmes Résolus

1. **Erreur de table `app_opportunity_file`** : Résolu en ajoutant l'annotation `#[ORM\Table(name: 'opportunity_file')]` à l'entité OpportunityFile
2. **Erreur méthode `setSize()`** : Corrigé en utilisant `setFileSize()` dans le contrôleur
3. **Répertoire d'upload** : Vérifié et accessible en écriture

## 🧪 Comment Tester l'Upload PDF

### Étape 1: Démarrer le serveur
```bash
php -S localhost:8000 -t public
```

### Étape 2: Se connecter en tant que RH
1. Allez sur `http://localhost:8000`
2. Connectez-vous avec un compte RH

### Étape 3: Créer une opportunité
1. Créez une nouvelle opportunité via le formulaire
2. Attendez qu'un admin l'approuve (status = "✅ Approved")

### Étape 4: Tester l'upload PDF
1. Une fois l'opportunité approuvée, vous verrez une section verte "Upload PDF for this Approved Opportunity"
2. Cliquez sur "Choisir un fichier" et sélectionnez un fichier PDF
3. Cliquez sur "📤 Send PDF"
4. Vous devriez voir un message de succès

## 🔍 Vérifications Techniques

### Routes disponibles :
- `POST /rh/upload-pdf/{id}` - Upload PDF pour une opportunité
- `POST /rh/upload-file/{opportunityId}` - Upload fichier générique
- `GET /rh/test-upload` - Test de la fonctionnalité d'upload

### Base de données :
- Table `opportunity_file` créée et fonctionnelle
- Colonnes : id, opportunity_id, uploaded_by_id, filename, original_filename, mime_type, file_size, uploaded_at

### Fichiers modifiés :
1. `src/Entity/OpportunityFile.php` - Ajout annotation Table
2. `src/Controller/RHDashboardController.php` - Correction setSize() → setFileSize()

## 🚀 Fonctionnalités

- ✅ Upload de fichiers PDF uniquement
- ✅ Validation de taille (max 10MB)
- ✅ Validation de type MIME
- ✅ Stockage en base de données
- ✅ Notification email à l'admin
- ✅ Interface utilisateur intuitive

## 🐛 Dépannage

Si l'upload ne fonctionne pas :

1. Vérifiez les logs d'erreur PHP
2. Vérifiez que le répertoire `public/uploads/pdfs/` existe et est accessible en écriture
3. Vérifiez que l'opportunité a le status "✅ Approved"
4. Vérifiez la console du navigateur pour les erreurs JavaScript

## 📝 Notes

- Les fichiers sont stockés dans `public/uploads/pdfs/`
- Les informations des fichiers sont sauvegardées dans la table `opportunity_file`
- Un email de notification est envoyé à l'admin après chaque upload
- Seuls les utilisateurs avec le rôle `ROLE_RH` peuvent uploader des fichiers
