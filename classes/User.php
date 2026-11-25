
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

}
