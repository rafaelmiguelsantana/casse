<?php
  session_start();
  //ini_set('display_errors', 1);
  //error_reporting(E_ALL & ~E_NOTICE);

  require_once "../../comum/autoload.php";
  include "termosReembolso.php";

  $tpl = new Template("index-layout.html");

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
    //$carteira = $resultado->data[0]->numeroCartao;       
    $carteira = $resultado->data[0]->chaveUnica;
    $tipo_usuario = $resultado->data[0]->tipoUsuario->codigo;
   //$tipo_usuario = 'T';

    //$carteira = '01530314500'; //'26658895520';
    if(!empty($carteira)){
      if($tipo_usuario == 'T'){
        $tpl->TERMOS = TERMOS;


        unset($_SESSION['uploaded_files']);
      

        if ($_SERVER["REQUEST_METHOD"] === "POST") {      
          if ($_POST['agreeCheckbox']) {
            header("Location: incluir.php?chavePasse=".$chavePasse);
          } else {
            $tpl->MSG_TERMOS = "É necessário ler e aceitar os termos";
            $tpl->block("VALIDA_TERMOS");
          }        
        }
        
        $bd = new Oracle();

        $dias_prot = 90;
        $tpl->DIAS_PROTOCOLO = $dias_prot;                                       
                    
        $txt_prot = "SELECT CRMPROT.CCODIPROT,HSSPREEM.NNUMEPREEM,DDATAPREEM, NVALOPREEM, DEP.CNOMEUSUA USUARIO,
                            UPPER(SUBSTR(CDESCSTATE, 1, 1)) || LOWER(SUBSTR(CDESCSTATE, 2))  STATUS
                        FROM HSSPREEM, HSSUSUA TIT, HSSUSUA DEP, HSSSTATE, CRMATPRE,  CRMATEND, CRMPROT
                      WHERE HSSPREEM.NNUMEUSUA = DEP.NNUMEUSUA
                        AND TIT.C_CPFUSUA = :carteira
                        AND DDATAPREEM >= SYSDATE-:dias
                        AND DEP.NTITUUSUA = TIT.NNUMEUSUA
                        AND HSSPREEM.NNUMESTATE = HSSSTATE.NNUMESTATE(+)
                        AND HSSPREEM.NNUMEPREEM = CRMATPRE.NNUMEPREEM
                        AND CRMATPRE.NNUMEATEND = CRMATEND.NNUMEATEND
                        AND CRMATEND.NNUMEPROT = CRMPROT.NNUMEPROT
                        AND DEP.NNUMEPLAN NOT IN (63,64,65)
                    ORDER BY DEP.CTIPOUSUA DESC, DEP.CNOMEUSUA, DDATAPREEM DESC";                    

        $sql_prot = new Query($bd);
        $sql_prot->addParam(":carteira", $carteira);
        $sql_prot->addParam(":dias", $dias_prot);

        $sql_prot->executeQuery($txt_prot);

        if($sql_prot->count() > 0){

          $i = 0;
          while(!$sql_prot->eof()) {
              
              $txt_glosa = "SELECT HSSGLOSA.NNUMECONT
                              FROM HSSGLOSA, HSSPRCON
                             WHERE HSSPRCON.NNUMEPREEM = :protocolo
                               AND HSSGLOSA.NNUMECONT = HSSPRCON.NNUMECONT
                               AND HSSGLOSA.NVALOGLOSA = HSSGLOSA.NAPREGLOSA";
                                     
             $sql_glosa = new Query($bd);
             $sql_glosa->addParam(":protocolo", $sql_prot->result("NNUMEPREEM"));       
             $sql_glosa->executeQuery($txt_glosa);
             
             if ($sql_glosa->count() > 0) {
                 $tpl->STATUS_PROTOCOLO = $sql_prot->result("STATUS");
             } else {
                   $txt_financ = "SELECT FINDOCU.NNUMEDOCU, FINDOCU.DVENCDOCU,FINDOCU.DPAGADOCU, FINDOCU.NVALODOCU
                                    FROM FINDOCU, HSSDCONT, HSSPRCON
                                   WHERE FINDOCU.NNUMEDOCU = HSSDCONT.NNUMEDOCU
                                     AND HSSDCONT.NNUMECONT = HSSPRCON.NNUMECONT
                                     AND HSSPRCON.NNUMEPREEM = :protocolo
                                     AND FINDOCU.CTIPODOCU = 'E' ";
                                     
                   $sql_financ = new Query($bd);
                   $sql_financ->addParam(":protocolo", $sql_prot->result("NNUMEPREEM"));       
                   $sql_financ->executeQuery($txt_financ);
                   
                   if ($sql_financ->count() > 0) {
                       if ($sql_financ->result("DPAGADOCU") !== '' && $sql_financ->result("DPAGADOCU") != null) {
                           $valorNumerico = floatval(str_replace(',', '.', $sql_financ->result("NVALODOCU")));   
                           $valorFormatado = 'R$ ' . number_format($valorNumerico, 2, ',', '.');
                           
                           $tpl->STATUS_PROTOCOLO = 'Pago em ' . $sql_financ->result("DPAGADOCU") . ' o valor de ' . $valorFormatado;
                       } else {
                           $valorNumerico = floatval(str_replace(',', '.', $sql_financ->result("NVALODOCU")));   
                           $valorFormatado = 'R$ ' . number_format($valorNumerico, 2, ',', '.');
                           $tpl->STATUS_PROTOCOLO = 'Previsão de pagamento: ' . $sql_financ->result("DVENCDOCU") . ' o valor de ' . $valorFormatado;
                       }
                   } else {
                       $tpl->STATUS_PROTOCOLO = $sql_prot->result("STATUS");
                   }
             }
        
            $tpl->NOME_PROTOCOLO = $sql_prot->result("USUARIO");
            $tpl->DATA_PROTOCOLO = $sql_prot->result("DDATAPREEM");
            $tpl->NUM_PROTOCOLO = $sql_prot->result("CCODIPROT");
            

            if($i % 2 == 0)
              $tpl->COR_LINHA = "bg-light";
            else
              $tpl->COR_LINHA = "bg-white";

            $i++;

            $tpl->block("LISTA_PROTOCOLO");
            $sql_prot->next();
          }
        }else{
          $tpl->block("SEM_PROTOCOLO");
        }
        $tpl->block('SUCESSO');
      }else{
        $tpl->MSG_ERRO = "Recurso permitido somente para o titular." ;  
        $tpl->block('ERRO');
      } 
    }else{
        $tpl->MSG_ERRO = "Ocorreu algum problema. Titular não localizado." ;  
        $tpl->block('ERRO');
    }
  }else{
    $tpl->MSG_ERRO = "Ocorreu algum problema. Volte para o menu e tente acessar novamente." ;  
    $tpl->block('ERRO');        
  }
  
  $tpl->show();
?>