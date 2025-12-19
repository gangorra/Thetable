<?php
// ==================== Usuario.php ====================
class Usuario {
    private $conn;
    private $table = 'usuario';
    
    public $id_usuario;
    public $id_cliente;
    public $username;
    public $senha_hash;
    public $nivel_acesso;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function login($username_email, $password) {
        // Procurar por username
        $query = "SELECT u.id_usuario, u.username, u.senha_hash, u.nivel_acesso, c.id_cliente
                  FROM " . $this->table . " u
                  LEFT JOIN cliente c ON u.id_cliente = c.id_cliente
                  WHERE u.username = :username LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username_email);
        $stmt->execute();
        
        // Se não encontrou por username, procurar por email
        if ($stmt->rowCount() === 0) {
            $query = "SELECT u.id_usuario, u.username, u.senha_hash, u.nivel_acesso, c.id_cliente
                      FROM " . $this->table . " u
                      LEFT JOIN cliente c ON u.id_cliente = c.id_cliente
                      WHERE c.email = :email LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $username_email);
            $stmt->execute();
        }
        
        if ($stmt->rowCount() === 0) {
            return false;
        }
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!password_verify($password, $row['senha_hash'])) {
            return false;
        }
        
        $this->id_usuario = $row['id_usuario'];
        $this->username = $row['username'];
        $this->nivel_acesso = $row['nivel_acesso'];
        $this->id_cliente = $row['id_cliente'];
        
        return true;
    }
    
    public function create_usuario($username, $password, $id_cliente, $nivel_acesso = 'cliente') {
        $query = "INSERT INTO " . $this->table . "
                  SET username = :username,
                      senha_hash = :senha_hash,
                      id_cliente = :id_cliente,
                      nivel_acesso = :nivel_acesso";
        
        $stmt = $this->conn->prepare($query);
        
        $senha_hash = password_hash($password, PASSWORD_ARGON2ID);
        
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':senha_hash', $senha_hash);
        $stmt->bindParam(':id_cliente', $id_cliente);
        $stmt->bindParam(':nivel_acesso', $nivel_acesso);
        
        return $stmt->execute();
    }
    
    public function get_by_id($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id_usuario = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            return false;
        }
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->id_usuario = $row['id_usuario'];
        $this->username = $row['username'];
        $this->nivel_acesso = $row['nivel_acesso'];
        
        return true;
    }
}
/* 
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/EmptyPHP.php to edit this template
 */

