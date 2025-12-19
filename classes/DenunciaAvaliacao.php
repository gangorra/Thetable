<?php
class DenunciaAvaliacao {
    private $conn;
    private $table = 'denuncias_avaliacao';
    
    public $id_denuncia;
    public $avaliacao_id_avaliacao;
    public $cliente_id_cliente;
    public $motivo;
    public $descricao;
    public $status;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function create() {
        $query = "INSERT INTO " . $this->table . "
                  SET avaliacao_id_avaliacao = :avaliacao_id,
                      cliente_id_cliente = :cliente_id,
                      motivo = :motivo,
                      descricao = :descricao";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':avaliacao_id', $this->avaliacao_id_avaliacao);
        $stmt->bindParam(':cliente_id', $this->cliente_id_cliente);
        $stmt->bindParam(':motivo', $this->motivo);
        $stmt->bindParam(':descricao', $this->descricao);
        
        return $stmt->execute();
    }
    
    public function get_all_pendentes() {
        $query = "SELECT d.*, a.comentario, c.nome as cliente_nome, r.nome as restaurante_nome
                  FROM " . $this->table . " d
                  LEFT JOIN avaliacoes a ON d.avaliacao_id_avaliacao = a.id_avaliacao
                  LEFT JOIN cliente c ON d.cliente_id_cliente = c.id_cliente
                  LEFT JOIN restaurante r ON a.restaurante_id_restaurante = r.id_restaurante
                  WHERE d.status = 'pendente'
                  ORDER BY d.criado_em DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }
    
    public function update_status($id_denuncia, $novo_status) {
        $query = "UPDATE " . $this->table . "
                  SET status = :status
                  WHERE id_denuncia = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $novo_status);
        $stmt->bindParam(':id', $id_denuncia);
        
        return $stmt->execute();
    }
}