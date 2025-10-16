CREATE OR REPLACE PACKAGE PKG_VARIAVEIS IS

  --
  -- TRIGGER DE USO GERAL
  --

  -- UTILIZAR A PASSAGEM DE PARAMETRO PARA A VARIAVEL ABAIXO
  -- COM MUITO CUIDADO POIS PODERÁ CAUSAR EFEITOS COLATERAIS
  v_executar_trigger        varchar2(1);

  --
  -- TRIGGER DE USO ESPECIFICO
  --

  -- Indica se o sistema deverá registrar log da operacao
  v_executar_trg_log         varchar2(1);
  -- Indica se o sistema deverá registrar parcialmente os log da operacao
  v_executar_trg_log_parcial varchar2(1);

  -- Controle das trigger para integração
  v_executar_trg_integracao varchar2(1);

  -- Controle das tabelas filhas da tabela HSSPESS
  v_executar_trg_hsspess    varchar2(1);

  -- Controle do cadastro de fornecedores FINFORN
  v_executar_trg_finforn    varchar2(1);

  -- Controle do cadastro de prestadores e as tabelas filhas do cadastro,
  -- como especialidade, endereço, faturamento linear, específico, etc...
  v_executar_trg_finpres    varchar2(1);

  -- Controle do cadastro de empresas, locações, etc...
  v_executar_trg_hssempr    varchar2(1);

  -- Controle da tabela de mensalidades, usuario por mensalidade, contas e guias cobradas,
  -- acrescimos de descontos, nota fiscal, etc.
  v_executar_trg_hsspaga    varchar2(1);

  -- Controle das triggers das tabelas de contas médicas, iniciando no lote, conta e itens da conta
  v_executar_trg_hsslote    varchar2(1);

  -- Controle das triggers das tabelas de Guias/Autorizações
  v_executar_trg_hssguia    varchar2(1);

  -- Controle das triggers das tabelas de Contrato e correlatas
  v_executar_trg_hsstitu    varchar2(1);

  -- Controle das triggers das tabelas de Usuarios e ligações
  v_executar_trg_hssusua    varchar2(1);

  -- Controle Patrimonial
  v_executar_trg_patpatr    varchar2(1);

  -- Controle de Notas no Financeiro
  v_executar_trg_finnota    varchar2(1);

  -- Controle de Documentos a pagar e receber no financeiro
  v_executar_trg_findocu    varchar2(1);
  v_Baixando_documento      varchar2(1);
  v_retencao_imposto        varchar2(1);

  -- Controle do Pagamento de Prestadores
  v_executar_trg_finppre    varchar2(1);
  v_executar_trg_fincpre    varchar2(1);

  -- Controle da Movimentacao Bancária e de Caixa
  v_executar_trg_finbanc    varchar2(1);

  -- Controle para inserir operadores com senha já criptografada
  v_executar_trg_segusua         varchar2(1);

  --Controle para criptografar a senha
  v_executar_trg_cripto          varchar2(1);

  -- Popular os pagamentos de prestadores a partir da liberação dos mesmos para visualização na web
  v_executar_trg_lpweb_pgtopres  varchar2(1);

  -- Re-popular o pagamento de prestadores quando houver alguma modificação de valor do mesmo
  v_executar_trg_ppre_pgtopres   varchar2(1);

  -- Variavel criada para indicar ao sistema que esta sendo feito a leitura do arquivo de conferencia da ANS e assim não
  -- criticar os dados da pessoa quando a HSSPESS for atualizada, pois algumas criticas impedem que o processo conclua
  v_executar_trg_confronto       varchar2(1);

  -- Variavel usada nos processos de conversao dos clientes para o Conceito pessoa, determinadas criticas, tratamentos de dados
  -- tais como endereço, email e telefone não poderão ser ativados neste processo, mantendo assim o dado integralmente igual estava
  -- quando nao era utilizado tal conceito.
  v_convertendo_pessoa           varchar2(1);

  -- Controle dos lançamentos contábeis conciliados
  v_executar_trg_ctblanca_conc   varchar2(1);
  v_executar_trg_atualizaSaldo   varchar2(1);
  v_executar_imposto_baixa       varchar2(1);

  debug                          varchar2(1)  := 'N';
  quebra_linha                   varchar2(10) := chr(13) || chr(10);

  -- tela juntar prontuario hospital
  v_junta_prontuario             varchar2(1);

  -- Controle de ambiente colaborativo
  v_ambiente_colaborativo        varchar2(1);

  -- Controle de sincronização de senhas entre beneficiário e operador do sistema
  v_executar_sincronizar         varchar2(1);

  -- Controle de Eventos
  v_executar_trg_fineven    varchar2(1);

  -- Atualiza endereço da pessoa
  v_pessoaAtualizaEndereco  varchar2(1);

  -- Valida código do prestador na atualização da pessoa
  v_pessoa_valida_codprestador varchar2(1);

  -- Valida código do usuário na atualização da pessoa
  v_pessoa_valida_codusuario varchar2(1);

  -- Controle de log da tabela de retroativos de mensalidades
  v_executar_trg_log_hssrretr varchar2(1) := 'S';

  -- Controle de alteração na tabela CTBEVCON
  v_executar_trg_ctbevcon varchar2(1) := 'S';

															  
													

  --Valida inserção de itens na entrada de itens na estitmov ou na estmovim
  --se não executar na tri_valida_estitmov precisa verificar na tri_valida_estmovim

  procedure executar_trg_estitmov (pValor Varchar2);
  function  executar_trg_estitmov return varchar2;
  
   procedure executar_trg_hsspess (pValor Varchar2);
  function  executar_trg_hsspess return varchar2;											   
												 

end PKG_VARIAVEIS;
/