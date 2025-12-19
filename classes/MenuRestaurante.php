<?php
class MenuRestaurante {
    private $conn;
    private $table = 'menu_restaurante';
    
    public $id_menu;
    public $restaurante_id_restaurante;
    public $url_pdf;
    public $url_imagem;
    public $descricao;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function get_by_restaurante($restaurante_id) {
        $query = "SELECT * FROM " . $this->table . "
                  WHERE restaurante_id_restaurante = :restaurante_id LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':restaurante_id', $restaurante_id);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            return null;
        }
        
        return $stmt->fetch();
    }
    
    public function create() {
        $query = "INSERT INTO " . $this->table . "
                  SET restaurante_id_restaurante = :restaurante_id,
                      url_pdf = :url_pdf,
                      url_imagem = :url_imagem,
                      descricao = :descricao";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':restaurante_id', $this->restaurante_id_restaurante);
        $stmt->bindParam(':url_pdf', $this->url_pdf);
        $stmt->bindParam(':url_imagem', $this->url_imagem);
        $stmt->bindParam(':descricao', $this->descricao);
        
        return $stmt->execute();
    }
    
    public function update() {
        $query = "UPDATE " . $this->table . "
                  SET url_pdf = :url_pdf,
                      url_imagem = :url_imagem,
                      descricao = :descricao
                  WHERE restaurante_id_restaurante = :restaurante_id";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':url_pdf', $this->url_pdf);
        $stmt->bindParam(':url_imagem', $this->url_imagem);
        $stmt->bindParam(':descricao', $this->descricao);
        $stmt->bindParam(':restaurante_id', $this->restaurante_id_restaurante);
        
        return $stmt->execute();
    }
}
