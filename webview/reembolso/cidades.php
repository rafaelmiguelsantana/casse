<?php
require_once "../../comum/autoload.php";

$bd = new Oracle();

$estadoId = $_GET['estado_id'];

$txt = "SELECT DISTINCT CNOMECIDAD, CESTACIDAD FROM HSSCIDAD WHERE CESTACIDAD = :uf";

$sql = new Query($bd);
$sql->addParam(":uf", $estadoId);
$sql->executeQuery($txt);

$cidades = [];

while (!$sql->eof()) {
    $cidades[$sql->result("CNOMECIDAD")] = $sql->result("CNOMECIDAD");
    $sql->next();
}

header('Content-Type: application/json');
echo json_encode($cidades);
?>
