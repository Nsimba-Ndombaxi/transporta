Transporta
Objetivo
Plataforma web para ligar clientes a motoristas e viaturas adequados a serviços de transporte. A aplicação usa PHP, MySQL, HTML, CSS e JavaScript, mantendo a estrutura existente do projeto sempre que possível.

Serviços
Reboque: transporte de um veículo avariado. O cliente informa a localização e os detalhes do veículo; o serviço deve encaminhar o pedido a um motorista com viatura adequada.
Aluguer de autocarro: transporte reservado para excursões, viagens escolares, eventos e necessidades semelhantes. Deve permitir indicar data, horários, percurso e número de passageiros.
Transporte de materiais: recolha e entrega de objetos como cadeiras, geleiras, materiais de construção e compras. Deve permitir descrever a carga e indicar dimensões ou peso quando forem relevantes.
Perfis e fluxos
Cliente
Cria uma conta ou inicia sessão.
Escolhe o tipo de serviço e informa origem, destino, data e hora, além dos detalhes específicos do pedido.
Consulta as opções compatíveis e o respetivo preço ou orçamento. O preço deve resultar de regras configuráveis; se faltar uma integração ou tabela tarifária, apresentar um orçamento pendente de confirmação em vez de inventar um valor definitivo.
Seleciona uma opção e submete o pedido.
Acompanha o estado do pedido e, quando a localização estiver disponível, a posição do motorista atribuído.
Após a conclusão, consulta o resumo, avalia o serviço e acede às opções de pagamento disponíveis.
Motorista
As contas são criadas e geridas pelo administrador; não existe registo público de motoristas.
Pode iniciar sessão e definir a disponibilidade: disponível, em serviço ou indisponível. Um serviço ativo impede a aceitação de outro pedido.
Recebe pedidos compatíveis com o seu perfil e a sua viatura. Tem 60 segundos para aceitar; sem resposta, o pedido passa ao próximo motorista elegível.
Atualiza o serviço pelas etapas a caminho, cheguei à origem, serviço iniciado e serviço concluído.
Consulta os serviços do dia, os valores associados e a avaliação média. Apresentar valores como estimativas/ganhos registados, não como cálculo de salário, salvo se existir uma regra de remuneração definida.
Administrador
Consulta e gere clientes, motoristas, viaturas, pedidos e viagens.
Cria, edita, consulta e desativa motoristas e viaturas, preservando o histórico relacionado.
Consulta estados de disponibilidade e serviço; pode consultar localizações apenas quando estas forem recolhidas e partilhadas com autorização.
Pode bloquear contas de clientes e consultar o histórico. A eliminação deve respeitar as relações e o histórico de viagens; preferir desativação quando a eliminação física comprometer esses dados.
Gere ou consulta preços, estados dos pedidos e definições necessárias à operação.
Regras de operação
Um pedido só se torna viagem confirmada depois de um motorista elegível o aceitar; o cliente deve ver claramente o estado e os próximos passos.
Estados sugeridos para o pedido: pendente, a procurar motorista, aceite, a caminho, no local, em curso, concluído, cancelado e sem motorista.
O prazo de 60 segundos e a atribuição sequencial precisam de processamento no servidor; não depender apenas de um temporizador no navegador.
GPS em tempo real requer permissão do utilizador, contexto seguro (HTTPS) e uma estratégia de atualização/armazenamento. Sem serviço de mapas ou GPS configurado, indicar indisponibilidade e não mostrar posições fictícias.
Pagamentos online, mapas, notificações e cálculo automático de preços dependem de fornecedores e credenciais externas. Integrar apenas quando houver configuração; caso contrário, apresentar o estado da integração e manter um fluxo demonstrável sem simular uma operação real.
Proteger os dados pessoais e as localizações: recolher apenas o necessário, limitar o acesso por perfil e não expor dados privados em páginas públicas.
Convenções do projeto
Usar português nos textos da interface e, conforme a observação do projeto, nomes de variáveis, funções, classes CSS e IDs em português.
Reaproveitar a estrutura atual (model/, public/css/, public/js/ e index.php) e propor novas pastas apenas quando forem necessárias.
Manter credenciais fora dos ficheiros públicos e usar consultas preparadas com PDO.

## Área do motorista

As contas de motorista são criadas pelo administrador. Todos iniciam sessão em `login.php` apenas com e-mail e senha; o servidor verifica as credenciais e encaminha a pessoa para a área correspondente à conta. `motorista.php` é a área autenticada e não disponibiliza um formulário de login próprio. Não existe registo público de motoristas. As ofertas são encaminhadas sequencialmente por ordem de criação da conta e só para motoristas ativos, disponíveis e com viatura ativa do tipo solicitado. Para aluguer de autocarro, registe a capacidade com o número de lugares, por exemplo `30 passageiros`.

O prazo de 60 segundos é comparado com a hora do MySQL, não com o relógio do navegador. A área do motorista consulta o servidor periodicamente e `bin/processar-pedidos.php` processa ofertas expiradas mesmo quando o motorista não tem o painel aberto. Em produção, configure o Agendador de Tarefas do Windows ou cron para executar o script, por exemplo a cada minuto:

```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\transporta\bin\processar-pedidos.php
```

O processamento também é tentado quando a área do motorista ou os pedidos do cliente são carregados. Sem o agendamento, a expiração será processada no próximo pedido ao servidor, podendo haver atraso na atribuição seguinte.

### Configuração

- Antes do primeiro acesso administrativo, configure `ADMIN_BOOTSTRAP_EMAIL` e `ADMIN_BOOTSTRAP_PASSWORD` no `.env` local com credenciais únicas; a senha deve ter pelo menos 12 caracteres. Não publique o `.env`.
- O mapa do motorista usa tiles do OpenStreetMap por omissão. Para substituir o fornecedor, configure `MAP_TILE_URL` com um URL HTTPS autorizado, incluindo `{z}`, `{x}` e `{y}`, e preencha `MAP_ATTRIBUTION`. Sem coordenadas guardadas no pedido, a página mostra as moradas e informa que o mapa não está disponível.
- Ao calcular o percurso, o cliente envia a geometria GeoJSON da rota juntamente com as coordenadas. O servidor valida e guarda a geometria; a área do motorista apresenta a rota recebida, sem a recalcular. A pesquisa de locais e rotas já usa Nominatim e OSRM no formulário do cliente. Esses serviços e o fornecedor de tiles recebem pedidos relacionados com as localizações; em produção, escolha fornecedores adequados às suas necessidades de privacidade e utilização. A localização GPS do motorista, notificações push e pagamentos não são simulados nem ativados por esta configuração.
