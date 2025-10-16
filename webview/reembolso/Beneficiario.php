<?php
/**
 * Classe modelo da tabela HSSUSUA
 *
 * @category  models
 * @package   app\models
 */

namespace app\models;

use app\models\Prestador;
use config\DataBase;
use helpers\FlashMessages;
use PDO;

/**
 * Classe modelo da tabela HSSUSUA
 */

class Beneficiario extends \TORM\Model
{

    /**
     * Método para inicialização da modelo conforme tabela no banco setando sua PK,
     * SEQUENCE e busca dos relacionamentos.
     *
     * @return void
     */

    public static function afterInitialize()
    {
        self::setTableName("HSSUSUA");
        self::setPK("HSSUSUA.NNUMEUSUA");
        self::hasMany("telefones", array("class_name" => "app\models\TelefonesBeneficiario",
            "primary_key"                                 => "nnumetlusu",
            "foreign_key"                                 => "nnumeusua"));
        self::hasMany("carteirinhas", array("class_name" => "app\models\Carteirinha",
            "primary_key"                                    => "nnumeusua",
            "foreign_key"                                    => "nnumeusua"));
        self::hasMany("guias", array("class_name" => "app\models\Guia",
            "primary_key"                             => "nnumeusua",
            "foreign_key"                             => "nnumeusua"));
        self::hasMany("carencias", array("class_name" => "app\models\CarenciaBeneficiario",
            "primary_key"                                 => "nnumeusua",
            "foreign_key"                                 => "nnumeusua"));
        self::hasMany("preexistencias", array("class_name" => "app\models\PreExistencia",
            "primary_key"                                      => "nnumeusua",
            "foreign_key"                                      => "nnumeusua"));
        self::belongsTo("plano", array("class_name" => "app\models\Plano",
            "primary_key"                               => "nnumeplan",
            "foreign_key"                               => "nnumeplan"));
        self::belongsTo("contrato", array("class_name" => "app\models\Contrato",
            "primary_key"                                  => "nnumetitu",
            "foreign_key"                                  => "nnumetitu"));
        self::belongsTo("status", array("class_name" => "app\models\Status",
            "primary_key"                                => "nnumestat",
            "foreign_key"                                => "nnumestat"));
        self::hasOne("token", array("class_name" => "app\models\Token",
            "primary_key"                            => "nnumeusua",
            "foreign_key"                            => "nnumeusua"));
        self::hasMany("redecredenciada", array("class_name" => "app\models\RedeCredenciadaBeneficiarioContrato",
            "primary_key"                                       => "nnumeredco",
            "foreign_key"                                       => "nnumeusua"));

        self::hasMany("repasse", array("class_name" => "app\models\Repasse",
            "primary_key"                               => "nnumeusua",
            "foreign_key"                               => "nnumeusua"));

        self::addFilter("hssusua.cnomeusua", "LIKE", "nome_usua");
        self::addFilter("hssusua.cnmaeusua", "LIKE", "nome_mae_usua");
    }

    /**
     * Método retornar dados da familia do beneficiário
     *
     * @return Array
     */
    public static function dadosFamilia($beneficiario, $p_cartaPortabilidade)
    {
        if ($p_cartaPortabilidade == 'S') {
            $v_cartaPortabilidade = "WHERE NOT (TITULAR_ANS = 'N' AND TIPO_SIGLA = 'F') ";
        } else {
            $v_cartaPortabilidade = '';
        }

        try {
            $db  = DataBase::getInstance();
            $req = $db->prepare("SELECT ID, NOME, TO_CHAR(NASCIMENTO,'DD/MM/YYYY') NASCIMENTO, SITUACAO_EXTENSO,TO_CHAR(DATA_INCLUSAO,'DD/MM/YYYY') DATA_INCLUSAO,
                                    FORMATA_CPF(CPF) CPF, INTERNADO, FOI_MIGRADO, CARTAO_SUS, NOME_MAE,
                                    ID_CONTRATO,ID_PLANO,
                                    TIPO_ANS TIPO, VALOR_USUARIO_VENCIMENTO(ID,SYSDATE,'X') TOTAL_MENSALIDADE,
                                    DECODE(ID_MOTIVO_INCLUSAO_ANS,15,'Não',41,'Não',MOTIVO_INCLUSAO) EH_OFERTA_TRANS,
                                    DECODE(ID_MOTIVO_INCLUSAO_ANS,41,'Sim','Não') EH_PORTABILIDADE,
                                    DECODE(CONFIGURACAO.EHUNIMED(),'S',codigo, CARTEIRINHA) CARTEIRINHA,
                                    DECODE(CONFIGURACAO.EHUNIMED(),'S','Código do beneficiário', 'Carteirinha') DESCRICAO,
                                    DATA_LIBERACAO_ATENDIMENTO, 
                                    CASE WHEN ID_MOTIVO_CANC IS NULL THEN ''
                                         WHEN (SELECT HSSMCANC.CANS_MCANC FROM HSSMCANC WHERE NNUMEMCANC = ID_MOTIVO_CANC) IN ('01','02') THEN 'A pedido do beneficiário'
                                         ELSE 'A pedido da empresa'
                                    END CANCELAMENTO_REALIZADO
                               FROM TABLE(PKG_BENEFICIARIO.LISTA_FAMILIA(:beneficiario,'T'))
                              $v_cartaPortabilidade ");
            $req->bindParam(':beneficiario', $beneficiario, PDO::PARAM_INT);
            $req->execute();
            $retorno = $req->fetchAll();
            return $retorno;
        } catch (\PDOException $e) {
            $msg = new FlashMessages();
            $msg->error($e->getMessage());
        }
    }

    /**
     * Método retornar a acomodação do beneficiário
     *
     * @return string
     */

    public static function retorna_Acomodacao_Usuario($beneficiario)
    {
        try {
            $db  = DataBase::getInstance();
            $req = $db->prepare("SELECT PKG_BENEFICIARIO.RETORNA_ACOMODACAO(:beneficiario) ACOMODACAO
                               FROM DUAL");
            $req->bindParam(':beneficiario', $beneficiario, PDO::PARAM_INT);
            $req->execute();
            $retorno = $req->fetchColumn();
            return $retorno;
        } catch (\PDOException $e) {
            $msg = new FlashMessages();
            $msg->error($e->getMessage());
        }
    }

    /**
     * Método retornar se o plano foi adaptado à lei 9656/98
     *
     * @return Array
     */
    public static function planoAdaptadoBenef($id_usuario)
    {
        try {
            $db  = DataBase::getInstance();
            $req = $db->prepare("SELECT DECODE(ADAPTADO_LEI,'SIM',
                                           ADAPTADO_LEI||' (O CONTRATO FOI ADAPTADO EM '||TO_CHAR(TITULAR.DATA_ADAPTACAO,'DD/MM/YYYY')||')',
                                           ADAPTADO_LEI) ADAPTADO_LEI
                               FROM TABLE(PKG_BENEFICIARIO.DADOS_TITULAR_BENEFICIARIO(:id_usuario)) TITULAR,
                                    TABLE(PKG_PLANO.DADOS_PLANO(TITULAR.ID_PLANO)) ");
            $req->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
            $req->execute();
            $retorno = $req->fetchAll();
            return $retorno;
        } catch (\PDOException $e) {
            $msg = new FlashMessages();
            $msg->error($e->getMessage());
        }
    }

    public static function retorna_idade_usuario($beneficiario)
    {
        try {
            $db  = DataBase::getInstance();
            $req = $db->prepare("SELECT retorna_idade_usuario(:beneficiario) IDADE
                               FROM DUAL");
            $req->bindParam(':beneficiario', $beneficiario, PDO::PARAM_INT);
            $req->execute();
            $retorno = $req->fetchColumn();
            return $retorno;
        } catch (\PDOException $e) {
            $msg = new FlashMessages();
            $msg->error($e->getMessage());
        }
    }

    public static function fun_statusUsuarioContrato($p_idUsuario)
    {
        try {
            $db  = DataBase::getInstance();
            $req = $db->prepare("SELECT BENEFICIARIO.FUN_STATUS_USUARIO(:p_idUsuario) STATUS FROM DUAL");
            $req->bindParam(':p_idUsuario', $p_idUsuario, PDO::PARAM_INT);
            $req->execute();

            $retorno = $req->fetchColumn();

            return $retorno;
        } catch (\PDOException $e) {
            $msg = new FlashMessages();
            $msg->error($e->getMessage());
        }
    }

    public static function naturezaJuridica($beneficiario)
    {

        if ($beneficiario->contrato->nnumeempr > 0 && $beneficiario->contrato->cboletitu == 'S') {
            return 'PFF';
        } elseif ($beneficiario->contrato->nnumeempr > 0) {
            return 'PJ';
        } else {
            return 'PF';
        }

    }

    /**
     * Método retornar quantidade de dias da ultima alteração de endereço
     *
     * @return array
     */

    public static function retorna_Atualiza_Endereco($beneficiario)
    {
        try {
            $db  = DataBase::getInstance();
            $req = $db->prepare("SELECT TO_NUMBER(NVL(DENDEUSUA,SYSDATE - 91) - (SYSDATE - 90)) DATA_90,
                                    TO_NUMBER(NVL(DENDEUSUA,SYSDATE - 91) - (SYSDATE - NVL(Parametro_String('ENDE_MDIAS_WEB'), 270))) DATA_fim
                               FROM HSSUSUA
                              WHERE NNUMEUSUA = :beneficiario
                                AND CTIPOUSUA IN ('F','T') ");
            $req->bindParam(':beneficiario', $beneficiario, PDO::PARAM_INT);
            $req->execute();
            $retorno = $req->fetchAll();
            return $retorno;
        } catch (\PDOException $e) {
            $msg = new FlashMessages();
            $msg->error($e->getMessage());
        }
    }

    public static function listaBenefCanc($nome = '', $matricula = '', $cpf = '')
    {

        $txt = "select ccodiusua, cchapusua, cnomeusua, dnascusua,dinclusua,c_cpfusua,
                     Beneficiario.Tipo_Categoria(CTIPOUSUA) CTIPOUSUA
                from hssusua
                where nnumetitu = :id_contrato
                and (csituusua = 'C' and (dalibusua + nvl(parametro_number('REAT_BENEF'),30) >= sysdate) ) ";

        if ($nome != '') {
            $txt .= " and cnomeusua = '" . $nome . "'";
        }

        if ($matricula != '') {
            $txt .= " and cchapusua = '" . $matricula . "'";
        }

        if ($cpf != '') {
            $txt .= " and c_cpfusua = '" . $cpf . "'";
        }

        $txt .= "  and nnumeusua not in (select at.nnumeusua
                                          from hssatcad at
                                         where at.nnumeusua = hssusua.nnumeusua
                                           and at.coperatcad = 'R'
                                           and (at.cflagatcad is null or
                                                at.cflagatcad = 'A') ) order by cnomeusua";
        $db  = DataBase::getInstance();
        $sql = $db->prepare($txt);

        $sql->bindValue(':id_contrato', $_SESSION['id_contrato']);
        $sql->execute();
        $data = $sql->fetchAll();

        return $data;
    }

    public static function insertBeneficiario($codBeneficiario, $idMotivoReativacao)
    {
        $db         = DataBase::getInstance();
        $idRetorno  = 0;
        $msgRetorno = null;

        try {
            $txtDadosBeneficiario = " SELECT nnumeusua,cnomeusua,noperusua,nnumetitu,ntituusua,
                                          nnumesetor,nnumevend,cnmaeusua,cnpaiusua,dnascusua,cestnusua,ccidnusua,
                                          csexousua,cmailusua,cestcusua,c_cpfusua,c__rgusua,cpis_usua,dexrgusua,
                                          corrgusua,cgrauusua,ctipousua,dadmiusua,cchapusua,
                                          nnumeplan,nnumeprof,cfoneusua, nnumeacom,
                                          nnumemcanc,duestusua,
                                          ccep_usua,nfatutlogr,cendeusua,cnumeusua,crefeusua,cbairusua,cestausua,ccidausua,
                                          ccepcusua,ncorrtlogr,cendcusua,cnumcusua,ccomcusua,cbaicusua,cufc_usua,ccidcusua,
                                          dsituusua,csus_usua,cmatrusua,nfarmusua,ccacausua,cobseusua
                                      FROM hssusua
                                    WHERE ccodiusua = :codBeneficiario ";
            $sqlDadosBeneficiario = $db->prepare($txtDadosBeneficiario);
            $sqlDadosBeneficiario->bindValue(':codBeneficiario', $codBeneficiario, PDO::PARAM_STR);
            $sqlDadosBeneficiario->execute();
            $data = $sqlDadosBeneficiario->fetch();

            $txt = "BEGIN
                      PKG_PARAMETRO.RESET;

                      PKG_PARAMETRO.SET_VALUE('id_usuario', :id_usuario, 'N');
                      PKG_PARAMETRO.SET_VALUE('nome', :nome, 'N');
                      PKG_PARAMETRO.SET_VALUE('sigla_operacao', :sigla_operacao, 'N');
                      PKG_PARAMETRO.SET_VALUE('id_contrato', :id_contrato, 'N');
                      PKG_PARAMETRO.SET_VALUE('id_usuario_titular', :id_usuario_titular, 'N');
                      PKG_PARAMETRO.SET_VALUE('id_locacao', :id_locacao, 'N');
                      PKG_PARAMETRO.SET_VALUE('id_vendedor', :id_vendedor, 'N');
                      PKG_PARAMETRO.SET_VALUE('nome_mae', :nome_mae, 'N');
                      PKG_PARAMETRO.SET_VALUE('data_nascimento', :data_nascimento, 'N');
                      PKG_PARAMETRO.SET_VALUE('uf_nascimento', :uf_nascimento, 'N');
                      PKG_PARAMETRO.SET_VALUE('cidade_nascimento', :cidade_nascimento, 'N');
                      PKG_PARAMETRO.SET_VALUE('sexo', :sexo, 'N');
                      PKG_PARAMETRO.SET_VALUE('email', :email, 'N');
                      PKG_PARAMETRO.SET_VALUE('estado_comercial', :estado_comercial, 'N');
                      PKG_PARAMETRO.SET_VALUE('cpf', :cpf, 'N');
                      PKG_PARAMETRO.SET_VALUE('rg', :rg, 'N');
                      PKG_PARAMETRO.SET_VALUE('pis', :pis, 'N');
                      PKG_PARAMETRO.SET_VALUE('data_emissao_rg', :data_emissao_rg, 'N');
                      PKG_PARAMETRO.SET_VALUE('orgao_emissor_rg', :orgao_emissor_rg, 'N');
                      PKG_PARAMETRO.SET_VALUE('grau_parentesco', :grau_parentesco, 'N');
                      PKG_PARAMETRO.SET_VALUE('categoria', :categoria, 'N');
                      PKG_PARAMETRO.SET_VALUE('data_admissao', :data_admissao, 'N');
                      PKG_PARAMETRO.SET_VALUE('matricula_rh', :matricula_rh, 'N');
                      PKG_PARAMETRO.SET_VALUE('id_plano', :id_plano, 'N');
                      PKG_PARAMETRO.SET_VALUE('id_profissao', :id_profissao, 'N');
                      PKG_PARAMETRO.SET_VALUE('telefone_residencial', :telefone_residencial, 'N');
                      PKG_PARAMETRO.SET_VALUE('id_acomodacao', :id_acomodacao, 'N');
                      PKG_PARAMETRO.SET_VALUE('id_motivo_cancelamento', :id_motivo_cancelamento, 'N');
                      PKG_PARAMETRO.SET_VALUE('data_uniao_estavel', :data_uniao_estavel, 'N');
                      PKG_PARAMETRO.SET_VALUE('cep_fat', :cep_fat, 'N');
                      PKG_PARAMETRO.SET_VALUE('id_tipo_logradouro_fat', :id_tipo_logradouro_fat, 'N');
                      PKG_PARAMETRO.SET_VALUE('logradouro_fat', :logradouro_fat, 'N');
                      PKG_PARAMETRO.SET_VALUE('numero_fat', :numero_fat, 'N');
                      PKG_PARAMETRO.SET_VALUE('referencia_endereco', :referencia_endereco, 'N');
                      PKG_PARAMETRO.SET_VALUE('bairro_fat', :bairro_fat, 'N');
                      PKG_PARAMETRO.SET_VALUE('uf_fat', :uf_fat, 'N');
                      PKG_PARAMETRO.SET_VALUE('cidade_fat', :cidade_fat, 'N');
                      PKG_PARAMETRO.SET_VALUE('cep_cor', :cep_cor, 'N');
                      PKG_PARAMETRO.SET_VALUE('id_tipo_logradouro_cor', :id_tipo_logradouro_cor, 'N');
                      PKG_PARAMETRO.SET_VALUE('logradouro_cor', :logradouro_cor, 'N');
                      PKG_PARAMETRO.SET_VALUE('numero_cor', :numero_cor, 'N');
                      PKG_PARAMETRO.SET_VALUE('complemento_cor', :complemento_cor, 'N');
                      PKG_PARAMETRO.SET_VALUE('bairro_cor', :bairro_cor, 'N');
                      PKG_PARAMETRO.SET_VALUE('uf_cor', :uf_cor, 'N');
                      PKG_PARAMETRO.SET_VALUE('cidade_cor', :cidade_cor, 'N');
                      PKG_PARAMETRO.SET_VALUE('data_situacao', :data_situacao, 'N');
                      PKG_PARAMETRO.SET_VALUE('situacao', :situacao, 'N');
                      PKG_PARAMETRO.SET_VALUE('cns', :cns, 'N');
                      PKG_PARAMETRO.SET_VALUE('matricula', :matricula, 'N');
                      PKG_PARAMETRO.SET_VALUE('valor_gastos_farmacia', :valor_gastos_farmacia, 'N');
                      PKG_PARAMETRO.SET_VALUE('carta_carencia', :carta_carencia, 'N');
                      PKG_PARAMETRO.SET_VALUE('observacoes', :observacoes, 'N');

                      PKG_PARAMETRO.SET_VALUE('local', 'E', 'N');
                      PKG_PARAMETRO.SET_VALUE('id_motivo_reativacao', :id_motivo_reativacao, 'N');
                      PKG_PARAMETRO.SET_VALUE('data_reativacao', :data_reativacao, 'N');

                      PKG_MOVIMENTACAO_CADASTRAL.ALTERACAO(:out_id_retorno, :out_msg_retorno);
                  END;";

            $sqlProc = $db->prepare($txt);

            $sqlProc->bindParam(':out_id_retorno', $idRetorno, PDO::PARAM_INT | PDO::PARAM_INPUT_OUTPUT, 10);
            $sqlProc->bindParam(':out_msg_retorno', $msgRetorno, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 10000);

            $sqlProc->bindValue(':id_usuario', $data['NNUMEUSUA']);
            $sqlProc->bindValue(':nome', $data['CNOMEUSUA']);
            $sqlProc->bindValue(':sigla_operacao', $data['NOPERUSUA']);
            $sqlProc->bindValue(':id_contrato', $data['NNUMETITU']);
            $sqlProc->bindValue(':id_usuario_titular', $data['NTITUUSUA']);
            $sqlProc->bindValue(':id_locacao', $data['NNUMESETOR']);
            $sqlProc->bindValue(':id_vendedor', $data['NNUMEVEND']);
            $sqlProc->bindValue(':nome_mae', $data['CNMAEUSUA']);
            $sqlProc->bindValue(':data_nascimento', $data['DNASCUSUA']);
            $sqlProc->bindValue(':uf_nascimento', $data['CESTNUSUA']);
            $sqlProc->bindValue(':cidade_nascimento', $data['CCIDNUSUA']);
            $sqlProc->bindValue(':sexo', $data['CSEXOUSUA']);
            $sqlProc->bindValue(':email', $data['CMAILUSUA']);
            $sqlProc->bindValue(':estado_comercial', $data['CESTCUSUA']);
            $sqlProc->bindValue(':cpf', $data['C_CPFUSUA']);
            $sqlProc->bindValue(':rg', $data['C__RGUSUA']);
            $sqlProc->bindValue(':pis', $data['CPIS_USUA']);
            $sqlProc->bindValue(':data_emissao_rg', $data['DEXRGUSUA']);
            $sqlProc->bindValue(':orgao_emissor_rg', $data['CORRGUSUA']);
            $sqlProc->bindValue(':grau_parentesco', $data['CGRAUUSUA']);
            $sqlProc->bindValue(':categoria', $data['CTIPOUSUA']);
            $sqlProc->bindValue(':data_admissao', $data['DADMIUSUA']);
            $sqlProc->bindValue(':matricula_rh', $data['CCHAPUSUA']);
            $sqlProc->bindValue(':id_plano', $data['NNUMEPLAN']);
            $sqlProc->bindValue(':id_profissao', $data['NNUMEPROF']);
            $sqlProc->bindValue(':telefone_residencial', $data['CFONEUSUA']);
            $sqlProc->bindValue(':id_acomodacao', $data['NNUMEACOM']);
            $sqlProc->bindValue(':id_motivo_cancelamento', $data['NNUMEMCANC']);
            $sqlProc->bindValue(':data_uniao_estavel', $data['DUESTUSUA']);
            $sqlProc->bindValue(':cep_fat', $data['CCEP_USUA']);
            $sqlProc->bindValue(':id_tipo_logradouro_fat', $data['NFATUTLOGR']);
            $sqlProc->bindValue(':logradouro_fat', $data['CENDEUSUA']);
            $sqlProc->bindValue(':numero_fat', $data['CNUMEUSUA']);
            $sqlProc->bindValue(':referencia_endereco', $data['CREFEUSUA']);
            $sqlProc->bindValue(':bairro_fat', $data['CBAIRUSUA']);
            $sqlProc->bindValue(':uf_fat', $data['CESTAUSUA']);
            $sqlProc->bindValue(':cidade_fat', $data['CCIDAUSUA']);
            $sqlProc->bindValue(':cep_cor', $data['CCEPCUSUA']);
            $sqlProc->bindValue(':id_tipo_logradouro_cor', $data['NCORRTLOGR']);
            $sqlProc->bindValue(':logradouro_cor', $data['CENDCUSUA']);
            $sqlProc->bindValue(':numero_cor', $data['CNUMCUSUA']);
            $sqlProc->bindValue(':complemento_cor', $data['CCOMCUSUA']);
            $sqlProc->bindValue(':bairro_cor', $data['CBAICUSUA']);
            $sqlProc->bindValue(':uf_cor', $data['CUFC_USUA']);
            $sqlProc->bindValue(':cidade_cor', $data['CCIDCUSUA']);
            $sqlProc->bindValue(':data_situacao', $data['DSITUUSUA']);
            $sqlProc->bindValue(':situacao', $data['CSITUUSUA']);
            $sqlProc->bindValue(':cns', $data['CSUS_USUA']);
            $sqlProc->bindValue(':matricula', $data['CMATRUSUA']);
            $sqlProc->bindValue(':valor_gastos_farmacia', $data['NFARMUSUA']);
            $sqlProc->bindValue(':carta_carencia', $data['CCACAUSUA']);
            $sqlProc->bindValue(':observacoes', $data['COBSEUSUA']);
            $sqlProc->bindValue(':id_motivo_reativacao', $idMotivoReativacao);
            $sqlProc->bindValue(':data_reativacao', date('d/m/Y'));

            $sqlProc->execute();

            if ($sqlProc->errorCode() === '00000') {
                // Código de erro 00000 indica sucesso
                $retorno = true;
            } else {
                // Código de erro não é 00000, indica um erro
                $errorInfo    = $sqlProc->errorInfo();
                $errorCode    = $errorInfo[0];
                $errorMessage = $errorInfo[2];

                $retorno = false;
                $msg     = new FlashMessages();
                $msg->error("Erro (Código: $errorCode): $errorMessage");
            }
        } catch (\PDOException $e) {
            $retorno = false;
            $msg     = new FlashMessages();
            $msg->error("Erro (" . $e->getMessage() . ")");
        }
        return $retorno;
    }

    /**
     * Método retorna cobertura para o procedimento
     *
     * @return Array
     */

    public static function retornaCobertura($array)
    {
        try {
            $prestador = 0;
            $local     = 0;
            $espec     = '';
            $acidente  = '';
            $prenatal  = '';
            $idade     = 0;

            $db  = DataBase::getInstance();
            $req = $db->prepare("SELECT retornacobertura (:usuario, :codigo, :natureza, :prestador, :local_atendimento,
                                    sysdate, :especialidade, :acidente_trabalho, :prenatal, :idade) Cobertura FROM DUAL ");
            $req->bindParam(':usuario', $array['nnumeusua'], PDO::PARAM_INT);
            $req->bindParam(':codigo', $array['ccodiusua'], PDO::PARAM_STR);
            $req->bindParam(':natureza', $array['natureza'], PDO::PARAM_STR);
            $req->bindParam(':prestador', $prestador, PDO::PARAM_INT);
            $req->bindParam(':local_atendimento', $local, PDO::PARAM_STR);
            $req->bindParam(':especialidade', $espec, PDO::PARAM_STR);
            $req->bindParam(':acidente_trabalho', $acidente, PDO::PARAM_STR);
            $req->bindParam(':prenatal', $prenatal, PDO::PARAM_STR);
            $req->bindParam(':idade', $idade, PDO::PARAM_INT);
            $req->execute();
            $retorno = $req->fetchAll(PDO::FETCH_ASSOC);
            return $retorno;
        } catch (\PDOException $e) {
            echo 'erro: ' . $e;
        }
    }

    /**
     * Método retorna prestadores executantes do procedimento
     *
     * @return Array
     */

    public static function listaPrestadoresExecutantes($array)
    {
        try {

            if (Operadora::dados()->capelempr == 'clinipam') {
                $filtro = " AND exists (SELECT 1
                                    FROM hssepres,hsspmend
                                   WHERE hssepres.nnumepres = finpres.nnumepres
                                     AND hssepres.csituepres = 'S'
                                     AND hssepres.nnumeepres = hsspmend.nnumeepres
                                     AND hsspmend.ccodipmed = :codigo
                                     AND nvl(hsspmend.cindipmend,0) = '1') ";
            } else {
                $filtro = '';
            }

            if ((isset($array['estadoPrestador'])) || (isset($array['cidadePrestador']))) {
                $filtroEndereco = " AND EXISTS (SELECT id FROM TABLE (pkg_prestador.enderecos(p_tipo        => 'T',
                                                                                              p_idPrestador => finpres.nnumepres,
                                                                                              p_uf          => :estadoPrestador,
                                                                                              p_cidade      => :cidadePrestador,
                                                                                              p_bairro      => null))) ";
            } else {
                $filtroEndereco = '';
            }

            $db  = DataBase::getInstance();
            $req = $db->prepare("SELECT DECODE(finpres.cestapres,:estado,1,2) ORDEM,cestapres, finpres.ccodipres,finpres.nnumepres,finpres.cnomepres RAZAO, finpres.cfantpres FANTASIA,
                                        valida_rede_atendimento30(:usuario,finpres.nnumepres, 1, NULL, trunc(SYSDATE), finpres.nnumepres) TIPO,
                                        procedimento_autorizado(finpres.nnumepres,:codigo, nvl(:natureza,'A'),trunc(SYSDATE),:regime,:usuario,NULL,'N','N',:congenere,finpres.nnumepres) AUTORIZADO
                               FROM finpres
                                  WHERE NVL(ccredpres,'S') IN ('S','C','O','V','A')
                                    AND finpres.cexecpres  IN ('S','W')
                                    AND finpres.dcancpres  IS NULL " .
                $filtro .
                $filtroEndereco .
                "ORDER BY 1,2, RAZAO ");

            $req->bindParam(':estado', $array['cestausua'], PDO::PARAM_STR);
            $req->bindParam(':usuario', $array['nnumeusua'], PDO::PARAM_INT);
            $req->bindParam(':codigo', $array['ccodiusua'], PDO::PARAM_STR);
            $req->bindParam(':natureza', $array['natureza'], PDO::PARAM_STR);
            $req->bindParam(':regime', $array['regime'], PDO::PARAM_STR);
            $req->bindParam(':congenere', $array['congenere'], PDO::PARAM_STR);

            if ((isset($array['estadoPrestador'])) || (isset($array['cidadePrestador']))) {
                $req->bindParam(':estadoPrestador', $array['estadoPrestador'], PDO::PARAM_STR);
                $req->bindParam(':cidadePrestador', $array['cidadePrestador'], PDO::PARAM_STR);
            }

            $req->execute();
            $arrayTemp = $req->fetchAll(PDO::FETCH_ASSOC);

            $i       = 0;
            $retorno = array();
            foreach ($arrayTemp as $key => $ret) {
                if ($ret['AUTORIZADO'] == 'S' && $ret['TIPO'] == '1') {
                    $retorno[$i]['ORDEM']      = $ret['ORDEM'];
                    $retorno[$i]['CESTAPRES']  = $ret['CESTAPRES'];
                    $retorno[$i]['CCODIPRES']  = $ret['CCODIPRES'];
                    $retorno[$i]['NNUMEPRES']  = $ret['NNUMEPRES'];
                    $retorno[$i]['RAZAO']      = $ret['RAZAO'];
                    $retorno[$i]['FANTASIA']   = $ret['FANTASIA'];
                    $retorno[$i]['TIPO']       = $ret['TIPO'];
                    $retorno[$i]['AUTORIZADO'] = $ret['AUTORIZADO'];
                    $i++;
                }
            }

            return $retorno;
        } catch (\PDOException $e) {
            echo 'erro: ' . $e;
        }
    }

    /**
     * Método retorna  honorario por prestadore executantes do procedimento
     *
     * @return Array
     */

    public static function retornaHonorarioPrestador($array)
    {
        try {

            $db  = DataBase::getInstance();
            $req = $db->prepare(" SELECT * FROM TABLE(pkg_fat_empresa.FUN_VALORES_USUARIO(:usuario,:procedimento,:natureza,sysdate,:prestador)) ");
            $req->bindParam(':usuario', $array['nnumeusua'], PDO::PARAM_INT);
            $req->bindParam(':procedimento', $array['ccodipmed'], PDO::PARAM_STR);
            $req->bindParam(':natureza', $array['natureza'], PDO::PARAM_STR);
            $req->bindParam(':prestador', $array['nnumepres'], PDO::PARAM_INT);
            $req->execute();
            $retorno = $req->fetchAll();
            return $retorno;
        } catch (\PDOException $e) {
            echo 'erro: ' . $e;
        }

    }

    public static function retorna_endereco($usuario)
    {
        try {
            $retorno = [];

            $db  = DataBase::getInstance();
            $req = $db->prepare("BEGIN
                              beneficiario.endereco(:beneficiario,
                                                    :p_tipoLogradouro,
                                                    :p_logradouro,
                                                    :p_numero,
                                                    :p_complemento,
                                                    :p_bairro,
                                                    :p_cidade,
                                                    :p_uf,
                                                    :p_cep
                                                    );
                             END;");
            $req->bindParam(':beneficiario', $usuario, PDO::PARAM_INT);
            $req->bindParam(':p_tipoLogradouro', $retorno['p_tipoLogradouro'], PDO::PARAM_STR, 50);
            $req->bindParam(':p_logradouro', $retorno['p_logradouro'], PDO::PARAM_STR, 300);
            $req->bindParam(':p_numero', $retorno['p_numero'], PDO::PARAM_STR, 10);
            $req->bindParam(':p_complemento', $retorno['p_complemento'], PDO::PARAM_STR, 300);
            $req->bindParam(':p_bairro', $retorno['p_bairro'], PDO::PARAM_STR, 300);
            $req->bindParam(':p_cidade', $retorno['p_cidade'], PDO::PARAM_STR, 300);
            $req->bindParam(':p_uf', $retorno['p_uf'], PDO::PARAM_STR, 10);
            $req->bindParam(':p_cep', $retorno['p_cep'], PDO::PARAM_STR, 50);
            $req->execute();

            return $retorno;
        } catch (\PDOException $e) {
            $msg = new FlashMessages();
            $msg->error($e->getMessage());
        }
    }

    public static function retornaProtocolosReembolso($nome = "", $dataInicial = "", $dataFinal = "", $status = "", $somenteWeb = false)
    {
        try {
            $db  = DataBase::getInstance();
            $txt = " SELECT DISTINCT HSSPREEM.NNUMEPREEM, HSSUSUA.CNOMEUSUA, TO_CHAR(HSSPREEM.DDATAPREEM, 'DD/MM/YYYY') DDATAPREEM,
                                 TO_CHAR(HSSPREEM.DPREVPREEM, 'DD/MM/YYYY') DPREVPREEM, HSSPREEM.CMOTRPREEM, HSSPREEM.CMOVWPREEM,
                                 FUN_FORMATA_NUMERO(HSSPREEM.NVALOPREEM, 20, 2) NVALOPREEM, HSSPREEM.CMOVWPREEM,
                                 DECODE(HSSPREEM.CMOVWPREEM, 'S', 'Aguardando confirmação',
                                                             'A', 'Aprovado',
                                                             'R', 'Recusado',
                                                             'D', 'Deletado pela operadora',
                                                                  'Pendente') STATUS,
                                 DECODE(HSSPRCON.NNUMECONT, NULL,
                                                            'PROTOCOLO',
                                                            TO_CHAR(HSSPRCON.NNUMECONT)) TIPO
                   FROM HSSTITU, HSSUSUA, HSSPREEM, HSSPRCON, HSSDCONT, FINDOCU, HSSSTATE, HSSCONT, HSSLOTE
                  WHERE " .
                (strtoupper(Session::getSistema()) == "EMPRESA"
                ? " HSSTITU.NNUMEEMPR IN (SELECT CONTRATO.NNUMEEMPR
                                                FROM HSSTITU CONTRATO
                                               WHERE CONTRATO.NNUMETITU = :contrato) "
                : " HSSUSUA.NTITUUSUA = :titular ");

            $txt .= "   AND HSSTITU.NNUMETITU   = HSSUSUA.NNUMETITU
                    AND HSSUSUA.NNUMEUSUA   = HSSPREEM.NNUMEUSUA
                    AND HSSPREEM.NNUMEPREEM = HSSPRCON.NNUMEPREEM(+)
                    AND HSSPRCON.NNUMECONT  = HSSDCONT.NNUMECONT(+)
                    AND HSSDCONT.NNUMEDOCU  = FINDOCU.NNUMEDOCU(+)
                    AND HSSPREEM.NNUMESTATE = HSSSTATE.NNUMESTATE(+)
                    AND HSSPRCON.NNUMECONT  = HSSCONT.NNUMECONT(+)
                    AND HSSCONT.NNUMELOTE   = HSSLOTE.NNUMELOTE(+) ";

            if ($nome != "") {
                $txt .= " AND HSSUSUA.CNOMEUSUA LIKE UPPER('%' || :nome || '%') ";
            }
            if ($dataInicial != "") {
                $txt .= " AND HSSPREEM.DDATAPREEM BETWEEN :dataInicial AND :dataFinal ";
            }
            if ($somenteWeb) {
                $txt .= " AND HSSPREEM.CMOVWPREEM IS NOT NULL ";
                if ($status != "0") {
                    $txt .= " AND HSSPREEM.CMOVWPREEM = :status ";
                }
            }

            $txt .= " ORDER BY HSSUSUA.CNOMEUSUA ";
            $sql = $db->prepare($txt);

            if (strtoupper(Session::getSistema()) == "EMPRESA") {
                $sql->bindValue(":contrato", $_SESSION["id_contrato"], PDO::PARAM_INT);
            } else {
                $sql->bindValue(":titular", $_SESSION["id_titular"], PDO::PARAM_INT);
            }

            if ($nome != "") {
                $sql->bindValue(":nome", $nome, PDO::PARAM_STR);
            }
            if ($dataInicial != "") {
                $sql->bindValue(":dataInicial", $dataInicial, PDO::PARAM_STR);
                $sql->bindValue(":dataFinal", $dataFinal ?: date("d/m/Y"), PDO::PARAM_STR);
            }
            if ($somenteWeb && $status != "0") {
                $sql->bindValue(":status", $status, PDO::PARAM_STR);
            }

            $sql->execute();
            return $sql->fetchAll();
        } catch (\PDOException $e) {
            echo "Erro: " . $e->getMessage() . PHP_EOL . 'Query: ' . $txt;
            return null;
        }
    }

    public static function atualizar_atcad($dados)
    {
        try {
            $retorno = [];

            $db = DataBase::getInstance();

            if (isset($dados['usuario']) && $dados['usuario'] > 0) {

                try {
                    $sql = "SELECT NNUMEATCAD
                      FROM HSSATCAD
                     WHERE CFLAGATCAD IS NULL
                       AND NNUMEUSUA = :beneficiario";
                    $req = $db->prepare($sql);
                    $req->bindParam(':beneficiario', $dados['usuario'], PDO::PARAM_INT);
                    $req->execute();
                    $atcad = $req->fetchAll();
                } catch (\PDOException $e) {
                }

                if (count($atcad) > 0 && $atcad[0]['NNUMEATCAD'] > 0) {
                    $retorno = "Já existe uma solicitação pendente";
                } else {
                    $dados['p_podePassar'] = 'S';
                    $dados['operacao']     = 'A';
                    $dados['retorno']      = 'v_retorno';

                    $sql = "declare v_retorno number; begin ";

                    $sql .= "  insere_alteracao_web30( ";

                    foreach ($dados as $key => $value) {
                        $sql .= $key . "=> '" . $value . "',";
                    }
                    $sql = str_replace("'v_retorno'", "v_retorno", $sql);
                    $sql = substr($sql, 0, strlen($sql) - 1);
                    $sql .= "  ); ";
                    $sql .= "end;";

                    try {
                        $req = $db->prepare($sql);
                        $req->execute();
                    } catch (\PDOException $e) {
                    }

                    try {
                        $sql = "SELECT NNUMEATCAD
                        FROM HSSATCAD
                       WHERE CFLAGATCAD IS NULL
                         AND NNUMEUSUA = :beneficiario";
                        $req = $db->prepare($sql);
                        $req->bindParam(':beneficiario', $dados['usuario'], PDO::PARAM_INT);
                        $req->execute();
                        $atcad = $req->fetchAll();
                    } catch (\PDOException $e) {
                    }

                    if (count($atcad) > 0 && $atcad[0]['NNUMEATCAD'] > 0) {
                        $retorno = '';
                    } else {
                        $retorno = 'Não foi possível concluir sua solicitação. Entre em contato com a operadora.';
                    }

                }
            } else {
                $retorno = "Informe o ID do usuário";
            }

            return $retorno;
        } catch (\PDOException $e) {
            $msg = new FlashMessages();
            $msg->error($e->getMessage());
        }
    }

    public static function imprimeProtocolo($protocolo)
    {
        $array = array();
        $db    = DataBase::getInstance();

        $txt = " SELECT *
                 FROM TABLE(pkg_relatorios_central.tb_protocoloReembolso(:protocolo))
                WHERE TIPO_LINHA = 'C' ";
        $sqlCabecalho = $db->prepare($txt);
        $sqlCabecalho->bindValue(":protocolo", $protocolo);
        $sqlCabecalho->execute();
        $array["cabecalho"] = $sqlCabecalho->fetchAll();

        $txt = " SELECT *
                 FROM TABLE(pkg_relatorios_central.tb_protocoloReembolso(:protocolo))
                WHERE TIPO_LINHA = 'D' ";
        $sqlBody = $db->prepare($txt);
        $sqlBody->bindValue(":protocolo", $protocolo);
        $sqlBody->execute();
        $array["body"] = $sqlBody->fetchAll();

        return $array;
    }

    public static function solicitaBeneficiario($nome, $qtde)
    {

        $db = DataBase::getInstance();

        if ($nome == '') {
            $nome = '%';
        } else {
            $nome = '%' . $nome . '%';
        }

        $txt = "SELECT CNOMEUSUA, NNUMEUSUA, C_CPFUSUA, HSSUSUA.CMAILUSUA
                FROM HSSUSUA,HSSPLAN,HSSTITU,HSSCONGE, HSSEMPR
               WHERE HSSUSUA.NNUMEUSUA > 0
                 AND HSSUSUA.CNOMEUSUA LIKE :nome
                 AND CTIPOUSUA <> 'F'
                 AND HSSUSUA.NNUMETITU = :contrato
                 AND HSSUSUA.NNUMEPLAN = HSSPLAN.NNUMEPLAN
                 AND NVL(HSSUSUA.CLINTUSUA,'S') = 'S'
                 AND HSSTITU.NNUMECONGE = HSSCONGE.NNUMECONGE(+)
                 AND NVL(HSSCONGE.CLINTCONGE,'S') = 'S'
                 AND HSSUSUA.NNUMETITU = HSSTITU.NNUMETITU
                 AND HSSTITU.NNUMEEMPR = HSSEMPR.NNUMEEMPR(+)
                 AND ROWNUM <= :qtde
               ORDER BY CNOMEUSUA ";

        $sql = $db->prepare($txt);
        $sql->bindValue(':nome', $nome);
        $sql->bindValue(':qtde', $qtde);
        $sql->bindValue(':contrato', $_SESSION['id_contrato']);
        $sql->execute();

        return $sql->fetchAll();

    }
    public static function selecionaNominal($cod)
    {

        $db  = DataBase::getInstance();
        $txt = "  SELECT USUA2.NNUMEUSUA,USUA2.CNOMEUSUA,USUA2.CSITUUSUA,USUA2.DSITUUSUA
                  FROM HSSUSUA USUA1,HSSUSUA USUA2,HSSTITU
                 WHERE USUA1.NNUMEUSUA = :cod
                   AND USUA1.NNUMETITU = USUA2.NNUMETITU
                   AND USUA1.NNUMETITU = HSSTITU.NNUMETITU
                   AND USUA1.NTITUUSUA = USUA2.NTITUUSUA
                   AND USUA2.CSITUUSUA = 'A'
                 ORDER BY USUA2.CGRAUUSUA DESC, USUA2.CNOMEUSUA";
        $sql = $db->prepare($txt);
        $sql->bindValue(':cod', $cod);
        $sql->execute();
        return $sql->fetchAll();

    }

    public static function solicitaProtocolo($array)
    {
        $prestador     = Prestador::find($array["prestador"]);
        $cnpjPrestador = $prestador->ccgc_pres;
        $nomeprestador = $prestador->cnomepres;

        $arrayRetorno = [];
        $db           = DataBase::getInstance();

        $sql = $db->query(" SELECT SEQGERAL.NEXTVAL PROXIMO FROM DUAL ");
        $sql->execute();
        $resultado = $sql->fetch();
        $proximo   = intval($resultado["PROXIMO"]);

        $txt = " INSERT INTO HSSPREEM (NNUMEPREEM, NNUMEUSUA , NNOMIPREEM, -- 1
                                     CNOMIPREEM, DDATAPREEM, DATENPREEM, -- 2
                                     DRECIPREEM, DPREVPREEM, NNUMECDBA , -- 3
                                     CAGENPREEM, CCC__PREEM, CTCREPREEM, -- 4
                                     CDEPOPREEM, CTPIXPREEM, CPIX_PREEM, -- 5
                                     CPRESPREEM, CLOCPPREEM, CCIDAPREEM, -- 6
                                     CCPFCPREEM, CCNPJPREEM, CCGCPREEM , -- 7
                                     CJUSTPREEM, CMOVWPREEM, CRECIPREEM, -- 8
                                     NOPERUSUA)
                             VALUES (:protocolo          , :beneficiario     , :pagamentoNominal , -- 1
                                     :pagamentoNaoNominal, :dataReembolso    , :dataAtendimento  , -- 2
                                     :dataRecibo         , :previsaoPagamento, :banco            , -- 3
                                     :agencia            , :contaCorrente    , :modalidadeConta  , -- 4
                                     :formaPagamento     , :tipoChavePIX     , :chavePIX         , -- 5
                                     :prestador          , :localReembolso   , :cidadeAtendimento, -- 6
                                     :cpfCorrentista     , :cnpjCorrentista  , :cnpj             , -- 7
                                     :justificativa      , 'S'               , :referenciaRecibo , -- 8
                                     :operador) ";

        try {
            $sql = $db->prepare($txt);
            $sql->bindValue(":protocolo", $proximo); // Obrigatório
            $sql->bindValue(":beneficiario", $array["beneficiario"]); // Obrigatório
            $sql->bindValue(":pagamentoNominal", $array["pg_nominal"]);
            $sql->bindValue(":pagamentoNaoNominal", $array["pg_nao_nominal"]);
            $sql->bindValue(":dataReembolso", $array["reembolso"]);
            $sql->bindValue(":dataAtendimento", $array["atendimento"]);
            $sql->bindValue(":dataRecibo", $array["recibo"]);
            $sql->bindValue(":previsaoPagamento", $array["previsaoPg"]);
            $sql->bindValue(":banco", $array["banco"]);
            $sql->bindValue(":agencia", $array["agencia"]);
            $sql->bindValue(":contaCorrente", $array["conta"]);
            $sql->bindValue(":modalidadeConta", $array["modalidadeConta"]);
            $sql->bindValue(":formaPagamento", $array["formaPagamento"]);
            $sql->bindValue(":tipoChavePIX", $array["tipoChavePIX"]);
            $sql->bindValue(":chavePIX", $array["chavePIX"]);
            $sql->bindValue(":prestador", $nomeprestador);
            $sql->bindValue(":localReembolso", $array["localRealizacao"]);
            $sql->bindValue(":cidadeAtendimento", $array["cidadeAtendimento"]);
            $sql->bindValue(":cpfCorrentista", $array["cpfBenef"]);
            $sql->bindValue(":cnpjCorrentista", $array["cnpjCorrentista"]);
            $sql->bindValue(":cnpj", $cnpjPrestador);
            $sql->bindValue(":justificativa", $array["justificativa"]);
            $sql->bindValue(":referenciaRecibo", $array["referenciaRecibo"]);
            $sql->bindValue(":operador", $_SESSION["id_operador"]); // Obrigatório

            $sql->execute();

            $arrayRetorno["PROXIMO"] = $proximo;
            $arrayRetorno["ERROR"]   = 0;
        } catch (\PDOException $e) {
            $arrayRetorno["ERROR"] = 1;
        } finally {
            return $arrayRetorno;
        }
    }

    public static function atualizaValorSolicitadoReembolso($pIdReembolso, $pValorSolicitado)
    {

        try {

            if ($pIdReembolso > 0) {
                if ($pValorSolicitado > 0) {
                    $db = DataBase::getInstance();

                    $txt = "UPDATE HSSPREEM
                       SET NVALOPREEM = :pValor
                     WHERE NNUMEPREEM = :pIdReembolso";

                    $sql = $db->prepare($txt);
                    $sql->bindValue(':pValor', $pValorSolicitado);
                    $sql->bindValue(':pIdReembolso', $pIdReembolso);

                    $sql->execute();

                    return '';
                } else {
                    return 'Erro ao atualizar o valor do reembolso, valor não informado.';
                }
            } else {
                return 'Erro ao atualizar o valor do reembolso, identificador do reembolso não informado.';
            }

        } catch (\PDOException $e) {
            return 'Erro ao atualizar o valor de reembolso - ' . $e;
        }
    }

    public static function insertAnexo($nume, $nome, $tamanho)
    {
        $db = DataBase::getInstance();

        $txt = 'INSERT INTO HSSANEXO (NNUMEPREEM, CNOMEANEXO, NSIZEANEXO, DDATAANEXO)
                             VALUES(:nume, :nome, :tamanho, SYSDATE)';
        try {

            $sql = $db->prepare($txt);
            $sql->bindValue(':nume', $nume);
            $sql->bindValue(':nome', $nome);
            $sql->bindValue(':tamanho', $tamanho);

            $sql->execute();

            return 0;
        } catch (\PDOException $e) {
            return $e->getMessage();
        }
    }

    public static function insertAnexoDb($numeArqui, $numeProt)
    {
        $db = DataBase::getInstance();
        try {
            $txt = 'INSERT INTO HSSAPREEM (NNUMEARQUI,NNUMEPREEM)
                             VALUES(:numeArqui, :numeProt)';

            $sql = $db->prepare($txt);
            $sql->bindValue(':numeArqui', $numeArqui);
            $sql->bindValue(':numeProt', $numeProt);
            $sql->execute();

            return 0;
        } catch (\PDOException $e) {
            return $e->getMessage();
        }

    }

    public static function getBeneficiario($nome, $contrato, $qtde)
    {
        $db  = DataBase::getInstance();
        $txt = "SELECT HSSUSUA.*, PKG_BENEFICIARIO.retorna_situacao(nnumeusua, 'D','N') STATUS
                FROM HSSUSUA
               WHERE NNUMETITU = :contrato
                 AND CNOMEUSUA LIKE :nome
                 AND ROWNUM <= :qtde
               ORDER BY CNOMEUSUA";
        $sql = $db->prepare($txt);

        $sql->bindValue(':nome', '%' . $nome . '%');
        $sql->bindValue(':contrato', $contrato);
        $sql->bindValue(':qtde', $qtde);
        $sql->execute();

        return $sql->fetchAll();
    }

    public static function total_mensalidade($titular)
    {
        try {
            $db  = DataBase::getInstance();
            $req = $db->prepare("SELECT 'R$'||VALOR_USUARIO_VENCIMENTO(:titular,SYSDATE) VALOR
                               FROM DUAL");
            $req->bindParam(':titular', $titular, PDO::PARAM_INT);
            $req->execute();
            $retorno = $req->fetchAll();
            return $retorno;
        } catch (\PDOException $e) {
            echo $e;die;
            $msg = new FlashMessages();
            $msg->error($e->getMessage());
        }
    }

    public static function emailUsuario($id, $contrato)
    {
        $db  = DataBase::getInstance();
        $txt = "SELECT FUN_EMAIL_USUARIO(:id, :contrato) EMAIL
              FROM DUAL";
        $sql = $db->prepare($txt);
        $sql->bindValue(':id', $id);
        $sql->bindValue(':contrato', $contrato);
        $sql->execute();

        return $sql->fetchAll()[0]['EMAIL'];
    }

    public static function listarInclusao($data, $contrato)
    {

        try {
            $db  = DataBase::getInstance();
            $txt = "SELECT DISTINCT TITU.CNOMEATCAD TITULAR, TITU.NNUMEUSUA, TO_CHAR(HSSATCAD.DDATAATCAD, 'DD/MM/YYYY') DDATAATCAD
                FROM HSSATCAD, HSSATCAD TITU
               WHERE HSSATCAD.COPERATCAD = 'I'
                 AND HSSATCAD.DDATAATCAD >= :data
                 AND HSSATCAD.DDATAATCAD < to_date(:data) + 1
                 AND HSSATCAD.NTITUUSUA  = TITU.NNUMEUSUA
                 AND HSSATCAD.NNUMETITU = :contrato
                 AND HSSATCAD.CTIPOATCAD = 'T'
              UNION
              SELECT DISTINCT TITU.CNOMEUSUA TITULAR, TITU.NNUMEUSUA, TO_CHAR(HSSATCAD.DDATAATCAD, 'DD/MM/YYYY') DDATAATCAD
                FROM HSSATCAD, HSSUSUA TITU
               WHERE HSSATCAD.COPERATCAD = 'I'
                 AND HSSATCAD.DDATAATCAD >= :data
                 AND HSSATCAD.DDATAATCAD < to_date(:data) + 1
                 AND HSSATCAD.NTITUUSUA  = TITU.NNUMEUSUA
                 AND HSSATCAD.NNUMETITU = :contrato
                 AND HSSATCAD.CTIPOATCAD <> 'T'
                 ORDER BY 1";

            $sql = $db->prepare($txt);
            $sql->bindValue(':data', $data);
            $sql->bindValue(':contrato', $contrato);
            $sql->execute();

            return $sql->fetchAll();

        } catch (\PDOException $e) {
            echo $e->getMessage();
        }
    }

    public static function buscaDependentes($cod, $data)
    {

        try {
            $db  = DataBase::getInstance();
            $txt = "  SELECT TO_CHAR(DNASCATCAD,'DD/MM/YYYY') NASCIMENTO, HSSATCAD.*
                  FROM HSSATCAD
                 WHERE NTITUUSUA = :cod
                   AND CTIPOATCAD <> 'T'
                   AND COPERATCAD = 'I'
                   AND DDATAATCAD >= :data
                   AND DDATAATCAD < to_date(:data) + 1 ";

            $sql = $db->prepare($txt);
            $sql->bindValue(':data', $data);
            $sql->bindValue(':cod', $cod);
            $sql->execute();

            return $sql->fetchAll();

        } catch (\PDOException $e) {
            echo $e->getMessage();
        }

    }

    public static function dadosTitular($cod)
    {

        try {
            $db  = DataBase::getInstance();
            $txt = "SELECT HSSEMPR.CRAZAEMPR EMPRESA, HSSATCAD.CNOMEATCAD NOME, HSSATCAD.CCIDAATCAD CIDADE, HSSATCAD.CSEXOATCAD SEXO,
                     HSSATCAD.C_CPFATCAD CPF, HSSATCAD.CSUS_ATCAD SUS, HSSATCAD.CNMAEATCAD MAE, HSSATCAD.CMAILATCAD EMAIL,
                     HSSATCAD.CFONEATCAD FONE, HSSATCAD.CENDEATCAD ENDERECO, HSSATCAD.CBAIRATCAD BAIRRO, HSSATCAD.CCEP_ATCAD CEP,
                     HSSATCAD.CCIDNATCAD CIDADE,  TO_CHAR(HSSATCAD.DNASCATCAD, 'dd/mm/yyyy') NASCIMENTO, TO_CHAR(HSSATCAD.DINCLATCAD, 'dd/mm/yyyy') INCLUSAO
                FROM HSSATCAD, HSSTITU, HSSEMPR
               WHERE HSSATCAD.NNUMEUSUA = :cod
                 AND HSSATCAD.NNUMETITU = HSSTITU.NNUMETITU
                 AND HSSTITU.NNUMEEMPR = HSSEMPR.NNUMEEMPR(+)";

            $sql = $db->prepare($txt);
            $sql->bindValue(':cod', $cod);
            $sql->execute();

            $titular = $sql->fetchAll();

            if (count($titular) == 0) {
                $txt = "SELECT HSSEMPR.CRAZAEMPR EMPRESA, HSSUSUA.CNOMEUSUA NOME, HSSUSUA.CCIDAUSUA CIDADE, HSSUSUA.CSEXOUSUA SEXO,
                       HSSUSUA.C_CPFUSUA CPF, HSSUSUA.CSUS_USUA SUS, HSSUSUA.CNMAEUSUA MAE, HSSUSUA.CMAILUSUA EMAIL,
                       HSSUSUA.CFONEUSUA FONE, HSSUSUA.CENDEUSUA ENDERECO, HSSUSUA.CBAIRUSUA BAIRRO, HSSUSUA.CCEP_USUA CEP,
                       HSSUSUA.CCIDNUSUA CIDADE, TO_CHAR(HSSUSUA.DNASCUSUA, 'DD/MM/YYYY') NASCIMENTO, TO_CHAR(HSSUSUA.DINCLUSUA, 'DD/MM/YYYY') INCLUSAO
                  FROM HSSUSUA, HSSTITU, HSSEMPR
                 WHERE HSSUSUA.NNUMEUSUA = :cod
                   AND HSSUSUA.NNUMETITU = HSSTITU.NNUMETITU
                   AND HSSTITU.NNUMEEMPR = HSSEMPR.NNUMEEMPR(+)";
                $sql = $db->prepare($txt);
                $sql->bindValue(':cod', $cod);
                $sql->execute();

                $titular = $sql->fetchAll();
            }

            return $titular;

        } catch (\PDOException $e) {
            echo $e->getMessage();
        }

    }
    public static function formata_parentesto($parentesco)
    {

        $db = DataBase::getInstance();

        $txt = "SELECT BENEFICIARIO.PARENTESCO(:parentesco) NOME
              FROM DUAL";

        $sql = $db->prepare($txt);
        $sql->bindValue(':parentesco', $parentesco);
        $sql->execute();

        return $sql->fetchAll()[0]['NOME'];
    }

    public static function dados_beneficiario_atcad($codigo)
    {
        try {
            $db  = DataBase::getInstance();
            $txt = " SELECT * FROM TABLE( pkg_movimentacao_cadastral.dados_movimento(:codigo)) ";
            $sql = $db->prepare($txt);
            $sql->bindValue(':codigo', $codigo);
            $sql->execute();

            return $sql->fetchAll();

        } catch (\PDOException $e) {
            echo $e->getMessage();
        }
    }

    public static function declaracao_beneficiario($usuario)
    {
        try {
            $db  = DataBase::getInstance();
            $txt = " SELECT hssdsaud.cdescdsaud PERGUNTA, decode(hssdsauu.crespdsauu, 'S', 'Sim', 'N', 'Não') RESPOSTA, hssdsauu.cobsedsauu OBSERVACAO
                 FROM hssdsauu, hssdsaud
                WHERE hssdsauu.nnumeatcad = :usuario
                  AND hssdsauu.nnumedsaud = hssdsaud.nnumedsaud ";
            $sql = $db->prepare($txt);
            $sql->bindValue(':usuario', $usuario);
            $sql->execute();

            return $sql->fetchAll();

        } catch (\PDOException $e) {
            echo $e->getMessage();
        }
    }

}
Beneficiario::afterInitialize();
