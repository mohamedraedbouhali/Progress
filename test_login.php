<?php

// Simple test to verify login works
echo "=== Login Test ===\n\n";

echo "To fix the Access Denied error, follow these exact steps:\n\n";

echo "1. Start your Symfony server:\n";
echo "   php -S localhost:8000 -t public\n\n";

echo "2. Open your browser and go to:\n";
echo "   http://localhost:8000/login\n\n";

echo "3. Login with these credentials:\n";
echo "   Email: rh@gmail.com\n";
echo "   Password: password123\n\n";

echo "4. After successful login, you should be redirected to the RH dashboard\n\n";

echo "If you're still getting 401 errors, the issue is likely:\n";
echo "- You're not actually logged in (check if you see login form)\n";
echo "- Session cookies are not being set\n";
echo "- You're accessing the URL directly without logging in first\n\n";

echo "Alternative: Create a temporary bypass for development\n";
echo "Would you like me to create a development bypass? (y/n): ";

$handle = fopen("php://stdin", "r");
$response = trim(fgets($handle));
fclose($handle);

if (strtolower($response) === 'y') {
    echo "\nCreating development bypass...\n";
    
    // Create a simple controller that bypasses authentication for development
    $bypassController = '<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\UserRepository;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class DevAuthController extends AbstractController
{
    #[Route("/dev/login-as-rh", name: "dev_login_as_rh")]
    public function loginAsRh(UserRepository $userRepository, TokenStorageInterface $tokenStorage): Response
    {
        // Find RH user
        $rhUser = $userRepository->findOneBy([\'email\' => \'rh@gmail.com\']);
        
        if (!$rhUser) {
            return new Response(\'RH user not found\', 404);
        }
        
        // Create authentication token
        $token = new UsernamePasswordToken($rhUser, \'main\', $rhUser->getRoles());
        $tokenStorage->setToken($token);
        
        // Redirect to RH dashboard
        return $this->redirectToRoute(\'rh_dashboard\');
    }
}';
    
    file_put_contents(__DIR__ . '/src/Controller/DevAuthController.php', $bypassController);
    echo "✅ Development bypass created!\n";
    echo "Now you can go to: http://localhost:8000/dev/login-as-rh\n";
    echo "This will automatically log you in as the RH user.\n";
}

echo "\nDone!\n";
