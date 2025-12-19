<?php
class Restaurante {
    private $conn;
    private $table = 'restaurante';
    
    public $id_restaurante;
    public $nome;
    public $endereco;
    public $telefone;
    public $horario_abre;
    public $horario_fecha;
    public $criado_em;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function getAll() {
        $query = "SELECT * FROM " . $this->table . " ORDER BY nome ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }
    
    public function get_by_id($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id_restaurante = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            return false;
        }
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->id_restaurante = $row['id_restaurante'];
        $this->nome = $row['nome'];
        $this->endereco = $row['endereco'];
        $this->telefone = $row['telefone'];
        $this->horario_abre = $row['horario_abre'];
        $this->horario_fecha = $row['horario_fecha'];
        $this->criado_em = $row['criado_em'] ?? null;
        
        return true;
    }
}
