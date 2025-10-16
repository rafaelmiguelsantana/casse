-- Created on 28/08/2024 by SOLUS10.ANERI 
declare 
  -- Local variables here
  i varchar2(1);
begin
  -- Test statements here
--  pkg_variaveis.executar_trg_hsspess('N');
  
  i := nvl(pkg_variaveis.V_EXECUTAR_TRG_HSSPESS,'S');
  
  i := i;
end;