<?php
/**
 * Script d'installation automatique
 * Crée la base de données et vérifie la configuration
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configuration
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'gestion_courses';

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation - Gestion Courses</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        
        .container {
            max-width: 700px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        h1 {
            color: #2e7d32;
            margin-bottom: 10px;
            font-size: 2rem;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 30px;
        }
        
        .step {
            margin-bottom: 25px;
            padding: 20px;
            background: #f5f5f5;
            border-radius: 8px;
            border-left: 4px solid #2e7d32;
        }
        
        .step h2 {
            color: #333;
            font-size: 1.2rem;
            margin-bottom: 10px;
        }
        
        .step-content {
            color: #666;
            line-height: 1.6;
        }
        
        .success {
            background: #d4edda;
            border-left-color: #28a745;
        }
        
        .error {
            background: #f8d7da;
            border-left-color: #dc3545;
        }
        
        .warning {
            background: #fff3cd;
            border-left-color: #ffc107;
        }
        
        button {
            background: #2e7d32;
            color: white;
            border: none;
            padding: 14px 28px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
        }
        
        button:hover {
            background: #1b5e20;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 125, 50, 0.3);
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-left: 10px;
        }
        
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-error {
            background: #f8d7da;
            color: #721c24;
        }
        
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
        }
        
        .config-form {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-top: 15px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }
        
        input {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 1rem;
        }
        
        input:focus {
            outline: none;
            border-color: #2e7d32;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🛒 Installation Backend</h1>
        <p class="subtitle">Configuration automatique de la base de données</p>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Récupérer les valeurs du formulaire
            $dbHost = $_POST['db_host'] ?? 'localhost';
            $dbUser = $_POST['db_user'] ?? 'root';
            $dbPass = $_POST['db_pass'] ?? '';
            $dbName = $_POST['db_name'] ?? 'gestion_courses';
            
            try {
                // Étape 1: Connexion au serveur MySQL
                echo '<div class="step success">';
                echo '<h2>✓ Étape 1: Connexion au serveur MySQL</h2>';
                echo '<div class="step-content">';
                
                $conn = new PDO("mysql:host=$dbHost", $dbUser, $dbPass);
                $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                echo "Connexion réussie au serveur MySQL<br>";
                echo "<code>Hôte: $dbHost</code><br>";
                echo "<code>Utilisateur: $dbUser</code>";
                echo '</div></div>';
                
                // Étape 2: Création de la base de données
                echo '<div class="step success">';
                echo '<h2>✓ Étape 2: Création de la base de données</h2>';
                echo '<div class="step-content">';
                
                $conn->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $conn->exec("USE `$dbName`");
                
                echo "Base de données <code>$dbName</code> créée avec succès";
                echo '</div></div>';
                
                // Étape 3: Création des tables
                echo '<div class="step success">';
                echo '<h2>✓ Étape 3: Création des tables</h2>';
                echo '<div class="step-content">';
                
                // Table membres
                $conn->exec("
                    CREATE TABLE IF NOT EXISTS membres (
                        id_membre INT AUTO_INCREMENT PRIMARY KEY,
                        nom VARCHAR(100) NOT NULL,
                        prenom VARCHAR(100) NOT NULL,
                        email VARCHAR(150) UNIQUE,
                        date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        INDEX idx_nom (nom),
                        INDEX idx_prenom (prenom)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ");
                echo "✓ Table <code>membres</code> créée<br>";
                
                // Table achats
                $conn->exec("
                    CREATE TABLE IF NOT EXISTS achats (
                        id_achat INT AUTO_INCREMENT PRIMARY KEY,
                        id_membre INT NOT NULL,
                        nom_produit VARCHAR(255) NOT NULL,
                        prix DECIMAL(10, 2) NOT NULL CHECK (prix >= 0),
                        date_achat DATE NOT NULL,
                        date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (id_membre) REFERENCES membres(id_membre) 
                            ON DELETE CASCADE 
                            ON UPDATE CASCADE,
                        INDEX idx_date_achat (date_achat DESC),
                        INDEX idx_nom_produit (nom_produit),
                        INDEX idx_membre (id_membre)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ");
                echo "✓ Table <code>achats</code> créée";
                echo '</div></div>';
                
                // Étape 4: Insertion des données de test
                echo '<div class="step success">';
                echo '<h2>✓ Étape 4: Insertion des données de test</h2>';
                echo '<div class="step-content">';
                
                // Vérifier si des membres existent déjà
                $stmt = $conn->query("SELECT COUNT(*) FROM membres");
                $count = $stmt->fetchColumn();
                
                if ($count == 0) {
                    $conn->exec("
                        INSERT INTO membres (nom, prenom, email) VALUES
                        ('Dupont', 'Jean', 'jean.dupont@email.com'),
                        ('Dupont', 'Marie', 'marie.dupont@email.com'),
                        ('Dupont', 'Pierre', 'pierre.dupont@email.com'),
                        ('Dupont', 'Sophie', 'sophie.dupont@email.com')
                    ");
                    echo "✓ 4 membres ajoutés<br>";
                    
                    $conn->exec("
                        INSERT INTO achats (id_membre, nom_produit, prix, date_achat) VALUES
                        (1, 'Pain', 1.20, '2025-02-01'),
                        (1, 'Lait', 1.50, '2025-02-01'),
                        (2, 'Fromage', 4.80, '2025-02-01'),
                        (2, 'Pain', 1.20, '2025-02-02'),
                        (3, 'Œufs', 3.20, '2025-02-02'),
                        (1, 'Pain', 1.20, '2025-02-03'),
                        (4, 'Yaourts', 2.50, '2025-02-03'),
                        (2, 'Viande', 8.90, '2025-01-28'),
                        (3, 'Pain', 1.20, '2025-01-28'),
                        (1, 'Légumes', 5.40, '2025-01-25')
                    ");
                    echo "✓ 10 achats d'exemple ajoutés";
                } else {
                    echo "Les données existent déjà (ignoré)";
                }
                echo '</div></div>';
                
                // Étape 5: Mise à jour du fichier config.php
                echo '<div class="step success">';
                echo '<h2>✓ Étape 5: Configuration terminée</h2>';
                echo '<div class="step-content">';
                
                $configContent = "<?php
define('DB_HOST', '$dbHost');
define('DB_NAME', '$dbName');
define('DB_USER', '$dbUser');
define('DB_PASS', '$dbPass');
define('DB_CHARSET', 'utf8mb4');

date_default_timezone_set('Europe/Paris');
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

if (\$_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

class Database {
    private static \$instance = null;
    private \$conn;
    
    private function __construct() {
        try {
            \$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            \$options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            \$this->conn = new PDO(\$dsn, DB_USER, DB_PASS, \$options);
        } catch(PDOException \$e) {
            throw new Exception('Erreur de connexion à la base de données');
        }
    }
    
    public static function getInstance() {
        if (self::\$instance === null) {
            self::\$instance = new self();
        }
        return self::\$instance;
    }
    
    public function getConnection() {
        return \$this->conn;
    }
    
    private function __clone() {}
    public function __wakeup() {
        throw new Exception('Cannot unserialize singleton');
    }
}

function sendResponse(\$data, \$statusCode = 200) {
    http_response_code(\$statusCode);
    echo json_encode(\$data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit();
}

function sendError(\$message, \$statusCode = 400) {
    sendResponse(['success' => false, 'error' => \$message], \$statusCode);
}

function sendSuccess(\$data = [], \$message = null) {
    \$response = ['success' => true];
    if (\$message) \$response['message'] = \$message;
    if (!empty(\$data)) \$response = array_merge(\$response, \$data);
    sendResponse(\$response);
}
?>";
                
                if (file_put_contents('config.php', $configContent)) {
                    echo "✓ Fichier <code>config.php</code> mis à jour";
                } else {
                    echo "⚠️ Impossible d'écrire dans <code>config.php</code> (vérifier les permissions)";
                }
                echo '</div></div>';
                
                // Succès final
                echo '<div class="step success">';
                echo '<h2>🎉 Installation terminée avec succès !</h2>';
                echo '<div class="step-content">';
                echo "L'application est prête à être utilisée.<br><br>";
                echo '<strong>Prochaines étapes :</strong><br>';
                echo '1. Ouvrir <code>test.html</code> pour tester l\'API<br>';
                echo '2. Ouvrir <code>index.html</code> pour utiliser l\'application<br>';
                echo '3. Configurer l\'URL de l\'API dans <code>index.html</code> si nécessaire';
                echo '</div></div>';
                
            } catch (PDOException $e) {
                echo '<div class="step error">';
                echo '<h2>❌ Erreur lors de l\'installation</h2>';
                echo '<div class="step-content">';
                echo "Message d'erreur : " . htmlspecialchars($e->getMessage()) . "<br><br>";
                echo "<strong>Solutions possibles :</strong><br>";
                echo "- Vérifier que MySQL est démarré<br>";
                echo "- Vérifier les identifiants de connexion<br>";
                echo "- Vérifier les permissions de l'utilisateur MySQL";
                echo '</div></div>';
            }
            
        } else {
            // Afficher le formulaire de configuration
            ?>
            <div class="step">
                <h2>📝 Configuration de la base de données</h2>
                <div class="step-content">
                    <p>Remplissez les informations de connexion à votre base de données MySQL.</p>
                    
                    <form method="POST" class="config-form">
                        <div class="form-group">
                            <label for="db_host">Hôte de la base de données</label>
                            <input type="text" id="db_host" name="db_host" value="localhost" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="db_user">Utilisateur</label>
                            <input type="text" id="db_user" name="db_user" value="root" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="db_pass">Mot de passe</label>
                            <input type="password" id="db_pass" name="db_pass" placeholder="Laisser vide pour XAMPP/WAMP">
                        </div>
                        
                        <div class="form-group">
                            <label for="db_name">Nom de la base de données</label>
                            <input type="text" id="db_name" name="db_name" value="gestion_courses" required>
                        </div>
                        
                        <button type="submit">Installer la base de données</button>
                    </form>
                </div>
            </div>
            
            <div class="step warning">
                <h2>⚠️ Prérequis</h2>
                <div class="step-content">
                    Assurez-vous que :
                    <ul style="margin-top: 10px; margin-left: 20px;">
                        <li>XAMPP/WAMP/MAMP est installé et démarré</li>
                        <li>Le service MySQL est actif</li>
                        <li>Les identifiants de connexion sont corrects</li>
                    </ul>
                </div>
            </div>
            <?php
        }
        ?>
    </div>
</body>
</html>
