<?php
class Reserva {
    private $conn;
    private $table = 'reserva';
    
    public $id_reserva;
    public $cliente_id_cliente;
    public $restaurante_id_restaurante;
    public $data_reserva;
    public $numero_pessoas;
    public $status;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function create() {
        // ⚠️ IMPORTANTE: A tabela reserva NÃO tem id_mesa!
        // A reserva é para um restaurante, não para uma mesa específica
        $query = "INSERT INTO " . $this->table . "
                  SET cliente_id_cliente = :id_cliente,
                      restaurante_id_restaurante = :id_restaurante,
                      data_reserva = :data_reserva,
                      numero_pessoas = :numero_pessoas,
                      status = 'pendente'";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':id_cliente', $this->cliente_id_cliente);
        $stmt->bindParam(':id_restaurante', $this->restaurante_id_restaurante);
        $stmt->bindParam(':data_reserva', $this->data_reserva);
        $stmt->bindParam(':numero_pessoas', $this->numero_pessoas);
        
        return $stmt->execute();
    }
    
    public function get_by_cliente($id_cliente) {
        $query = "SELECT r.*, 
                  res.nome as nome_restaurante
                  FROM " . $this->table . " r
                  LEFT JOIN restaurante res ON r.restaurante_id_restaurante = res.id_restaurante
                  WHERE r.cliente_id_cliente = :id_cliente
                  ORDER BY r.data_reserva DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_cliente', $id_cliente);
        $stmt->execute();
        
        return $stmt;
    }
    
    public function get_by_id($id) {
        $query = "SELECT r.*, 
                  res.nome as nome_restaurante
                  FROM " . $this->table . " r
                  LEFT JOIN restaurante res ON r.restaurante_id_restaurante = res.id_restaurante
                  WHERE r.id_reserva = :id LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            return false;
        }
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->id_reserva = $row['id_reserva'];
        $this->cliente_id_cliente = $row['cliente_id_cliente'];
        $this->restaurante_id_restaurante = $row['restaurante_id_restaurante'];
        $this->data_reserva = $row['data_reserva'];
        $this->numero_pessoas = $row['numero_pessoas'];
        $this->status = $row['status'];
        
        return $row;
    }
    
    public function update_status($id_reserva, $novo_status) {
        $query = "UPDATE " . $this->table . "
                  SET status = :status
                  WHERE id_reserva = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $novo_status);
        $stmt->bindParam(':id', $id_reserva);
        
        return $stmt->execute();
    }
    
    public function delete($id_reserva) {
        $query = "DELETE FROM " . $this->table . " WHERE id_reserva = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id_reserva);
        
        return $stmt->execute();
    }
    
}