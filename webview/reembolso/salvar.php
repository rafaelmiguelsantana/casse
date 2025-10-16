<?php

  session_start();
  ini_set('display_errors', 1);
  error_reporting(E_ALL & ~E_NOTICE);

  require_once "../../comum/autoload.php";

  $tpl = new Template("salvar-layout.html");

  //consta na documentação da API
  $endpoint = 'https://api.mosiaomnichannel.com.br/clientes/chavePasse/grupoFamiliar'; 
  //1 sandbox e 2 produção
  $ambiente = '1'; 
  
  if($_POST['chaveP'] != ""){
    $chavePasse = $_POST['chaveP'];
  }else{
    //gerado pela MobileSaúde ao acessar a webview pelo app
    $chavePasse = $_GET['chavePasse'];
  }

    
  //gerado pelo adm do painel da mobile saúde
  $chaveFuncionalidade = '0793dc23-3274-4bfe-a781-48a3d50965cb'; 
                      
  //gerado pelo adm do painel da mobile saúde
  $header = ['Authorization: eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJhcGlzIjoiY2hhdmVQYXNzZSIsImtleSI6IjU3MjI0YzUyLWU2ZDAtNDBlYy05ZmQ3LTFiM2UxYzc1MmM4NSIsImlhdCI6MTc1ODk2ODI2OSwiZXhwIjozMzM2ODQ4MjY5LCJhdWQiOiJhbGwifQ.QYVzcwaup90rSV8QnQbiEh5Brtj6vgPsRQ_SQstAGc8'];

  $url = $endpoint .'?instanciaApp='. $ambiente . '&chavePasse=' . $chavePasse . '&chaveFuncionalidade=' . $chaveFuncionalidade; 

  $ch = curl_init($url);   

  curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
  $resultado = json_decode(curl_exec($ch)); 

  //if(1 == 1){
  if($resultado->status){
    $carteira = $resultado->data[0]->numeroCartao;       
    
    //$carteira = '2002000261006';
    if(!empty($carteira)){
        $prot = $_POST['num_protocolo'] != '' ? $_POST['num_protocolo'] : $_GET['num_protocolo'];
        $tpl->CHAVEPASSE = $chavePasse;
        if($prot !== '' && $prot != null){                      
            
            $tpl->NUM_PROTOCOLO = $prot;
            $tpl->block("SUCESSO");
        } else {
            $tpl->block("ERRO");
        }
       
    }else{
        $tpl->MSG_ERRO = "Ocorreu algum problema. Volte para o menu e tente acessar novamente." ;  
        $tpl->block('ERRO');   
    }     
  }
  
  $tpl->show();
?>