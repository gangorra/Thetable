<?php
class Avaliacao {
    private $conn;
    private $table = 'avaliacoes';
    
    public $id_avaliacao;
    public $restaurante_id_restaurante;
    public $cliente_id_cliente;
    public $nota;
    public $comentario;
    public $verificado;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function get_by_restaurante($restaurante_id) {
        $query = "SELECT a.*, c.nome as cliente_nome
                  FROM " . $this->table . " a
                  LEFT JOIN cliente c ON a.cliente_id_cliente = c.id_cliente
                  WHERE a.restaurante_id_restaurante = :restaurante_id
                  AND a.verificado = 1
                  ORDER BY a.criado_em DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':restaurante_id', $restaurante_id);
        $stmt->execute();
        
        return $stmt;
    }
    
    public function get_media_nota($restaurante_id) {
        $query = "SELECT AVG(nota) as media FROM " . $this->table . "
                  WHERE restaurante_id_restaurante = :restaurante_id
                  AND verificado = 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':restaurante_id', $restaurante_id);
        $stmt->execute();
        
        return $stmt->fetch()['media'] ?? 0;
    }
    
    public function create() {
        $query = "INSERT INTO " . $this->table . "
                  SET restaurante_id_restaurante = :restaurante_id,
                      cliente_id_cliente = :cliente_id,
                      nota = :nota,
                      comentario = :comentario,
                      verificado = 0";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':restaurante_id', $this->restaurante_id_restaurante);
        $stmt->bindParam(':cliente_id', $this->cliente_id_cliente);
        $stmt->bindParam(':nota', $this->nota);
        $stmt->bindParam(':comentario', $this->comentario);
        
        return $stmt->execute();
    }
    
    public function verificar($id_avaliacao) {
        $query = "UPDATE " . $this->table . "
                  SET verificado = 1
                  WHERE id_avaliacao = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id_avaliacao);
        
        return $stmt->execute();
    }
}