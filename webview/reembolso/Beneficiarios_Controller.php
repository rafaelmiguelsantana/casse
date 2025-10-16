<?php
/**
 * Classe Controller das rotinas de beneficiarios
 *
 * @category  controllers
 * @package   app\controllers
 *
 */

namespace app\controllers;

use app\controllers\App_Controller;
use app\models\Agendamento;
use app\models\Atendimento;
use app\models\AtualizacaoCadastralBenef;
use app\models\Bank;
use app\models\Beneficiario;
use app\models\Carencia;
use app\models\Cidade;
use app\models\ConfiguracaoSistema;
use app\models\ConfiguracaoWeb;
use app\models\ContasBanc;
use app\models\Contrato;
use app\models\Data;
use app\models\DeclaracaoSaude;
use app\models\Empresa;
use app\models\EnderecosPrestador;
use app\models\Estabelecimento;
use app\models\FormaPagamentoReembolso;
use app\models\Formulario;
use app\models\Funcao;
use app\models\Guia;
use app\models\ImagemAnexo;
use app\models\MatMedGuia;
use app\models\Mensalidade;
use app\models\Operadora;
use app\models\PerguntasFormulario;
use app\models\Plano;
use app\models\PreExistencia;
use app\models\Prestador;
use app\models\Procedimento;
use app\models\RespostaUsuarioGuia;
use app\models\Session;
use app\models\TabelaDominio;
use app\models\Taxas;
use app\models\TipoLogradouro;
use app\models\Totem;
use app\models\Usuario;
use app\models\UsuDeclaracaoSaude;
use config\DataBase;
use helpers\FlashMessages;
use helpers\Pagination;

/**
 * Classe Controller das rotinas de beneficiarios
 *
 */

class Beneficiarios_Controller extends App_Controller
{
    public $dados;
    public $motivosReativacao;
    public $pdf;
    public $imprProtocolo;
    public $dadosBenef;

    /**
     * @var array $params  Array de parametros das requisições $_GET e $_POST
     */

    public $params;

    /**
     * @var array $actions Todas funções da classe para utilizar o método beforeAction e solicitar autenticação
     */

    private $actions = ["listarBeneficiarios", "insereDs", "listarPerguntas", "listarBenefDS", "cartaPortabilidadeForm", "avalia_atendimento", "reativaBeneficiario", "entrevistaQualificada", "getConsultaCopartPrest", "listProfiles", "ProtocolosReembolso", 'solicitaProtocolos', 'pagamentoGuia'];

    /**
     * Construtor da classe
     *
     * @return void
     */

    public function __construct()
    {
        parent::__construct();
        Totem::resetSessionPackage();
        if ($this->beforeAction($this->actions)) {
            $this->authenticate();
            $this->params();
        }
    }

    /**
     * Método GET para pesquisa de beneficiarios
     *
     * @return void
     *
     */

    public function listarBeneficiarios()
    {
        if (count($this->params) > 0) {
            $this->pagination = new Pagination(!empty($_GET['page']) ? (int) $_GET['page'] : 1,
                Beneficiario::customFilter($this->params)->count(),
                !empty($_GET['qtde']) ? (int) $_GET['qtde'] : 15);
            $this->beneficiarios = Beneficiario::customFilter($this->params)->paginate(!empty($_GET['page']) ?
                (int) $_GET['page'] : 1,
                !empty($_GET['qtde']) ?
                (int) $_GET['qtde'] : 15)
                ->innerJoin(new Contrato, "hsstitu.nnumetitu")
                ->leftJoin(new Empresa, "hssempr.nnumeempr", new Contrato, "hsstitu.nnumeempr")
                ->innerJoin(new Plano, "hssplan.nnumeplan")
                ->order("hssusua.cnomeusua desc")
                ->toArray();
        } else {
            $this->msg->info("Preencha os campos abaixo para pesquisar.");
        }
    }

    /**
     * Método GET para pesquisa de Perguntas de declaração de saude
     *
     * @return void
     *
     */

    public function listarPerguntas()
    {
        $this->params();
        $titu = Session::getSelecionado();
        if (isset($this->params['ccodiusua'])) {
            $usuario = Beneficiario::where(["hssusua.nnumetitu = ? and hssusua.ccodiusua = ? and hssdsauu.nnumeusua IS NULL", $titu, $this->params['ccodiusua']])
                ->leftjoin(new UsuDeclaracaoSaude, "hssdsauu.nnumeusua")
                ->toArray();
            if (count($usuario) > 0) {
                if (ConfiguracaoSistema::parametroString("FORMPADRAODS") != null &&
                    ConfiguracaoSistema::parametroString("FORMPADRAODS") != '0') {

                    $parametro = (ConfiguracaoSistema::parametroString("FORMPADRAODS"));

                    $this->perguntas = DeclaracaoSaude::where(["nnumefperg = ?", $parametro])->toArray();
                } else {
                    $this->msg->error("Nenhum formulário cadastrado! Entrar em contato com a operadora.", Session::getSystemRoute() . "/declaracaosaude");
                }
            } else {
                $this->msg->error("Beneficiario não encontrado no sistema.", Session::getSystemRoute() . "/declaracaosaude");
            }
        } else {
            $this->msg->error("Código do beneficiario não encontrado no sistema.", Session::getSystemRoute() . "/declaracaosaude");
        }
    }

    /**
     * Método GET para pesquisa de beneficiarios sem declaração de saude
     *
     * @return void
     *
     */

    public function listarBenefDS()
    {
        $this->params();
        $titu                      = Session::getSelecionado();
        $this->params['nnumetitu'] = $titu;
        $this->usuario             = Beneficiario::customFilter($this->params, " hssdsauu.nnumeusua IS NULL and ")
            ->leftjoin(new UsuDeclaracaoSaude, "hssdsauu.nnumeusua")
            ->order(' hssusua.ntituusua ,hssusua.cnomeusua')
            ->toArray();
    }

    /**
     * Método para inserir declaração de saúde do usuário
     *
     * @return void
     *
     */

    public function insereDs()
    {
        $this->params();
        $titu = Session::getSelecionado();
        if ($this->validateCSRFtoken()) {
            if (isset($this->params['ccodiusua'])) {
                $this->usuario = Beneficiario::where(["hssusua.nnumetitu = ? and hssusua.ccodiusua = ? and hssdsauu.nnumeusua IS NULL", $titu, $this->params['ccodiusua']])
                    ->leftjoin(new UsuDeclaracaoSaude, "hssdsauu.nnumeusua")
                    ->toArray();
                if (count($this->usuario) > 0) {
                    if (ConfiguracaoSistema::parametroString("FORMPADRAODS") != null &&
                        ConfiguracaoSistema::parametroString("FORMPADRAODS") != '0') {
                        $usuario = $this->usuario[0];
                        foreach ($this->params['resposta'] as $key => $dados) {
                            $usudeclaracaosaude             = new UsuDeclaracaoSaude();
                            $usudeclaracaosaude->nnumeusua  = $usuario->nnumeusua;
                            $usudeclaracaosaude->nnumedsaud = $key;
                            $usudeclaracaosaude->crespdsauu = $this->params['resposta'][$key];
                            $usudeclaracaosaude->cobsedsauu = $this->params['observacao'][$key];

                            $usudeclaracaosaude->save();
                        }

                        $this->msg->success('Declação de saúde enviada com sucesso!',
                            Session::getSystemRoute() . '/declaracaosaude');
                    } else {
                        $this->msg->error("Nenhum formulário cadastrado! Entrar em contato com a operadora.", Session::getSystemRoute() . "/declaracaosaude");
                    }
                } else {
                    $this->msg->error("Beneficiario não encontrado no sistema.", Session::getSystemRoute() . "/declaracaosaude");
                }
            } else {
                $this->msg->error("Código do beneficiario não encontrado no sistema.", Session::getSystemRoute() . "/declaracaosaude");
            }
        } else {
            $this->msg->error('Formulário inválido.', Session::getSystemRoute() . '/declaracaosaude');
        }
    }

    /**
     * Método GET para formulario de pesquisa de beneficiario para carta de portabilidade
     *
     * @return void
     *
     */

    public function cartaPortabilidadeForm()
    {
        $this->nnumetitu = Session::getSelecionado();
        $this->mascara   = ConfiguracaoSistema::dados()->cmusuconf;
    }

    /**
     * Método GET/POST para carta de portabilidade
     *
     * @return void
     *
     */

    public function cartaPortabilidade()
    {
        $nomeSistema     = strtoupper(Session::getSistema());
        $this->base64PDF = "";

        if (isset($_GET["api"])) {
            Session::setSistema($_GET["sistema"]);
            Session::setIdUsuarioLogado($_GET["userID"]);
            Session::setVarsSession();
        }

        $beneficiario = [];
        if ($nomeSistema == "USUARIO") {
            $beneficiario       = Beneficiario::find(Usuario::dados()->nnumeusua);
            $cartaPortabilidade = Contrato::impressaoCartaPortabilidade($beneficiario->nnumetitu);
            if ($cartaPortabilidade[0]["CDICPTITU"] == "S") {
                $this->msg->info("A informação solicitada é de responsabilidade da contratante do contrato, favor entrar em contato com a mesma.", Session::getSystemRoute() . "/home");
            }
        } elseif ($nomeSistema == "EMPRESA") {
            $this->params();
            if (isset($this->params["ccodiusua"])) {
                $beneficiario = Beneficiario::where(["ccodiusua = ? and nnumetitu = ?",
                    $this->params["ccodiusua"], Session::getSelecionado()])->toArray();
                $beneficiario       = (count($beneficiario) > 0 ? $beneficiario[0] : []);
                $cartaPortabilidade = Contrato::impressaoCartaPortabilidade($beneficiario->nnumetitu);
                if ($cartaPortabilidade[0]["CDICPTITU"] == "S") {
                    $this->msg->info("A informação solicitada é de responsabilidade da contratante do contrato, favor entrar em contato com a mesma.", Session::getSystemRoute() . "/home");
                }
            }
        } else {
            $this->msg->error("Carta de Portabilidade não configurado contate a operadora.", Session::getSystemRoute() . "/home");
        }

        if (isset($beneficiario) && !empty($beneficiario)) {
            $this->operadora   = Operadora::dados();
            $this->enderecoLog = TipoLogradouro::where(["ccoditlogr = ?", $this->operadora->clogrempr])->toArray()[0];

            if (ConfiguracaoSistema::parametroString("DADOS_ESTAB_CARTA") == "S") {
                $dadosContrato   = Contrato::where(["nnumetitu = ?", $beneficiario->nnumetitu])->toArray()[0];
                $estabelecimento = Estabelecimento::where(["nnumeestab = ?", $dadosContrato->nnumeestab])->toArray()[0];
                $tipoLogradouro  = TipoLogradouro::where(["nnumetlogr = ?", $estabelecimento->nfatutlogr])->toArray()[0];

                $this->nomeOperadora     = $estabelecimento->cnomeestab;
                $this->cnpjOperadora     = $estabelecimento->ccgc_estab;
                $this->enderecoOperadora = $tipoLogradouro->cdesctlogr . " " . $estabelecimento->cendeestab . ", " .
                $estabelecimento->nendnestab . " - " . $estabelecimento->cbairestab . " - " .
                $estabelecimento->ccidaestab . "/" . $estabelecimento->cestaestab .
                " CEP: " . $estabelecimento->ccep_estab;

                $_SESSION["tipoLogradouroPortabilidade"] = $tipoLogradouro->cdesctlogr;
                $_SESSION["enderecoPortabilidade"]       = $estabelecimento->cendeestab;
                $_SESSION["numLogradouroPortabilidade"]  = $estabelecimento->nendnestab;
                $_SESSION["bairroPortabilidade"]         = $estabelecimento->cbairestab;
                $_SESSION["cidadePortabilidade"]         = $estabelecimento->ccidaestab;
                $_SESSION["estadoPortabilidade"]         = $estabelecimento->cestaestab;
                $_SESSION["codAnsPortabilidade"]         = $estabelecimento->nms__estab;
                $_SESSION["sitePortabilidade"]           = $estabelecimento->chomeestab;
                $_SESSION["enderecoFooter"]              = $estabelecimento->cendeestab;
                $_SESSION["numeroFooter"]                = $estabelecimento->nendnestab;
                $_SESSION["telefoneFooter"]              = $estabelecimento->cfoneestab;
                $_SESSION["telefonePortabilidade"]       = $estabelecimento->cfoneestab;
            } else {
                $this->nomeOperadora     = $this->operadora->cnomeempr;
                $this->cnpjOperadora     = $this->operadora->ccgc_empr;
                $this->enderecoOperadora = $this->enderecoLog->cdesctlogr . " " . $this->operadora->cendeempr . ", " .
                $this->operadora->cnumeempr . " - " . $this->operadora->cbairempr . " - " .
                $this->operadora->ccidaempr . "/" . $this->operadora->cestaempr .
                " CEP: " . $this->operadora->ccep_empr;

                $_SESSION["tipoLogradouroPortabilidade"] = $this->enderecoLog->cdesctlogr;
                $_SESSION["enderecoPortabilidade"]       = $this->operadora->cendeempr;
                $_SESSION["numLogradouroPortabilidade"]  = $this->operadora->cnumeempr;
                $_SESSION["bairroPortabilidade"]         = $this->operadora->cbairempr;
                $_SESSION["cidadePortabilidade"]         = $this->operadora->ccidaempr;
                $_SESSION["estadoPortabilidade"]         = $this->operadora->cestaempr;
                $_SESSION["codAnsPortabilidade"]         = ConfiguracaoSistema::dados()->nms__conf;
                $_SESSION["sitePortabilidade"]           = $this->operadora->chomeempr;
                $_SESSION["enderecoFooter"]              = $this->operadora->cendeempr;
                $_SESSION["numeroFooter"]                = $this->operadora->cnumeempr;
                $_SESSION["telefoneFooter"]              = $this->operadora->cfoneempr;
                $_SESSION["telefonePortabilidade"]       = $this->operadora->cfoneempr;
            }

            $_SESSION["nomeOperadoraPortabilidade"] = $this->nomeOperadora;

            $titular = Beneficiario::find($beneficiario->ntituusua);

            if ($titular->ctipousua == "F") {
                $titular = Beneficiario::where(["    hssusua.ntituusua = ?
                                           and hssusua.ctansusua = 'S'
                                           and hssusua.ctipousua not in ('T','F')
                                           and hssusua.csituusua = 'A' ",
                    $beneficiario->ntituusua])->toArray();
                if (count($titular) > 0) {
                    $titular = $titular[0];
                } else {
                    $this->msg->error("Entre em contato com a operadora e informe o dependente responsável na ANS", Session::getSystemRoute() . "/home");
                }
            }

            $familia = Beneficiario::dadosFamilia($beneficiario->nnumeusua, "S");
            foreach ($familia as $key => $benef) {
                $mensalidade                     = Mensalidade::ultima_mensalidade($familia[$key]["ID"]);
                $familia[$key]["DATA_ULTMENSA"]  = $mensalidade["DATA_ULTMENSA"];
                $familia[$key]["VALOR_ULTMENSA"] = $mensalidade["VALOR_ULTMENSA"];

                $carencias[$key]      = Carencia::dadosCarencia($familia[$key]["ID"]);
                $preexistencias[$key] = PreExistencia::dadosPreexistencia($familia[$key]["ID"]);
                $declarouCPT[$key]    = PreExistencia::declarouCPT($familia[$key]["ID"]);

                $plano      = Plano::dadosPlano($benef["ID_PLANO"]);
                $acomodacao = Beneficiario::retorna_Acomodacao_Usuario($benef["ID"]);

                $familia[$key]["REGISTRO_OPERADORA"] = $plano[0]["REGISTRO_OPERADORA"];
                $familia[$key]["NOME_PLANO"]         = $plano[0]["NOME"];
                $familia[$key]["COBERTURA"]          = $plano[0]["COBERTURA"];
                $familia[$key]["ABRANGENCIA"]        = $plano[0]["ABRANGENCIA"];
                $familia[$key]["ACOMODACAO"]         = $acomodacao;
            }

            $this->familia        = $familia;
            $this->carencias      = $carencias;
            $this->preexistencias = $preexistencias;
            $this->declarouCPT    = $declarouCPT;

            $contrato   = Contrato::dadosContrato($familia[0]["ID_CONTRATO"]);
            $plano      = Plano::dadosPlano($benef["ID_PLANO"]); // Beneficiário que fará a portabilidade
            $plano_adap = Beneficiario::planoAdaptadoBenef($familia[0]["ID"]); // Sempre titular
            $acomodacao = Beneficiario::retorna_Acomodacao_Usuario($familia[0]["ID"]);

            $contrato_plano                         = array();
            $contrato_plano["EMPR_RAZAO"]           = $contrato[0]["EMPR_RAZAO"];
            $contrato_plano["DATA_CONTRATO"]        = $contrato[0]["DATA_CONTRATO"];
            $contrato_plano["REGISTRO_OPERADORA"]   = $plano[0]["REGISTRO_OPERADORA"];
            $contrato_plano["NOME"]                 = $plano[0]["NOME"];
            $contrato_plano["COBERTURA"]            = $plano[0]["COBERTURA"];
            $contrato_plano["NATUREZA"]             = $plano[0]["NATUREZA"];
            $contrato_plano["ABRANGENCIA"]          = $plano[0]["ABRANGENCIA"];
            $contrato_plano["REGULAMENTACAO_PLANO"] = $plano[0]["REGULAMENTACAO_PLANO"];
            $contrato_plano["ADAPTADO_LEI"]         = $plano_adap[0]["ADAPTADO_LEI"];
            $contrato_plano["ACOMODACAO"]           = $acomodacao;

            $this->contrato_plano = $contrato_plano;

            $adimplencia       = Mensalidade::adimplencia($familia[$key]["ID"], 3);
            $this->adimplencia = $adimplencia;

            $db  = DataBase::getInstance();
            $req = $db->prepare("SELECT CCPCACONF CARIMBO, CCPASCONF ASSINATURA FROM HSSCONF");
            $req->execute();
            $result = $req->fetch(\PDO::FETCH_ASSOC);

            $this->carimbo = "";
            if ($result["CARIMBO"]) {
                $this->carimbo = '<img src="data:image/jpeg;base64,' . base64_encode((string) $result["CARIMBO"]) . '" alt="Carimbo" height="125" width="200"> ';
            }

            $this->assinatura = "";
            if ($result["ASSINATURA"]) {
                $this->assinatura = '<img src="data:image/jpeg;base64,' . base64_encode((string) $result["ASSINATURA"]) . '" alt="Assinatura" height="125" width="200">';
            }

            $db  = DataBase::getInstance();
            $req = $db->prepare("SELECT CSRCPCONF SETOR_RESPONSAVEL, CCRCPCONF CARGO, CIEMPCONF IMPRIME_EMPRESA FROM FINCONF");
            $req->execute();
            $result = $req->fetch(\PDO::FETCH_ASSOC);

            $this->setor_responsavel = "";
            if ($result["SETOR_RESPONSAVEL"]) {
                $this->setor_responsavel = $result["SETOR_RESPONSAVEL"];
            }

            $this->cargo = "";
            if ($result["CARGO"]) {
                $this->cargo = $result["CARGO"];
            }

            $this->imprime_empresa = "";
            if ($result["IMPRIME_EMPRESA"]) {
                $this->imprime_empresa = $result["IMPRIME_EMPRESA"];
            }

            $bd   = new \Oracle();
            $func = new \Funcao();

            if ($_SESSION["sistema"] == "Usuario") {
                $func->insereLogOperacao($bd, $_SESSION["id_usuario"], "Acesso a Relatórios/Minhas Informações - Carta de Portabilidade", "WEB_USUARIO_5_0");
            }

            $request = new \SolusAPI($bd, "apirelatorio");
            $request->setComplement("v1/beneficiario/" . $beneficiario->nnumeusua . "/cartaportabilidade");
            $request->addParam("ehFamilia", "N");
            $request->setMethod("GET");
            $api = $request->send();

            if ($api["status"] == 200) {
                $this->base64PDF = $api["json"]->mensagem;
            }

        } else {
            if ($nomeSistema == "EMPRESA") {
                $this->msg->error("Beneficiário não encontrado no sistema, contate a operadora ou não pertence a este contrato.", Session::getSystemRoute() . "/cartaPortabilidade");
            } else {
                $this->msg->error("Beneficiário não encontrado no sistema, contate a operadora.", Session::getSystemRoute() . "/home");
            }
        }

    }

    /**
     * Método GET para view da Consulta Autorização
     *
     * @return void
     *
     */

    public function consultaAut()
    {
        $operadora           = '';
        $this->tipoOperadora = ConfiguracaoSistema::dados()->ctopeconf;
        $operadora           = Operadora::dados()->capelempr;

        if ($this->tipoOperadora == 'C') {
            switch ($operadora) {
                case 'unimedJiParana':$this->mascara = '0.999.999999999999.9';
                    break;
                case 'unimedCuiaba':$this->mascara = '0.999.999999999999.9';
                    break;
                default:$this->mascara = '999.999999999999.9';
                    break;
            }
        } else {
            switch ($operadora) {
                case 'saudemed':$this->mascara = '9999999999999999999';
                    break;
                case 'casf':$this->mascara = '9999.9999.9999.9999';
                    break;
                case 'nossaSaude':$this->mascara = '999999.99';
                    break;
                case 'santaCasaMontesClaros':$this->mascara = '999.99999-99';
                    break;
                case 'evangelicosaude':$this->mascara = '999.99999.99';
                    break;
                case 'ami':$this->mascara = '999999-9999';
                    break;
                default:$this->mascara = ConfiguracaoSistema::dados()->cmusuconf;
                    break;
            }
        }
    }
    /**
     * Método Post para view da Consulta Autorização
     *
     * @return void
     *
     */

    public function carregaGuia()
    {

        $retornoTela = function (&$msg) {
            if (isset($msg['erro'])) {
                $msg['erro'] .= "\nPor favor entre em contato com a operadora.";
                $retorno = array('ERRO' => $msg['erro']);
            } else {
                $retorno = $msg['dados'];
            }
            echo json_encode($retorno, JSON_UNESCAPED_UNICODE);

            exit;
        };

        $this->layout = false;
        header("Content-Type: application/json; charset=utf-8");

        $params = $this->params();
        $msg    = array();

        $guia = isset($params['guia']) ? $params['guia'] : '';

        $codigoBeneficiario = $params['carteira'];
        $carteira           = trim(str_replace('.', '', $params['carteira']));

        if (($_SESSION['codigo_unimed'] != '') && (strlen($carteira) == 17)) {
            $codigoBeneficiario = trim(substr($codigoBeneficiario, 2, strlen($codigoBeneficiario)));
            $carteira           = trim(substr($carteira, 1, strlen($carteira)));
        }

        $beneficiario = Beneficiario::where(
            ["(ccodiusua = ? or ccodiusua = ?)and csituusua = 'A'", $carteira, $codigoBeneficiario]
        )->toArray();
        $beneficiario = (!empty($beneficiario[0])) ? $beneficiario[0] : '';

        if (empty($beneficiario)) {
            $msg['erro'] =
                'O número da carteira informado não foi encontrado no sistema.';
            $retornoTela($msg);
        }

        $guia = Guia::find($guia);
        if (empty($guia)) {
            $msg['erro'] =
                'O número guia informada não foi encontrado no sistema.';
            $retornoTela($msg);
        }

        $benefGuia = ((count($guia->nnumeusua) > 0) ? $guia->nnumeusua : '');

        if ($benefGuia != $beneficiario->nnumeusua) {
            $msg['erro'] =
                'Esta guia pertence a outro beneficiário.';
            $retornoTela($msg);
        }

        $listaGuiaItens = Guia::itens([
            "guiaId" => $guia->nnumeguia,
        ]);

        $guiaId           = $guia->nnumeguia;
        $guiaEmissao      = $guia->demisguia;
        $beneficiarioNome = explode(" ", $beneficiario->cnomeusua)[0] . " *********";
        $guiaStatus       = $this->statusGuia($guia->nnumeguia);

        if (in_array($guia->cstatguia, array('1', 'C'))) {
            $guiaStatus .= ' (Autorizado)';
        }

        $msg['dados'] = array(
            "guiaId"           => $guiaId,
            "guiaStatus"       => $guiaStatus,
            "guiaDataEmissao"  => $guiaEmissao,
            "beneficiarioNome" => $beneficiarioNome,
            "guiaItens"        => $listaGuiaItens,
        );

        $retornoTela($msg);

    }

    /**
     * Método para verificar se o beneficiario precisa atualizar o endereco
     *
     * @return array
     *
     */
    public function atualizacao_endereco()
    {
        $this->layout      = false;
        $this->v_nnumeusua = Session::getIdUsuarioLogado();
        $this->action      = '../usuario/alteraEnderecoTitular.php?idSessao=' . Session::getIdSessao();

        if (ConfiguracaoSistema::parametroString("ENDE_ATT_WEB") == 'S') {
            $beneficiario = Beneficiario::retorna_Atualiza_Endereco($this->v_nnumeusua);
            if (count($beneficiario) > 0) {
                $this->beneficiario = $beneficiario[0];

                if ($this->beneficiario['DATA_fim'] < 0) {
                    $this->_flag = 'S';
                }
//Obrigatório
                elseif ($this->beneficiario['DATA_90'] < 0) {
                    $this->_flag = 'O';
                }
//Opcional
                else {
                    $this->_flag = 'N';
                }
//Não mostrar
            }
        }
    }

    /**
     * Método para verificar os atendimento
     *
     * @return array
     *
     */
    public function avalia_atendimento()
    {
        $this->guias = Guia::where(["hssguia.nnumeusua = ?
                and cstatguia is null
                                and demisguia >= sysdate - 180", Session::getIdUsuarioLogado()])
            ->innerJoin(new Prestador, "finpres.nnumepres", new Guia, "hssguia.nnumepres")
            ->toArray();
    }

    /**
     * Método para realizar a listagem
     *
     * @return array
     *
     */
    public function avalia_atendimento_list()
    {
        $this->layout = false;
        $this->avalia_atendimento();
        $this->formulario_prestador();

        foreach ($this->guias as $v_dados) {

            $resposta    = RespostaUsuarioGuia::where(["nnumeguia = ?", $v_dados->nnumeguia])->count();
            $total_pergu = PerguntasFormulario::where(["hsspergu.nnumefpesq = ? ", $this->formulario->nnumefpesq])->count();

            $color = ($resposta == $total_pergu) ? '#26e635' : (($resposta == 0) ? '#ce0000' : '#fbff00');

            echo '<input style="border-left: 4px solid ' . $color . ';" value="' . $v_dados->nnumeguia . '#' . $v_dados->finpres_cnomepres . '#' . $v_dados->demisguia . '#' . $v_dados->nnumeguia . '"/>';
        }
        exit();
    }

    /**
     * Método para carregar o formulario
     *
     * @return array
     *
     */
    public function formulario_prestador()
    {
        $this->layout      = false;
        $this->v_nnumeguia = (isset($_POST['nnumeguia'])) ? $_POST['nnumeguia'] : 0;

        $formularios = Formulario::where(["hssfpesq.cstatfpesq = 'A'", null])
            ->toArray();

        foreach ($formularios as $this->formulario) {}

        $formPerguntas = PerguntasFormulario::where(["hsspergu.nnumefpesq = ?
                                                and hsspergu.nnumepergu not in (select nnumepergu
                                                                                  from hsspguia
                                                                                 where nnumeguia = ?)", $this->formulario->nnumefpesq, $this->v_nnumeguia])
            ->toArray();
        if (sizeof($formPerguntas) > 0) {
            $this->formPerguntas = $formPerguntas;
        }

    }

    /**
     * Método para gravar a resposta do usuario
     *
     * @return array
     *
     */
    public function grava_formulario_prestador()
    {

        $this->formulario_prestador();
        foreach ($this->formPerguntas as $pergunta) {
            if (isset($_POST['id_resposta' . $pergunta->nnumepergu]) || isset($_POST['observacao' . $pergunta->nnumepergu])) {
                $respostaUsua             = new RespostaUsuarioGuia();
                $respostaUsua->nnumeguia  = $this->v_nnumeguia;
                $respostaUsua->nnumepergu = $pergunta->nnumepergu;
                $respostaUsua->nnumerespo = (isset($_POST['id_resposta' . $pergunta->nnumepergu])) ? $_POST['id_resposta' . $pergunta->nnumepergu] : '';
                $respostaUsua->ddatapguia = date('d/m/Y H:i:s');
                $respostaUsua->ctextpguia = (isset($_POST['observacao' . $pergunta->nnumepergu])) ? $_POST['observacao' . $pergunta->nnumepergu] : '';
                $respostaUsua->save();
            }
        }

        $bd   = new \Oracle();
        $func = new \Funcao();

        if ($_SESSION['sistema'] == 'Usuario') {
            $func->insereLogOperacao($bd, $_SESSION['id_usuario'], 'Acesso a Relatórios/Minhas Informações/ Avaliação de Atendimento - Enviar', 'WEB_USUARIO_5_0');
        }

        echo 'Formulário respondido com sucesso!';
        exit();
    }

    /**
     * Método GET para consulta de valores de coparticipação
     * do procedimento por prestador
     *
     * @return void
     *
     */

    public function getConsultaCopartPrest()
    {
        $this->isMobile = false;
        $this->params();
        $this->estados =
        TabelaDominio::where(["ctipodomin = 'ESTADOS_UF'"])
            ->order("nordedomin")
            ->toArray();
        if (Session::getSession('isMobile') == 'S') {
            $this->navigation = false;
            $this->footer     = false;
            $this->isMobile   = true;
        }

    }

    /**
     * Método POST para consulta de valores de coparticipação
     * do procedimento por prestador
     *
     * @return Json
     *
     */

    public function consultaCopartPrest()
    {
        $formata      = new \Formata();
        $this->layout = false;
        $this->params();
        $arr            = array();
        $arr['erro']    = '';
        $arr['sucesso'] = '';

        $usuario  = Session::getIdUsuarioLogado();
        $titu     = Beneficiario::find($usuario);
        $contrato = Contrato::find($titu->nnumetitu);
        if (!empty($this->params['ccodipmed'])) {
            $procedimento = Procedimento::find($this->params['ccodipmed']);
            if (!empty($procedimento)) {
                $array = array('nnumeusua' => $usuario,
                    'ccodiusua'                => $this->params['ccodipmed'],
                    'natureza'                 => $this->params['natureza'],
                    'regime'                   => $this->params['regime'],
                    'estadoPrestador'          => isset($this->params['estadoPrestador']) ? $this->params['estadoPrestador'] : '',
                    'cidadePrestador'          => isset($this->params['cidadePrestador']) ? $this->params['cidadePrestador'] : '',
                    'congenere'                => $contrato->nnumeconge,
                    'estado'                   => $contrato->cestatitu,
                );
                $cobertura = Beneficiario::retornaCobertura($array);
                if ($cobertura > 0) {
                    $prestadores = Beneficiario::listaPrestadoresExecutantes($array);
                    if (!empty($prestadores)) {
                        if ($this->params['natureza'] == 'A') {
                            $Pnat = 'Ambulatorial';
                        } else {
                            $Pnat = 'Internação';
                        }

                        if ($this->params['regime'] == 'E') {
                            $Preg = 'Eletivo';
                        } else {
                            $Preg = 'Urgente';
                        }

                        $msg_atend = "Simulação de coparticipação\n" .
                        "Beneficiário(a) " . $titu->cnomeusua . " - código " . $titu->ccodiusua . "\n" .
                        "Procedimento: " . $this->params['ccodipmed'] . " - " . $procedimento->cnomepmed . "\n" .
                            "Natureza : " . $Pnat . "\n" .
                            "Regime : " . $Preg . "\n \n";
                        "Prestadores : ";

                        $vJsonPrestador = array();
                        foreach ($prestadores as $key => $value) {
                            $prestador = $value['NNUMEPRES'];

                            $array_honor = array('nnumeusua' => $usuario,
                                'ccodipmed'                      => $this->params['ccodipmed'],
                                'natureza'                       => $this->params['natureza'],
                                'nnumepres'                      => $prestador,
                            );

                            $valor_copart = Beneficiario::retornaHonorarioPrestador($array_honor)[0];
                            $copart       = 0;

                            if ($valor_copart['VALOR_FIXO'] > 0) {
                                $copart = $valor_copart['VALOR_FIXO'];
                            } else {
                                $copart = $valor_copart['VALOR_COPART'];
                            }

                            if ($copart > 0) {
                                $endePrestador = EnderecosPrestador::where(['nnumepres = ?', $prestador])->toArray()[0];
                                if (!empty($endePrestador->nnumetlogr)) {
                                    $logradouro                         = TipoLogradouro::find($endePrestador->nnumetlogr);
                                    $vJsonPrestador[$key]['LOGRADOURO'] = $logradouro->cdesctlogr;
                                } else {
                                    $vJsonPrestador[$key]['LOGRADOURO'] = '';
                                }

                                $vJsonPrestador[$key]['FANTASIA'] = $value['FANTASIA'];
                                $vJsonPrestador[$key]['RAZAO']    = $value['RAZAO'];
                                $vJsonPrestador[$key]['ID']       = $prestador;
                                $vJsonPrestador[$key]['ENDERECO'] = $endePrestador->cendeepres;
                                $vJsonPrestador[$key]['BAIRRO']   = $endePrestador->cbairepres;
                                $vJsonPrestador[$key]['CIDADE']   = $endePrestador->ccidaepres;
                                $vJsonPrestador[$key]['UF']       = $endePrestador->cestaepres;
                                $vJsonPrestador[$key]['FONE']     = $endePrestador->cfoneepres;
                                $vJsonPrestador[$key]['COPART']   = $formata->formataNumero($copart);

                                if (strlen($msg_atend) <= 3500) {
                                    $msg_atend .= $value['RAZAO'] . " - valor: " . $vJsonPrestador[$key]['COPART'] . "\n";
                                }

                            }
                        }
                        $arr['sucesso'] = $vJsonPrestador;
                        /*Gera protocolo*/
                        $atendimento             = new Atendimento();
                        $atendimento->ddataatend = Data::dataAtual('DD/MM/YYYY HH24:MI:SS');

                        $atendimento->cprotatend = Atendimento::numProtRN395();
                        $atendimento->cassuatend = $msg_atend;
                        $atendimento->nnumeusua  = $titu->nnumeusua;
                        $vParametroCLASS_CCOPART = Atendimento::centralClassificacaoPadrao($pTipoClassificacao = 'CO');
                        $atendimento->nnumeclate = $vParametroCLASS_CCOPART['idClassificacao'];
                        $atendimento->ncobrclate = $vParametroCLASS_CCOPART['idSubclassificacao'];
                        $atendimento->ddeslatend = Data::dataAtual('DD/MM/YYYY HH24:MI:SS');
                        $atendimento->save();
                    }
                } else {
                    $arr['erro'] = 'Não possui cobertura para o procedimento - ' . $this->params['ccodipmed'] . ' !';
                }

            } else {
                $arr['erro'] = 'Procedimento não encontrado!';
            }

        } else {
            $arr['erro'] = 'Informe o código do procedimento!';
        }

        echo json_encode($arr, JSON_UNESCAPED_UNICODE);
        die;
    }

    public function getCidade()
    {
        header("Content-Type: application/json; charset=utf-8");
        $vRetorno     = array();
        $this->layout = false;
        $this->params();

        if (isset($this->params['estado'])) {
            $vCidades =
            Cidade::Where(['cestacidad = ?', $this->params['estado']])
                ->order("cnomecidad")
                ->toArray();

            foreach ($vCidades as $vCidade) {
                $dados               = [];
                $dados['nnumecidad'] = $vCidade->nnumecidad;
                $dados['cnomecidad'] = $vCidade->cnomecidad;
                array_push($vRetorno, $dados);
            }
        }

        echo json_encode($vRetorno, JSON_UNESCAPED_UNICODE);
    }

    public function GetDadosBeneficiario()
    {
        header("Content-Type: application/json; charset=utf-8");
        $vRetorno     = array();
        $this->layout = false;
        $this->params();

        $vBeneficiario         = Beneficiario::find($this->params['nnumeusua']);
        $vRetorno['c_cpfusua'] = $vBeneficiario->c_cpfusua;

        echo json_encode($vRetorno, JSON_UNESCAPED_UNICODE);
        exit();

    }

    /**
     * Método de parametros das requisições $_GET e $_POST
     *
     * @return array
     *
     */

    private function params()
    {
        $this->params = array_filter(array('nnumeusua' => (isset($_POST['nnumeusua']) ? $_POST['nnumeusua'] :
            (isset($_GET['nnumeusua']) ? $_GET['nnumeusua'] : '')),
            'nnumetitu'                                    => (isset($_POST['nnumetitu']) ? $_POST['nnumetitu'] :
                (isset($_GET['nnumetitu']) ? $_GET['nnumetitu'] : '')),
            'ccodiusua'                                    => (isset($_POST['ccodiusua']) ? $_POST['ccodiusua'] :
                (isset($_GET['ccodiusua']) ? $_GET['ccodiusua'] : '')),
            'nome_usua'                                    => ((isset($_POST['nome_usua']) && $_POST['nome_usua'] != '') ?
                strtoupper("%" . $_POST['nome_usua'] . "%") :
                ((isset($_GET['nome_usua']) && $_GET['nome_usua'] != '') ?
                    strtoupper("%" . $_GET['nome_usua'] . "%") : '')),
            'ccartusua'                                    => (isset($_POST['ccartusua']) ? $_POST['ccartusua'] :
                (isset($_GET['ccartusua']) ? $_GET['ccartusua'] : '')),
            'c_cpfusua'                                    => (isset($_POST['c_cpfusua']) ?
                preg_replace("/[^0-9]/", "", $_POST['c_cpfusua']) :
                (isset($_GET['c_cpfusua']) ?
                    preg_replace("/[^0-9]/", "", $_GET['c_cpfusua']) : '')),
            'dnascusua'                                    => (isset($_POST['dnascusua']) ? $_POST['dnascusua'] :
                (isset($_GET['dnascusua']) ? $_GET['dnascusua'] : '')),
            'dinclusua'                                    => (isset($_POST['dinclusua']) ? $_POST['dinclusua'] :
                (isset($_GET['dinclusua']) ? $_GET['dinclusua'] : '')),
            'cchapusua'                                    => (isset($_POST['cchapusua']) ? $_POST['cchapusua'] :
                (isset($_GET['cchapusua']) ? $_GET['cchapusua'] : '')),
            'nome_mae_usua'                                => ((isset($_POST['nome_mae_usua']) && $_POST['nome_mae_usua'] != '') ?
                strtoupper("%" . $_POST['nome_mae_usua'] . "%") :
                ((isset($_GET['nome_mae_usua']) && $_GET['nome_mae_usua'] != '') ?
                    strtoupper("%" . $_GET['nome_mae_usua'] . "%") : '')),
            'csituusua'                                    => (isset($_POST['csituusua']) ? $_POST['csituusua'] :
                (isset($_GET['csituusua']) ? $_GET['csituusua'] : '')),
            'qtde'                                         => (isset($_POST['qtde']) ? $_POST['qtde'] :
                (isset($_GET['qtde']) ? $_GET['qtde'] : '')),
            'resposta'                                     => (isset($_POST['resposta']) ? $_POST['resposta'] :
                (isset($_GET['resposta']) ? $_GET['resposta'] : '')),
            'observacao'                                   => (isset($_POST['observacao']) ? $_POST['observacao'] :
                (isset($_GET['observacao']) ? $_GET['observacao'] : '')),
            'ccodiusua'                                    => (isset($_POST['ccodiusua']) ? $_POST['ccodiusua'] :
                (isset($_GET['ccodiusua']) ? $_GET['ccodiusua'] : '')),
            'carteira'                                     => (isset($_POST['carteira']) ? $_POST['carteira'] :
                (isset($_GET['carteira']) ? $_GET['carteira'] : '')),
            'guia'                                         => (isset($_POST['guia']) ? $_POST['guia'] :
                (isset($_GET['guia']) ? $_GET['guia'] : '')),
            'ccodipmed'                                    => (isset($_POST['ccodipmed']) ? $_POST['ccodipmed'] :
                (isset($_GET['ccodipmed']) ? $_GET['ccodipmed'] : '')),
            'natureza'                                     => (isset($_POST['natureza']) ? $_POST['natureza'] :
                (isset($_GET['natureza']) ? $_GET['natureza'] : '')),
            'regime'                                       => (isset($_POST['regime']) ? $_POST['regime'] :
                (isset($_GET['regime']) ? $_GET['regime'] : '')),
            'estado'                                       => (isset($_POST['estado']) ? $_POST['estado'] :
                (isset($_GET['estado']) ? $_GET['estado'] : '')),
            'estadoPrestador'                              => (isset($_POST['estadoPrestador']) ? $_POST['estadoPrestador'] :
                (isset($_GET['estadoPrestador']) ? $_GET['estadoPrestador'] : '')),
            'cidadePrestador'                              => (isset($_POST['cidadePrestador']) ? $_POST['cidadePrestador'] :
                (isset($_GET['cidadePrestador']) ? $_GET['cidadePrestador'] : '')),

        ));
        return $this->params;
    }

    public function reativaBeneficiario()
    {

        $nome      = (isset($_POST['nameBeneficiario']) ? $_POST['nameBeneficiario'] : '');
        $matricula = (isset($_POST['matriculaBeneficiario']) ? $_POST['matriculaBeneficiario'] : '');
        $cpf       = (isset($_POST['cpfBeneficiario']) ? $_POST['cpfBeneficiario'] : '');

        $db  = DataBase::getInstance();
        $req = $db->prepare("SELECT NNUMEMREAT, CDESCMREAT FROM hssmreat WHERE cwebemreat = 'S'");
        $req->execute();
        $this->motivosReativacao = $req->fetchAll();

        $this->dados = Beneficiario::listaBenefCanc(strtoupper($nome), $matricula, $cpf);
    }

    public function entrevistaQualificada()
    {
        $v_nome_benef = '';
        $v_matr_benef = '';

        if (isset($_POST['nomeBeneficiario'])) {

            $v_nome_benef = $_POST['nomeBeneficiario'];
            $v_matr_benef = $_POST['matriculaBeneficiario'];

            $f_nome_benef = '';
            if ($v_nome_benef !== '') {
                $f_nome_benef = "  and cnomeatcad like '" . $v_nome_benef . "%' ";

            }

            $f_matr_benef = '';
            if ($v_matr_benef !== '') {
                $f_matr_benef = "  and cchapatcad = '" . $v_matr_benef . "'";
            }

            $v_result = array();
            $v_result = $beneficiario = AtualizacaoCadastralBenef::where(["nnumetitu = ? and coperatcad = 'I' and nnumeusua not in (select hssusua.nnumeusua from hssusua where hssusua.nnumeusua = hssatcad.nnumeusua)" .
                $f_matr_benef . $f_nome_benef,
                Session::getSelecionado()])
                ->order("hssatcad.cnomeatcad")
                ->toArray();

            $this->dados = $v_result;

            $this->classAgend = new Agendamento();
            $this->classData  = new Data();
            $this->classAtCad = new AtualizacaoCadastralBenef();

        }

        $this->v_nome_def = $v_nome_benef;
        $this->v_matr_def = $v_matr_benef;
    }

    public function insertBenef()
    {
        $this->layout         = false;
        $cod_benef            = (isset($_POST['cod']) ? $_POST['cod'] : '');
        $id_motivo_reativacao = (isset($_POST['motivoId']) ? $_POST['motivoId'] : '');
        $json                 = [];

        if ($cod_benef != '') {
            $callout = Beneficiario::insertBeneficiario($cod_benef, $id_motivo_reativacao);
            if ($callout) {
                $json['return'] = $callout;
            } else {
                $json['return'] = false;
            }
        } else {
            $json['return'] = false;
        }
        echo json_encode($json);
        exit();
    }

    public function listProfiles()
    {
        $request = (isset($_POST['request_uri'])) ? $_POST['request_uri'] : '';

        $this->layout          = false;
        $this->web3            = true;
        $this->action_redirect = $request;
    }
    public function ProtocolosReembolso()
    {}

    public function retornaProtocolos()
    {
        $this->layout = false;
        $this->Dados  = Beneficiario::retornaProtocolosReembolso(
            $_POST["v_nome"],
            $_POST["v_datai"],
            $_POST["v_dataf"],
            $_POST["v_status"],
            $_POST["v_apenas_web"] == "true"
        );
    }

    public function imprimirProtocolo()
    {
        $this->layout = false;
        $this->pdf    = new \PDFSolus();
        $this->dados  = Beneficiario::imprimeProtocolo($_POST["v_protocolo"]);
    }

    public function solicitaProtocolos()
    {

        $bd   = new \Oracle();
        $func = new \Funcao();

        if ($_SESSION['sistema'] == 'Usuario') {
            $func->insereLogOperacao($bd, $_SESSION['id_usuario'], 'Acesso a Movimentação/Solicitação de Protocolo de Reembolso - Solicitar Protocolo', 'WEB_USUARIO_5_0');
        }

        $this->vFormaPagamentoReembolso = FormaPagamentoReembolso::dadosPagamentoReembolso();
        $this->vTipoContaBancaria       = $func->carregaArrayDominio($bd, 'TIPO_CONTA_BANCARIA', 'N', '');

        $this->usuario = false;

        if ($_SESSION['sistema'] == 'Usuario') {

            $this->numeroUsuario = $_SESSION['id_usuario'];
            $beneficiario        = Beneficiario::where(["nnumeusua = ? ",
                $this->numeroUsuario])->toArray();

            $this->cpf         = $beneficiario[0]->c_cpfusua;
            $this->nomeUsuario = $_SESSION['logado'];
            $this->local       = $_SESSION['sistema'];

            $this->emailUsuario = Beneficiario::emailUsuario($beneficiario[0]->nnumeusua,
                $beneficiario[0]->nnumetitu
            );
            $this->usuario     = true;
            $this->urlCadastro = "../usuario/cadastro.php?idSessao=" . $_SESSION['idSessao'];
        } else {
            $this->urlCadastro = "../empresa/cadastro.php?idSessao=" . $_SESSION['idSessao'];
        }

        $this->liConcordo = ConfiguracaoSistema::parametroString("CONCORDO_REEMBOLSO");
        $this->dataAtual  = date('d/m/Y');
        $this->banco      = Bank::carregaBancos();
        $result           = [];
        $result['PROC']   = '';
        $result['MATM']   = '';
        $result['TAXA']   = '';
        $result['OPME']   = '';
        $erro             = '';

        if (count($_POST) > 1) {

            $cpf = str_replace(".", "", $_POST['cpfBenef']);
            $cpf = str_replace("-", "", $cpf);

            // previsão de pagamento
            $dias     = date('d/m/Y', $this->dataAtual + strtotime('+' . ConfiguracaoSistema::parametroString("VENCIMENTO_REEMBOLSO") . ' days'));
            $previsao = (ConfiguracaoSistema::parametroString("VENCIMENTO_REEMBOLSO") > 0) ? $dias : date('d/m/Y', $this->dataAtual + strtotime(' + 30 days'));

            $v_Prestador = ConfiguracaoSistema::parametroString("C_PREREEM_PRES");

            $campo                    = [];
            $campo['beneficiario']    = $_POST['numeroBeneficiario'];
            $campo['pg_nominal']      = $_POST['pagamento_benef'];
            $campo['pg_nao_nominal']  = (isset($_POST['pagamento_nao_nominal'])) ? $_POST['pagamento_nao_nominal'] : '';
            $campo['reembolso']       = $_POST['dataReembolso'];
            $campo['atendimento']     = $_POST['dataAtendimento'];
            $campo['recibo']          = $_POST['dataRecibo'];
            $campo['cpfBenef']        = $cpf;
            $campo['banco']           = $_POST['banco'];
            $campo['agencia']         = $_POST['agencia'];
            $campo['conta']           = $_POST['conta'];
            $campo['localRealizacao'] = $_POST['localRealizacao'];
            $campo['prestador']       = $v_Prestador;
            $campo['formaPagamento']  = $_POST['forma_pagamento'];
            $campo['justificativa']   = $_POST['justificativa'];
            $campo['previsaoPg']      = $previsao;
            $campo['modalidadeConta'] = $_POST['modalidadeConta'];

            $campo["tipoChavePIX"]      = $_POST["tipoChavePIX"] ?? "";
            $campo["chavePIX"]          = $_POST["chavePIX"] ?? "";
            $campo["cidadeAtendimento"] = $_POST["cidadeAtendimento"] ?? "";
            $campo["cnpjCorrentista"]   = $_POST["cnpjCorrentista"] ?? "";
            $campo["referenciaRecibo"]  = $_POST["referenciaRecibo"] ?? "";

            $Protocolo = Beneficiario::solicitaProtocolo($campo);

            if ($Protocolo['ERROR'] == 0) {

                //Adicionar anexos
                if (isset($_POST['quant_anexo'])) {

                    $numAnexo = $_POST['quant_anexo'] + 1;
                    $errors   = "";
                    for ($i = 0; $i < $numAnexo; $i++) {
                        if ($_FILES['anexo' . $i]['tmp_name'] != '') {

                            if ($_FILES['anexo' . $i]['size'] <= 4000000) {

                                if (ConfiguracaoSistema::parametroString("ANEXOS") == 'B') {

                                    $anexo     = $_FILES['anexo' . $i];
                                    $img       = new \Imagem();
                                    $bd        = new \Oracle();
                                    $idArquivo = $img->insereArquivo($bd, $anexo, '', 'HSSPREEM', '', 'B');
                                    Beneficiario::insertAnexoDb($idArquivo, $Protocolo['PROXIMO']);

                                    $fp                      = fopen($anexo['tmp_name'], 'rb');
                                    $arquimagem              = new ImagemAnexo;
                                    $arquimagem->nnumearqui  = $idArquivo;
                                    $arquimagem->cimagimagem = $fp;

                                    $arquimagem->save();

                                } else {
                                    $nomeAnexo = $Protocolo['PROXIMO'] . '_' . $_FILES['anexo' . $i]['name'];
                                    $dir       = ConfiguracaoSistema::parametroString('CDPRECONF', 'HSSCONF');

                                    if (!file_exists($dir)) {
                                        $dir = '../' . $dir;
                                        $dir = str_replace("//", "/", $dir);
                                    }

                                    $dir  = $dir . DIRECTORY_SEPARATOR . date("Y") . DIRECTORY_SEPARATOR;
                                    $size = $_FILES['anexo' . $i]['size'];

                                    if (file_exists($dir)) {
                                        try {
                                            move_uploaded_file($_FILES['anexo' . $i]['tmp_name'], $dir . $nomeAnexo);
                                        } catch (\PDOException $e) {
                                            $msg = new FlashMessages();
                                            $msg->error($e->getMessage());
                                        }
                                    } else {
                                        mkdir($dir);

                                        if (file_exists($dir)) {
                                            move_uploaded_file($_FILES['anexo' . $i]['tmp_name'], $dir . $nomeAnexo);
                                        } else {
                                            $errors .= '<center><h5>Erro ao gravar o anexo ' . $_FILES['anexo' . $i]['name'] . ' <i class="fas fa-paperclip"></i> </h5></center><br/>';
                                        }
                                    }

                                    if ($errors == "") {
                                        $anex = Beneficiario::insertAnexo($Protocolo['PROXIMO'], $nomeAnexo, $size);
                                        if ($anex > 0) {
                                            $errors .= '<center><h5>Erro ao inserir o anexo ' . $_FILES['anexo' . $i]['name'] . ' <i class="fas fa-paperclip"></i> </h5></center><br/>';
                                        }
                                    }

                                }
                            } else {
                                $errors .= '<center><h5>Tamanho do anexo ' . $_FILES['anexo' . $i]['name'] . ' ultrapassou o limite máximo de 4 MB <i class="fas fa-times"></i></h5></center><br/>';
                            }

                        }
                    }

                    if ($errors != "") {
                        $this->msg->error($errors);
                    }

                }

                $vValorSolicitadoReembolso = 0;

                // adicionando procedimentos
                if (isset($_POST['quant_procedimento'])) {

                    $numProc = $_POST['quant_procedimento'] + 1;
                    for ($i = 0; $i <= $numProc; $i++) {
                        if (isset($_POST['codProc' . $i]) && !empty($_POST['codProc' . $i])) {

                            $proCodigo = $_POST['codProc' . $i];
                            $proQtde   = $_POST['qtdeProc' . $i];
                            $proReem   = str_replace(".", "", $_POST['vReemProc' . $i]);

                            $vValorSolicitadoReembolso = $vValorSolicitadoReembolso + $proReem;

                            $v_valorProce = Funcao::fun_valor_procedimentor($v_Prestador, $proCodigo);

                            if ($proCodigo != '' && $proQtde != '' && $proReem != '') {
                                $result['PROC'] += Procedimento::insertProcedimento($Protocolo['PROXIMO'], $proCodigo, $proQtde, $v_valorProce, $proReem);
                            } else {
                                $this->msg->error('<center><h5><i class="fas fa-times"></i> Todos os campos do Procedimento são obrigátorios</h5> - ' . $proCodigo . '</h5></center>');
                                $result['PROC']++;
                            }
                        }
                    }
                }

                // adicionando matmed
                if (isset($_POST['quant_matmed'])) {
                    $numMatmed = $_POST['quant_matmed'] + 1;
                    for ($i = 0; $i <= $numMatmed; $i++) {
                        if (isset($_POST['codMatm' . $i]) && !empty($_POST['codMatm' . $i])) {
                            $matCodigo = $_POST['codMatm' . $i];
                            $matQtde   = $_POST['qtdeMatm' . $i];
                            $matReem   = str_replace(".", "", $_POST['vReemMatm' . $i]);

                            $v_produto    = Funcao::fun_id_produto($matCodigo, $v_Prestador, $_POST['dataAtendimento']);
                            $v_valorProdu = Funcao::fun_valor_produto($v_produto, $v_Prestador, $_POST['dataAtendimento']);

                            $vValorSolicitadoReembolso = $vValorSolicitadoReembolso + $matReem;

                            if ($matCodigo != '' && $matQtde != '' && $matReem != '') {
                                $result['MATM'] += MatMedGuia::insertMat_Opme($Protocolo['PROXIMO'], $matCodigo, $matQtde, $v_valorProdu, $matReem, 'M');
                            } else {
                                $this->msg->error('<center><h5><i class="fas fa-times"></i> Todos os campos do Matmed são obrigátorios - ' . $matCodigo . '</h5></center>');
                                $result['MATM']++;
                            }
                        }
                    }
                }

                // adicionando taxa
                if (isset($_POST['quant_taxa'])) {

                    $numTaxa = $_POST['quant_taxa'] + 1;

                    for ($i = 0; $i <= $numTaxa; $i++) {
                        if (isset($_POST['codTaxa' . $i]) && !empty($_POST['codTaxa' . $i])) {
                            $taxCodigo = $_POST['codTaxa' . $i];
                            $taxQtde   = $_POST['qtdeTaxa' . $i];
                            $taxReem   = str_replace(".", "", $_POST['vReemTaxa' . $i]);

                            $v_taxa      = Funcao::fun_retorna_taxa($taxCodigo);
                            $v_valorTaxa = Funcao::fun_valor_taxa($v_taxa, $v_Prestador, $_POST['dataAtendimento']);

                            $vValorSolicitadoReembolso = $vValorSolicitadoReembolso + $taxReem;

                            if ($taxCodigo != '' && $taxQtde != '' && $taxReem != '') {
                                $result['TAXA'] += Taxas::insertTaxas($Protocolo['PROXIMO'], $taxCodigo, $taxQtde, $v_valorTaxa, $taxReem);
                            } else {
                                $this->msg->error('<center><h5><i class="fas fa-times"></i> Todos os campos da Taxa são obrigátorios - ' . $taxCodigo . '</h5></center>');
                                $result['TAXA']++;
                            }
                        }
                    }
                }

                // adicionando opme
                if (isset($_POST['quant_opme'])) {

                    $numOpme = $_POST['quant_opme'] + 1;

                    for ($i = 0; $i <= $numOpme; $i++) {
                        if (isset($_POST['codOpme' . $i]) && !empty($_POST['codOpme' . $i])) {
                            $opmCodigo = $_POST['codOpme' . $i];
                            $opmQtde   = $_POST['qtdeOpme' . $i];
                            $opmReem   = str_replace(".", "", $_POST['vReemOpme' . $i]);

                            $v_produto   = Funcao::fun_id_produto($opmCodigo, $v_Prestador, $_POST['dataAtendimento']);
                            $v_valorOpme = Funcao::fun_valor_produto($v_produto, $v_Prestador, $_POST['dataAtendimento']);

                            $vValorSolicitadoReembolso = $vValorSolicitadoReembolso + $opmReem;

                            if ($opmCodigo != '' && $opmQtde != '' && $opmReem != '') {
                                $result['OPME'] += MatMedGuia::insertMat_Opme($Protocolo['PROXIMO'], $opmCodigo, $opmQtde, $v_valorOpme, $opmReem, 'O');
                            } else {
                                $this->msg->error('<center><h5><i class="fas fa-times"></i> Todos os campos OPME são obrigátorios - ' . $opmCodigo . '</h5></center>');
                                $result['OPME']++;
                            }
                        }
                    }
                }

                $vErro = Beneficiario::atualizaValorSolicitadoReembolso($Protocolo['PROXIMO'], $vValorSolicitadoReembolso);
                if ($vErro != '') {
                    $this->msg->error('<center><h5>' . $vErro . '<i class="fas fa-exclamation-circle"></i></h5></center>');
                } elseif (($result['PROC'] == 0) && ($result['MATM'] == 0) && ($result['TAXA'] == 0) && ($result['OPME'] == 0)) {
                    $this->msg->success('<center><h4>Protocolo de Reembolso enviado com sucesso, Clique para imprimir o protocolo - <a style="cursor:pointer;" onclick="imprimeProtocolo(' . $Protocolo["PROXIMO"] . ')">' . $Protocolo['PROXIMO'] . '</a>&nbsp;<i class="fas fa-print"></i></h4></center>');
                } else {
                    $this->msg->error('<center><h5>Erro ao solicitar o Reembolso! <i class="fas fa-exclamation-circle"></i></h5></center>');
                }

            } else {
                $this->msg->error('<center><h5>Erro ao solicitar o Reembolso! <i class="fas fa-exclamation-circle"></i></h5></center>');
            }

        }
    }
    public function solicitaCodigo()
    {

        $this->layout = false;
        if ($_POST['rota'] == 'PROC') {
            $this->colun = $_POST['colun'];
            $this->desc  = $_POST['desc'];
            $this->item  = $_POST['rota'];
            $param       = $_POST['param'];
            $qtde        = (!empty($_POST['qtde']) ? $_POST['qtde'] : 15);
            $select      = $_POST['select'];
            $this->dados = Procedimento::setProcedimento(strtoupper($param), $qtde, $select);

        } elseif ($_POST['rota'] == 'MATM') {

            $this->item  = $_POST['rota'];
            $this->colun = $_POST['colun'];
            $this->desc  = $_POST['desc'];
            $param       = $_POST['param'];
            $qtde        = (!empty($_POST['qtde']) ? $_POST['qtde'] : 15);
            $select      = $_POST['select'];
            $mat_or_opme = $_POST['mat_or_opme'];
            $this->dados = MatMedGuia::setMatmedOrOpme(strtoupper($param), $qtde, $select, $mat_or_opme);

        } elseif ($_POST['rota'] == 'OPME') {

            $this->item  = $_POST['rota'];
            $this->colun = $_POST['colun'];
            $this->desc  = $_POST['desc'];
            $param       = $_POST['param'];
            $qtde        = (!empty($_POST['qtde']) ? $_POST['qtde'] : 15);
            $select      = $_POST['select'];
            $mat_or_opme = $_POST['mat_or_opme'];
            $this->dados = MatMedGuia::setMatmedOrOpme(strtoupper($param), $qtde, $select, $mat_or_opme);

        } elseif ($_POST['rota'] == 'TAXA') {

            $this->item  = $_POST['rota'];
            $this->colun = $_POST['colun'];
            $this->desc  = $_POST['desc'];
            $param       = $_POST['param'];
            $qtde        = (!empty($_POST['qtde']) ? $_POST['qtde'] : 15);
            $select      = $_POST['select'];
            $this->dados = Taxas::setTaxa(strtoupper($param), $qtde, $select);
        }

    }
    public function solicitaCodigoForm()
    {
        $this->layout      = false;
        $json              = array();
        $this->dadosCodigo = Beneficiario::solicitaCodigo('', '', '', $_POST['cod'], $_POST['c']);
        $json['NOME']      = $this->dadosCodigo[0]['CNOMEPMED'];
        echo json_encode($json);
    }
    public function solicitaBeneficiario()
    {
        $this->layout = false;

        $nome             = $_POST['nome'];
        $qtde             = (!empty($_POST['qtde']) ? $_POST['qtde'] : 10);
        $this->dadosBenef = Beneficiario::solicitaBeneficiario(strtoupper($nome), $qtde);
    }
    public function selecionaNominal()
    {
        $this->layout     = false;
        $json             = array();
        $cod              = $_POST['cod'];
        $this->dadosBenef = Beneficiario::selecionaNominal($cod);

        foreach ($this->dadosBenef as $key => $value) {
            $json[$key]['NNUMEUSUA'] = $value['NNUMEUSUA'];
            $json[$key]['CNOMEUSUA'] = $value['CNOMEUSUA'];
        }
        echo json_encode($json);
    }
    public function solicitaPrestador()
    {
        $this->layout    = false;
        $tipo            = $_POST['tipo'];
        $param           = $_POST['param'];
        $qtde            = (!empty($_POST['qtde']) ? $_POST['qtde'] : 10);
        $this->dadosPres = Prestador::solicitaPrestador(strtoupper($param), $tipo, $qtde);
    }

    public function getRetorna_RelacaoDeGuias()
    {
        $this->layout = false;
        header("Content-Type: application/json; charset=utf-8");
        if (isset($_SESSION['id_usuario'])) {

            Session::setVarsSession();
            Session::setIdSessao($_SESSION['id_usuario']);
            Session::setIdUsuarioLogado($_SESSION['id_usuario']);
            Session::setSistema('Usuario');
            $this->redirect('../usuario/autorizacoes.php?idSessao=' . $_SESSION['idSessao'] . '&IsApp=S');

        } else {
            echo json_encode(array("Erro" => "ID do usuário não informado."), JSON_UNESCAPED_UNICODE);
            exit;
        }

    }

    public function getRetorna_Procedimentos()
    {
        $this->layout = false;
        header("Content-Type: application/json; charset=utf-8");
        if (isset($_SESSION['id_usuario'])) {

            Session::setVarsSession();
            Session::setIdSessao($_SESSION['id_usuario']);
            Session::setIdUsuarioLogado($_SESSION['id_usuario']);
            Session::setSistema('Usuario');
            $this->redirect('../usuario/procedimento.php?idSessao=' . $_SESSION['idSessao'] . '&IsApp=S');

        } else {
            echo json_encode(array("Erro" => "ID do usuário não informado."), JSON_UNESCAPED_UNICODE);
            exit;
        }

    }
    public function selecioneBeneficiario()
    {
        $this->layout = false;
    }
    public function selecioneBeneficiarioRes()
    {
        $this->layout        = false;
        $nome                = (!empty($_POST['nome']) ? $_POST['nome'] : '%');
        $qtde                = (!empty($_POST['qtde']) ? $_POST['qtde'] : 10);
        $this->beneficiarios = Beneficiario::getBeneficiario(strtoupper($nome), $_SESSION['id_contrato'], $qtde);
    }
    public function pagamentoGuia()
    {

        $this->layout      = false;
        $this->idSessao    = $_POST['idSessao'];
        $this->guia        = $_POST['guia'];
        $this->usuario     = $_POST['usuario'];
        $this->valor_total = $_POST['valor_total'];
        $this->tipo        = $_POST['tipo'];
    }

    public function realizarPagamento()
    {

        $this->layout        = false;
        $response['payment'] = false;
        $beneficiario        = Beneficiario::where(["nnumeusua = ?", $_POST['usuario']])->toArray();
        $local               = ConfiguracaoSistema::parametroString("LOCAL_PAGAMENTO_GUIA");
        $json                = [];

        if ($_POST['guia'] != '') {
            $this->guia = str_replace(' ', ',', $_POST['guia']);

            $modalidade = ContasBanc::modalidadePagamento(['id_local' => $local,
                'tipo'                                                    => 'C']);

            $RecebimentoCaixa = Guia::geraDocumentoGuia($this->guia,
                $local,
                $modalidade[0]['NNUMEMRECE']);

            if ($RecebimentoCaixa != '') {

                $validade    = explode('/', $_POST['validade']);
                $validade[0] = trim($validade[0]);
                $validade[1] = trim($validade[1]);

                switch (ConfiguracaoSistema::parametroString("API_CIELO_AMBIENTE")) {
                    case 'T':
                        $type = 'sandbox';
                        break;
                    case 'H':
                        $type = 'homolog';
                        break;
                    case 'P':
                        $type = 'production';
                        break;
                    default:
                        $type = 'sandbox';
                        break;
                }

                $data              = [];
                $data['type']      = $type;
                $data['gateway']   = 'getnet';
                $data['valor']     = str_replace('.', '', $_POST['valor_total']);
                $data['produtoID'] = $RecebimentoCaixa;
                $data['userID']    = $_POST['usuario'];
                $data['userName']  = $beneficiario[0]->cnomeusua;
                $data['provider']  = ConfiguracaoSistema::parametroString("API_PROVIDOR_CARD");
                $data['dadosCard'] = [
                    'cardNumber'       => $_POST['numeroCartao'],
                    'cardholder_name'  => $_POST['nome'],
                    'expiration_month' => $validade[0],
                    'expiration_year'  => substr($validade[1], 2),
                    'security_code'    => $_POST['codigoSeg'],
                ];

                $headers = [
                    'Accept: application/json',
                    'Accept-Encoding: gzip',
                    'clientID:' . ConfiguracaoSistema::parametroString("API_CIELO_LOGIN"),
                    'clientSecret:' . ConfiguracaoSistema::parametroString("API_CIELO_TOKEN"),
                    'RequestId: ' . uniqid(),
                ];

                $curl = curl_init(PAYMENT_API . '/payment/credit');

                curl_setopt($curl, CURLOPT_SSLVERSION, CURL_SSLVERSION_TLSv1_2);
                curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, true);
                curl_setopt($curl, CURLOPT_POST, true);
                curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_SLASHES));
                curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                $headers[] = 'Content-Type: application/json';
                curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
                $json = json_decode(curl_exec($curl));

                if ($json->success == true) {
                    if ($json->data->status == 'APPROVED') {
                        $retornoMensalidade = Guia::baixaMensalidadeGuia($RecebimentoCaixa,
                            str_replace('.', ',', $_POST['valor_total']),
                            $modalidade[0]['NNUMEMRECE'],
                            $json->data->credit->terminal_nsu,
                            'C',
                            $_POST['usuario']);

                        if ($retornoMensalidade > 0) {

                            $response['guia']    = str_replace(',', ' ', $_POST['guia']);
                            $response['payment'] = true;

                            $response['email'] = Beneficiario::emailUsuario(
                                $beneficiario[0]->nnumeusua,
                                $beneficiario[0]->nnumetitu
                            );
                            $_GET['idSessao'] = $_POST['idSessao'];
                            require_once __DIR__ . "/../../../prestador/guiaModTiss.php";
                            $response['caminho'] = $caminho;

                            $mensagem = '<!DOCTYPE HTML>
                              <html lang="pt-BR">
                                <head>
                                  <meta charset="UTF-8">
                                </head>
                                <body>
                                  <p>Prezado <b>' . $beneficiario[0]->cnomeusua . '</b>,</p>
                                  <p>Número da guia: ' . $response['guia'] . '</p>
                                  <p>Valor total a ser pago: ' . $_POST['valor_total'] . '</p>
                                  <p>Url para o pdf: <a href="' . $caminho . '">' . $caminho . '<a></p>
                                </body>
                              </html>';
                            $this->enviaEmail(
                                Beneficiario::emailUsuario(
                                    $beneficiario[0]->nnumeusua,
                                    $beneficiario[0]->nnumetitu),
                                'Comprovante de pagamento',
                                $mensagem,
                                $anexo = '',
                                'HSSPAGA'
                            );

                        }
                    }
                }
            }
            echo json_encode($response);
        }
    }

    public function cartaPortabilidadeLink()
    {

        echo ConfiguracaoWeb::dados()->clinkinter . 'solusweb_5_0/beneficiario/cartaPortabilidade?api=S&sistema=usuario&userID=' . $_GET['userID'];
        exit;

    }
}
