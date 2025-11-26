<?php
class FotoRestaurante {
    private $conn;
    private $table = 'fotos_restaurante';
    
    public $id_foto;
    public $restaurante_id_restaurante;
    public $url_foto;
    public $tipo;
    public $ordem;
    public $principal;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function get_by_restaurante($restaurante_id) {
        $query = "SELECT * FROM " . $this->table . "
                  WHERE restaurante_id_restaurante = :restaurante_id
                  ORDER BY ordem ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':restaurante_id', $restaurante_id);
        $stmt->execute();
        
        return $stmt;
    }
    
    public function create() {
        $query = "INSERT INTO " . $this->table . "
                  SET restaurante_id_restaurante = :restaurante_id,
                      url_foto = :url_foto,
                      tipo = :tipo,
                      ordem = :ordem,
                      principal = :principal";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':restaurante_id', $this->restaurante_id_restaurante);
        $stmt->bindParam(':url_foto', $this->url_foto);
        $stmt->bindParam(':tipo', $this->tipo);
        $stmt->bindParam(':ordem', $this->ordem);
        $stmt->bindParam(':principal', $this->principal);
        
        return $stmt->execute();
    }
    
    public function delete($id_foto) {
        $query = "DELETE FROM " . $this->table . " WHERE id_foto = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id_foto);
        
        return $stmt->execute();
    }
}
