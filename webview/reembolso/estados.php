<?php

    require_once "../../comum/autoload.php";

    $bd = new Oracle();

    $txt = "SELECT DISTINCT CESTACIDAD FROM HSSCIDAD
             WHERE CESTACIDAD IS NOT NULL";

    $sql = new Query($bd);
    $sql->executeQuery($txt);

    $estados = [];
    while(!$sql->eof()) {
        $estado = [
            'id' => $sql->result("CESTACIDAD"),
            'nome' => $sql->result("CESTACIDAD")
        ];
        
        array_push($estados, $estado);  
        $sql->next();        
    }



header('Content-Type: application/json');
echo json_encode($estados);
?>
