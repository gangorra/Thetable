<?php
class Cliente {
    private $conn;
    private $table = 'cliente';
    
    public $id_cliente;
    public $nome;
    public $email;
    public $telefone;
    public $data_cadastro;
    public $usuario_id_usuario;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function create($nome, $email, $telefone, $usuario_id) {
        $query = "INSERT INTO " . $this->table . "
                  SET nome = :nome,
                      email = :email,
                      telefone = :telefone,
                      usuario_id_usuario = :usuario_id,
                      data_cadastro = NOW()";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':nome', $nome);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':telefone', $telefone);
        $stmt->bindParam(':usuario_id', $usuario_id);
        
        return $stmt->execute();
    }
    
    public function get_by_id($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id_cliente = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            return false;
        }
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->id_cliente = $row['id_cliente'];
        $this->nome = $row['nome'];
        $this->email = $row['email'];
        $this->telefone = $row['telefone'];
        $this->data_cadastro = $row['data_cadastro'];
        
        return true;
    }
    
    public function update() {
        $query = "UPDATE " . $this->table . "
                  SET nome = :nome,
                      email = :email,
                      telefone = :telefone
                  WHERE id_cliente = :id";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':nome', $this->nome);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':telefone', $this->telefone);
        $stmt->bindParam(':id', $this->id_cliente);
        
        return $stmt->execute();
    }
}

/* 
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/EmptyPHP.php to edit this template
 */

