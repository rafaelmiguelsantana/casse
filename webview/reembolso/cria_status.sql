--utilizado para mostrar o status no app do reembolso na tela principal (index.php)
alter table hssstate add ag_descricao_no_reembolso varchar2(50)
/

insert into hssstate(nnumestate,cdescstate,cfinastate,ccoprstate,ag_descricao_no_reembolso)
values(1,'ABERTO','N','N','ABERTO')
/

insert into hssstate(nnumestate,cdescstate,cfinastate,ccoprstate,ag_descricao_no_reembolso)
values(2,'DOCUMENTO PENDENTE','N','N','DOCUMENTO PENDENTE')
/

--CCOPRSTATE precisa estar como SIM para poder gerar conta médica
insert into hssstate(nnumestate,cdescstate,cfinastate,ccoprstate,ag_descricao_no_reembolso)
values(3,'EM ANÁLISE','N','S','EM ANÁLISE')
/

insert into hssstate(nnumestate,cdescstate,cfinastate,ccoprstate,ag_descricao_no_reembolso)
values(4,'FINALIZADO','S','N','FINALIZADO')
/ 

insert into hssstate(nnumestate,cdescstate,cfinastate,ccoprstate,ag_descricao_no_reembolso)
values(5,'GERAR CONTAS','S','S','EM ANÁLISE')
/ 

insert into hssstate(nnumestate,cdescstate,cfinastate,ccoprstate,ag_descricao_no_reembolso)
values(6,'CONTAS GERADAS','S','S','EM ANÁLISE')
/ 


CREATE OR REPLACE TRIGGER TRI_AG_STATUS_PROTOCOLO_PROC
after UPDATE OR INSERT ON HSSPPREE FOR EACH ROW
DECLARE
    v_exists NUMBER; 
BEGIN
    
    SELECT COUNT(1)
    INTO v_exists
    FROM hsspreem
    WHERE nnumepreem = NVL(:NEW.nnumepreem, :OLD.nnumepreem)
      AND nnumestate IN (2, 4);
   
    IF v_exists = 0 THEN
        UPDATE hsspreem
        SET nnumestate = 3
        WHERE nnumepreem = NVL(:NEW.nnumepreem, :OLD.nnumepreem);
    END IF;
end;
/

CREATE OR REPLACE TRIGGER TRI_AG_STATUS_PROTOCOLO_TAXA
after UPDATE OR INSERT ON HSSTPREE FOR EACH ROW

DECLARE
    v_exists NUMBER; 
BEGIN
    
    SELECT COUNT(1)
    INTO v_exists
    FROM hsspreem
    WHERE nnumepreem = NVL(:NEW.nnumepreem, :OLD.nnumepreem)
      AND nnumestate IN (2, 4);
   
    IF v_exists = 0 THEN
	  update hsspreem set nnumestate = 3 --EM ANÁLISE
	   where nnumepreem = nvl(:new.nnumepreem,:old.nnumepreem);
	end if;   
end;
/

--MATERIAL E MEDICAMENTO E OPME (CTIPOMMPRE = M OU O)
CREATE OR REPLACE TRIGGER TRI_AG_STATUS_PROTOCOLO_MM
after UPDATE OR INSERT ON HSSMMPRE FOR EACH ROW

DECLARE
    v_exists NUMBER; 
BEGIN
    
    SELECT COUNT(1)
    INTO v_exists
    FROM hsspreem
    WHERE nnumepreem = NVL(:NEW.nnumepreem, :OLD.nnumepreem)
      AND nnumestate IN (2, 4);
   
    IF v_exists = 0 THEN
	  update hsspreem set nnumestate = 3 --EM ANÁLISE
	   where nnumepreem = nvl(:new.nnumepreem,:old.nnumepreem);
	end if;   
end;
/


CREATE OR REPLACE TRIGGER TRI_AG_STATUS_PROTOCOLO
BEFORE UPDATE ON HSSPREEM FOR EACH ROW
	 
BEGIN

	IF((:OLD.NNUMESTATE <> 2) AND (:OLD.NNUMESTATE <> 4)) THEN

		IF ((:OLD.DATENPREEM <> :NEW.DATENPREEM) OR
			(:OLD.DATENPREEM IS NOT NULL AND :NEW.DATENPREEM IS NULL) OR 
			(:OLD.DATENPREEM IS NULL AND :NEW.DATENPREEM IS NOT NULL)) THEN
			
			:NEW.NNUMESTATE := 3;
		ELSIF ((:OLD.DDATAPREEM <> :NEW.DDATAPREEM) OR
			(:OLD.DDATAPREEM IS NOT NULL AND :NEW.DDATAPREEM IS NULL) OR 
			(:OLD.DDATAPREEM IS NULL AND :NEW.DDATAPREEM IS NOT NULL)) THEN
			:NEW.NNUMESTATE := 3;
			
		ELSIF ((:OLD.DPREVPREEM <> :NEW.DPREVPREEM) OR
			(:OLD.DPREVPREEM IS NOT NULL AND :NEW.DPREVPREEM IS NULL) OR 
			(:OLD.DPREVPREEM IS NULL AND :NEW.DPREVPREEM IS NOT NULL)) THEN
			:NEW.NNUMESTATE := 3;
			
		ELSIF ((:OLD.DRECIPREEM <> :NEW.DRECIPREEM) OR
			(:OLD.DRECIPREEM IS NOT NULL AND :NEW.DRECIPREEM IS NULL) OR 
			(:OLD.DRECIPREEM IS NULL AND :NEW.DRECIPREEM IS NOT NULL)) THEN
			:NEW.NNUMESTATE := 3;
			
		ELSIF ((:OLD.CRECIPREEM <> :NEW.CRECIPREEM) OR
			(:OLD.CRECIPREEM IS NOT NULL AND :NEW.CRECIPREEM IS NULL) OR 
			(:OLD.CRECIPREEM IS NULL AND :NEW.CRECIPREEM IS NOT NULL)) THEN
			:NEW.NNUMESTATE := 3;
			
		ELSIF ((:OLD.NVALOPREEM <> :NEW.NVALOPREEM) OR
			(:OLD.NVALOPREEM IS NOT NULL AND :NEW.NVALOPREEM IS NULL) OR 
			(:OLD.NVALOPREEM IS NULL AND :NEW.NVALOPREEM IS NOT NULL)) THEN
			:NEW.NNUMESTATE := 3;
			
		ELSIF ((:OLD.NNUMEUSUA <> :NEW.NNUMEUSUA) OR
			(:OLD.NNUMEUSUA IS NOT NULL AND :NEW.NNUMEUSUA IS NULL) OR 
			(:OLD.NNUMEUSUA IS NULL AND :NEW.NNUMEUSUA IS NOT NULL)) THEN
			:NEW.NNUMESTATE := 3;
			
		ELSIF ((:OLD.CPRESPREEM <> :NEW.CPRESPREEM) OR
			(:OLD.CPRESPREEM IS NOT NULL AND :NEW.CPRESPREEM IS NULL) OR 
			(:OLD.CPRESPREEM IS NULL AND :NEW.CPRESPREEM IS NOT NULL)) THEN
			:NEW.NNUMESTATE := 3;
			
		ELSIF ((:OLD.CCPFPREEM <> :NEW.CCPFPREEM) OR
			(:OLD.CCPFPREEM IS NOT NULL AND :NEW.CCPFPREEM IS NULL) OR 
			(:OLD.CCPFPREEM IS NULL AND :NEW.CCPFPREEM IS NOT NULL)) THEN
			:NEW.NNUMESTATE := 3;
			
		ELSIF ((:OLD.CCGCPREEM <> :NEW.CCGCPREEM) OR
			(:OLD.CCGCPREEM IS NOT NULL AND :NEW.CCGCPREEM IS NULL) OR 
			(:OLD.CCGCPREEM IS NULL AND :NEW.CCGCPREEM IS NOT NULL)) THEN
			:NEW.NNUMESTATE := 3;
			
		ELSIF ((:OLD.CCNESPREEM <> :NEW.CCNESPREEM) OR
			(:OLD.CCNESPREEM IS NOT NULL AND :NEW.CCNESPREEM IS NULL) OR 
			(:OLD.CCNESPREEM IS NULL AND :NEW.CCNESPREEM IS NOT NULL)) THEN
			:NEW.NNUMESTATE := 3;
			
		ELSIF ((:OLD.NNUMECDBA <> :NEW.NNUMECDBA) OR
			(:OLD.NNUMECDBA IS NOT NULL AND :NEW.NNUMECDBA IS NULL) OR 
			(:OLD.NNUMECDBA IS NULL AND :NEW.NNUMECDBA IS NOT NULL)) THEN
			:NEW.NNUMESTATE := 3;
			
		ELSIF ((:OLD.CAGENPREEM <> :NEW.CAGENPREEM) OR
			(:OLD.CAGENPREEM IS NOT NULL AND :NEW.CAGENPREEM IS NULL) OR 
			(:OLD.CAGENPREEM IS NULL AND :NEW.CAGENPREEM IS NOT NULL)) THEN
			:NEW.NNUMESTATE := 3;
			
		ELSIF ((:OLD.CTCREPREEM <> :NEW.CTCREPREEM) OR
			(:OLD.CTCREPREEM IS NOT NULL AND :NEW.CTCREPREEM IS NULL) OR 
			(:OLD.CTCREPREEM IS NULL AND :NEW.CTCREPREEM IS NOT NULL)) THEN
			:NEW.NNUMESTATE := 3;
			
		ELSIF ((:OLD.CCC__PREEM <> :NEW.CCC__PREEM) OR
			(:OLD.CCC__PREEM IS NOT NULL AND :NEW.CCC__PREEM IS NULL) OR 
			(:OLD.CCC__PREEM IS NULL AND :NEW.CCC__PREEM IS NOT NULL)) THEN
			:NEW.NNUMESTATE := 3;
			
		ELSIF ((:OLD.CCPFCPREEM <> :NEW.CCPFCPREEM) OR
			(:OLD.CCPFCPREEM IS NOT NULL AND :NEW.CCPFCPREEM IS NULL) OR 
			(:OLD.CCPFCPREEM IS NULL AND :NEW.CCPFCPREEM IS NOT NULL)) THEN
			:NEW.NNUMESTATE := 3;
		END IF;
	END IF;
END;
/

/*
select * from hssppree

select * from hssstate

select nnumestate,NNOMIPREEM,NNUMEUSUA from hsspreem
 where nnumepreem = 117066057
 
 update hsspreem set nnumestate = 1
 where nnumepreem = 117066057
 -------------------------
insert into hssppree (nnumepreem,ccodipmed,nquanppree,nvaloppree)
values(117066057,'10101012',1,10)

UPDATE HSSPREEM SET NNUMEUSUA = 45489 WHERE NNUMEPREEM =  117066057
update hssppree set nquanppree = 2
 where nnumepreem =117066057 

delete from hssppree
 where  nnumepreem =117066057
----------------------------

select count(*),nnumestate from hsspreem
 group by nnumestate;
 
-- update hsspreem set DDATAPREEM = '13/07/2024'
UPDATE HSSPREEM SET CCNESPREEM = '12345'
  where  nnumepreem =117066057

 --------------------------------------