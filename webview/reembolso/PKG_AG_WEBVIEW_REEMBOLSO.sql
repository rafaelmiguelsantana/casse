create or replace package PKG_AG_WEBVIEW_REEMBOLSO  as

  function insereAtendimento          (pBeneficiarioId        in number,
                                       pOperadorId            in number,
                                       pClassifificacaoSigla  in varchar2,
                                       pClassificacaoId       in number,
									   pTipo				  in varchar2,
									   pRefAtend              in number) return number;



  procedure retonar_classificacao_padrao (pTipoAtendimento        in      crmpclat.ctipopclat%type,
                                          pCrmIdClassificacao         out crmclate.nnumeclate%type,
                                          pCrmIdMensagemPadrao        out crmtpmsg.nnumetpmsg%type
                                         );
end PKG_AG_WEBVIEW_REEMBOLSO;
/

create or replace package body PKG_AG_WEBVIEW_REEMBOLSO as

  function insereProtocoloEAtendimento (pPessoaId            in number,
                                        pBeneficiarioId      in number,
                                        pOperadorId          in number,
                                        pClassificacaoSigla  in varchar2,
                                        pClassificacaoId     in number,
										pTipo			 	 in varchar2,
										pRefAtend            in number) return number is

    vProtocoloId            crmprot.nnumeprot%type;
    vAtendimentoId          crmatend.nnumeatend%type;
    vAtendimentoPrazo       crmatend.dprazatend%type;
    vPessoaId               hsspess.nnumepess%type;
	vIdPessoaTitu           hsspess.nnumepess%type;
	vIdTitular				hssusua.nnumeusua%type;
    vBeneficiarioId         hssusua.nnumeusua%type;
    vOperadorId             segusua.nnumeusua%type;
    vClassificacaoId        crmclate.nnumeclate%type;
    vMensagemPadraoId       crmtpmsg.nnumetpmsg%type;
    vDataPrazo              crmatend.dprazatend%type;
	vCTPROCLATE				crmclate.ctproclate%type;
	vFormaId				number;

    cursor crPrazo(pClassificacaoId in number) is
      select decode(cdiasclate,'U',trunc(soma_dias_uteis_origem(vDataPrazo,nprazclate,'A')),trunc(incrementa_data(vDataPrazo,nprazclate,'C'))),
			 ctproclate
        from crmclate
       where nnumeclate = pClassificacaoId;

    cursor crForma is
      select nnumeforma
	    from crmforma
	   where upper(cdescforma) = 'APP';
	   
	cursor crTitular(id in number) is
	  select ntituusua
	    from hssusua
	   where nnumeusua = id;


  begin
	begin
		select seq_crmprot.nextval  into vProtocoloId   from dual;
		select seq_crmatend.nextval into vAtendimentoId from dual;

		if pBeneficiarioId > 0 then
		  vBeneficiarioId := pBeneficiarioId;
		else
		  vBeneficiarioId := null;
		end if;

		if pOperadorId > 0 then
		  vOperadorId := pOperadorId;
		else
		  vOperadorId := parametro_number('N_OP_PADRAO_CRM');
		  if vOperadorId = 0 then
			vOperadorId := null;
		  end if;
		end if;

		vClassificacaoId := pClassificacaoId;
		if vClassificacaoId is null then
		  pkg_atendimento_crm.retonar_classificacao_padrao(pClassificacaoSigla,
														   vClassificacaoId,
														   vMensagemPadraoId);
		end if;

		if nvl(parametro_String('CONSIDERA_DATA_CRM'),'N') = 'S' then
		  vDataPrazo := sysdate -1;
		else
		  vDataPrazo := sysdate;
		end if;

		if vClassificacaoId > 0 then
		  open crPrazo(vClassificacaoId);
		  fetch crPrazo into vAtendimentoPrazo,vCTPROCLATE;
		  close crPrazo;
		else
		  vClassificacaoId  := to_number(null);
		  vAtendimentoPrazo := sysdate;
		end if;

		if pTipo is not null THEN
		  vCTPROCLATE := pTipo;
		end if;

		if (pClassificacaoSigla is not null) and (nvl(vClassificacaoId,0) = 0) then
		  raise_application_error(-20570,'Classificação padrão de atendimento não parametrizada para o tipo ' || pkg_tabela_dominio.descricao('CLASSIFICACAO_ATENDIMENTO_CRM',pClassificacaoSigla));
		end if;

		vPessoaId := pPessoaId;
		if vPessoaId is null then  
		  
		  open crTitular(vBeneficiarioId);
		  fetch crTitular into vIdTitular;
		  close crTitular;
		  
		  vIdPessoaTitu := pkg_beneficiario.id_pessoa(vIdTitular);
		end if;

		open crForma;
		fetch crForma into vFormaId;
		close crForma;

		insert into crmprot (nnumeprot, nnumepess, noperusua, ccodiprot,
							 ddataprot, corigprot, cstatprot, cvpesprot, nnumeforma)
					 values (vProtocoloId, vIdPessoaTitu, vOperadorId, pkg_atendimento_crm.geraProtocolo_crm(vProtocoloId),
							 sysdate, 'C', 'A', 'B', vFormaId );

		insert into crmatend (nnumeatend, nnumeprot, nnumeclate, noperusua, cstatatend, dligaatend, ddeslatend, dprazatend,
							  curgeatend, cperfatend ,cutilatend, cweb_atend,nsequatend, nnumeusua, nrespusua, nrefeatend, 
                              nnumestate)
					  values (vAtendimentoId, vProtocoloId, vClassificacaoId, vOperadorId, 'A', sysdate, sysdate, vAtendimentoPrazo,
							  'N' ,'B', 'S', 'N', 1, vBeneficiarioId, vOperadorId, pRefAtend, 1);


		insert into crmmensa(nnumeatend,ddatamensa,ctextmensa,nnumetpmsg,nnumeclate,noperusua)
					 values (vAtendimentoId,sysdate,vCTPROCLATE,1,pClassificacaoId,pOperadorId);

		return vAtendimentoId;
	exception

      when others then
        rollback;
        raise;
    end;
end insereProtocoloEAtendimento;
  
  function insereAtendimento(pBeneficiarioId        in number,
                             pOperadorId            in number,
                             pClassifificacaoSigla  in varchar2,
                             pClassificacaoId       in number,
							 pTipo					in varchar2,
							 pRefAtend              in number) return number is
  begin
    return insereProtocoloEAtendimento(
      pPessoaId            => to_number(null),
      pBeneficiarioId      => pBeneficiarioId,
      pOperadorId          => pOperadorId,
      pClassificacaoSigla  => pClassifificacaoSigla,
      pClassificacaoId     => pClassificacaoId,
	  pTipo				   => pTipo,
	  pRefAtend            => pRefAtend);

  end insereAtendimento;
  
  procedure retonar_classificacao_padrao (pTipoAtendimento        in      crmpclat.ctipopclat%type,
                                          pCrmIdClassificacao         out crmclate.nnumeclate%type,
                                          pCrmIdMensagemPadrao        out crmtpmsg.nnumetpmsg%type
                                         ) as

    cursor crClassificacaoPadrao is
      select nnumeclate, nnumetpmsg
        from crmpclat
       where ctipopclat = pTipoAtendimento;

  begin
    pCrmIdClassificacao        := to_number(null);
    pCrmIdMensagemPadrao       := to_number(null);

    open crClassificacaoPadrao;
    fetch crClassificacaoPadrao into pCrmIdClassificacao , pCrmIdMensagemPadrao;
    close crClassificacaoPadrao;

  end retonar_classificacao_padrao;

end PKG_AG_WEBVIEW_REEMBOLSO;
/

