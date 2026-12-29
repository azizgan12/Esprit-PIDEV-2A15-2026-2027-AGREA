<?php

class database
{
    private $host = "localhost";
    private $dbname = "agrea";
    private $username = "root";
    private $password = "";

    public function connect()
    {
        try {
            $pdo = new PDO(
                "mysql:host=$this->host;dbname=$this->dbname;charset=utf8mb4",
                $this->username,
                $this->password
            );

            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            // Same clock as PHP, so code expiry and resend delays compare correctly.
            $pdo->exec("SET time_zone = '" . date("P") . "'");

            return $pdo;

        } catch (PDOException $e) {
            error_log($e->getMessage());
            http_response_code(500);
            die("Database connection failed. Check that MySQL is running and that schema.sql has been imported. See the Apache error log for details.");
        }
    }
}