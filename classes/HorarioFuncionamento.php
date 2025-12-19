<?php
class HorarioFuncionamento {
    private $conn;
    private $table = 'horario_funcionamento';
    
    public $id_horario;
    public $restaurante_id_restaurante;
    public $dia_semana;
    public $hora_abre;
    public $hora_fecha;
    public $fechado;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function get_by_restaurante($restaurante_id) {
        $query = "SELECT * FROM " . $this->table . "
                  WHERE restaurante_id_restaurante = :restaurante_id
                  ORDER BY FIELD(dia_semana, 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sabado', 'domingo')";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':restaurante_id', $restaurante_id);
        $stmt->execute();
        
        return $stmt;
    }
    
    public function create() {
        $query = "INSERT INTO " . $this->table . "
                  SET restaurante_id_restaurante = :restaurante_id,
                      dia_semana = :dia_semana,
                      hora_abre = :hora_abre,
                      hora_fecha = :hora_fecha,
                      fechado = :fechado";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':restaurante_id', $this->restaurante_id_restaurante);
        $stmt->bindParam(':dia_semana', $this->dia_semana);
        $stmt->bindParam(':hora_abre', $this->hora_abre);
        $stmt->bindParam(':hora_fecha', $this->hora_fecha);
        $stmt->bindParam(':fechado', $this->fechado);
        
        return $stmt->execute();
    }
    
    public function update() {
        $query = "UPDATE " . $this->table . "
                  SET hora_abre = :hora_abre,
                      hora_fecha = :hora_fecha,
                      fechado = :fechado
                  WHERE id_horario = :id";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':hora_abre', $this->hora_abre);
        $stmt->bindParam(':hora_fecha', $this->hora_fecha);
        $stmt->bindParam(':fechado', $this->fechado);
        $stmt->bindParam(':id', $this->id_horario);
        
        return $stmt->execute();
    }
}