# Notification Email aux RH - Documentation

## Vue d'ensemble
Lorsqu'un administrateur approuve une opportunité, tous les utilisateurs ayant le rôle `ROLE_RH` reçoivent automatiquement un email de notification.

## Fonctionnement

### 1. Déclencheur
- L'email est envoyé quand l'admin change le statut d'une opportunité à `✅ Approved`
- Cela se produit via la méthode `updateOpportunityDecisionAjax` dans `AdminOpportunitiesController`

### 2. Destinataires
- **Email principal** : L'utilisateur qui a créé l'opportunité (comportement existant)
- **Email RH** : Tous les utilisateurs ayant le rôle `ROLE_RH`

### 3. Contenu de l'email RH
L'email contient :
- Nom de l'opportunité
- Détails de l'entreprise
- Personne de contact
- Valeur de l'opportunité
- Date limite
- Description (si disponible)
- Statut approuvé
- Date d'approbation
- Nom du créateur
- Étapes suivantes pour l'équipe RH
- Lien vers le dashboard RH

## Fichiers Modifiés

### 1. Template d'Email
- **Fichier** : `templates/emails/rh_opportunity_approved_notification.html.twig`
- **Description** : Nouveau template d'email spécifiquement conçu pour les utilisateurs RH
- **Design** : Interface moderne avec couleurs vertes pour indiquer l'approbation

### 2. Contrôleur Admin
- **Fichier** : `src/Controller/AdminOpportunitiesController.php`
- **Méthode** : `updateOpportunityDecisionAjax`
- **Modifications** :
  - Ajout de la logique d'envoi d'email aux RH
  - Utilisation de `UserRepository::findByRole('ROLE_RH')`
  - Gestion des erreurs pour chaque email individuellement

## Configuration Requise

### Variables d'Environnement
Assurez-vous que ces variables sont définies dans votre fichier `.env.local` :

```env
# Email configuration
APP_EMAIL_SENDER=noreply@votreentreprise.com
APP_ADMIN_EMAIL=admin@votreentreprise.com

# Configuration SMTP (si nécessaire)
MAILER_DSN=smtp://localhost:1025
```

### Rôles Utilisateurs
- Les utilisateurs RH doivent avoir le rôle `ROLE_RH` dans la base de données
- Le rôle est stocké dans le champ `roles` de l'entité `User`

## Logs et Débogage

### Logs d'Email
Le système enregistre des logs détaillés pour le débogage :

```php
// Email envoyé au créateur
error_log('Approval email sent to creator: ' . $createdBy->getEmail());

// Email envoyé aux RH
error_log('RH notification email sent to: ' . $rhUser->getEmail());

// Erreurs d'envoi
error_log('Failed to send RH notification email to ' . $rhUser->getEmail() . ': ' . $e->getMessage());
```

### Vérification des Logs
Pour vérifier que les emails sont envoyés, consultez les logs de votre application :
- **Symfony** : `var/log/dev.log` ou `var/log/prod.log`
- **Serveur web** : Logs Apache/Nginx

## Test de la Fonctionnalité

### 1. Test Manuel
1. Connectez-vous en tant qu'administrateur
2. Allez dans la section des opportunités
3. Changez le statut d'une opportunité à `✅ Approved`
4. Vérifiez que les utilisateurs RH reçoivent un email

### 2. Script de Test
Exécutez le script de test pour vérifier la configuration :

```bash
php test_rh_email.php
```

Ce script vérifie :
- L'existence du template d'email
- La modification du contrôleur
- La présence de la méthode `findByRole`

## Gestion des Erreurs

### Erreurs d'Email
- Si l'envoi d'email à un utilisateur RH échoue, cela n'affecte pas les autres
- Chaque email est géré individuellement avec try-catch
- Les erreurs sont loggées pour le débogage

### Fallback
- Si aucun utilisateur RH n'est trouvé, aucun email n'est envoyé
- Si un utilisateur RH n'a pas d'email, il est ignoré
- L'approbation de l'opportunité continue même si l'envoi d'email échoue

## Personnalisation

### Modifier le Template
Pour personnaliser l'email RH :
1. Éditez `templates/emails/rh_opportunity_approved_notification.html.twig`
2. Modifiez le contenu HTML et CSS selon vos besoins
3. Ajoutez ou supprimez des champs selon vos exigences

### Modifier le Sujet
Pour changer le sujet de l'email, modifiez cette ligne dans le contrôleur :

```php
->subject('📋 New Approved Opportunity - ' . $opportunity->getName())
```

### Ajouter des Champs
Pour ajouter des informations supplémentaires dans l'email, modifiez le template et passez les données depuis le contrôleur.

## Sécurité

### Vérification des Rôles
- Seuls les administrateurs peuvent approuver des opportunités
- La méthode `denyAccessUnlessGranted('ROLE_ADMIN')` protège l'accès
- Les emails ne sont envoyés qu'aux utilisateurs authentifiés avec le bon rôle

### Validation des Données
- L'ID de l'opportunité est validé avant traitement
- Les données JSON sont décodées de manière sécurisée
- Les erreurs sont gérées gracieusement

## Maintenance

### Mise à Jour
- Cette fonctionnalité s'intègre avec le système existant
- Aucune modification de la base de données n'est requise
- Compatible avec les futures mises à jour de Symfony

### Monitoring
- Surveillez les logs pour détecter les échecs d'envoi d'email
- Vérifiez régulièrement que les utilisateurs RH reçoivent bien les notifications
- Testez la fonctionnalité après les déploiements

## Support

### Problèmes Courants
1. **Emails non reçus** : Vérifiez la configuration SMTP et les logs
2. **Erreurs de template** : Utilisez `php bin/console lint:twig` pour vérifier la syntaxe
3. **Utilisateurs RH non trouvés** : Vérifiez que les rôles sont correctement assignés

### Contact
Pour toute question ou problème, consultez les logs de l'application et vérifiez la configuration email.







