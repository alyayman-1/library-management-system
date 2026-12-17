<?php
require_once __DIR__ . '/Database.php';

// Parent class of every model. It gives each model the database connection.
abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }
}
