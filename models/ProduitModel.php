<?php
// backend/models/ProduitModel.php

// On inclut le fichier de connexion pour pouvoir l'utiliser ici
require_once __DIR__ . '/../config/Database.php';

class ProduitModel {

    // L'objet de connexion PDO, partagé dans toute la classe
    private $conn;

    // La table sur laquelle on travaille (bonne pratique : éviter les fautes de frappe)
    private $table = "produit";

    /**
     * Constructeur : dès qu'on crée un ProduitModel,
     * il se connecte automatiquement à la base de données
     */
    public function __construct() {
        $database    = new Database();       // On instancie la classe Database
        $this->conn  = $database->getConnection(); // On récupère la connexion PDO
    }

    // =========================================================
    // 📖 READ — Lire TOUS les produits
    // =========================================================
    /**
     * Retourne tous les produits de la table sous forme de tableau PHP.
     * Utilisé pour la liste des produits dans React Native.
     * @return array  Tableau de produits (chaque produit = tableau associatif)
     */
    public function getAll() {
        // La requête SQL : on sélectionne toutes les colonnes
        $sql = "SELECT id_produit, nom, quantite, photo_produit FROM " . $this->table;

        // On prépare la requête (sécurité, même sans paramètres ici)
        $stmt = $this->conn->prepare($sql);

        // On exécute la requête
        $stmt->execute();

        // fetchAll() retourne un tableau PHP avec tous les résultats
        return $stmt->fetchAll();
    }

    // =========================================================
    // 📖 READ — Lire UN seul produit par son id
    // =========================================================
    /**
     * Retourne un seul produit correspondant à l'id donné.
     * Utilisé pour afficher le détail ou pré-remplir le formulaire de modification.
     * @param  int    $id  L'id_produit à chercher
     * @return array|false  Le produit trouvé, ou false si inexistant
     */
    public function getById($id) {
        // On utilise un paramètre nommé :id pour éviter les injections SQL
        $sql = "SELECT id_produit, nom, quantite, photo_produit 
                FROM " . $this->table . " 
                WHERE id_produit = :id
                LIMIT 1"; // LIMIT 1 : inutile de chercher plus, l'id est unique

        $stmt = $this->conn->prepare($sql);

        // On lie la valeur de $id au paramètre :id
        // PDO::PARAM_INT indique que c'est un entier (sécurité supplémentaire)
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);

        $stmt->execute();

        // fetch() retourne UNE seule ligne (ou false si rien trouvé)
        return $stmt->fetch();
    }

    // =========================================================
    // ➕ CREATE — Ajouter un nouveau produit
    // =========================================================
    /**
     * Insère un nouveau produit dans la base de données.
     * @param  string $nom           Nom du produit
     * @param  int    $quantite      Quantité en stock
     * @param  string $photo_produit Nom/chemin de la photo
     * @return bool   true si l'insertion a réussi, false sinon
     */
    public function create($nom, $quantite, $photo_produit) {
        // On n'insère pas id_produit : MySQL le génère automatiquement (AUTO_INCREMENT)
        $sql = "INSERT INTO " . $this->table . " 
                    (nom, quantite, photo_produit) 
                VALUES 
                    (:nom, :quantite, :photo_produit)";

        $stmt = $this->conn->prepare($sql);

        // --- Nettoyage des données avant insertion ---
        // htmlspecialchars() convertit les caractères spéciaux (<, >, &, ", ')
        // en entités HTML pour éviter les attaques XSS
        // strip_tags() supprime toutes les balises HTML/PHP éventuelles
        $nom           = htmlspecialchars(strip_tags($nom));
        $quantite      = intval($quantite); // On force le cast en entier
        $photo_produit = htmlspecialchars(strip_tags($photo_produit));

        // On lie chaque paramètre à sa valeur
        $stmt->bindParam(':nom',           $nom,           PDO::PARAM_STR);
        $stmt->bindParam(':quantite',      $quantite,      PDO::PARAM_INT);
        $stmt->bindParam(':photo_produit', $photo_produit, PDO::PARAM_STR);

        // execute() retourne true si la requête a réussi, false sinon
        return $stmt->execute();
    }

    // =========================================================
    // ✏️ UPDATE — Modifier un produit existant
    // =========================================================
    /**
     * Met à jour les données d'un produit identifié par son id.
     * @param  int    $id            L'id du produit à modifier
     * @param  string $nom           Nouveau nom
     * @param  int    $quantite      Nouvelle quantité
     * @param  string $photo_produit Nouvelle photo
     * @return bool   true si la mise à jour a réussi, false sinon
     */
    public function update($id, $nom, $quantite, $photo_produit) {
        $sql = "UPDATE " . $this->table . " 
                SET 
                    nom           = :nom, 
                    quantite      = :quantite, 
                    photo_produit = :photo_produit
                WHERE 
                    id_produit = :id"; // TRÈS IMPORTANT : toujours filtrer par id !

        $stmt = $this->conn->prepare($sql);

        // Nettoyage des données (même logique que pour create)
        $nom           = htmlspecialchars(strip_tags($nom));
        $quantite      = intval($quantite);
        $photo_produit = htmlspecialchars(strip_tags($photo_produit));
        $id            = intval($id);

        // Liaison des paramètres
        $stmt->bindParam(':id',            $id,            PDO::PARAM_INT);
        $stmt->bindParam(':nom',           $nom,           PDO::PARAM_STR);
        $stmt->bindParam(':quantite',      $quantite,      PDO::PARAM_INT);
        $stmt->bindParam(':photo_produit', $photo_produit, PDO::PARAM_STR);

        return $stmt->execute();
    }

    // =========================================================
    // 🗑️ DELETE — Supprimer un produit
    // =========================================================
    /**
     * Supprime un produit de la base de données par son id.
     * @param  int  $id  L'id du produit à supprimer
     * @return bool true si la suppression a réussi, false sinon
     */
    public function delete($id) {
        $sql = "DELETE FROM " . $this->table . " WHERE id_produit = :id";

        $stmt = $this->conn->prepare($sql);

        $id = intval($id); // Sécurité : on s'assure que c'est bien un entier

        $stmt->bindParam(':id', $id, PDO::PARAM_INT);

        return $stmt->execute();
    }
}