<?php
session_start();
header('Content-Type: text/html; charset=UTF-8');

ini_set('display_errors', 1);
error_reporting(E_ALL & ~E_NOTICE);

require_once "../../comum/autoload.php";

$tpl = new Template("incluir-layout.html");

// consta na documentação da API
$endpoint = 'https://api.mosiaomnichannel.com.br/clientes/chavePasse/grupoFamiliar';
// 1 sandbox e 2 produção
$ambiente = '1';

if ($_POST['chaveP'] != "") {
    $chavePasse = $_POST['chaveP'];
} else {
    // gerado pela MobileSaúde ao acessar a webview pelo app
    $chavePasse = $_GET['chavePasse'];
}

// gerado pelo adm do painel da mobile saúde
$chaveFuncionalidade = '0793dc23-3274-4bfe-a781-48a3d50965cb';

// gerado pelo adm do painel da mobile saúde
$header = ['Authorization: eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJhcGlzIjoiY2hhdmVQYXNzZSIsImtleSI6IjU3MjI0YzUyLWU2ZDAtNDBlYy05ZmQ3LTFiM2UxYzc1MmM4NSIsImlhdCI6MTc1ODk2ODI2OSwiZXhwIjozMzM2ODQ4MjY5LCJhdWQiOiJhbGwifQ.QYVzcwaup90rSV8QnQbiEh5Brtj6vgPsRQ_SQstAGc8'];

$url = $endpoint . '?instanciaApp=' . $ambiente . '&chavePasse=' . $chavePasse . '&chaveFuncionalidade=' . $chaveFuncionalidade;

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$resultado = json_decode(curl_exec($ch));
curl_close($ch);

function logError($message)
{
    $logFile = 'logs/reembolso_' . date('Y-m-d') . '.log';

    $date = date('Y-m-d H:i:s');

    $formattedMessage = "[{$date}] {$message}\n";

    file_put_contents($logFile, $formattedMessage, FILE_APPEND);
}

//logError('código: 1015 - mensagem:' . json_encode($resultado));

if ($resultado && isset($resultado->status)) {
//if (1 == 1) {
	
    if ($resultado->status) {
    //if (1 ==1) {
        
        $carteira = $resultado->data[0]->chaveUnica;
        $tipo_usuario = $resultado->data[0]->tipoUsuario->codigo;
        //$carteira = '26658895520';
        //$tipo_usuario = 'T';
        if (!empty($carteira) && $tipo_usuario == 'T') {

            function dataFormatada($data, $tipo = 'E')
            {
                if (empty($data)) {
                    return null;
                }

                if ($tipo == 'E') {
                    $dia = substr($data, 8, 2);
                    $mes = substr($data, 5, 2);
                    $ano = substr($data, 0, 4);

                    $nova_data = $dia . '/' . $mes . '/' . $ano;
                } else {
                    $dia = substr($data, 0, 2);
                    $mes = substr($data, 3, 2);
                    $ano = substr($data, 6, 4);

                    $nova_data = $ano . '-' . $mes . '-' . $dia;
                }

                return $nova_data;
            }

            function validarEmail($email)
            {
                if (empty($email)) {
                    return true;
                }

                return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
            }

            function formatarCpfCnpj($numero) {            
                $numero = preg_replace('/\D/', '', $numero);
                            
                if (strlen($numero) === 11) {
                    // Aplica a máscara de CPF: 999.999.999-99
                    return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $numero);
                }
                            
                if (strlen($numero) === 14) {
                    // Aplica a máscara de CNPJ: 99.999.999/9999-99
                    return preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $numero);
                }
            
                return $numero;
            }
            

            $dataMinima = new DateTime();
            $dataMinima->modify('-180 days');
            $dataMinimaFormatada = $dataMinima->format('Y-m-d');

            $tpl->DATA_MINIMA = $dataMinimaFormatada;
            $tpl->DATA_MAXIMA = date('Y-m-d');

            function validarCPF($cpf)
            {
                $cpf = preg_replace('/[^0-9]/', '', $cpf);

                if (strlen($cpf) != 11) {
                    return false;
                }

                if (preg_match('/(\d)\1{10}/', $cpf)) {
                    return false;
                }

                for ($i = 0, $soma = 0; $i < 9; $i++) {
                    $soma += $cpf[$i] * (10 - $i);
                }
                $resto = $soma % 11;
                $dv1 = ($resto < 2) ? 0 : 11 - $resto;

                for ($i = 0, $soma = 0; $i < 10; $i++) {
                    $soma += $cpf[$i] * (11 - $i);
                }
                $resto = $soma % 11;
                $dv2 = ($resto < 2) ? 0 : 11 - $resto;

                return ($cpf[9] == $dv1 && $cpf[10] == $dv2);
            }

            function validarCNPJ($cnpj)
            {
                $cnpj = preg_replace('/[^0-9]/', '', $cnpj);

                if (strlen($cnpj) != 14) {
                    return false;
                }

                if (preg_match('/(\d)\1{13}/', $cnpj)) {
                    return false;
                }

                $soma = 0;
                $peso = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
                for ($i = 0; $i < 12; $i++) {
                    $soma += $cnpj[$i] * $peso[$i];
                }
                $resto = $soma % 11;
                $dv1 = ($resto < 2) ? 0 : 11 - $resto;

                $soma = 0;
                $peso = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
                for ($i = 0; $i < 13; $i++) {
                    $soma += $cnpj[$i] * $peso[$i];
                }
                $resto = $soma % 11;
                $dv2 = ($resto < 2) ? 0 : 11 - $resto;

                return ($cnpj[12] == $dv1 && $cnpj[13] == $dv2);
            }

            if ((!isset($_POST['data_reembolso'])) || ($_POST['data_reembolso'] == '')) {
                $tpl->DATA_REEMBOLSO = date('Y-m-d');
            }

            $bd = new Oracle();

            $txt_benef = "SELECT TIT.NNUMEUSUA ID_TITULAR, TIT.CNOMEUSUA TIT_NOME,DEP.CTIPOUSUA,
                                DEP.NNUMEUSUA ID_DEP, DEP.CNOMEUSUA DEP_NOME, TIT.C_CPFUSUA CPF_TIT,
                                TIT.NNUMECDBA,TIT.CRCC_USUA,TIT.CRAGEUSUA,TIT.DDICAUSUA,TIT.CTICRUSUA, DEP.CTIPOUSUA,
                                PLAN.CDESCPLAN
                        FROM HSSTITU, HSSUSUA TIT, HSSUSUA DEP, HSSPLAN PLAN
                       WHERE HSSTITU.NNUMETITU = DEP.NNUMETITU
                         AND TIT.C_CPFUSUA = :carteira
                         AND TIT.CSITUUSUA = 'A'
                         AND DEP.CSITUUSUA = 'A' 
                         AND DEP.NTITUUSUA = TIT.NNUMEUSUA 
                         AND DEP.NNUMEPLAN = PLAN.NNUMEPLAN
                         AND HSSTITU.NNUMEPLAN NOT IN (63,64,65)
                        ORDER BY PLAN.CDESCPLAN, DEP.CTIPOUSUA DESC , DEP.CNOMEUSUA";

            $sql_benef = new Query($bd);
            $sql_benef->addParam(":carteira", $carteira);

            $sql_benef->executeQuery($txt_benef);

            if ($sql_benef->count() > 0) {

                while (!$sql_benef->eof()) {
                    if ($sql_benef->result("CTIPOUSUA") == 'T') {
                        //$banco_benef = $sql_benef->result("NNUMECDBA");
                        $agencia_benef = $sql_benef->result("CRAGEUSUA");
                        $conta_benef = $sql_benef->result("CRCC_USUA");
                        $tipo_conta_benef = $sql_benef->result("CTICRUSUA");
                        $cpf_titular = $sql_benef->result("CPF_TIT");
                        $nominal = $sql_benef->result("TIT_NOME");
                        $idTitular = $sql_benef->result("ID_TITULAR");
                    }

                    if ($sql_benef->result("ID_DEP") == $_POST['beneficiario']) {
                        $tpl->BENEF_SELECIONADO = "selected";
                    } else {
                        $tpl->BENEF_SELECIONADO = "";
                    }
                    $tpl->BENEF_NOME = $sql_benef->result("DEP_NOME") . ' - ' . $sql_benef->result("CDESCPLAN");
                    $tpl->BENEF_VALUE = $sql_benef->result("ID_DEP");

                    $tpl->block("SELECT_BENEF");
                    $sql_benef->next();
                }
            }
            $tpl->CPF_CORRENTISTA = $_SERVER["REQUEST_METHOD"] === "POST" ? $_POST['cpf_correntista'] : $cpf_titular;
            $tpl->AGENCIA = $_SERVER["REQUEST_METHOD"] === "POST" ? $_POST['agencia'] : $agencia_benef;
            $tpl->CONTA = $_SERVER["REQUEST_METHOD"] === "POST" ? $_POST['conta'] : $conta_benef;

            $sql_bancos = new Query($bd);
            $sql_bancos->executeQuery("SELECT NNUMECDBA,CNOMECDBA 
                                        FROM FINCDBA 
                                        WHERE CSITUCDBA = 'A'
                                          AND NNUMECDBA = 47
                                        ORDER BY CNOMECDBA ");

            if ($sql_bancos->count() > 0) {

                while (!$sql_bancos->eof()) {

//CONFORME PEDIDO DO DOC QUE O ALESSANDRO MANOU, DEIXAR FIXO BANCO BANESE
                    $tpl->BANCO_SELECIONADO = "selected";
                    /*if ($sql_bancos->result("NNUMECDBA") == $banco_benef) {
                        $tpl->BANCO_SELECIONADO = "selected";
                    } else {
                        $tpl->BANCO_SELECIONADO = "";
                    }*/
                    $tpl->BANCO_NOME = $sql_bancos->result("CNOMECDBA");
                    $tpl->BANCO_VALUE = $sql_bancos->result("NNUMECDBA");

                    $tpl->block("SELECT_BANCO");
                    $sql_bancos->next();
                }
            }

            $tipo_conta = [
                '' => '---Selecione---',
                'C' => 'Conta corrente - PF',
                'P' => 'Conta corrente PJ',
                'J' => 'Conta poupança',
                'F' => 'Conta fácil',
                'D' => 'Conta NSGD',
            ];

            foreach ($tipo_conta as $chave => $valor) {

                $tipo_selecionado = $_SERVER["REQUEST_METHOD"] === "POST" ? $_POST['tipo_conta'] : $tipo_conta_benef;

                if ($chave == $tipo_selecionado) {
                    $tpl->TIPOCONTA_SELECIONADO = "selected";
                } else {
                    $tpl->TIPOCONTA_SELECIONADO = "";
                }
                $tpl->TIPOCONTA_NOME = $valor;
                $tpl->TIPOCONTA_VALUE = $chave;

                $tpl->block("SELECT_TIPOCONTA");
            }

            $estados = [
                'AC' => 'AC',
                'AL' => 'AL',
                'AM' => 'AM',
                'AP' => 'AP',
                'BA' => 'BA',
                'CE' => 'CE',
                'DF' => 'DF',
                'ES' => 'ES',
                'GO' => 'GO',
                'MA' => 'MA',
                'MG' => 'MG',
                'MS' => 'MS',
                'MT' => 'MT',
                'PA' => 'PA',
                'PB' => 'PB',
                'PE' => 'PE',
                'PI' => 'PI',
                'PR' => 'PR',
                'RJ' => 'RJ',
                'RN' => 'RN',
                'RO' => 'RO',
                'RR' => 'RR',
                'RS' => 'RS',
                'SC' => 'SC',
                'SE' => 'SE',
                'SP' => 'SP',
                'TO' => 'TO',
            ];

            $t_classificacao = [
                '10' => 'Reembolso'
            ];

            foreach ($t_classificacao as $chave => $valor) {

                $tpl->T_CLASS_SELECIONADO = $chave == $_POST['t_class'] ? "selected" : "";

                $tpl->T_CLASS_NOME = $valor;
                $tpl->T_CLASS_VALUE = $chave;

                $tpl->block("SELECT_T_CLASS");
            }

            if ($_SERVER["REQUEST_METHOD"] === "POST") {

                $beneficiario = $_POST['beneficiario'];
                $data_reembolso = date('d-m-Y');
                $data_atendimento = dataFormatada($_POST['data_atendimento']);
                $data_recibo = dataFormatada($_POST['data_recibo']);
                $cpf_correntista = $cpf_titular;
                $benef_email = strtolower(trim($_POST['benef_email']));
                $prestador_cpf = $_POST['prestador_cpf'];
                $prestador_nome = $_POST['prestador_nome'];
                $prestador_cidade = $_POST['prestador_cidade'];
                $prestador_uf = $_POST['prestador_uf'];
                $justificativa = $_POST['justificativa'];
                $tipo_conta = $_POST['tipo_conta_hidden'];
                $agencia = $_POST['agencia'];
                $conta = $_POST['conta'];
                $banco = $_POST['banco_hidden'];
                $t_class = $_POST['t_class'];
                $valor_reembolso = $_POST['valor_reembolso'];

                $tpl->DATA_REEMBOLSO = dataFormatada($data_reembolso, 'S');
                $tpl->DATA_ATENDIMENTO = dataFormatada($data_atendimento, 'S');
                $tpl->DATA_RECIBO = dataFormatada($data_recibo, 'S');
                $tpl->CPF_CORRENTISTA = $cpf_correntista;
                $tpl->BENEF_EMAIL = $benef_email;
                $tpl->PRESTADOR_CPF = $prestador_cpf;
                $tpl->PRESTADOR_NOME = $prestador_nome;
                $tpl->PRESTADOR_CIDADE = $prestador_cidade;
                $tpl->PRESTADOR_UF = $prestador_uf;
                $tpl->JUSTIFICATIVA = $justificativa;
                $tpl->VALOR_REEMBOLSO = $valor_reembolso;

                $continua = true;

                if ($data_reembolso == '') {
                    $continua = false;
                    $tpl->MSG_DATA_REEMBOLSO = 'Obrigatório';
                    $tpl->block('VALIDA_DATA_REEMBOLSO');
                }

                $dataAtual = new DateTime();

                if ($data_atendimento == '') {
                    $continua = false;
                    $tpl->MSG_DATA_ATENDIMENTO = 'Obrigatório';
                    $tpl->block('VALIDA_DATA_ATENDIMENTO');
                } else {
                    $dataAten = DateTime::createFromFormat('d/m/Y', $data_atendimento);
                   
                    if ($dataAten < $dataMinimaFormatada) {
                        $continua = false;
                        $tpl->MSG_DATA_ATENDIMENTO = 'Não pode ser ser inferior a ' . $dataMinimaFormatada;
                        $tpl->block('VALIDA_DATA_ATENDIMENTO');
                    } elseif ($dataAten > $dataAtual) {
                        $continua = false;
                        $tpl->MSG_DATA_ATENDIMENTO = 'Não pode ser maior que a data atual';
                        $tpl->block('VALIDA_DATA_ATENDIMENTO');
                    }
                }

                if ($data_recibo == '') {
                    $continua = false;
                    $tpl->MSG_DATA_RECIBO = 'Obrigatório';
                    $tpl->block('VALIDA_DATA_RECIBO');
                } else {
                    $dataRec = DateTime::createFromFormat('d/m/Y', $data_recibo);

                    if ($dataRec > $dataAtual) {
                        $continua = false;
                        $tpl->MSG_DATA_RECIBO = 'Não pode ser maior que a data atual';
                        $tpl->block('VALIDA_DATA_RECIBO');
                    }
                }

                if ($cpf_correntista == '') {
                    $continua = false;
                    $tpl->MSG_CPF_CORRENTISTA = 'Obrigatório';
                    $tpl->block('VALIDA_CPF_CORRENTISTA');
                } elseif ($cpf_correntista != $cpf_titular) {
                    $continua = false;
                    $tpl->MSG_CPF_CORRENTISTA = 'Esse CPF não é do titular';
                    $tpl->block('VALIDA_CPF_CORRENTISTA');
                } elseif (!validarCPF($cpf_correntista)) {
                    $continua = false;
                    $tpl->MSG_CPF_CORRENTISTA = 'CPF inválido';
                    $tpl->block('VALIDA_CPF_CORRENTISTA');
                }

                if (!validarEmail($benef_email)) {
                    $continua = false;
                    $tpl->MSG_EMAIL = 'E-mail inválido';
                    $tpl->block('VALIDA_EMAIL');
                }

                if ($valor_reembolso == '' || !$valor_reembolso > 0) {
                    $continua = false;
                    $tpl->MSG_VALOR_REEMBOLSO = 'Obrigatório';
                    $tpl->block('VALIDA_VALOR_REEMBOLSO');
                } elseif ($valor_reembolso <= 0) {
                    $continua = false;
                    $tpl->MSG_VALOR_REEMBOLSO = 'Deve ser maior que zero';
                    $tpl->block('VALIDA_VALOR_REEMBOLSO');
                }

                if ($banco == '') {
                    $continua = false;
                    $tpl->MSG_BANCO = 'Obrigatório';
                    $tpl->block('VALIDA_BANCO');
                }

                if ($tipo_conta == '') {
                    $continua = false;
                    $tpl->MSG_TIPO_CONTA = 'Obrigatório';
                    $tpl->block('VALIDA_TIPO_CONTA');
                }

                if ($agencia == '') {
                    $continua = false;
                    $tpl->MSG_AGENCIA = 'Obrigatório';
                    $tpl->block('VALIDA_AGENCIA');
                }

                if ($conta == '') {
                    $continua = false;
                    $tpl->MSG_CONTA = 'Obrigatório';
                    $tpl->block('VALIDA_CONTA');
                }

                /*$dados_bancarios_alterado = false;

                if (($tipo_conta != $tipo_conta_benef) ||
                    ($banco != $banco_benef) ||
                    ($conta != $conta_benef) ||
                    ($agencia != $agencia_benef)) {
                    $dados_bancarios_alterado = true;
                }
*/
                if (!validarCPF($prestador_cpf)) {
                    if (!validarCNPJ($prestador_cpf)) {
                        $continua = false;
                        $tpl->MSG_PRESTADOR_CPF = 'CPF/CNPJ inválido';
                        $tpl->block('VALIDA_PRESTADOR_CPF');
                    }
                }

                if ($prestador_nome == '') {
                    $continua = false;
                    $tpl->MSG_PRESTADOR_NOME = 'Obrigatório';
                    $tpl->block('VALIDA_PRESTADOR_NOME');
                }

                if ($prestador_uf == '') {
                    $continua = false;
                    $tpl->MSG_PRESTADOR_UF = 'Obrigatório';
                    $tpl->block('VALIDA_PRESTADOR_UF');
                }

                if ($prestador_cidade == '') {
                    $continua = false;
                    $tpl->MSG_PRESTADOR_CIDADE = 'Obrigatório';
                    $tpl->block('VALIDA_PRESTADOR_CIDADE');
                }

                if ($t_class == '') {
                    $continua = false;
                    $tpl->MSG_T_CLASS = 'Obrigatório';
                    $tpl->block('VALIDA_T_CLASS');
                }

                if (isset($dataAten)) {
                    $data_atendimento = $dataAten->format('d/m/Y');
                }

                if (isset($dataRec)) {
                    $data_recibo = $dataRec->format('d/m/Y');
                }

                if ($justificativa == '') {
                    $continua = false;
                    $tpl->MSG_JUSTIFICATIVA = 'Obrigatório';
                    $tpl->block('VALIDA_JUSTIFICATIVA');
                }

                $sql_valida_ag_cc = new Query($bd);

                try {
                    $txt_valida_ag_cc = "BEGIN
                                            PKG_AG_VALIDA_AGENCIA.valida_DV(                                            
                                                p_banco     => :banco,
                                                p_agencia   => :agencia,
                                                p_conta     => :conta,
                                                p_retorno  => :retorno
                                            );
                                        END;";

                    $sql_valida_ag_cc->addParam(":banco", $banco);
                    $sql_valida_ag_cc->addParam(":agencia", $agencia);
                    $sql_valida_ag_cc->addParam(":conta", $conta);
                    $sql_valida_ag_cc->addParam(":retorno", 0, 500);
                    $sql_valida_ag_cc->executeSQL($txt_valida_ag_cc);
                    $retorno_ag_cc = $sql_valida_ag_cc->getReturn(":retorno");
                } catch (Exception $e) {
                    logError('código: 1015 - mensagem:' . $e->getMessage());
                    header("Location: erro.php?origem=1015&chavePasse=" . $chavePasse);
                    exit;
                }

                if ($retorno_ag_cc != '') {
                    $erros = explode('##', $retorno_ag_cc);

                    if (count($erros) > 0) {
                        $errosAG = [];

                        for ($i = 0; $i < count($erros) - 1; $i += 2) {
                            if (!empty($erros[$i]) && !empty($erros[$i + 1])) {
                                $errosAG[$erros[$i]] = $erros[$i + 1];
                            }
                        }

                        foreach ($errosAG as $pos => $valor) {

                            if ($pos == 'A') {
                                $continua = false;
                                $tpl->MSG_AGENCIA = $valor;
                                $tpl->block('VALIDA_AGENCIA');
                            }

                            if ($pos == 'C') {
                                $continua = false;
                                $tpl->MSG_CONTA = $valor;
                                $tpl->block('VALIDA_CONTA');
                            }

                            if ($pos == 'T') {
                                $continua = false;
                                $tpl->MSG_TIPO_CONTA = $valor;
                                $tpl->block('VALIDA_TIPO_CONTA');
                            }
                        }
                    } else {
                        $continua = false;
                        $tpl->MSG_CONTA = $retorno_ag_cc;
                        $tpl->block('VALIDA_CONTA');
                    }
                }
        
                
                // Verifica se há arquivos enviados
                if (isset($_FILES["files"]) && !empty($_FILES["files"]["name"][0])) {
                    $errors = [];
                    $uploaded_files = [];
                
                    // Configurações para tipos de arquivos permitidos
                    $allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf'];
                
                    // Verifica cada arquivo enviado
                    foreach ($_FILES["files"]["error"] as $key => $error) {
                        if ($error == UPLOAD_ERR_OK) {
                            // Obtém informações sobre o arquivo
                            $tmp_name = $_FILES["files"]["tmp_name"][$key];
                            $name = basename($_FILES["files"]["name"][$key]);
                            $size = $_FILES["files"]["size"][$key];
                            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                
                            // Verifica a extensão do arquivo
                            if (!in_array($extension, $allowed_extensions)) {
                                $continua = false;
                                $errors[] = "O arquivo $name não possui uma extensão permitida.";
                                continue;
                            }
                
                            // Lê o conteúdo do arquivo
                            $file_content = file_get_contents($tmp_name);
                
                            if ($file_content !== false) {
                                // Armazena o conteúdo do arquivo na sessão
                                $_SESSION['uploaded_files'][] = [
                                    'name' => $name,
                                    'size' => $size,
                                    'extension' => $extension,
                                    'content' => $file_content
                                ];
                            } else {
                                $continua = false;
                                $errors[] = "Falha ao ler o conteúdo do arquivo $name.";
                            }
                        }
                    }
                
                    // Exibe mensagens de erro ou sucesso
                    if (!empty($errors)) {
                        foreach ($errors as $error) {
                            $tpl->MSG_IMGS = $error;
                            $tpl->block('VALIDA_IMGS');
                        }
                    }
                } else {
                    if (empty($_SESSION['uploaded_files'])) {
                        $continua = false;
                        $tpl->MSG_IMGS = 'Obrigatório';
                        $tpl->block('VALIDA_IMGS');
                    }
                }
                

                if ($continua) {
                    // Move os arquivos do diretório temporário para o diretório final
                    /*if (!empty($_SESSION['uploaded_files'])) {
                        foreach ($_SESSION['uploaded_files'] as $file) {
                            $final_destination = $upload_path_final . basename($file);
                            rename($file, $final_destination);
                        }

                        // Limpa os arquivos da sessão
                        unset($_SESSION['uploaded_files']);
                    }*/

                    $sql_operador = new Query($bd);
                    $sql_operador->executeQuery(" SELECT NNUMEUSUA FROM SEGUSUA
                                                WHERE CNOMEUSUA = 'USUARIO_REEMBOLSO' ");

                    $sql_proximo = new Query($bd);
                    $sql_proximo->executeQuery(" SELECT SEQGERAL.NEXTVAL PROXIMO FROM DUAL ");
                    $idProtocolo = $sql_proximo->result("PROXIMO");

                    $_cpf = '';
                    $_cnpj = '';

                    if (strlen(preg_replace('/[^0-9]/', '', $prestador_cpf)) == 11) {
                        $_cpf = $prestador_cpf;
                    } else {
                        $_cnpj = $prestador_cpf;
                    }

                    $valor_reembolso = str_replace('.', '', $valor_reembolso);

                    $sql_end = new Query($bd);
                    $txt_end = "SELECT ENDERECO, BAIRRO, CEP, CIDADE, CIDADE_DESCRICAO,ESTADO,ESTADO_DESCRICAO,COMPLEMENTO,NUMERO_ENDERECO
                                  FROM APPMOBILE.OMNI_BENEFICIARIO
                                 WHERE CPF = :cpfCorrentista ";

                    $sql_end->addParam(":cpfCorrentista", preg_replace('/[^0-9]/', '', $cpf_correntista));
                    $sql_end->executeQuery($txt_end);

                    $idProtocolo = $sql_proximo->result("PROXIMO");

                    try {
                        $_cpf_com_mascara = formatarCpfCnpj($_cpf);
                        $_cnpj_com_mascara = formatarCpfCnpj($_cnpj);

                        $sql_nome_pres = new Query($bd);
                        $txt_nome_pres = "SELECT CNOMEPRES,CCNESPRES FROM FINPRES
                                           WHERE CCPF_PRES = NVL(:cpf,'X')
                                           UNION ALL
                                          SELECT CNOMEPRES,CCNESPRES FROM FINPRES
                                           WHERE CCGC_PRES = NVL(:cnpj,'X') ";

                        $sql_nome_pres->addParam(":cpf", $_cpf_com_mascara);
                        $sql_nome_pres->addParam(":cnpj", $_cnpj_com_mascara);
                        $sql_nome_pres->executeQuery($txt_nome_pres);

                        $nomePrestador = $sql_nome_pres->result("CNOMEPRES");

                        if ($nomePrestador != '') {
                            $prestador_nome = $nomePrestador;
                            $cnes = $sql_nome_pres->result("CCNESPRES");
                        } else {
                            $cnes = '';
                        }

                        $txt_insere = " INSERT INTO HSSPREEM (NNUMEPREEM, NNUMEUSUA ,DDATAPREEM, DATENPREEM, 
                                                    DRECIPREEM, NNUMECDBA ,CAGENPREEM,CCC__PREEM,
                                                    CTCREPREEM,CPRESPREEM, CLOCPPREEM,CCIDAPREEM, 
                                                    CCPFCPREEM,CCGCPREEM,CCPFPREEM,CJUSTPREEM,
                                                    CMOVWPREEM,NOPERUSUA,NNOMIPREEM, C_CEPPREEM,
                                                    CENDEPREEM,CNUMEPREEM,CBAIRPREEM,CCIDEPREEM,
                                                    CESTAPREEM,CREFEPREEM,NNUMESTATE,NVALOPREEM,CCNESPREEM)
                                            VALUES (:protocolo, :beneficiario, :dataReembolso, :dataAtendimento,
                                                    :dataRecibo, :banco, :agencia, :contaCorrente,
                                                    :modalidadeConta, :prestador, :localReembolso, :cidadeAtendimento,
                                                    :cpfCorrentista, :cnpj, :cpf, :justificativa, 
                                                    'S',:operador,:nominal,:ben_cep,
                                                    :ben_endereco,:ben_numero,:ben_bairro,:ben_cidade,
                                                    :ben_uf, :ben_complemento,:state,:valor,:cnes) ";
                        $sql_insere = new Query($bd);
                        $sql_insere->addParam(":protocolo", $idProtocolo);
                        $sql_insere->addParam(":beneficiario", $beneficiario);
                        $sql_insere->addParam(":dataReembolso", $data_reembolso);
                        $sql_insere->addParam(":dataAtendimento", $data_atendimento);
                        $sql_insere->addParam(":dataRecibo", $data_recibo);
                        $sql_insere->addParam(":banco", 47);
                        $sql_insere->addParam(":agencia", $agencia);
                        $sql_insere->addParam(":contaCorrente", $conta);
                        $sql_insere->addParam(":modalidadeConta", $tipo_conta);
                        $sql_insere->addParam(":prestador", $prestador_nome);
                        $sql_insere->addParam(":localReembolso", $prestador_nome);
                        $sql_insere->addParam(":cidadeAtendimento", $prestador_cidade);
                        $sql_insere->addParam(":cpfCorrentista", preg_replace('/[^0-9]/', '', $cpf_correntista));
                        $sql_insere->addParam(":cnpj", $_cnpj);
                        $sql_insere->addParam(":cpf", $_cpf);
                        $sql_insere->addParam(":justificativa", $justificativa);
                        $sql_insere->addParam(":operador", $sql_operador->result("NNUMEUSUA"));
                        $sql_insere->addParam(":nominal", $idTitular);
                        $sql_insere->addParam(":ben_cep", $sql_end->result("CEP"));
                        $sql_insere->addParam(":ben_endereco", $sql_end->result("ENDERECO"));
                        $sql_insere->addParam(":ben_numero", $sql_end->result("NUMERO_ENDERECO"));
                        $sql_insere->addParam(":ben_bairro", $sql_end->result("BAIRRO"));
                        $sql_insere->addParam(":ben_cidade", $sql_end->result("CIDADE_DESCRICAO"));
                        $sql_insere->addParam(":ben_uf", $sql_end->result("ESTADO"));
                        $sql_insere->addParam(":ben_complemento", $sql_end->result("COMPLEMENTO"));
                        $sql_insere->addParam(":state",1);
                        $sql_insere->addParam(":valor", $valor_reembolso);
                        $sql_insere->addParam(":cnes", $cnes);

                        $erro = $sql_insere->executeSQL($txt_insere);
                    } catch (Exception $e) {
                        logError('código: 1004 - mensagem:' . $e->getMessage());
                        header("Location: erro.php?origem=1004&chavePasse=" . $chavePasse);
                        exit;
                    }

                    if ($erro != '') {
                        header("Location: salvar.php?num_protocolo=0&chavePasse=" . $chavePasse);
                    } else {
                        if (!empty($_SESSION['uploaded_files'])) {
                            foreach ($_SESSION['uploaded_files'] as $file) {
                                
                                //if ($error == UPLOAD_ERR_OK) {
                                    
                                    /*$tmp_name = $_FILES["files"]["tmp_name"][$key];
                                    $nome = basename($_FILES["files"]["name"][$key]);
                                    $size = $_FILES["files"]["size"][$key];
                                    $ext = strtolower(pathinfo($nome, PATHINFO_EXTENSION));*/
                                    
                                    // Acesse os dados armazenados na sessão
                                    $datahora = date('dmYhms');
                                    //$nome = $file['name'];
                                    //$ext = $file['extension'];
                                    $size = $file['size'];
                                    $conteudo = $file['content'];

                                    $nome = pathinfo($file['name'], PATHINFO_FILENAME);
                                    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);


                                    $sql_proximo4 = new Query($bd);
                                    $txt_proximo4 = "SELECT SEQ_ARQUI.NEXTVAL PROXIMO FROM DUAL";
                                    $sql_proximo4->executeQuery($txt_proximo4);

                                    $idArquivo = $sql_proximo4->result("PROXIMO");

                                    $sql_proximo4->clear();
                                    $txt_proximo4 = "SELECT SEQ_HSSIMAGEM.NEXTVAL PROXIMO FROM DUAL";
                                    $sql_proximo4->executeQuery($txt_proximo4);

                                    $idTipoDoc = null;

                                    $idImagem = $sql_proximo4->result("PROXIMO");
                                    $sql_dados_arquivo = new Query($bd);
                                    try {
                                        $nomeImagem = 'APP Reembolso - ' . $datahora.$nome;

                                        $txt_dados = "INSERT INTO HSSARQUI (NNUMEARQUI,CNOMEARQUI,CDESCARQUI,DDATAARQUI,
                                                                            CEXT_ARQUI,CLOCAARQUI,NSIZEARQUI,NNUMETPDOC,
                                                                            NOPERUSUA)
                                                                    VALUES (:idArquivo,:arquivo,:nome,SYSDATE,
                                                                            :extensao,'HSSPREEM',:tamanho,:tipoDoc,
                                                                            :operador)";
                                        $sql_dados_arquivo->addParam(":idArquivo", $idArquivo);
                                        $sql_dados_arquivo->addParam(":arquivo",  $nomeImagem );
                                        $sql_dados_arquivo->addParam(":nome", $nomeImagem );
                                        $sql_dados_arquivo->addParam(":extensao", $ext);
                                        $sql_dados_arquivo->addParam(":tamanho", $size);
                                        $sql_dados_arquivo->addParam(":tipoDoc", $idTipoDoc);
                                        $sql_dados_arquivo->addParam(":operador", $sql_operador->result("NNUMEUSUA"));
                                        $sql_dados_arquivo->executeSQL($txt_dados);
                                    } catch (Exception $e) {
                                        if ($idProtocolo > 0) {
                                            $sql_can_protocolo = new Query($bd);
                                            $txt_can_protocolo = "delete from hsspreem where nnumepreem = :id ";
                                            $sql_can_protocolo->addParam(":id", $idProtocolo);
                                            $sql_can_protocolo->executeSQL($txt_can_protocolo);
                                        }
                                        $test = '';
                                        
                                        
                                        logError('código: 1005 - mensagem:' . $e->getMessage());
                                        header("Location: erro.php?origem=1005&chavePasse=" . $chavePasse);
                                        exit;
                                    }

                                    try {
                                        $imagem = file_get_contents($tmp_name);
                                        if ($imagem === false) {
                                            logError('Erro ao ler a imagem ' . $nome);
                                        }
                                    } catch (Exception $e) {
                                        if ($idArquivo > 0) {
                                            $sql_can_arquivo = new Query($bd);
                                            $txt_can_arquivo = "delete from hssarqui where nnumearqui = :id ";
                                            $sql_can_arquivo->addParam(":id", $idArquivo);
                                            $sql_can_arquivo->executeSQL($txt_can_arquivo);
                                        }

                                        if ($idProtocolo > 0) {
                                            $sql_can_protocolo = new Query($bd);
                                            $txt_can_protocolo = "delete from hsspreem where nnumepreem = :id ";
                                            $sql_can_protocolo->addParam(":id", $idProtocolo);
                                            $sql_can_protocolo->executeSQL($txt_can_protocolo);
                                        }

                                        logError('código: 1002 - mensagem:' . $e->getMessage());
                                        header("Location: erro.php?origem=1002&chavePasse=" . $chavePasse);
                                        exit;
                                    }

                                    try {
                                        $sql2 = new Query($bd);
                                        $txt2 = "INSERT INTO HSSIMAGEM (NNUMEIMAGEM,NNUMEARQUI,CIMAGIMAGEM)
                                                                VALUES (:idImagem,:idArquivo,EMPTY_BLOB()) RETURNING CIMAGIMAGEM INTO :imagem";
                                        $sql2->addParam(":idImagem", $idImagem);
                                        $sql2->addParam(":idArquivo", $idArquivo);
                                        $sql2->addLob(":imagem", $conteudo);
                                        $sql2->executeSQL($txt2);
                                    } catch (Exception $e) {
                                        if ($idArquivo > 0) {
                                            $sql_can_arquivo = new Query($bd);
                                            $txt_can_arquivo = "delete from hssarqui where nnumearqui = :id ";
                                            $sql_can_arquivo->addParam(":id", $idArquivo);
                                            $sql_can_arquivo->executeSQL($txt_can_arquivo);
                                        }

                                        if ($idProtocolo > 0) {
                                            $sql_can_protocolo = new Query($bd);
                                            $txt_can_protocolo = "delete from hsspreem where nnumepreem = :id ";
                                            $sql_can_protocolo->addParam(":id", $idProtocolo);
                                            $sql_can_protocolo->executeSQL($txt_can_protocolo);
                                        }

                                        logError('código: 1006 - mensagem:' . $e->getMessage());
                                        header("Location: erro.php?origem=1006&chavePasse=" . $chavePasse);
                                        exit;
                                    }

                                    try {
                                        $sql_anexo_reem = new Query($bd);
                                        $txt_anexo_reem = "INSERT INTO HSSAPREEM (NNUMEPREEM, NNUMEARQUI)
                                                                        VALUES (:protocolo, :idArquivo)";
                                        $sql_anexo_reem->addParam(":protocolo", $idProtocolo);
                                        $sql_anexo_reem->addParam(":idArquivo", $idArquivo);
                                        $sql_anexo_reem->executeSQL($txt_anexo_reem);
                                    } catch (Exception $e) {
                                        if ($idImagem > 0) {
                                            $sql_can_imagem = new Query($bd);
                                            $txt_can_imagem = "delete from hssimagem where nnumeimagem = :id ";
                                            $sql_can_imagem->addParam(":id", $idImagem);
                                            $sql_can_imagem->executeSQL($txt_can_imagem);
                                        }

                                        if ($idArquivo > 0) {
                                            $sql_can_arquivo = new Query($bd);
                                            $txt_can_arquivo = "delete from hssarqui where nnumearqui = :id ";
                                            $sql_can_arquivo->addParam(":id", $idArquivo);
                                            $sql_can_arquivo->executeSQL($txt_can_arquivo);
                                        }

                                        if ($idProtocolo > 0) {
                                            $sql_can_protocolo = new Query($bd);
                                            $txt_can_protocolo = "delete from hsspreem where nnumepreem = :id ";
                                            $sql_can_protocolo->addParam(":id", $idProtocolo);
                                            $sql_can_protocolo->executeSQL($txt_can_protocolo);
                                        }

                                        logError('código: 1007 - mensagem:' . $e->getMessage());
                                        header("Location: erro.php?origem=1007&chavePasse=" . $chavePasse);
                                        exit;
                                    }
                                //}
                            }
                            unset($_SESSION['uploaded_files']);
                        }

                        $pres_cpf_or_cnpj = preg_replace('/[^0-9]/', '', $prestador_cpf);

                        $filtro_tipo = '';
                        $idPess = 0;
                        $tipoPess = '';
                        $erro = '';
                        $_cpf = '';
                        $_cnpj = '';

                        if (strlen($pres_cpf_or_cnpj) == 11) {
                            $tipoPess = 'F';
                            $_cpf = $pres_cpf_or_cnpj;                            
                            $filtro_tipo = 'WHERE SOMENTE_NUMEROS(CCPF_PESS) = :documento';
                        } else {
                            $tipoPess = 'J';
                            $_cnpj = $pres_cpf_or_cnpj;                        
                            $filtro_tipo = 'WHERE SOMENTE_NUMEROS(CCNPJPESS) = :documento';
                        }

                        $sql_pessoa = new Query($bd);
                        $txt_pessoa = "SELECT NNUMEPESS, CPRESPESS FROM HSSPESS " . $filtro_tipo;
                        $sql_pessoa->addParam(":documento", $pres_cpf_or_cnpj);

                        $sql_pessoa->executeQuery($txt_pessoa);

                        if ($sql_pessoa->count() > 0) {
                            try {
                                $sql_desabilita_trg = new Query($bd);
                                $txt_desabilita_trg = "BEGIN
                                                          PKG_VARIAVEIS.EXECUTAR_TRG_HSSPESS('N');
                                                       END;";
                                $sql_desabilita_trg->executeSQL($txt_desabilita_trg);
                            } catch (Exception $e) {
                                $sql_can_arq_prot = new Query($bd);
                                $txt_can_arq_prot = "delete from hssapreem where nnumepreem = :id ";
                                $sql_can_arq_prot->addParam(":id", $idProtocolo);
                                $sql_can_arq_prot->executeSQL($txt_can_arq_prot);

                                $sql_can_imagem = new Query($bd);
                                $txt_can_imagem = "delete from hssimagem where nnumeimagem = :id ";
                                $sql_can_imagem->addParam(":id", $idImagem);
                                $sql_can_imagem->executeSQL($txt_can_imagem);

                                $sql_can_arquivo = new Query($bd);
                                $txt_can_arquivo = "delete from hssarqui where nnumearqui = :id ";
                                $sql_can_arquivo->addParam(":id", $idArquivo);
                                $sql_can_arquivo->executeSQL($txt_can_arquivo);

                                $sql_can_protocolo = new Query($bd);
                                $txt_can_protocolo = "delete from hsspreem where nnumepreem = :id ";
                                $sql_can_protocolo->addParam(":id", $idProtocolo);
                                $sql_can_protocolo->executeSQL($txt_can_protocolo);

                                logError('Código: 1008 - mensagem:' . $e->getMessage());
                                header("Location: erro.php?origem=1008&chavePasse=" . $chavePasse);
                                exit;
                            }

                            $atualizouPessoa = false;
                            try {
                                $idPess = $sql_pessoa->result("NNUMEPESS");

                                $sql_atualiza = new Query($bd);
                                $txt_atualiza = "UPDATE HSSPESS SET CPRESPESS = 'S'
                                                  WHERE NNUMEPESS = :id
                                                    AND NVL(CPRESPESS,'S') <> 'S' ";
                                $sql_atualiza->addParam(":id", $idPess);
                                $sql_atualiza->executeSQL($txt_atualiza);
                                $atualizouPessoa = true;
                            } catch (Exception $e) {
                                $sql_can_arq_prot = new Query($bd);
                                $txt_can_arq_prot = "delete from hssapreem where nnumepreem = :id ";
                                $sql_can_arq_prot->addParam(":id", $idProtocolo);
                                $sql_can_arq_prot->executeSQL($txt_can_arq_prot);

                                $sql_can_imagem = new Query($bd);
                                $txt_can_imagem = "delete from hssimagem where nnumeimagem = :id ";
                                $sql_can_imagem->addParam(":id", $idImagem);
                                $sql_can_imagem->executeSQL($txt_can_imagem);

                                $sql_can_arquivo = new Query($bd);
                                $txt_can_arquivo = "delete from hssarqui where nnumearqui = :id ";
                                $sql_can_arquivo->addParam(":id", $idArquivo);
                                $sql_can_arquivo->executeSQL($txt_can_arquivo);

                                $sql_can_protocolo = new Query($bd);
                                $txt_can_protocolo = "delete from hsspreem where nnumepreem = :id ";
                                $sql_can_protocolo->addParam(":id", $idProtocolo);
                                $sql_can_protocolo->executeSQL($txt_can_protocolo);

                                logError('Código: 1001 - mensagem:' . $e->getMessage());
                                header("Location: erro.php?origem=1001&chavePasse=" . $chavePasse);
                                exit;
                            }
                        } else {
                            try {
                                $sql_desabilita_trg = new Query($bd);
                                $txt_desabilita_trg = "BEGIN
                                                        PKG_VARIAVEIS.EXECUTAR_TRG_HSSPESS('N');
                                                       END;";
                                $sql_desabilita_trg->executeSQL($txt_desabilita_trg);
                            } catch (Exception $e) {
                                $sql_can_arq_prot = new Query($bd);
                                $txt_can_arq_prot = "delete from hssapreem where nnumepreem = :id ";
                                $sql_can_arq_prot->addParam(":id", $idProtocolo);
                                $sql_can_arq_prot->executeSQL($txt_can_arq_prot);

                                $sql_can_imagem = new Query($bd);
                                $txt_can_imagem = "delete from hssimagem where nnumeimagem = :id ";
                                $sql_can_imagem->addParam(":id", $idImagem);
                                $sql_can_imagem->executeSQL($txt_can_imagem);

                                $sql_can_arquivo = new Query($bd);
                                $txt_can_arquivo = "delete from hssarqui where nnumearqui = :id ";
                                $sql_can_arquivo->addParam(":id", $idArquivo);
                                $sql_can_arquivo->executeSQL($txt_can_arquivo);

                                $sql_can_protocolo = new Query($bd);
                                $txt_can_protocolo = "delete from hsspreem where nnumepreem = :id ";
                                $sql_can_protocolo->addParam(":id", $idProtocolo);
                                $sql_can_protocolo->executeSQL($txt_can_protocolo);

                                logError('Código: 1009 - mensagem:' . $e->getMessage());
                                header("Location: erro.php?origem=1009&chavePasse=" . $chavePasse);
                                exit;
                            }

                            $inseriurPessoa = false;

                            try {
                                $sql_proximo2 = new Query($bd);
                                $sql_proximo2->executeQuery("SELECT SEQPESS.NEXTVAL IDPESSOA FROM DUAL");

                                $idPess = $sql_proximo2->result("IDPESSOA");

                                $insere_pess = new Query($bd);
                                $txt_insere_pess = "INSERT INTO HSSPESS(NNUMEPESS,CNOMEPESS,CPESSPESS,
                                                                        CPRESPESS,CCPF_PESS,CCNPJPESS,
                                                                        DNASCPESS,CSEXOPESS,CESTCPESS)
                                                        values(:idPessoa, :nome, :tipoPessoa,
                                                                'S', :cpf, :cnpj,
                                                                sysdate-6580,'M','O') ";

                                $insere_pess->addParam(":idPessoa", $idPess);
                                $insere_pess->addParam(":nome", $prestador_nome);
                                $insere_pess->addParam(":tipoPessoa", $tipoPess);
                                $insere_pess->addParam(":cpf", $_cpf);
                                $insere_pess->addParam(":cnpj", $_cnpj);
                                $erro = $insere_pess->executeSQL($txt_insere_pess);
                                $inseriurPessoa = true;
                            } catch (Exception $e) {
                                $inseriurPessoa = false;

                                if ($idProtocolo > 0) {
                                    $sql_can_arq_prot = new Query($bd);
                                    $txt_can_arq_prot = "delete from hssapreem where nnumepreem = :id ";
                                    $sql_can_arq_prot->addParam(":id", $idProtocolo);
                                    $sql_can_arq_prot->executeSQL($txt_can_arq_prot);
                                }

                                if ($idImagem > 0) {
                                    $sql_can_imagem = new Query($bd);
                                    $txt_can_imagem = "delete from hssimagem where nnumeimagem = :id ";
                                    $sql_can_imagem->addParam(":id", $idImagem);
                                    $sql_can_imagem->executeSQL($txt_can_imagem);
                                }

                                if ($idArquivo > 0) {
                                    $sql_can_arquivo = new Query($bd);
                                    $txt_can_arquivo = "delete from hssarqui where nnumearqui = :id ";
                                    $sql_can_arquivo->addParam(":id", $idArquivo);
                                    $sql_can_arquivo->executeSQL($txt_can_arquivo);
                                }

                                if ($idProtocolo > 0) {
                                    $sql_can_protocolo = new Query($bd);
                                    $txt_can_protocolo = "delete from hsspreem where nnumepreem = :id ";
                                    $sql_can_protocolo->addParam(":id", $idProtocolo);
                                    $sql_can_protocolo->executeSQL($txt_can_protocolo);
                                }

                                logError('Código: 1003 - mensagem:' . $e->getMessage());
                                header("Location: erro.php?origem=1003&chavePasse=" . $chavePasse);
                                exit;
                            }
                        }

                        if ($idPess > 0) {
                            $sql_existe_pres = new Query($bd);
                            $txt_existe_pres = "SELECT NNUMEPRES FROM FINPRES
                                                WHERE NNUMEPESS = :idPessoa ";
                            $sql_existe_pres->addParam(":idPessoa", $idPess);
                            $sql_existe_pres->executeQuery($txt_existe_pres);

                            if (!$sql_existe_pres->result('NNUMEPRES') > 0) {
                                try {
                                    $sql_proximo->clear();

                                    $sql_proximo = new Query($bd);
                                    $sql_proximo->executeQuery(" SELECT SEQGERAL.NEXTVAL PROXIMO FROM DUAL ");

                                    $idPrest = $sql_proximo->result("PROXIMO");

                                    $insere_prest = new Query($bd);
                                    $txt_insere_prest = "INSERT INTO FINPRES(CNOMEPRES,CCREDPRES,CPESSPRES,CGERPPRES,CREDEPRES,CEDIRPRES,
                                                                    COPMEPRES,CAMBUPRES,CERADPRES,CRPERPRES,CCRFPPRES,CGPAGPRES,
                                                                    CLNGRPRES,CEXUPPRES,COELAPRES,CHOCAPRES,CREGUPRES,CTELMPRES,
                                                                    CFWEBPRES,CRETIPRES,CCPF_PRES,NNUMEPRES,NNUMEPESS,CATENPRES,
                                                                    CEXECPRES,CSOLIPRES,CCGC_PRES,CCIDAPRES,CESTAPRES,CFANTPRES)
                                                            values(:nome,'R',:tipo,'S','R', 'S',
                                                                    '1','N','S','S','S','S',
                                                                    'N','S','N','N','S','N',
                                                                    'F','S',:cpf, :idPresInserindo,:idPessoa,'1',
                                                                    'S','S', :cnpj,:cidade,:uf,:fantasia) ";
                                    $insere_prest->addParam(":nome", $prestador_nome);
                                    $insere_prest->addParam(":tipo", $tipoPess);
                                    $insere_prest->addParam(":cpf", $_cpf_com_mascara);
                                    $insere_prest->addParam(":idPresInserindo", $idPrest);
                                    $insere_prest->addParam(":idPessoa", $idPess);
                                    $insere_prest->addParam(":cnpj", $_cnpj_com_mascara);
                                    $insere_prest->addParam(":cidade", $prestador_cidade);
                                    $insere_prest->addParam(":uf", $prestador_uf);
                                    $insere_prest->addParam(":fantasia", $prestador_nome);
                                    $erro = $insere_prest->executeSQL($txt_insere_prest);

                                    $atribui_prestador_prot = new Query($bd);
                                    $txt_prestador_prot = "UPDATE HSSPREEM SET NEXECPRES = :idPrestador
                                                            WHERE NNUMEPREEM = :idProt ";
                                    $atribui_prestador_prot->addParam(":idPrestador", $idPrest);
                                    $atribui_prestador_prot->addParam(":idProt", $idProtocolo);
                                    $atribui_prestador_prot->executeSQL($txt_prestador_prot);
                                } catch (Exception $e) {
                                    if ($idProtocolo > 0) {
                                        $sql_can_arq_prot = new Query($bd);
                                        $txt_can_arq_prot = "delete from hssapreem where nnumepreem = :id ";
                                        $sql_can_arq_prot->addParam(":id", $idProtocolo);
                                        $sql_can_arq_prot->executeSQL($txt_can_arq_prot);
                                    }

                                    if ($idImagem > 0) {
                                        $sql_can_imagem = new Query($bd);
                                        $txt_can_imagem = "delete from hssimagem where nnumeimagem = :id ";
                                        $sql_can_imagem->addParam(":id", $idImagem);
                                        $sql_can_imagem->executeSQL($txt_can_imagem);
                                    }

                                    if ($idArquivo > 0) {
                                        $sql_can_arquivo = new Query($bd);
                                        $txt_can_arquivo = "delete from hssarqui where nnumearqui = :id ";
                                        $sql_can_arquivo->addParam(":id", $idArquivo);
                                        $sql_can_arquivo->executeSQL($txt_can_arquivo);
                                    }

                                    if ($idProtocolo > 0) {
                                        $sql_can_protocolo = new Query($bd);
                                        $txt_can_protocolo = "delete from hsspreem where nnumepreem = :id ";
                                        $sql_can_protocolo->addParam(":id", $idProtocolo);
                                        $sql_can_protocolo->executeSQL($txt_can_protocolo);
                                    }

                                    logError('Código: 1010 - mensagem:' . $e->getMessage());
                                    header("Location: erro.php?origem=1010&chavePasse=" . $chavePasse);
                                    exit;
                                }
                            } else {
                                try {
                                    $atribui_prestador_prot = new Query($bd);
                                    $txt_prestador_prot = "UPDATE HSSPREEM SET NEXECPRES = :idPrestador
                                                            WHERE NNUMEPREEM = :idProt ";
                                    $atribui_prestador_prot->addParam(":idPrestador", $sql_existe_pres->result('NNUMEPRES'));
                                    $atribui_prestador_prot->addParam(":idProt", $idProtocolo);
                                    $atribui_prestador_prot->executeSQL($txt_prestador_prot);
                                } catch (Exception $e) {
                                    if ($idProtocolo > 0) {
                                        $sql_can_arq_prot = new Query($bd);
                                        $txt_can_arq_prot = "delete from hssapreem where nnumepreem = :id ";
                                        $sql_can_arq_prot->addParam(":id", $idProtocolo);
                                        $sql_can_arq_prot->executeSQL($txt_can_arq_prot);
                                    }

                                    if ($idImagem > 0) {
                                        $sql_can_imagem = new Query($bd);
                                        $txt_can_imagem = "delete from hssimagem where nnumeimagem = :id ";
                                        $sql_can_imagem->addParam(":id", $idImagem);
                                        $sql_can_imagem->executeSQL($txt_can_imagem);
                                    }

                                    if ($idArquivo > 0) {
                                        $sql_can_arquivo = new Query($bd);
                                        $txt_can_arquivo = "delete from hssarqui where nnumearqui = :id ";
                                        $sql_can_arquivo->addParam(":id", $idArquivo);
                                        $sql_can_arquivo->executeSQL($txt_can_arquivo);
                                    }

                                    if ($idProtocolo > 0) {
                                        $sql_can_protocolo = new Query($bd);
                                        $txt_can_protocolo = "delete from hsspreem where nnumepreem = :id ";
                                        $sql_can_protocolo->addParam(":id", $idProtocolo);
                                        $sql_can_protocolo->executeSQL($txt_can_protocolo);
                                    }

                                    logError('Código: 1014 - mensagem:' . $e->getMessage());
                                    header("Location: erro.php?origem=1014&chavePasse=" . $chavePasse);
                                    exit;
                                }
                            }
                        }

                        try {
                            $sql_prot_crm = new Query($bd);
                            $txt_prot_crm = "BEGIN
                                                :p_protocolo := PKG_AG_WEBVIEW_REEMBOLSO.INSEREATENDIMENTO(
                                                        pBeneficiarioId       => :benef,
                                                        pOperadorId           => :operador,
                                                        pClassifificacaoSigla => 'SR',
                                                        pClassificacaoId      => :t_class,
                                                        pTipo                 => to_char(null),
                                                        pRefAtend             => to_number(null));
                                            END;";

                            $sql_prot_crm->addParam(":benef", $beneficiario);
                            $sql_prot_crm->addParam(":operador", $sql_operador->result("NNUMEUSUA"));
                            $sql_prot_crm->addParam(":t_class", $t_class);
                            $sql_prot_crm->addParam(":p_protocolo", 0, 15);
                            $sql_prot_crm->executeSQL($txt_prot_crm);
                        } catch (Exception $e) {
                            if ($idPrest > 0) {
                                $sql_can_prestador = new Query($bd);
                                $txt_can_prestador = "delete from finpres where nnumepres = :id ";
                                $sql_can_prestador->addParam(":id", $idPrest);
                                $sql_can_prestador->executeSQL($txt_can_prestador);
                            }

                            if ($idProtocolo > 0) {
                                $sql_can_arq_prot = new Query($bd);
                                $txt_can_arq_prot = "delete from hssapreem where nnumepreem = :id ";
                                $sql_can_arq_prot->addParam(":id", $idProtocolo);
                                $sql_can_arq_prot->executeSQL($txt_can_arq_prot);
                            }

                            if ($idImagem > 0) {
                                $sql_can_imagem = new Query($bd);
                                $txt_can_imagem = "delete from hssimagem where nnumeimagem = :id ";
                                $sql_can_imagem->addParam(":id", $idImagem);
                                $sql_can_imagem->executeSQL($txt_can_imagem);
                            }

                            if ($idArquivo > 0) {
                                $sql_can_arquivo = new Query($bd);
                                $txt_can_arquivo = "delete from hssarqui where nnumearqui = :id ";
                                $sql_can_arquivo->addParam(":id", $idArquivo);
                                $sql_can_arquivo->executeSQL($txt_can_arquivo);
                            }

                            if ($idProtocolo > 0) {
                                $sql_can_protocolo = new Query($bd);
                                $txt_can_protocolo = "delete from hsspreem where nnumepreem = :id ";
                                $sql_can_protocolo->addParam(":id", $idProtocolo);
                                $sql_can_protocolo->executeSQL($txt_can_protocolo);
                            }

                            logError('Código: 1011 - mensagem:' . $e->getMessage());
                            header("Location: erro.php?origem=1011&chavePasse=" . $chavePasse);
                            exit;
                        }

                        $protCRM = $sql_prot_crm->getReturn(":p_protocolo");

                        if ($protCRM > 0) {
                            try {
                                $sql_vincula = new Query($bd);
                                $txt_vincula = "INSERT INTO CRMATPRE(NNUMEPREEM,NNUMEATEND)
                                                            VALUES(:prot_reembolso,:prot_crm)";
                                $sql_vincula->addParam(":prot_reembolso", $idProtocolo);
                                $sql_vincula->addParam(":prot_crm", $protCRM);
                                $sql_vincula->executeSQL($txt_vincula);
                            } catch (Exception $e) {
                                if ($idPrest > 0) {
                                    $sql_can_prestador = new Query($bd);
                                    $txt_can_prestador = "delete from finpres where nnumepres = :id ";
                                    $sql_can_prestador->addParam(":id", $idPrest);
                                    $sql_can_prestador->executeSQL($txt_can_prestador);
                                }

                                if ($idProtocolo > 0) {
                                    $sql_can_arq_prot = new Query($bd);
                                    $txt_can_arq_prot = "delete from hssapreem where nnumepreem = :id ";
                                    $sql_can_arq_prot->addParam(":id", $idProtocolo);
                                    $sql_can_arq_prot->executeSQL($txt_can_arq_prot);
                                }

                                if ($idImagem > 0) {
                                    $sql_can_imagem = new Query($bd);
                                    $txt_can_imagem = "delete from hssimagem where nnumeimagem = :id ";
                                    $sql_can_imagem->addParam(":id", $idImagem);
                                    $sql_can_imagem->executeSQL($txt_can_imagem);
                                }

                                if ($idArquivo > 0) {
                                    $sql_can_arquivo = new Query($bd);
                                    $txt_can_arquivo = "delete from hssarqui where nnumearqui = :id ";
                                    $sql_can_arquivo->addParam(":id", $idArquivo);
                                    $sql_can_arquivo->executeSQL($txt_can_arquivo);
                                }

                                if ($idProtocolo > 0) {
                                    $sql_can_protocolo = new Query($bd);
                                    $txt_can_protocolo = "delete from hsspreem where nnumepreem = :id ";
                                    $sql_can_protocolo->addParam(":id", $idProtocolo);
                                    $sql_can_protocolo->executeSQL($txt_can_protocolo);
                                }

                                logError('Código: 1013 - mensagem:' . $e->getMessage());
                                header("Location: erro.php?origem=1013&chavePasse=" . $chavePasse);
                                exit;
                            }

                            /*if ($dados_bancarios_alterado) {
                                $sql_banco = new Query($bd);
                                $txt_banco = "SELECT CNOMECDBA FROM FINCDBA WHERE NNUMECDBA = :id";

                                $sql_banco->addParam(":id", $banco);
                                $sql_banco->executeQuery($txt_banco);

                                $bancoc = $sql_banco->result("CNOMECDBA");

                                switch ($tipo_conta) {
                                    case 'C':
                                        $tipo = 'Conta corrente';
                                        break;
                                    case 'P':
                                        $tipo = 'Conta poupança';
                                        break;
                                    case 'F':
                                        $tipo = 'Conta fácil';
                                        break;
                                    default:
                                        $tipo = 'Tipo de conta desconhecido';
                                        break;
                                }

                                try {
                                    $txto_prot = "Alteração nos dados bancários: Tipo: " . $tipo .
                                        "Banco: " . $bancoc .
                                        "Agência: " . $agencia .
                                        "Conta: " . $conta;

                                    $sql_dados_bancarios = new Query($bd);
                                    $txt_dados_bancarios = "BEGIN
                                                                :p_protocolo := PKG_AG_WEBVIEW_REEMBOLSO.INSEREATENDIMENTO(
                                                                        pBeneficiarioId       => :benef,
                                                                        pOperadorId           => :operador,
                                                                        pClassifificacaoSigla => 'SR',
                                                                        pClassificacaoId      => :t_class,
                                                                        pTipo                 => :tipo,
                                                                        pRefAtend             => :referencia);
                                                            END;";

                                    $sql_dados_bancarios->addParam(":benef", $beneficiario);
                                    $sql_dados_bancarios->addParam(":operador", $sql_operador->result("NNUMEUSUA"));
                                    $sql_dados_bancarios->addParam(":t_class", 650);
                                    $sql_dados_bancarios->addParam(":tipo", $txto_prot);
                                    $sql_dados_bancarios->addParam(":referencia", $protCRM);
                                    $sql_dados_bancarios->addParam(":p_protocolo", 0, 15);
                                    $sql_dados_bancarios->executeSQL($txt_dados_bancarios);
                                } catch (Exception $e) {
                                    logError('Código: 1012 - mensagem:' . $e->getMessage());
                                }
                            }*/
                        }
                        
                        $sql_prot_ans = new Query($bd);
                               
                        $txt_prot_ans = "SELECT CCODIPROT FROM CRMATPRE, CRMATEND, CRMPROT
                                          WHERE NNUMEPREEM = :id_prot
                                            AND CRMATPRE.NNUMEATEND = CRMATEND.NNUMEATEND
                                            AND CRMATEND.NNUMEPROT = CRMPROT.NNUMEPROT";
                             
                        $sql_prot_ans->addParam(":id_prot", $idProtocolo);
                        $sql_prot_ans->executeQuery($txt_prot_ans);
                        
                             
                        header("Location: salvar.php?num_protocolo=" . $sql_prot_ans->result("CCODIPROT") . "&chavePasse=" . $chavePasse);
                    }
                }
            }

            if (!empty($_SESSION['uploaded_files'])) {
                foreach ($_SESSION['uploaded_files'] as $file) {
                    $tpl->BASE_NAME = $file['name'];
                    $tpl->block("IMG_TMP");
                }
                $tpl->block("EXISTE_IMG_TMP");
            }

            $tpl->block('SUCESSO');
        } else {
            $tpl->MSG_ERRO = "Recurso permitido somente para o titular.";
            $tpl->block('ERRO');
        }
    } else {
        $tpl->MSG_ERRO = "Ocorreu algum problema. Titular não localizado.";
        $tpl->block('ERRO');
    }
} else {
    $tpl->MSG_ERRO = "Ocorreu algum problema. Volte para o menu e tente acessar novamente.";
    $tpl->block('ERRO');
}

$tpl->show();
?>
