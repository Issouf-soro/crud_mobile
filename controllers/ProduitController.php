<?php
// backend/controllers/ProduitController.php

// On inclut le Model pour pouvoir l'utiliser
require_once __DIR__ . '/../models/ProduitModel.php';
class ProduitController {

    // Le controller garde une référence au model
    private $model;

    /**
     * Constructeur : on instancie le Model dès la création du contrôleur.
     * Ainsi toutes les méthodes du contrôleur peuvent utiliser $this->model
     */
    public function __construct() {
        $this->model = new ProduitModel();
    }

    // =========================================================
    // 🛠️ MÉTHODE UTILITAIRE — Envoyer une réponse JSON
    // =========================================================
    /**
     * Toutes les réponses de notre API seront en JSON.
     * Cette méthode centralise l'envoi pour ne pas se répéter.
     * @param mixed $data     Les données à envoyer (tableau, booléen, etc.)
     * @param int   $code     Le code HTTP (200=OK, 201=Créé, 404=Introuvable, etc.)
     */
    private function sendJson($data, $code = 200) {
        // On définit le code de statut HTTP de la réponse
        http_response_code($code);

        // On indique au client (React Native) que la réponse est du JSON
        header('Content-Type: application/json');

        // json_encode() convertit le tableau PHP en chaîne JSON
        // JSON_UNESCAPED_UNICODE : les accents restent lisibles (pas d'échappement \u00e9)
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    // =========================================================
    // 📖 GET ALL — Récupérer tous les produits
    // =========================================================
    /**
     * Appelée quand React Native fait : GET /produits
     * Retourne la liste complète des produits en JSON
     */
    public function index() {
        // On demande au model tous les produits
        $produits = $this->model->getAll();

        // On vérifie que le tableau n'est pas vide
        if (!empty($produits)) {
            // 200 OK : tout s'est bien passé, voici les données
            $this->sendJson([
                'success' => true,
                'data'    => $produits  // Le tableau de produits
            ], 200);
        } else {
            // 404 Not Found : la table est vide
            $this->sendJson([
                'success' => false,
                'message' => 'Aucun produit trouvé'
            ], 404);
        }
    }

    // =========================================================
    // 📖 GET ONE — Récupérer un seul produit
    // =========================================================
    /**
     * Appelée quand React Native fait : GET /produits?id=3
     * Retourne un seul produit identifié par son id
     */
    public function show() {
        // On récupère l'id depuis les paramètres GET de l'URL
        // ex: /produits?id=3  =>  $_GET['id'] = "3"
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

        // Si l'id est invalide (0 ou négatif), on refuse la requête
        if ($id <= 0) {
            $this->sendJson([
                'success' => false,
                'message' => 'ID invalide ou manquant'
            ], 400); // 400 Bad Request : la requête est mal formée
            return; // On arrête l'exécution ici
        }

        // On demande au model le produit correspondant à cet id
        $produit = $this->model->getById($id);

        if ($produit) {
            // Le produit existe, on le retourne
            $this->sendJson([
                'success' => true,
                'data'    => $produit
            ], 200);
        } else {
            // Aucun produit avec cet id dans la BDD
            $this->sendJson([
                'success' => false,
                'message' => 'Produit introuvable'
            ], 404);
        }
    }

    // =========================================================
    // ➕ POST — Créer un nouveau produit
    // =========================================================
    /**
     * Appelée quand React Native fait : POST /produits
     * Corps de la requête (JSON) : { "nom": "...", "quantite": ..., "photo_produit": "..." }
     */
    public function store() {
        // React Native envoie les données en JSON dans le corps de la requête.
        // php://input est le flux brut du corps HTTP (contrairement à $_POST qui
        // ne fonctionne qu'avec application/x-www-form-urlencoded)
        $body = json_decode(file_get_contents("php://input"), true);
        // Le 2e argument "true" de json_decode force le retour en tableau associatif
        // plutôt qu'en objet stdClass

        // --- Validation des champs obligatoires ---
        // On vérifie que les champs nécessaires sont présents et non vides
        if (
            empty($body['nom']) ||
            !isset($body['quantite'])
        ) {
            $this->sendJson([
                'success' => false,
                'message' => 'Les champs nom et quantite sont obligatoires'
            ], 400);
            return;
        }

        // On extrait les valeurs (photo_produit est optionnelle, chaîne vide par défaut)
        $nom           = $body['nom'];
        $quantite      = $body['quantite'];
        $photo_produit = isset($body['photo_produit']) ? $body['photo_produit'] : '';

        // On appelle le model pour insérer en BDD
        $success = $this->model->create($nom, $quantite, $photo_produit);

        if ($success) {
            // 201 Created : la ressource a bien été créée
            $this->sendJson([
                'success' => true,
                'message' => 'Produit créé avec succès'
            ], 201);
        } else {
            // 500 Internal Server Error : problème côté serveur
            $this->sendJson([
                'success' => false,
                'message' => 'Erreur lors de la création du produit'
            ], 500);
        }
    }

    // =========================================================
    // ✏️ PUT — Modifier un produit existant
    // =========================================================
    /**
     * Appelée quand React Native fait : PUT /produits?id=3
     * Corps de la requête (JSON) : { "nom": "...", "quantite": ..., "photo_produit": "..." }
     */
    public function update() {
        // On récupère l'id dans l'URL, comme pour show()
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

        if ($id <= 0) {
            $this->sendJson([
                'success' => false,
                'message' => 'ID invalide ou manquant'
            ], 400);
            return;
        }

        // On vérifie que le produit existe avant de tenter de le modifier
        $existant = $this->model->getById($id);
        if (!$existant) {
            $this->sendJson([
                'success' => false,
                'message' => 'Produit introuvable, modification impossible'
            ], 404);
            return;
        }

        // On lit le corps JSON de la requête PUT (même technique que pour POST)
        $body = json_decode(file_get_contents("php://input"), true);

        // Validation des champs
        if (empty($body['nom']) || !isset($body['quantite'])) {
            $this->sendJson([
                'success' => false,
                'message' => 'Les champs nom et quantite sont obligatoires'
            ], 400);
            return;
        }

        $nom           = $body['nom'];
        $quantite      = $body['quantite'];
        $photo_produit = isset($body['photo_produit']) ? $body['photo_produit'] : '';

        // On appelle le model pour mettre à jour
        $success = $this->model->update($id, $nom, $quantite, $photo_produit);

        if ($success) {
            $this->sendJson([
                'success' => true,
                'message' => 'Produit modifié avec succès'
            ], 200);
        } else {
            $this->sendJson([
                'success' => false,
                'message' => 'Erreur lors de la modification'
            ], 500);
        }
    }

    // =========================================================
    // 🗑️ DELETE — Supprimer un produit
    // =========================================================
    /**
     * Appelée quand React Native fait : DELETE /produits?id=3
     */
    public function destroy() {
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

        if ($id <= 0) {
            $this->sendJson([
                'success' => false,
                'message' => 'ID invalide ou manquant'
            ], 400);
            return;
        }

        // On vérifie que le produit existe avant de tenter de le supprimer
        $existant = $this->model->getById($id);
        if (!$existant) {
            $this->sendJson([
                'success' => false,
                'message' => 'Produit introuvable, suppression impossible'
            ], 404);
            return;
        }

        $success = $this->model->delete($id);

        if ($success) {
            $this->sendJson([
                'success' => true,
                'message' => 'Produit supprimé avec succès'
            ], 200);
        } else {
            $this->sendJson([
                'success' => false,
                'message' => 'Erreur lors de la suppression'
            ], 500);
        }
    }
}