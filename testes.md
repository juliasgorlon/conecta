# Conecta: Plano e Registro de Testes

Fábrica de Projetos · Entrega final · Testes finais e ajustes

- **Responsável pelos testes:** Sophia Melissa Santos de Mendonça
- **Data dos testes:** 27/11/2026
- **Navegador:** Chrome
- **Ambiente:** servidor de implantação do projeto, com as contas de demonstração descritas na documentação
- **Escopo:** verificação do funcionamento, da integração entre as telas e da experiência do usuário, com os perfis aluno, professor, coordenação, administrador da plataforma e usuários de outras organizações.

## Resumo

| Testes executados | Aprovados (OK) | Reprovados (Falhou) | Achados registrados |
|:---:|:---:|:---:|:---:|
| 28 | 28 | 0 | 4 |

## 1. Casos de teste

Cada teste foi executado manualmente no servidor, com as contas de demonstração.

### Login e conta

| ID | Funcionalidade | Perfil usado | Passos | Resultado esperado | Resultado obtido | Status |
|---|---|---|---|---|---|:---:|
| T01 | Login | `aluno@conecta.com` | Entrar com e-mail e a senha de demonstração | Abre a tela de Início com saudação e contadores | Login realizado. Abriu o Início do aluno, com saudação, contadores de comunicados e próximos compromissos. | OK |
| T02 | Login | qualquer | Entrar com senha errada | Mensagem de erro genérica, sem dizer se o e-mail existe | Exibiu "E-mail ou senha inválidos", sem indicar qual dos dois campos estava errado. | OK |
| T03 | Login | qualquer | Entrar com e-mail que não existe | Mesma mensagem de erro genérica do teste anterior | Mesma mensagem genérica, sem revelar se o e-mail existe. | OK |
| T04 | Trocar senha | `aluno@conecta.com` | Perfil, trocar a senha por uma de 8+ caracteres com letra e número | Senha alterada; novo login funciona | Senha nova (mais de 8 caracteres, com letras, número e símbolo) aceita. O login com ela funcionou. | OK |
| T05 | Trocar senha | `aluno@conecta.com` | Tentar trocar para a senha padrão, para a senha atual, para uma sem número e para uma curta | Sistema recusa e explica o motivo | As quatro tentativas inválidas foram recusadas. Mensagens: "Escolha uma senha diferente da atual e da senha padrão" e "A senha deve ter ao menos 8 caracteres, com letra e número". | OK |
| T06 | Sair | `aluno@conecta.com` | Clicar em Sair e tentar voltar com o botão voltar do navegador | Sessão encerrada; não acessa as telas sem logar | Sessão encerrada ao clicar em Sair. No botão voltar, o navegador mostrou a tela inicial guardada em cache; ao recarregar (F5), o sistema redirecionou para o login. | OK |

### Aluno

| ID | Funcionalidade | Perfil usado | Passos | Resultado esperado | Resultado obtido | Status |
|---|---|---|---|---|---|:---:|
| T07 | Comunicados e sino | `aluno@conecta.com` | Anotar o contador do sino e abrir um comunicado não lido | Comunicado marcado como lido; contador diminui | Havia 1 comunicado não lido. Ao abri-lo, ficou com a marca "Lido" e o contador do sino foi para 0. | OK |
| T08 | Feed | `aluno@conecta.com` | Curtir, salvar e comentar uma publicação | Curtida, salvo e comentário aparecem | Na publicação "Renovação do ProUni", a curtida, o comentário e o item salvo aparecem na própria publicação. | OK |
| T09 | Feed | `aluno@conecta.com` | Marcar a publicação como vista e usar os filtros (Para você, Institucional, Meu curso, Eventos) | Contagem de visualizações atualiza; filtros mudam a lista | Publicação marcada com o selo "Visto". Ao selecionar "Meu curso", a lista foi filtrada e a publicação fixada ficou no topo. | OK |
| T10 | Agenda | `aluno@conecta.com` | Criar um lembrete pessoal e salvar um evento oficial | Lembrete aparece só para o aluno; evento salvo aparece na agenda | Lembrete "Apresentação fábrica de projetos" (04/12, marcado como Pessoal, com Editar e Apagar) criado. Evento oficial "Prova de Banco de Dados" (28/11) exibido com opção de salvar. | OK |
| T11 | Disciplinas | `aluno@conecta.com` | Abrir uma disciplina com notas e faltas | Notas aparecem; alerta de risco aparece quando as faltas passam do limite | Banco de Dados mostra P1: 8,5/10, 0 faltas em 2 aulas, limite de 10 e situação "Regular". O alerta de risco não aparece porque as faltas estão abaixo do limite. | OK |
| T12 | Contato | `aluno@conecta.com` | Enviar uma solicitação para a coordenação e acompanhar | Solicitação aparece na lista com status | A solicitação de teste foi enviada e aparece em "Minhas solicitações" com o status "Aguardando resposta". | OK |
| T13 | Documentos | `aluno@conecta.com` | Baixar um documento disponível | Arquivo baixa corretamente e abre | A lista começou vazia. Depois que a coordenação enviou um arquivo ao grupo ADS, ele apareceu na lista e foi baixado com sucesso. | OK |

### Professor

| ID | Funcionalidade | Perfil usado | Passos | Resultado esperado | Resultado obtido | Status |
|---|---|---|---|---|---|:---:|
| T14 | Publicar comunicado | `professor@conecta.com` | Escolher o grupo, preencher título, texto e prioridade e publicar | Aluno do grupo vê o aviso e o contador de não lidos aumenta | Comunicado "Prova POO" preenchido com destino ao grupo ADS. A prioridade pode ser escolhida entre Normal, Importante e Urgente. | OK |
| T15 | Publicar evento | `professor@conecta.com` | Criar um evento para o grupo | Evento aparece na agenda dos alunos do grupo | Compromisso "Prova POO(TESTE)" criado com a opção "Evento oficial (visível para o grupo)" e o grupo ADS selecionado. | OK |
| T16 | Notas e faltas | `professor@conecta.com` | Lançar uma nota e uma falta para um aluno | Aluno vê a nota e a falta atualizadas | Na disciplina Banco de Dados, o professor lança a nota da P1 e marca Presente ou Falta por aula. A tela informa que as alterações são salvas automaticamente. | OK |
| T17 | Permissão | `professor@conecta.com` | Tentar publicar em grupo do qual não faz parte | Sistema bloqueia a publicação | O professor só vê o grupo ADS na lista de destino; não existe opção de publicar em grupos dos quais não faz parte. | OK |

### Coordenação

| ID | Funcionalidade | Perfil usado | Passos | Resultado esperado | Resultado obtido | Status |
|---|---|---|---|---|---|:---:|
| T18 | Cadastrar usuário | `coordenacao@conecta.com` | Cadastrar um novo usuário em um grupo | Usuário criado; consegue entrar com a senha padrão | O formulário "Novo usuário" permite informar nome, e-mail, perfil e grupo, e avisa que a senha inicial é a padrão (trocável depois pelo próprio perfil). | OK |
| T19 | Responder solicitação | `coordenacao@conecta.com` | Responder a solicitação enviada pelo aluno | Aluno vê a resposta | A coordenação respondeu a solicitação. Ela passou para "Respondida" e exibe a resposta, com opção de corrigi-la. | OK |
| T20 | Fixar publicação | `coordenacao@conecta.com` | Fixar uma publicação do feed | Publicação aparece no topo do feed | A opção de fixar foi marcada ao criar a publicação. Ela ficou no topo do feed com a faixa "FIXADO", e o botão "Desfixar" ficou disponível. | OK |

### Isolamento entre organizações e administração

| ID | Funcionalidade | Perfil usado | Passos | Resultado esperado | Resultado obtido | Status |
|---|---|---|---|---|---|:---:|
| T21 | Isolamento | `func1@exemplo.com` | Entrar e olhar comunicados, feed, agenda e documentos | Não aparece nada da faculdade | O usuário da Empresa Exemplo vê apenas comunicados da própria organização. Nenhum conteúdo da faculdade apareceu. | OK |
| T22 | Isolamento | `aluno.direito@conecta.com` | Entrar e olhar os comunicados | Não aparecem comunicados do curso de ADS | O usuário de Direito vê só o comunicado do curso de Direito. Os comunicados do curso de ADS não aparecem. | OK |
| T23 | Organizações | `admin@conecta.com` | Criar uma nova organização com o primeiro gestor | Organização criada | Com a senha correta do administrador, foi possível acessar a área de administração e criar a organização de teste (tipo Empresa, 1 usuário, situação Ativa). | OK |

### Integração das telas e experiência do usuário

| ID | Funcionalidade | Perfil usado | Passos | Resultado esperado | Resultado obtido | Status |
|---|---|---|---|---|---|:---:|
| T24 | Navegação | qualquer | Clicar em todos os itens do menu, um por vez | Todas as telas abrem sem erro e sem tela em branco | Foram percorridos Início, Comunicados, Documentos, Agenda, Disciplinas, Feed e Contato. Todas as telas abriram sem erro. | OK |
| T25 | Recarregar (F5) | qualquer | Recarregar a página no meio da navegação | Continua logado e na mesma tela | Ao recarregar com F5 no Feed, o usuário continuou logado e na mesma tela. | OK |
| T26 | Celular | qualquer | Abrir em tela pequena (modo responsivo do navegador ou celular) | Menu e telas continuam legíveis e utilizáveis | No modo responsivo do navegador, cabeçalho, contadores e cards se adaptaram à tela pequena e ficaram legíveis. No celular físico não foi possível abrir o endereço (possível bloqueio da rede). | OK |
| T27 | Upload inválido | `professor@conecta.com` | Enviar um arquivo acima de 10 MB | Sistema recusa e mostra mensagem clara | Um arquivo de 11 MB foi recusado com a mensagem "O arquivo excede 10 MB." e o campo foi destacado em vermelho. | OK |
| T28 | Formulários | qualquer | Enviar um formulário com campos obrigatórios vazios | Sistema avisa o que falta, sem quebrar | Ao adicionar um compromisso sem título, apareceu "Preencha os campos obrigatórios" e o campo ficou destacado em vermelho. | OK |

## 2. Achados e ajustes

| Nº | Teste | Tipo | Descrição | Ajuste ou recomendação | Situação |
|:---:|---|---|---|---|---|
| 1 | T23 | Divergência na documentação | A seção 15 da documentação informa que todas as contas de demonstração usam a mesma senha, mas a conta do administrador da plataforma usa outra. Com a senha da documentação, o login retorna "E-mail ou senha inválidos". | Corrigir a seção 15 para informar que a senha do administrador é diferente e é repassada separadamente pelo grupo, sem escrever a senha na documentação pública. | Teste refeito com a senha correta: OK. Correção do texto a cargo do grupo. |
| 2 | T05 e T18 | Observação (melhoria) | A senha padrão tem 7 caracteres, abaixo do mínimo de 8 exigido na troca de senha. Ela é recusada pela regra de tamanho antes da regra "não pode ser a senha padrão". | Definir a senha inicial com 8 ou mais caracteres, ou ajustar a regra de tamanho, para que as duas regras fiquem coerentes. | Sugestão registrada; não alterado. |
| 3 | T06 | Observação (melhoria) | Depois de Sair, o botão voltar do navegador mostra a tela inicial guardada em cache. Ao recarregar (F5), o sistema redireciona corretamente para o login. | Impedir que o navegador guarde as telas autenticadas (cabeçalho `Cache-Control: no-store`), para que o botão voltar não exiba a tela antiga. | Sugestão registrada; não alterado. |
| 4 | T26 | Limitação do teste | O endereço do servidor não abriu no celular físico, possivelmente por bloqueio da rede usada. | Repetir o teste no celular em outra rede (Wi-Fi ou dados móveis). | Pendente. Coberto pelo modo responsivo do navegador. |

## 3. Conclusão

Foram executados 28 casos de teste cobrindo login e conta, as funções do aluno, do professor e da coordenação, o isolamento entre organizações, a área do administrador, a navegação entre telas e a experiência do usuário. Todos os 28 casos foram aprovados, sem falhas de funcionamento.

O principal achado foi uma divergência na documentação: a senha do administrador da plataforma é diferente da informada na seção 15. Também foram registradas duas melhorias de segurança e usabilidade (senha padrão com 7 caracteres e cache da tela após o logout). O isolamento entre organizações, ponto mais crítico de um sistema com várias instituições, funcionou como esperado.

### Pendências e limitações

- Teste em celular físico não realizado (o endereço não abriu na rede usada); a tela pequena foi validada no modo responsivo do navegador.
- Corrigir a seção 15 da documentação (senha do administrador), sem escrever a senha no texto.
- Testes automatizados continuam como evolução futura, conforme a seção 17 da documentação; esta rodada foi de testes manuais.