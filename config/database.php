<?php

// PHP will use Bangladesh time
date_default_timezone_set('Asia/Dhaka');

class Database {

    private $host = "localhost";
    private $db_name = "second_serve";
    private $username = "root";
    private $password = "";

    public function connect() {

        try {

            $conn = new PDO(
                "mysql:host=" . $this->host .
                ";dbname=" . $this->db_name .
                ";charset=utf8mb4",
                $this->username,
                $this->password
            );

            $conn->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            // MySQL will also use Bangladesh time (UTC+6), so NOW() matches PHP
            $conn->exec("SET time_zone = '+06:00'");

            return $conn;

        } catch (PDOException $e) {

            die("Database Connection Failed: " . $e->getMessage());

        }
    }
}