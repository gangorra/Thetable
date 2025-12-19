<?php
class Mesa {
    private $conn;
    private $table = 'mesa';
    
    public $id_mesa;
    public $restaurante_id_restaurante;
    public $numero_mesa;
    public $capacidade;  // ← corrigido
    public $localizacao;
    public $status;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function get_by_restaurante($id_restaurante) {
        $query = "SELECT * FROM " . $this->table . "
                  WHERE restaurante_id_restaurante = :id_restaurante
                  ORDER BY numero_mesa ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_restaurante', $id_restaurante);
        $stmt->execute();
        
        return $stmt;
    }
    
    // NOVA VERSÃO: com sobreposição de 2h
    public function get_disponiveis($id_restaurante, $data_reserva, $numero_pessoas) {
        $inicio = date('Y-m-d H:i:s', strtotime($data_reserva) - 7200); // -2h
        $fim = date('Y-m-d H:i:s', strtotime($data_reserva) + 7200);    // +2h

        $query = "SELECT m.* FROM " . $this->table . " m
                  WHERE m.restaurante_id_restaurante = :id_restaurante
                  AND m.capacidade >= :numero_pessoas
                  AND m.id_mesa NOT IN (
                      SELECT r.id_mesa FROM reserva r 
                      WHERE r.restaurante_id_restaurante = :id_restaurante
                      AND r.status IN ('pendente', 'confirmada')
                      AND r.data_reserva BETWEEN :inicio AND :fim
                  )
                  ORDER BY m.numero_mesa ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_restaurante', $id_restaurante);
        $stmt->bindParam(':numero_pessoas', $numero_pessoas, PDO::PARAM_INT);
        $stmt->bindParam(':inicio', $inicio);
        $stmt->bindParam(':fim', $fim);
        $stmt->execute();
        
        return $stmt;
    }
}
/* 
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/EmptyPHP.php to edit this template
 */

