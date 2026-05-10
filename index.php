<?php
// backend/index.php

// =========================================================
// 🌐 HEADERS CORS — Autoriser React Native à contacter l'API
// =========================================================
// CORS = Cross-Origin Resource Sharing
// Sans ces headers, le navigateur/React Native bloque les requêtes
// vers un domaine différent (ici ngrok vs localhost)

// On autorise toutes les origines à contacter notre API
// En production, remplacer "*" par l'URL exacte de ton app
header("Access-Control-Allow-Origin: *");

// On liste les méthodes HTTP que notre API accepte
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");

// On autorise les headers que React Native va envoyer
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Toutes nos réponses seront en JSON
header("Content-Type: application/json");

// =========================================================
// ✈️ REQUÊTE OPTIONS — Pré-vérification CORS (preflight)
// =========================================================
// Avant d'envoyer une vraie requête (POST, PUT, DELETE),
// le navigateur envoie d'abord une requête OPTIONS pour demander :
// "Est-ce que tu acceptes ce type de requête ?"
// On répond 200 OK et on arrête là.
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit(); // On stoppe l'exécution, pas besoin d'aller plus loin
}

// =========================================================
// 📦 CHARGEMENT DU CONTRÔLEUR
// =========================================================
// On inclut le contrôleur (qui lui-même inclut le model, qui inclut Database)
// Toute la chaîne MVC est donc chargée ici
require_once 'controllers/ProduitController.php';

// On instancie le contrôleur une seule fois
// Le constructeur de ProduitController va créer le ProduitModel
// qui lui-même va créer la connexion PDO à la BDD
$controller = new ProduitController();

// =========================================================
// 🔀 ROUTEUR — Lire la méthode HTTP et router vers le bon contrôleur
// =========================================================
// $_SERVER['REQUEST_METHOD'] contient la méthode HTTP de la requête entrante :
// "GET", "POST", "PUT" ou "DELETE"
$method = $_SERVER['REQUEST_METHOD'];

// On utilise un switch pour rediriger vers la bonne méthode du contrôleur
switch ($method) {

    case 'GET':
        // Si un paramètre "id" est présent dans l'URL (?id=3)
        // => on veut UN seul produit : on appelle show()
        // Sinon => on veut TOUS les produits : on appelle index()
        if (isset($_GET['id'])) {
            // Exemple d'URL : https://xxxx.ngrok.io/index.php?id=3
            $controller->show();
        } else {
            // Exemple d'URL : https://xxxx.ngrok.io/index.php
            $controller->index();
        }
        break;

    case 'POST':
        // React Native envoie les données dans le corps (body) en JSON
        // Exemple d'URL : https://xxxx.ngrok.io/index.php
        // Body : { "nom": "Écran 4K", "quantite": 5, "photo_produit": "ecran.jpg" }
        $controller->store();
        break;

    case 'PUT':
        // L'id est dans l'URL, les nouvelles données sont dans le body JSON
        // Exemple d'URL : https://xxxx.ngrok.io/index.php?id=3
        // Body : { "nom": "Écran 5K", "quantite": 3, "photo_produit": "ecran5k.jpg" }
        $controller->update();
        break;

    case 'DELETE':
        // L'id est dans l'URL, pas de body nécessaire
        // Exemple d'URL : https://xxxx.ngrok.io/index.php?id=3
        $controller->destroy();
        break;

    default:
        // Si la méthode HTTP n'est pas reconnue (ex: PATCH, HEAD...)
        // On retourne une erreur 405 Method Not Allowed
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Méthode HTTP non supportée'
        ]);
        break;
}