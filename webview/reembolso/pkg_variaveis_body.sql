CREATE OR REPLACE PACKAGE BODY PKG_VARIAVEIS IS

  v_executar_trg_estitmov varchar2(1);

  procedure executar_trg_estitmov(pValor Varchar2) is
  begin
    v_executar_trg_estitmov := pValor;
  end;
  
  procedure executar_trg_hsspess(pValor Varchar2) is
  begin
    v_executar_trg_hsspess := pValor;
  end;


  function executar_trg_estitmov return varchar2 is
    vResultado varchar2(2);
  begin
    if nvl(v_executar_trigger,'S') = 'S' then
      select nvl(v_executar_trg_estitmov,'S') into vResultado from dual;
    else
      vResultado := nvl(v_executar_trigger,'S');
    end if;

    return vResultado;
  end;
  
  function executar_trg_hsspess return varchar2 is
    vResultado varchar2(2);
  begin
    if nvl(v_executar_trigger,'S') = 'S' then
      select nvl(v_executar_trg_hsspess,'S') into vResultado from dual;
    else
      vResultado := nvl(v_executar_trigger,'S');
    end if;

    return vResultado;
  end;

end PKG_VARIAVEIS;
