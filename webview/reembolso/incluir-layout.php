<!DOCTYPE HTML>
<html lang="pt-br">
<head>
<link rel="stylesheet" type="text/css" href="estilo.css" />
<link href="../../comum/css/jquery-confirm.min.css" rel="stylesheet">
<link href="../../comum/smoothness/jquery-ui-1.10.2.custom.min.css" rel="stylesheet">
<link href="../../comum/css/jquery-confirm.min.css" rel="stylesheet">
<link href="bootstrap-5.0.2-dist/css/bootstrap.css" rel="stylesheet">

<script src="../../comum/js/jquery-1.10.1.min.js"></script>
<script src="../../comum/js/jquery-ui-1.10.2.custom.min.js"></script>
<script src="../../comum/js/styleswitcher.js"></script>
<script src="../../comum/js/jquery-confirm.min.js"></script>
<script src="jquery-mask/dist/jquery.mask.min.js"></script>
<script src="funcoes.js"></script>

<style>
  .custom-file-upload {
      display: inline-block;
      padding: 10px 20px;
      cursor: pointer;
      height: 125px;
      font-size: 200%;
      width: 100%;
      text-align: center;
  }
  .custom-file-upload input[type="file"] {
      display: none;
  }
  .file-name {
      margin-top: 10px;
      font-size: 200%;
  }

  .btn-lg {
    font-size: 24px; /* Tamanho da fonte */
    padding: 15px 30px; /* Espaçamento interno */
  }
</style>
<script type="text/javascript">
   
  $().ready(function() {
    // Aplicar a máscara de moeda ao campo de entrada
    $('#valor_reembolso').mask('000.000.000.000.000,00', {reverse: true});


    // Carrega os estados ao carregar a página
    $.ajax({
      url: 'estados.php',
      method: 'GET',
      dataType: 'json',
      success: function(data) {
          var estadoSelect = $('#prestador_uf');
          data.forEach(function(estado) {
            var selected = estado.id === '{PRESTADOR_UF}' ? 'selected' : '';
            estadoSelect.append('<option value="' + estado.id + '" ' + selected + '>' + estado.nome + '</option>');              
          });
          $('#prestador_uf').trigger('change');
      },
      error: function() {
          alert('Erro ao carregar estados.');
      }
      
    });

    // Carrega as cidades com base no estado selecionado
    $('#prestador_uf').change(function() {
      var estadoId = $(this).val();
      if (estadoId) {
      
          $.ajax({
              url: 'cidades.php',  // Certifique-se de ajustar o caminho para o seu script PHP
              type: 'GET',
              data: { estado_id: estadoId },
              dataType: 'json',
              success: function(data) {
                  $('#prestador_cidade').empty().append('<option value="">Selecione uma cidade</option>');
                  $.each(data, function(key, value) {
                    var selected = value === '{PRESTADOR_CIDADE}' ? 'selected' : '';
                      $('#prestador_cidade').append('<option value="'+ key + '" ' + selected + '>'+ value +'</option>');
                  });
              }
          });
      } else {
          $('#cidade').empty().append('<option value="">Selecione uma cidade</option>');
      }
      console.log('{PRESTADOR_CIDADE}');
    });
            
   /* $('#valor_reembolso').blur(function() {
      alert($(this).val());
    });  
*/

  $('#solicitarReembolso').click(function() {
    $(this).text('Solicitando. Aguarde...');
    $(this).prop('disabled', true);
    $('#form2').submit();
  }); 

  });

</script>
</head>

<body>
  <form id="form2" name="form2" method="post" action="incluir-layout.php" target="" enctype="multipart/form-data">
    <input type="hidden" id="guia" name="guia" value="">
  
    <!-- BEGIN SUCESSO -->
      <div class="row">
        <div class="col-12">
          <div class="card-back" style="margin-bottom: 20px;">            
            <div class="card">
                <span class="label4">Solicitação de reembolso</span>
            </div>             
        </div>
        </div>
        <div class="col-12 mb-5">
          <span class="text text-danger label250">
            <strong>
              *
            </strong>
          </span>
          <label class="form-label label251">Beneficiário</label>
          <div class="input-group">

            <span class="input-group-text" >
              <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" class="bi bi-person-add" viewBox="0 0 16 16">
                <path d="M12.5 16a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7m.5-5v1h1a.5.5 0 0 1 0 1h-1v1a.5.5 0 0 1-1 0v-1h-1a.5.5 0 0 1 0-1h1v-1a.5.5 0 0 1 1 0m-2-6a3 3 0 1 1-6 0 3 3 0 0 1 6 0M8 7a2 2 0 1 0 0-4 2 2 0 0 0 0 4"/>
                <path d="M8.256 14a4.5 4.5 0 0 1-.229-1.004H3c.001-.246.154-.986.832-1.664C4.484 10.68 5.711 10 8 10q.39 0 .74.025c.226-.341.496-.65.804-.918Q8.844 9.002 8 9c-5 0-6 3-6 4s1 1 1 1z"/>
              </svg>
            </span>     
            
            <select
                    class="form-select"
                    style="height: 75px; 
                           font-size:200%; 
                           border:1; 
                           border-color:silver"
                    name="beneficiario">
                    <!-- BEGIN SELECT_BENEF -->
                      <option value="{BENEF_VALUE}" {BENEF_SELECIONADO}>{BENEF_NOME}</option>
                    <!-- END SELECT_BENEF -->
              </select>
              
          </div>
        </div>
        <div class="col-6 mb-5">
          <span class="text text-danger label250">
            <strong>
              *
            </strong>
          </span>
          <label class="form-label label251" >Data reembolso</label>
          <input
                  type="date"
                  disabled
                  style="height: 75px; 
                         font-size: 200%; 
                         border:1; 
                         border-color:silver"
                  class="form-control"
                  name="data_reembolso"
                  value="{DATA_REEMBOLSO}"/>
            <!-- BEGIN VALIDA_DATA_REEMBOLSO -->
            <span class="text text-danger fs-3">{MSG_DATA_REEMBOLSO}</span>
            <!-- END VALIDA_DATA_REEMBOLSO-->

        </div>
        <div class="col-6 mb-5">
          <span class="text text-danger label251">
            <strong>
              *
            </strong>
          </span>
          <label class="form-label label251">Data atendimento</label>
          <input
                  type="date"
                  min="{DATA_MINIMA}"
                  max="{DATA_MAXIMA}"
                  style="height: 75px; 
                        font-size: 200%;
                        border:1; 
                        border-color:silver"
                  class="form-control"
                  name="data_atendimento"
                  value="{DATA_ATENDIMENTO}"/>
            <!-- BEGIN VALIDA_DATA_ATENDIMENTO -->
            <span class="text text-danger fs-3">{MSG_DATA_ATENDIMENTO}</span>
            <!-- END VALIDA_DATA_ATENDIMENTO-->

        </div>
        <div class="col-6 mb-5">
          <span class="text text-danger label250">
            <strong>
              *
            </strong>
          </span>
          <label class="form-label label251">Data recibo/NF</label>
          <input
                  type="date"
                  min="{DATA_MINIMA}"
                  max="{DATA_MAXIMA}"
                  style="height: 75px;
                         font-size: 200%;
                         border:1; 
                         border-color:silver"
                  class="form-control"
                  name="data_recibo"
                  value="{DATA_RECIBO}"/>
            <!-- BEGIN VALIDA_DATA_RECIBO -->
              <span class="text text-danger fs-3">{MSG_DATA_RECIBO}</span>
            <!-- END VALIDA_DATA_RECIBO-->
        </div>      

        <div class="col-6 mb-5">
          <span class="text text-danger label250">
            <strong>
              *
            </strong>
          </span>
          <label class="form-label label251">CPF correntista</label>
          <input              
                  type="text"
                  disabled
                  maxlength="14"
                  style="height: 75px; 
                         font-size: 200%;
                         border:1;
                         border-color:silver"
                  class="form-control"
                  name="cpf_correntista"
                  id="cpf_correntista"
                  value="{CPF_CORRENTISTA}"/>
          <!-- BEGIN VALIDA_CPF_CORRENTISTA -->
          <span class="text text-danger fs-3">{MSG_CPF_CORRENTISTA}</span>
          <!-- END VALIDA_CPF_CORRENTISTA --> 
        </div>
        <div class="col-12 mb-5">
          <label class="form-label label251">Valor do reembolso</label>
          <input
                  type="text"
                  name="valor_reembolso"
                  id="valor_reembolso"
                  style="height: 75px; 
                         font-size: 200%;
                         border:1; 
                         border-color:silver"
                  class="form-control"
                  value="{VALOR_REEMBOLSO}" />
                
          <!-- BEGIN VALIDA_VALOR_REEMBOLSO -->
            <span class="text text-danger fs-3">{MSG_VALOR_REEMBOLSO}</span>
          <!-- END VALIDA_VALOR_REEMBOLSO --> 
        </div>
        <div class="col-12 mb-5">
          <label class="form-label label251">E-mail beneficiário</label>
          <input
                  type="text"
                  name="benef_email"
                  style="height: 75px; 
                         font-size: 200%;
                         border:1; 
                         border-color:silver"
                  class="form-control"
                  value="{BENEF_EMAIL}"/>
                
          <!-- BEGIN VALIDA_EMAIL -->
            <span class="text text-danger fs-3">{MSG_EMAIL}</span>
          <!-- END VALIDA_EMAIL --> 
        </div>
        <div class="col-12 mb-5">
          <span class="text text-danger label250">
            <strong>
              *
            </strong>
          </span>
          <label class="form-label label251">Banco</label>
          <select
                      class="form-select"
                      style="height: 75px; 
                            font-size:200%; 
                            border:1; 
                            border-color:silver"
                      name="banco">
                      <option value="">---Selecione---</option>
                      <!-- BEGIN SELECT_BANCO -->
                        <option value="{BANCO_VALUE}" {BANCO_SELECIONADO}>{BANCO_NOME}</option>
                      <!-- END SELECT_BANCO -->
                </select>
          <!-- BEGIN VALIDA_BANCO -->
            <span class="text text-danger fs-3">{MSG_BANCO}</span>
          <!-- END VALIDA_BANCO -->                
        </div>
        <div class="col-12 mb-5">
          <span class="text text-danger label250">
            <strong>
              *
            </strong>
          </span>
          <label class="form-label label251">Tipo da conta</label>
          <select
                      class="form-select"
                      style="height: 75px; 
                            font-size:200%; 
                            border:1; 
                            border-color:silver"
                      name="tipo_conta">
                      <!-- BEGIN SELECT_TIPOCONTA -->
                        <option value="{TIPOCONTA_VALUE}" {TIPOCONTA_SELECIONADO}>{TIPOCONTA_NOME}</option>
                      <!-- END SELECT_TIPOCONTA -->
                </select>
          <!-- BEGIN VALIDA_TIPO_CONTA -->
            <span class="text text-danger fs-3">{MSG_TIPO_CONTA}</span>
          <!-- END VALIDA_TIPO_CONTA -->
        </div>
        <div class="col-12 mb-5">
          <span class="text text-danger label250">
            <strong>
              *
            </strong>
          </span>
          <label class="form-label label251">Agência</label>
          <input
                  type="text"
                  name="agencia"
                  style="height: 75px; 
                         font-size: 200%;
                         border:1; 
                         border-color:silver"
                  class="form-control"
                  value="{AGENCIA}"/>
          <!-- BEGIN VALIDA_AGENCIA -->
            <span class="text text-danger fs-3">{MSG_AGENCIA}</span>
          <!-- END VALIDA_AGENCIA -->
        </div>
        <div class="col-12 mb-5">
          <span class="text text-danger label250">
            <strong>
              *
            </strong>
          </span>
          <label class="form-label label251">Conta</label>
          <span class="text text-success fs-3 label250"> (deve pertencer ao titular)</span>
          <input
                  type="text"
                  name="conta"
                  style="height: 75px; 
                         font-size: 200%;
                         border:1; 
                         border-color:silver"
                  class="form-control"
                  value="{CONTA}"/>
                  
          <!-- BEGIN VALIDA_CONTA -->
            <span class="text text-danger fs-3">{MSG_CONTA}</span>
          <!-- END VALIDA_CONTA -->
        </div>
        <div class="col-12 mb-5">
          <span class="text text-danger label250">
            <strong>
              *
            </strong>
          </span>
          <label class="form-label label251" >Prestador:CPF/CNPJ</label>
          <input
                  type="text"
                  maxlength="14"
                  name="prestador_cpf"
                  id="prestador_cpf"
                  style="height: 75px; 
                         font-size: 200%; 
                         border:1; 
                         border-color:silver"
                  class="form-control"                  
                  value="{PRESTADOR_CPF}"/>
            <!-- BEGIN VALIDA_PRESTADOR_CPF -->
              <span class="text text-danger fs-3">{MSG_PRESTADOR_CPF}</span>
            <!-- END VALIDA_PRESTADOR_CPF -->
        </div>
        <div class="col-12 mb-5">
          <span class="text text-danger label250">
            <strong>
              *
            </strong>
          </span>
          <label class="form-label label251" >Nome/Razão Social</label>
          <input
                  type="text"
                  name="prestador_nome"
                  style="height: 75px; 
                         font-size: 200%; 
                         border:1; 
                         border-color:silver"
                  class="form-control"
                  value="{PRESTADOR_NOME}"/>
            <!-- BEGIN VALIDA_PRESTADOR_NOME -->
              <span class="text text-danger fs-3">{MSG_PRESTADOR_NOME}</span>
            <!-- END VALIDA_PRESTADOR_NOME -->
          </div>        
        <div class="col-4 mb-5">
          <span class="text text-danger label250">
            <strong>
              *
            </strong>
          </span>
          <label class="form-label label251" >Estado</label>
          <select
                  name="prestador_uf"   
                  id="prestador_uf"
                  style="height: 75px; 
                         font-size: 200%; 
                         border:1; 
                         border-color:silver"
                  class="form-select">                
                      <option value="">Selecione um estado</option>
          </select>
          <!-- BEGIN VALIDA_PRESTADOR_UF -->
          <span class="text text-danger fs-3">{MSG_PRESTADOR_UF}</span>
          <!-- END VALIDA_PRESTADOR_UF -->
        </div>
        <div class="col-8 mb-5">
          <span class="text text-danger label250">
            <strong>
              *
            </strong>
          </span>
          <label class="form-label label251" >Cidade</label>
          <select
                  name="prestador_cidade"   
                  id="prestador_cidade"
                  style="height: 75px; 
                         font-size: 200%; 
                         border:1; 
                         border-color:silver"
                  class="form-select">
                  <option value="">Selecione uma cidade</option>
          </select>
          <!-- BEGIN VALIDA_PRESTADOR_CIDADE -->
            <span class="text text-danger fs-3">{MSG_PRESTADOR_CIDADE}</span>
          <!-- END VALIDA_PRESTADOR_CIDADE -->
        </div>
        <div class="col-12 mb-5">
          <label class="form-label label251" >Classificação</label>
          <select
                  name="t_class"
                  style="height: 75px; 
                         font-size: 200%; 
                         border:1; 
                         border-color:silver"
                  class="form-select">
                    <option value="">---Selecione---</option>
                    <!-- BEGIN SELECT_T_CLASS -->
                      <option value="{T_CLASS_VALUE}" {T_CLASS_SELECIONADO}>{T_CLASS_NOME}</option>
                    <!-- END SELECT_T_CLASS -->
          </select>
          <!-- BEGIN VALIDA_T_CLASS -->
            <span class="text text-danger fs-3">{MSG_T_CLASS}</span>
          <!-- END VALIDA_T_CLASS -->
        </div>
        <!--
        <div class="file-upload-container col-12 mb-3">
          <label class="btn btn-primary custom-file-upload">
              Tirar uma foto
              <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png" capture="camera">
          </label>
          <div id="fotoName" class="file-name"></div>
        </div>

        <div class="d-flex justify-content-center label250 mb-5">
          ou
        </div>
        -->
        <div class="col-12">
          
          <div id="inputFilesContainer" class="col-12 mb-3">
            <!-- Exibe os arquivos temporários se existirem -->
            <!-- BEGIN EXISTE_IMG_TMP -->
            <div>
                <span class="text text-success label250"><strong>Arquivos já carregados:</strong></span>
            </div>
            <!-- BEGIN IMG_TMP -->
            <?php if (!empty($_SESSION['uploaded_files'])): ?>
                <?php foreach ($_SESSION['uploaded_files'] as $index => $file): ?>
                    <div class="file-upload-container col-12 mb-3">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <span class="text label200"><?= htmlspecialchars($file['name']) ?></span>
                            </div>
                            <div class="col-md-4">
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="remove_file_index" value="<?= $index ?>">
                                    <button type="submit" class="btn btn-danger">Remover</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <!-- END IMG_TMP -->
            <!-- END EXISTE_IMG_TMP -->
        
            <!-- Mensagens de validação -->
            <!-- BEGIN VALIDA_IMGS -->
          <span class="text text-danger fs-3">{MSG_IMGS}<br></span>
          <!-- END VALIDA_IMGS -->
          <button class="btn-lg btn-secondary" type="button" id="addFileInput">Adicionar mais arquivos</button>
        </div>

        <div class="col-12 mb-5">
          <span class="text text-danger label250">
            <strong>
              *
            </strong>
          </span>
          <label class="form-label label250">Justificativa para solicitação</label>
          <textarea
              style="height: auto; 
                     font-size: 200%;
                     border:1; 
                     border-color:silver"
              class="form-control label250"
              name="justificativa"
              oninput="this.style.height = ''; this.style.height = this.scrollHeight + 'px'">{JUSTIFICATIVA}</textarea>
          <!-- BEGIN VALIDA_JUSTIFICATIVA -->
          <span class="text text-danger fs-3">{MSG_JUSTIFICATIVA}</span>
          <!-- END VALIDA_JUSTIFICATIVA --> 
        </div>
      </div>
      <div class="d-grid gap-2 mb-2">
        <button 
                id="solicitarReembolso"
                style="height: 125px; font-size: 200%;"
                class="btn btn-success"           
                type="submit">Solicitar reembolso
        </button>
      </div>

    <!-- END SUCESSO-->
    <!-- BEGIN ERRO -->
      <div class="erro">
        <span>{MSG_ERRO} </span>
      </div>
    <!-- END ERRO -->
    <!-- BEGIN DEU -->
    <span>cadastrado com sucesso</span>
    <!-- END DEU -->
  </form>
  <script>

    document.addEventListener('DOMContentLoaded', function() {
      var inputField = document.getElementById('cpf_correntista');
      var inputField2 = document.getElementById('prestador_cpf');
      
      function validateInput(event) {
          // Filtrar qualquer caractere que não seja um número
          this.value = this.value.replace(/\D/g, '');
      }

      inputField.addEventListener('input', validateInput);
      inputField2.addEventListener('input', validateInput);
    });

    function createFileUploadButton() {
      var inputContainer = document.getElementById('inputFilesContainer');
  
      // Cria um novo container para o input e o nome do arquivo
      var fileContainer = document.createElement('div');
      fileContainer.className = 'file-upload-container col-12 mb-3';
  
      // Cria um novo label estilizado para o botão de upload
      var newLabel = document.createElement('label');
      newLabel.className = 'btn btn-primary custom-file-upload mb-2'; // Adicionado 'mb-2' para espaçamento entre o botão e o nome do arquivo
      newLabel.innerText = 'Selecione um arquivo'; // Texto do botão
  
      // Cria um novo input de arquivo
      var newInput = document.createElement('input');
      newInput.type = 'file';
      newInput.name = 'files[]';
      newInput.accept = '.jpg,.jpeg,.png,.pdf';
  
      // Cria uma div para mostrar o nome do arquivo
      var fileNameDiv = document.createElement('div');
      fileNameDiv.className = 'file-name mb-2'; // Adicionado 'mb-2' para espaço entre o nome do arquivo e o botão de remover
  
      // Adiciona o evento change para mostrar o nome do arquivo
      newInput.onchange = function() {
        fileNameDiv.innerText = newInput.files.length > 0 ? newInput.files[0].name : '';
      };
  
      // Cria um botão para remover o arquivo
      var removeButton = document.createElement('button');
      removeButton.type = 'button';
      removeButton.className = 'btn btn-danger'; // Botão de remover
      removeButton.innerText = 'Remover';
      removeButton.onclick = function() {
        newInput.value = ''; // Reseta o input
        fileNameDiv.innerText = ''; // Remove o nome do arquivo da interface
      };
  
      // Adiciona o input ao label
      newLabel.appendChild(newInput);
  
      // Adiciona o label, o nome do arquivo e o botão de remover ao container
      fileContainer.appendChild(newLabel);
      fileContainer.appendChild(fileNameDiv);
      fileContainer.appendChild(removeButton);
  
      // Adiciona o container ao inputFilesContainer
      inputContainer.appendChild(fileContainer);
    }
  
    // Adiciona um botão de upload ao carregar a página
    window.onload = function() {
      createFileUploadButton();
    };
  
    // Adiciona um novo botão de upload ao clicar no botão "Adicionar novo arquivo"
    document.getElementById('addFileInput').onclick = function() {
      createFileUploadButton();
    };
</script>
</body>

</html>