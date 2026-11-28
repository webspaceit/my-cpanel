<?php
class User {
    private $db;
    private static $ensured = false;

    public function __construct($db = null) {
        $this->db = $db ?: Database::getInstance();
        if (!self::$ensured) {
            $this->db->getConnection()->exec("CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(191) NOT NULL,
                email VARCHAR(191) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_user_email (email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            self::$ensured = true;
        }
    }

    public function getAll() {
        $stmt = $this->db->getConnection()->query("SELECT * FROM users");
        return $stmt->fetchAll();
    }

    public function countAll() {
        $stmt = $this->db->getConnection()->query("SELECT COUNT(*) AS total FROM users");
        return (int) $stmt->fetch()['total'];
    }

    public function getById($id) {
        $stmt = $this->db->getConnection()->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function create($data) {
        $stmt = $this->db->getConnection()->prepare("INSERT INTO users (name, email) VALUES (:name, :email)");
        $stmt->bindValue(':name', $data['name']);
        $stmt->bindValue(':email', $data['email']);
        $stmt->execute();
        return $this->db->getConnection()->lastInsertId();
    }

    public function update($id, $data) {
        $stmt = $this->db->getConnection()->prepare("UPDATE users SET name = :name, email = :email WHERE id = :id");
        $stmt->bindValue(':id', $id);
        $stmt->bindValue(':name', $data['name']);
        $stmt->bindValue(':email', $data['email']);
        $stmt->execute();
        return $stmt->rowCount();
    }

    public function delete($id) {
        $stmt = $this->db->getConnection()->prepare("DELETE FROM users WHERE id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->rowCount();
    }
}
