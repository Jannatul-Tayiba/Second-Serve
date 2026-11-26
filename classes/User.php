<?php

class User {

    private $conn;
    private $table = "users";

    // Constructor
    public function __construct($db) {
        $this->conn = $db;
    }

    // Check whether email already exists
    public function emailExists($email) {

        $query = "SELECT id FROM " . $this->table .
                 " WHERE email = :email";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->execute();

        return $stmt->fetch() !== false;
    }

    // Register a new user
    public function register($name, $email, $password, $phone, $address, $role) {

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $query = "INSERT INTO " . $this->table .
                 " (name, email, password, phone, address, role)
                 VALUES
                 (:name, :email, :password, :phone, :address, :role)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":name", $name);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":password", $hashedPassword);
        $stmt->bindParam(":phone", $phone);
        $stmt->bindParam(":address", $address);
        $stmt->bindParam(":role", $role);

        return $stmt->execute();
    }

    // Find user by email
    public function findByEmail($email) {

        $query = "SELECT * FROM " . $this->table .
                 " WHERE email = :email LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Find user by id (used by the profile page)
    public function findById($id) {

        $query = "SELECT id, name, email, password, phone, address, role
                  FROM " . $this->table .
                 " WHERE id = :id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Update name, phone and address
    public function updateProfile($id, $name, $phone, $address) {

        $query = "UPDATE " . $this->table .
                 " SET name = :name, phone = :phone, address = :address
                   WHERE id = :id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":name", $name);
        $stmt->bindParam(":phone", $phone);
        $stmt->bindParam(":address", $address);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    // Save a new password (always stored as a hash)
    public function updatePassword($id, $newPassword) {

        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $query = "UPDATE " . $this->table .
                 " SET password = :password
                   WHERE id = :id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":password", $hashedPassword);
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

}