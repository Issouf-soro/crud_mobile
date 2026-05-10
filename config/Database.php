<?php
// backend/config/Database.php

class Database {

    
    private $host     = "localhost";         // Adresse du serveur MySQL
    private $db_name  = "gestion_produits";  // Nom de la base de données créée à l'étape 1
    private $username = "root";              // Utilisateur MySQL (root par défaut sur XAMPP)
    private $password = "";                  // Mot de passe (vide par défaut sur XAMPP)

    // La connexion sera stockée ici une fois établie
    private $conn = null;

    /**
     * Méthode publique appelée par les Models pour obtenir la connexion.
     * On utilise PDO (PHP Data Objects) car :
     *   - Il protège contre les injections SQL (requêtes préparées)
     *   - Il est compatible avec plusieurs moteurs de BDD
     * @return PDO|null  L'objet de connexion, ou null si erreur
     */
    public function getConnection() {

        // On essaie de créer la connexion
        try {
            // Le DSN (Data Source Name) indique à PDO comment se connecter
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password
            );

            // On configure PDO pour qu'il lance des exceptions en cas d'erreur SQL
            // (plutôt que de retourner silencieusement false)
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // On demande à PDO de retourner les résultats sous forme de tableaux associatifs
            // par défaut (clé = nom de colonne)
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            // Si la connexion échoue, on affiche l'erreur (en prod, on logguerait ça)
            echo "Erreur de connexion : " . $e->getMessage();
        }

        // On retourne la connexion (ou null si ça a planté)
        return $this->conn;
    }
}