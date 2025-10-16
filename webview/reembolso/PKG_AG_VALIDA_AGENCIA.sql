create or replace package PKG_AG_VALIDA_AGENCIA is
--PKG_VALIDA_AG_CC_BANCO
  procedure valida_DV(p_banco  in number,
                     p_agencia in varchar2,
                     p_conta   in varchar2,
					 p_retorno out varchar2);

  procedure Digitos_AgCC(p_banco   in varchar2,
                         p_qtda    out number,
                         p_qtddva  out number,
                         p_qtdc    out number,
                         p_qtddvc  out number);

  function Banco_do_Brasil(p_agencia in varchar2, p_conta in varchar2) return varchar2;
  function Santander      (p_agencia in varchar2, p_conta in varchar2) return varchar2;
  function Banrisul       (p_agencia in varchar2, p_conta in varchar2) return varchar2;
  function Caixa_Economica(p_agencia in varchar2, p_conta in varchar2) return varchar2;
  function Bradesco       (p_agencia in varchar2, p_conta in varchar2) return varchar2;
  function Itau           (p_agencia in varchar2, p_conta in varchar2) return varchar2;
  function Real_Abn       (p_agencia in varchar2, p_conta in varchar2) return varchar2;
  function HSBC           (p_agencia in varchar2, p_conta in varchar2) return varchar2;
  function CitiBank       (p_agencia in varchar2, p_conta in varchar2) return varchar2;
end PKG_AG_VALIDA_AGENCIA;
/

create or replace package body PKG_AG_VALIDA_AGENCIA is

  v_qtdAgencia number;
  v_qtdConta   number;

  procedure Digitos_AgCC(p_banco   in varchar2,
                         p_qtda    out number,
                         p_qtddva  out number,
                         p_qtdc    out number,
                         p_qtddvc  out number) is
  begin
    if p_banco = 'BB' then
      p_qtda   := 4;
      p_qtddva := 1;
      p_qtdc   := 8;
      p_qtddvc := 1;
    elsif p_banco = 'SD' then
      p_qtda   := 4;
      p_qtddva := 0;
      p_qtdc   := 8;
      p_qtddvc := 1;
    elsif p_banco = 'BS' then
      p_qtda   := 4;
      p_qtddva := 2;
      p_qtdc   := 9;
      p_qtddvc := 1;
    elsif p_banco = 'CE' then
      p_qtda   :=  4;
      p_qtddva :=  0;
      p_qtdc   := 11;
      p_qtddvc :=  1;
    elsif p_banco = 'BR' then
      p_qtda   := 4;
      p_qtddva := 1;
      p_qtdc   := 7;
      p_qtddvc := 1;
    elsif p_banco = 'IT' then
      p_qtda   := 4;
      p_qtddva := 0;
      p_qtdc   := 5;
      p_qtddvc := 1;
    elsif p_banco = 'RE' then
      p_qtda   := 4;
      p_qtddva := 0;
      p_qtdc   := 7;
      p_qtddvc := 1;
    elsif p_banco = 'HS' then
      p_qtda   := 4;
      p_qtddva := 0;
      p_qtdc   := 6;
      p_qtddvc := 1;
    elsif p_banco = 'CB' then
      p_qtda   :=  4;
      p_qtddva :=  0;
      p_qtdc   := 10;
      p_qtddvc :=  1;
    else
      p_qtda   :=  0;
      p_qtddva :=  0;
      p_qtdc   :=  0;
      p_qtddvc :=  0;
    end if;
  end;

  procedure valida_DV(p_banco   in number,
                      p_agencia in varchar2,
                      p_conta   in varchar2,
					   p_retorno out varchar2) is
    cursor cr_layout is
      select cmvalcdba, csitucdba,
             (nvl(ndigacdba, 0) + nvl(ndvagcdba, 0)) agencia,
             (nvl(ndigccdba, 0) + nvl(ndvcocdba, 0)) conta
        from fincdba
       where nnumecdba = p_banco;

    v_retorno    varchar2(600);
    v_layout     fincdba.cmvalcdba%type;
    v_situacao   fincdba.csitucdba%type;
    v_Agencia    varchar2(20);
    v_conta      varchar2(20);
    p_qtda       number;
    p_qtddva     number;
    p_qtdc       number;
    p_qtddvc     number;
	continua     varchar2(1);
	retorno      varchar2(1000);

  begin
	continua := 'S';
	
    if (p_banco > 0 ) and ((length(p_agencia) > 0) or (length(p_conta) > 0)) then
      open cr_layout;
      fetch cr_layout into v_layout, v_situacao, v_qtdAgencia, v_qtdConta;
      if cr_layout%notfound then
		continua := 'N';
        retorno := 'Banco não cadastro no sistema financeiro' || to_char(p_banco);
      elsif v_situacao = 'I' then
        continua := 'N';
        retorno := 'O banco cadastrado está inativo' || to_char(p_banco);
      elsif v_layout is not null then
        Digitos_AgCC(v_layout, p_qtda, p_qtddva, p_qtdc, p_qtddvc);
        v_qtdAgencia := p_qtda + p_qtddva;
        v_qtdConta   := p_qtdc + p_qtddvc;
        v_Agencia    := removecaracteresinvalidos2(p_agencia);
        v_conta      := removecaracteresinvalidos2(p_conta);

        if (v_qtdAgencia = 0) and (v_qtdConta = 0) then
          continua := 'N';
          retorno := 'Banco não parametrizado';
        elsif length(v_agencia) > v_qtdAgencia then
          continua := 'N';
          retorno := 'Quantidade de caracteres da Agencia e DV Agência maior que ' || to_char(v_qtdAgencia);
        elsif length(v_conta) > v_qtdConta then
          continua := 'N';
          retorno := 'Quantidade de caracteres da Conta e DV Conta maior que ' || to_char(v_qtdConta);
        end if;
      end if;
      close cr_layout;
	  
	  if continua = 'N' THEN
		p_retorno := retorno;
	  else

		  v_retorno := '';

		  if v_layout = 'BB' then
			v_retorno := Banco_do_Brasil(v_Agencia, v_conta);

		  elsif v_layout = 'SD' then
			v_retorno := Santander(v_Agencia, v_conta);

		  elsif v_layout = 'BS' then
			v_retorno := Banrisul(v_Agencia, v_conta);

		  elsif v_layout = 'CE' then
			v_retorno := Caixa_Economica(v_Agencia, v_conta);

		  elsif v_layout = 'BR' then
			v_retorno := Bradesco(v_Agencia, v_conta);

		  elsif v_layout = 'IT' then
			v_retorno := Itau(v_Agencia, v_conta);

		  elsif v_layout = 'RE' then
			v_retorno := Real_Abn(v_Agencia, v_conta);

		  elsif v_layout = 'HS' then
			v_retorno := HSBC(v_Agencia, v_conta);

		  elsif v_layout = 'CB' then
			v_retorno := CitiBank(v_Agencia, v_conta);
		  end if;

		  if v_retorno is not null then
		    p_retorno := v_retorno;
		  end if;
		end if;
	end if;
  end valida_DV;

  function Banco_do_Brasil(p_agencia in varchar2,
                           p_conta   in varchar2) return varchar2 as

    v_agencia varchar2( 20);
    v_conta   varchar2( 20);
    v_Retorno varchar2(600);
    v_soma    number;
    v_divAG   number;
    v_divCC   number;

  begin

    if length(p_agencia) < v_qtdAgencia then
      v_Agencia := lpad(p_agencia, v_qtdAgencia,'0');
    else
      v_agencia := p_agencia;
    end if;

    if length(p_conta) < v_qtdConta then
      v_conta := lpad(p_conta, v_qtdConta,'0');
    else
      v_conta := p_conta;
    end if;

    v_Retorno := '';

    --Validação do Dig. Verificador da Agência
    v_soma  := (to_number(substr(v_Agencia,1,1)) * 5) +
               (to_number(substr(v_Agencia,2,1)) * 4) +
               (to_number(substr(v_Agencia,3,1)) * 3) +
               (to_number(substr(v_Agencia,4,1)) * 2) ;

    v_divAG := 11 - (mod(v_soma,11));

    if v_divAG = 10 then
      v_Retorno := owa_util.ite(upper(substr(v_Agencia,5,1)) = 'X', '', 'A##Dígito da Agência Inválido##');

    elsif v_divAG = 11 then
      v_Retorno := owa_util.ite(substr(v_Agencia,5,1) = '0', '', 'A##Dígito da Agência Inválido##');

    else
      v_Retorno := owa_util.ite(substr(v_Agencia,5,1) = to_char(v_divAG), '', 'A##Dígito da Agência Inválido##');

    end if;

    --Validação do DIg. Verificador da Conta
    v_soma  := (to_number(substr(v_conta,1,1)) * 9) +
               (to_number(substr(v_conta,2,1)) * 8) +
               (to_number(substr(v_conta,3,1)) * 7) +
               (to_number(substr(v_conta,4,1)) * 6) +
               (to_number(substr(v_conta,5,1)) * 5) +
               (to_number(substr(v_conta,6,1)) * 4) +
               (to_number(substr(v_conta,7,1)) * 3) +
               (to_number(substr(v_conta,8,1)) * 2) ;

    v_divCC := 11 - (mod(v_soma,11));

    if v_divCC = 10 then
      v_Retorno := v_Retorno || owa_util.ite(upper(substr(v_conta,9,1)) = 'X', '', 'C##Dígito da Conta Inválido##');
    elsif v_divCC = 11 then
      v_Retorno := v_Retorno || owa_util.ite(substr(v_conta,9,1) = '0', '', 'C##Dígito da Conta Inválido##');
    else
      v_Retorno := v_Retorno || owa_util.ite(substr(v_conta,9,1) = to_char(v_divCC), '', 'C##Dígito da Conta Inválido##');
    end if;

    return v_Retorno;

  end Banco_do_Brasil;

  function Santander(p_agencia in varchar2,
                     p_conta   in varchar2) return varchar2 as

    v_agencia varchar2( 20);
    v_conta   varchar2( 20);
    v_fator   varchar2( 40);
    v_Retorno varchar2(600);
    v_soma    number;
    v_diVg    number;

    v_tiposCCSantander varchar2(300) := '01 | 02 | 03 | 05 | 07 | 09 | 13 | 27 | 35 | ' ||
                                        '37 | 43 | 45 | 46 | 48 | 50 | 53 | 60 | 92 | ' ;

  begin
    v_Retorno := '';

    if length(p_agencia) < v_qtdAgencia then
      v_Agencia := rpad(p_agencia, v_qtdAgencia, '0');
    else
      v_Agencia := p_agencia;
    end if;

    if length(p_Conta) < v_qtdConta then
      v_Conta := lpad(p_Conta, v_qtdConta, '0');
    else
      v_Conta := p_conta;
    end if;

    v_fator   := V_Agencia || '00' || V_Conta;

    v_soma  := substr((substr(v_fator, 1,1) * 9),-1) +
               substr((substr(v_fator, 2,1) * 7),-1) +
               substr((substr(v_fator, 3,1) * 3),-1) +
               substr((substr(v_fator, 4,1) * 1),-1) +
               substr((substr(v_fator, 5,1) * 0),-1) +
               substr((substr(v_fator, 6,1) * 0),-1) +
               substr((substr(v_fator, 7,1) * 9),-1) +
               substr((substr(v_fator, 8,1) * 7),-1) +
               substr((substr(v_fator, 9,1) * 1),-1) +
               substr((substr(v_fator,10,1) * 3),-1) +
               substr((substr(v_fator,11,1) * 1),-1) +
               substr((substr(v_fator,12,1) * 9),-1) +
               substr((substr(v_fator,13,1) * 7),-1) +
               substr((substr(v_fator,14,1) * 3),-1) ;

    v_diVg    := owa_util.ite(substr(v_soma, -1) = 0, 0, (10 - (substr(v_soma, -1))) );
    v_Retorno := v_Retorno || owa_util.ite(substr(v_conta,9,1) = to_char(v_diVg), '', 'C##Dígito da Conta Inválido! | ');

    if instr(v_tiposCCSantander, substr(v_Conta,1,2)) = 0 then
      v_Retorno := v_Retorno || 'T##Tipo de conta inválido! |';
    end if;
    return v_Retorno;
  end;

  function Banrisul(p_Agencia in varchar2,
                    p_conta   in varchar2) return varchar2 as

    v_agencia varchar2( 20);
    v_conta   varchar2( 20);
    v_rescont varchar2(  2);
    v_Retorno varchar2(600);
    v_soma    number;
    I         number;
    v_divAG   number;
    v_divAG2  number;
    v_alterou boolean;
    v_divCC   number;

  begin
    v_Retorno := '';

    if length(p_Agencia) < v_qtdAgencia then
      v_Agencia := lpad(p_Agencia, v_qtdAgencia, '0');
    else
      v_Agencia := p_agencia;
    end if;

    if length(p_conta) < v_qtdConta then
      v_conta := lpad(p_conta, v_qtdConta, '0');
    else
      v_conta := p_conta;
    end if;

    --Valida dígito da agencia
    v_soma    := 0;
    v_alterou := false;

    i := 1;
    --Montagem do 1º dígito
    while i <= 4 loop
      v_rescont := (substr(v_Agencia,i,1)) * owa_util.ite((mod(i,2) = 0), 2,1);

      if v_rescont <= 9 then
        v_soma := v_soma + v_rescont;
      else
        v_soma := v_soma + substr(v_rescont,1,1) + substr(v_rescont,2,1);
      end if;
      i := i + 1;
    end loop;
    v_divAG := 10 - (mod(v_soma,10));

    i := 1;
    --Montagem do 2º dígito
    while (i = 1) or (v_alterou) loop
      v_soma := 0;
      i      := 1;
      while i <= 5 loop
        v_soma := v_Soma + substr(v_agencia,i,1) * (7-i);
        i      := i + 1;
      end loop;

      v_divAG2 := (11 - (mod(v_soma,11)));
      if (v_divAG2 = 10) then
        if(v_divAG <> 9)then  --caso o 1º dígito seja diferente de 9, o 2º dígito = 2
          v_divAG2 := 2;
        else                  --Caso o 1º dígito seja 9, mudo ele para 0 e recalculo o 2º dígito
          v_agencia := substr(v_agencia,1,4) || '0' || substr(v_agencia,-1);
          v_divAG   := 0;
          v_alterou := not v_alterou;
        end if;
      else
        v_alterou := false;
      end if;
    end loop;

    v_divAG2 := owa_util.ite(v_divAG2 = 10, 1, v_divAG2); --Caso o 2º dig. seja 10, preciso transformar em 1

    if (v_divAG = 10) or (v_divAG = 0) then
      v_Retorno := owa_util.ite((substr(v_Agencia,5,1)) = '0', '', 'A##1º Dígito da Agência Inválido! | ');
    else
      v_Retorno := owa_util.ite((substr(v_Agencia,5,1)) = v_divAG, '', 'A##1º Dígito da Agência Inválido! | ');
    end if;

    if (v_divAG2 = 11) then
      v_Retorno := v_Retorno || owa_util.ite((substr(v_Agencia,6,1)) = '0', '', 'A##2º Dígito da Agência Inválido! | ');
    else
      v_Retorno := v_Retorno || owa_util.ite((substr(v_Agencia,6,1)) = v_divAG2, '', 'A##2º Dígito da Agência Inválido! | ');
    end if;


    --Valida dígito da conta
    v_soma  := (to_number(substr(v_conta,1,1)) * 3) +
               (to_number(substr(v_conta,2,1)) * 2) +
               (to_number(substr(v_conta,3,1)) * 4) +
               (to_number(substr(v_conta,4,1)) * 7) +
               (to_number(substr(v_conta,5,1)) * 6) +
               (to_number(substr(v_conta,6,1)) * 5) +
               (to_number(substr(v_conta,7,1)) * 4) +
               (to_number(substr(v_conta,8,1)) * 3) +
               (to_number(substr(v_conta,9,1)) * 2) ;

    v_divCC := mod(v_soma,11);

    if v_divCC = 1 then
      v_Retorno := v_Retorno || owa_util.ite(substr(v_conta,10,1) = '6', '', 'C##Dígito da Conta Inválido! |');
    elsif v_divcc = 0 then
      v_Retorno := v_Retorno || owa_util.ite(substr(v_conta,10,1) = '0', '', 'C##Dígito da Conta Inválido! |');
    else
      v_Retorno := v_Retorno || owa_util.ite(substr(v_conta,10,1) = 11 - v_divCC, '', 'C##Dígito da Conta Inválido! |');
    end if;

    return v_Retorno;
  end;

  function Caixa_Economica(p_agencia in varchar2,
                           p_conta   in varchar2) return varchar2 as


    v_agencia varchar2( 20);
    v_Conta   varchar2( 20);
    v_Retorno varchar2(600);
    i         number;
    v_peso    number;
    v_soma    number;
    v_diVg    number;

    v_tiposCCCaixaEcon varchar2(300) := ' 001 |' || --Conta Corrente de Pessoa Física
                                        ' 002 |' || --Conta Simples de Pessoa Física
                                        ' 003 |' || --Conta Corrente de Pessoa Jurídica
                                        ' 006 |' || --Entidades Públicas
                                        ' 007 |' || --Depósitos Instituições Financeiras
                                        ' 013 |' || --Poupança de Pessoa Física
                                        ' 022 |' || --Poupança de Pessoa Jurídica
                                        ' 023 |' || --Conta Caixa Fácil
                                        ' 028 |' || --Poupança de Crédito Imobiliário
                                        ' 032 |' || --Conta Investimento Pessoa Física
                                        ' 034 |' || --Conta Investimento Pessoa Jurídica
                                        ' 037 |' || --Conta Salário
                                        ' 043 |' || --Depósitos Lotéricos
                                        ' 131 |'    /*Poupança Integrada*/ ;

  begin
    v_Retorno := '';
    if instr(v_tiposCCCaixaEcon, substr(v_Conta,1,3)) = 0 then
      v_Retorno := 'T##Tipo de conta inválido!';
    end if;

    if length(p_Agencia) < v_qtdAgencia then
      v_Agencia := lpad(p_Agencia, v_qtdAgencia, '0');
    else
      v_Agencia := p_agencia;
    end if;

    if length(p_conta) < v_qtdConta then
      v_conta := lpad(p_conta, v_qtdConta, '0');
     else
      v_conta := p_conta;
    end if;

    v_Conta := (v_Agencia || v_conta);
    i       := 1;
    v_peso  := 9;
    v_soma  := 0;
    while i <= 15 loop
      v_soma := v_soma + substr(v_conta,i,1) * (v_peso - i);
      if i = 7 then
        v_peso := 17;
      end if;
      i := i + 1;
    end loop;

    v_diVg := mod((v_soma * 10),11);
    if v_diVg = 10 then
      v_Retorno := owa_util.ite(substr(v_conta,-1) = '0', '', 'C##Dígito da Conta Inválido!| ');
    else
      v_Retorno := owa_util.ite(substr(v_conta,-1) = v_diVg, '', 'C##Dígito da Conta Inválido!| ');
    end if;

    return v_Retorno;
  end;

  function Bradesco(p_agencia in varchar2,
                    p_conta   in varchar2) return varchar2 as

    v_soma    number;
    v_divAg   number;
    v_divCC   number;
    v_agencia varchar2( 20);
    v_conta   varchar2( 20);
    v_Retorno varchar2(600);

  begin
    v_retorno := '';

    if length(p_Agencia) < v_qtdAgencia then
      v_Agencia := lpad(p_Agencia, v_qtdAgencia, '0');
    else
      v_Agencia := p_agencia;
    end if;

    if length(p_conta) < v_qtdConta then
      v_conta := lpad(p_conta, v_qtdConta, '0');
    else
      v_conta := p_conta;
    end if;

    --Valida dígito da Agencia
    v_soma  := (to_number(substr(v_Agencia,1,1)) * 5) +
               (to_number(substr(v_Agencia,2,1)) * 4) +
               (to_number(substr(v_Agencia,3,1)) * 3) +
               (to_number(substr(v_Agencia,4,1)) * 2) ;
    v_divAg := 11 - (mod(v_soma,11));
    if v_divAg = 10 then
      v_retorno := owa_util.ite(upper(substr(v_Agencia,5,1)) = 'P', '', 'A##Dígito da Agência Inválido! | ');
    elsif v_divAg = 11 then
      v_retorno := owa_util.ite((substr(v_Agencia,5,1)) = '0', '', 'A##Dígito da Agência Inválido! | ');
    else
      v_retorno := owa_util.ite((substr(v_Agencia,5,1)) = v_divAg, '', 'A##Dígito da Agência Inválido! | ');
    end if;

    --Valida dígito conta
    v_soma  := (to_number(substr(v_conta,1,1)) * 2) +
               (to_number(substr(v_conta,2,1)) * 7) +
               (to_number(substr(v_conta,3,1)) * 6) +
               (to_number(substr(v_conta,4,1)) * 5) +
               (to_number(substr(v_conta,5,1)) * 4) +
               (to_number(substr(v_conta,6,1)) * 3) +
               (to_number(substr(v_conta,7,1)) * 2) ;
    v_divCC := mod(v_soma,11);
    if v_divCC in (0,1) then
      v_retorno := v_retorno ||  owa_util.ite(upper(substr(v_conta,8,1)) in ('P','0'), '', 'C##Dígito da Conta Inválido! |');
    else
      v_retorno := v_retorno ||  owa_util.ite(upper(substr(v_conta,8,1)) = to_char(11-v_divCC), '', 'C##Dígito da Conta Inválido! |');
    end if;

    return v_retorno;

  end;

  function Itau(p_agencia in varchar2,
                p_conta   in varchar2) return varchar2 as

    v_conta   varchar2(40);
    v_rescont varchar2( 2);
    v_soma    number;
    i         number;
    v_divG    number;
    v_Retorno varchar2(600);
  begin
    v_retorno := '';
    v_Conta  := lpad(p_agencia, v_qtdAgencia,'0') || lpad(p_conta, v_qtdConta,'0');

    v_soma   := 0;

    i := 1;
    --Montagem do 1º dígito
    while i <= 9 loop
      v_rescont := (substr(v_Conta,i,1)) * owa_util.ite((mod(i,2) = 0), 1,2);

      if v_rescont <= 9 then
        v_soma := v_soma + v_rescont;
      else
        v_soma := v_soma + substr(v_rescont,1,1) + substr(v_rescont,2,1);
      end if;
      i := i + 1;
    end loop;
    v_diVg := 10 - mod(v_soma,10);
    if v_diVg = 10 then
      v_retorno := owa_util.ite(substr(v_conta,-1) = '0', '', 'C##Dígito da Conta Inválido!| ');
    else
      v_retorno := owa_util.ite(substr(v_conta,-1) = to_char(v_diVg), '', 'C##Dígito da Conta Inválido!| ');
    end if;

    return v_retorno;
  end;

  function Real_Abn(p_agencia in varchar2,
                    p_conta   in varchar2) return varchar2 as

    v_conta  varchar2(40);
    v_soma   number;
    v_diVg   number;
    v_Retorno varchar2(600);
  begin
    v_retorno := '';

    v_Conta   := lpad(p_agencia, v_qtdAgencia,'0') || lpad(p_conta, v_qtdConta, '0');

    v_soma  := (to_number(substr(v_conta, 1,1)) * 8) +
               (to_number(substr(v_conta, 2,1)) * 1) +
               (to_number(substr(v_conta, 3,1)) * 4) +
               (to_number(substr(v_conta, 4,1)) * 7) +
               (to_number(substr(v_conta, 5,1)) * 2) +
               (to_number(substr(v_conta, 6,1)) * 2) +
               (to_number(substr(v_conta, 7,1)) * 5) +
               (to_number(substr(v_conta, 8,1)) * 9) +
               (to_number(substr(v_conta, 9,1)) * 3) +
               (to_number(substr(v_conta,10,1)) * 9) +
               (to_number(substr(v_conta,11,1)) * 5) ;

    v_diVg := 11 - (mod(v_soma,11));

    if v_diVg = 10 then
      v_retorno := owa_util.ite(upper(substr(v_conta,12,1)) = '0', '', 'C##Dígito da Conta Inválido!');
    elsif v_diVg = 11 then
      v_retorno := owa_util.ite(substr(v_conta,12,1) = '1', '', 'C##Dígito da Conta Inválido!');
    else
      v_retorno := owa_util.ite(substr(v_conta,12,1) = to_char(v_diVg), '', 'C##Dígito da Conta Inválido!');
    end if;

    return v_retorno;
  end;

  function HSBC(p_agencia in varchar2,
                p_conta   in varchar2) return varchar2 as

    v_conta  varchar2(40);
    v_soma   number;
    v_diVg   number;
    v_Retorno varchar2(600);
  begin
    v_retorno := '';

    v_Conta   := lpad(p_agencia, v_qtdAgencia, '0') || lpad(p_conta, v_qtdConta, '0');

    v_soma  := (to_number(substr(v_conta, 1,1)) * 8) +
               (to_number(substr(v_conta, 2,1)) * 9) +
               (to_number(substr(v_conta, 3,1)) * 2) +
               (to_number(substr(v_conta, 4,1)) * 3) +
               (to_number(substr(v_conta, 5,1)) * 4) +
               (to_number(substr(v_conta, 6,1)) * 5) +
               (to_number(substr(v_conta, 7,1)) * 6) +
               (to_number(substr(v_conta, 8,1)) * 7) +
               (to_number(substr(v_conta, 9,1)) * 8) +
               (to_number(substr(v_conta,10,1)) * 9) ;

    v_diVg := (mod(v_soma,11));

    if v_diVg = 11 then
      v_retorno := owa_util.ite(substr(v_conta,11,1) = '0', '', 'C##Dígito da Conta Inválido!');
    else
      v_retorno := owa_util.ite(substr(v_conta,11,1) = to_char(v_diVg), '', 'C##Dígito da Conta Inválido!');
    end if;

    return v_retorno;
  end;

  function CitiBank(p_agencia in varchar2,
                    p_conta   in varchar2) return varchar2 as

    v_agencia varchar2(20);
    v_conta   varchar2(20);
    v_soma    number;
    i         number;
    v_diVg    number;
    v_Retorno varchar2(600);
  begin
    v_retorno := '';

    v_agencia := lpad(p_agencia, v_qtdAgencia, '0');
    v_Conta   := lpad(p_conta  , v_qtdConta, '0');
    v_soma    := 0;

    if substr(v_Conta, 2, 4) <> v_agencia then
      return 'Conta ou Agência Invalido(s)! ';
    else
      i := 1;
      while i <= 10 loop
        v_soma  := v_soma + (to_number(substr(v_conta, i,1)) * (12 -i));
        i := i + 1;
      end loop;

      v_diVg := 11 - (mod(v_soma,11));

      if (v_diVg = 11) or (v_diVg = 10) then
        v_retorno := owa_util.ite(substr(v_conta,11,1) = '0', '', 'C##Dígito da Conta Inválido!');
      else
        v_retorno := owa_util.ite(substr(v_conta,11,1) = to_char(v_diVg), '', 'C##Dígito da Conta Inválido!');
      end if;
    end if;

    return v_retorno;
  end;

end PKG_AG_VALIDA_AGENCIA;
/
