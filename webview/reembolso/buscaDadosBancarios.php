<?php
require_once "../../comum/autoload.php";

$bd = new Oracle();

$benef_id = $_GET['benef_id'];

$txt = "SELECT TIT.CAGENUSUA,TIT.CDVAGUSUA,TIT.CCC__USUA,TIT.CDVCCUSUA,TIT.CTICOUSUA
          FROM HSSUSUA TIT, HSSUSUA USUA
         WHERE USUA.NNUMEUSUA = :id
           AND USUA.NTITUUSUA = TIT.NNUMEUSUA   
           AND TIT.CTIPOUSUA = 'T'           ";

$sql = new Query($bd);
$sql->addParam(":id", $benef_id);
$sql->executeQuery($txt);

$dados = [];

while (!$sql->eof()) {
    $agencia_usua = $sql->result("CAGENUSUA");
    $conta_usua = $sql->result("CCC__USUA");
    
    if ($sql->result("CDVAGUSUA") != '' && $sql->result("CDVAGUSUA") != null) {
        $agencia_usua = $agencia_usua . '-' . $sql->result("CDVAGUSUA");
    }
    
    if ($sql->result("CDVCCUSUA") != '' && $sql->result("CDVCCUSUA") != null) {
        $conta_usua = $conta_usua . '-' . $sql->result("CDVCCUSUA");
    }
    
    $dados['banco'] = 47;
    $dados['agencia'] = $agencia_usua;
    $dados['conta'] = $conta_usua;
    $dados['tipo'] = $sql->result("CTICOUSUA");
    $sql->next();
}

header('Content-Type: application/json');
echo json_encode($dados);
?>
