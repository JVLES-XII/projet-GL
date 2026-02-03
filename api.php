<?php
/**
 * API principale - Gestion de Courses Familiales
 * Point d'entrée unique pour toutes les requêtes API
 */

require_once 'config.php';

try {
    // Récupérer la connexion à la base de données
    $db = Database::getInstance()->getConnection();
    
    // Récupérer la méthode HTTP et l'action
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';
    
    // Router les requêtes vers les bonnes fonctions
    switch ($action) {
        case 'status':
            // Vérifier le status de l'API
            checkStatus($db);
            break;
            
        case 'get_membres':
            // Récupérer tous les membres
            getMembres($db);
            break;
            
        case 'create_achat':
            // Créer un nouvel achat
            if ($method !== 'POST') {
                sendError('Méthode non autorisée', 405);
            }
            createAchat($db);
            break;
            
        case 'get_all_achats':
            // Récupérer tous les achats (historique)
            getAllAchats($db);
            break;
            
        case 'delete_achat':
            // Supprimer un achat
            if ($method !== 'DELETE' && $method !== 'POST') {
                sendError('Méthode non autorisée', 405);
            }
            deleteAchat($db);
            break;
            
        case 'get_stats':
            // Récupérer les statistiques
            getStats($db);
            break;
            
        default:
            sendError('Action non reconnue', 404);
    }
    
} catch (Exception $e) {
    error_log("Erreur API : " . $e->getMessage());
    sendError('Erreur serveur : ' . $e->getMessage(), 500);
}

// ============================================
// FONCTIONS DE L'API
// ============================================

/**
 * Vérifier le status de l'API et de la base de données
 */
function checkStatus($db) {
    try {
        // Tester la connexion à la base de données
        $stmt = $db->query("SELECT 1");
        
        sendSuccess([
            'status' => 'online',
            'database' => 'connected',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    } catch (Exception $e) {
        sendError('Base de données non accessible', 503);
    }
}

/**
 * Récupérer tous les membres de la famille
 */
function getMembres($db) {
    try {
        $stmt = $db->query("
            SELECT id_membre, nom, prenom, email
            FROM membres
            ORDER BY prenom ASC, nom ASC
        ");
        
        $membres = $stmt->fetchAll();
        
        sendResponse([
            'success' => true,
            'data' => $membres,
            'count' => count($membres)
        ]);
    } catch (Exception $e) {
        sendError('Erreur lors de la récupération des membres');
    }
}

/**
 * Créer un nouvel achat
 */
function createAchat($db) {
    try {
        // Récupérer et valider les données JSON
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            sendError('Données invalides');
        }
        
        $idMembre = $input['id_membre'] ?? null;
        $nomProduit = trim($input['nom_produit'] ?? '');
        $prix = $input['prix'] ?? null;
        $dateAchat = $input['date_achat'] ?? null;
        
        // Validation des données
        if (empty($idMembre)) {
            sendError('Le membre est obligatoire');
        }
        
        if (empty($nomProduit)) {
            sendError('Le nom du produit est obligatoire');
        }
        
        if ($prix === null || $prix < 0) {
            sendError('Le prix doit être positif ou nul');
        }
        
        if (empty($dateAchat)) {
            sendError('La date d\'achat est obligatoire');
        }
        
        // Vérifier que le membre existe
        $stmt = $db->prepare("SELECT id_membre FROM membres WHERE id_membre = ?");
        $stmt->execute([$idMembre]);
        if (!$stmt->fetch()) {
            sendError('Membre introuvable');
        }
        
        // Vérifier que la date n'est pas dans le futur
        if (strtotime($dateAchat) > time()) {
            sendError('La date d\'achat ne peut pas être dans le futur');
        }
        
        // Insérer l'achat
        $stmt = $db->prepare("
            INSERT INTO achats (id_membre, nom_produit, prix, date_achat)
            VALUES (?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $idMembre,
            $nomProduit,
            $prix,
            $dateAchat
        ]);
        
        $idAchat = $db->lastInsertId();
        
        // Récupérer l'achat créé avec les infos du membre
        $stmt = $db->prepare("
            SELECT 
                a.id_achat,
                a.nom_produit,
                a.prix,
                a.date_achat,
                m.prenom AS membre_prenom,
                m.nom AS membre_nom
            FROM achats a
            INNER JOIN membres m ON a.id_membre = m.id_membre
            WHERE a.id_achat = ?
        ");
        $stmt->execute([$idAchat]);
        $achat = $stmt->fetch();
        
        sendSuccess([
            'data' => $achat,
            'id' => $idAchat
        ], 'Achat enregistré avec succès');
        
    } catch (PDOException $e) {
        error_log("Erreur SQL : " . $e->getMessage());
        sendError('Erreur lors de l\'enregistrement de l\'achat');
    } catch (Exception $e) {
        sendError($e->getMessage());
    }
}

/**
 * Récupérer tous les achats (historique)
 * Triés par date décroissante (plus récent au plus ancien)
 */
function getAllAchats($db) {
    try {
        $stmt = $db->query("
            SELECT 
                a.id_achat,
                a.nom_produit,
                a.prix,
                a.date_achat,
                a.date_creation,
                m.id_membre,
                m.prenom AS membre_prenom,
                m.nom AS membre_nom
            FROM achats a
            INNER JOIN membres m ON a.id_membre = m.id_membre
            ORDER BY a.date_achat DESC, a.date_creation DESC
        ");
        
        $achats = $stmt->fetchAll();
        
        sendResponse([
            'success' => true,
            'data' => $achats,
            'count' => count($achats)
        ]);
    } catch (Exception $e) {
        sendError('Erreur lors de la récupération de l\'historique');
    }
}

/**
 * Supprimer un achat
 */
function deleteAchat($db) {
    try {
        // Récupérer l'ID de l'achat
        $idAchat = $_GET['id'] ?? null;
        
        if (!$idAchat) {
            // Essayer de récupérer depuis le body JSON
            $input = json_decode(file_get_contents('php://input'), true);
            $idAchat = $input['id'] ?? null;
        }
        
        if (!$idAchat) {
            sendError('ID de l\'achat manquant');
        }
        
        // Vérifier que l'achat existe
        $stmt = $db->prepare("SELECT id_achat FROM achats WHERE id_achat = ?");
        $stmt->execute([$idAchat]);
        if (!$stmt->fetch()) {
            sendError('Achat introuvable', 404);
        }
        
        // Supprimer l'achat
        $stmt = $db->prepare("DELETE FROM achats WHERE id_achat = ?");
        $stmt->execute([$idAchat]);
        
        sendSuccess([], 'Achat supprimé avec succès');
        
    } catch (Exception $e) {
        sendError('Erreur lors de la suppression de l\'achat');
    }
}

/**
 * Récupérer les statistiques sur une période donnée
 * Calcule le produit le plus acheté (top produit) et d'autres métriques
 */
function getStats($db) {
    try {
        // Récupérer la période (en jours)
        $periode = $_GET['periode'] ?? 7;
        
        // Valider la période
        $periode = intval($periode);
        if ($periode <= 0) {
            $periode = 7;
        }
        
        // Calculer la date de début
        $dateDebut = date('Y-m-d', strtotime("-{$periode} days"));
        
        // Récupérer le produit le plus acheté
        $stmt = $db->prepare("
            SELECT 
                nom_produit,
                COUNT(*) AS nombre_achats,
                SUM(prix) AS total_prix,
                AVG(prix) AS prix_moyen
            FROM achats
            WHERE date_achat >= ?
            GROUP BY nom_produit
            ORDER BY nombre_achats DESC, total_prix DESC
            LIMIT 1
        ");
        $stmt->execute([$dateDebut]);
        $topProduit = $stmt->fetch();
        
        // Récupérer les statistiques globales
        $stmt = $db->prepare("
            SELECT 
                COUNT(*) AS total_achats,
                SUM(prix) AS total_depense,
                AVG(prix) AS prix_moyen,
                COUNT(DISTINCT id_membre) AS membres_actifs,
                COUNT(DISTINCT nom_produit) AS produits_differents
            FROM achats
            WHERE date_achat >= ?
        ");
        $stmt->execute([$dateDebut]);
        $stats = $stmt->fetch();
        
        // Formater la réponse
        $response = [
            'success' => true,
            'periode' => $periode,
            'date_debut' => $dateDebut,
            'date_fin' => date('Y-m-d'),
            'totalSpent' => $stats['total_depense'] ?? 0,
            'achatCount' => $stats['total_achats'] ?? 0,
            'prixMoyen' => $stats['prix_moyen'] ?? 0,
            'membresActifs' => $stats['membres_actifs'] ?? 0,
            'produitsDifferents' => $stats['produits_differents'] ?? 0,
            'topProduit' => null
        ];
        
        // Ajouter le top produit si disponible
        if ($topProduit) {
            $response['topProduit'] = [
                'name' => $topProduit['nom_produit'],
                'count' => $topProduit['nombre_achats'],
                'totalPrix' => $topProduit['total_prix'],
                'prixMoyen' => $topProduit['prix_moyen']
            ];
        }
        
        sendResponse($response);
        
    } catch (Exception $e) {
        error_log("Erreur stats : " . $e->getMessage());
        sendError('Erreur lors de la récupération des statistiques');
    }
}
?>
