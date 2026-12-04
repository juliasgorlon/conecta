# Conecta

Portal de comunicação para faculdades e empresas. Reúne comunicados, documentos, agenda, feed de notícias, contato com a coordenação e, para faculdades, disciplinas com notas e faltas.

O sistema atende **várias organizações** (faculdades e empresas) ao mesmo tempo. Cada uma tem seus próprios grupos (cursos ou departamentos) e nenhuma enxerga os dados da outra.

## Tecnologias

| Camada | Tecnologia |
|---|---|
| Backend | PHP 8.4 puro (PDO, sem framework) |
| Banco de dados | MySQL 8 |
| Frontend | HTML, CSS e JavaScript puros |
| Comunicação | API JSON consumida com `fetch` (AJAX) |

## Funcionalidades

- **Login** com e-mail e senha. Todo usuário novo recebe a senha padrão `Abc@123`, que pode ser trocada quando a pessoa quiser, pelo próprio perfil.
- **Comunicados** direcionados a um grupo ou a toda a organização, com prioridade e controle de leitura.
- **Documentos** com envio e download de PDF, imagens e arquivos do Office (até 10 MB).
- **Feed** institucional com filtros (Para você, Institucional, Meu curso e Eventos), aviso fixado no topo, selo, imagem, "marcar como visto" com contagem de visualizações, curtidas, itens salvos e comentários. Mostra também o próximo evento, o prazo importante e os contatos da coordenação.
- **Agenda** com eventos oficiais dos grupos e lembretes pessoais (visíveis só para o dono).
- **Contato** com a coordenação: o usuário envia uma solicitação e acompanha a resposta.
- **Disciplinas, notas e faltas** (somente organizações do tipo faculdade): o professor lança, o aluno consulta e recebe alerta de risco por faltas.
- **Administração:** cadastro de usuários e grupos pela coordenação, e de organizações pelo administrador da plataforma.

## Perfis e permissões

Os três perfis têm nomes diferentes conforme o tipo da organização:

| Perfil | Faculdade | Empresa | O que pode fazer |
|---|---|---|---|
| Membro | Aluno | Funcionário | Consultar e baixar documentos, ler o feed, curtir, salvar e comentar, criar lembretes pessoais e falar com a coordenação. **Não publica.** |
| Instrutor | Professor | Líder / Instrutor | Tudo do membro, mais publicar comunicados, documentos, feed e eventos **nos seus grupos**. Na faculdade, lança notas e faltas das suas disciplinas. |
| Gestor | Coordenação | Coordenação / RH | Tudo do instrutor no escopo dos seus grupos (ou de toda a organização, no caso do gestor global). Cadastra usuários, gerencia grupos e responde solicitações. |

Existe ainda o **administrador da plataforma**, que não pertence a nenhuma organização e serve apenas para criar organizações e o primeiro gestor de cada uma.

## Como executar

**Requisitos:** PHP 8.4 (com as extensões `pdo_mysql`, `mbstring`, `fileinfo` e `openssl`) e MySQL 8.

1. **Configurar a conexão.** Copie `config.example.php` para `config.php` e troque `TROQUE-ESTA-SENHA` por uma senha de sua escolha para o usuário `conecta` do banco.
2. **Criar o banco e o usuário.** No MySQL, como `root`, execute o arquivo `database/criar_banco.sql`, trocando `@@SENHA@@` pela mesma senha que você colocou no `config.php`.
3. **Criar as tabelas e os dados de exemplo.** Na pasta do projeto, execute:
   ```
   php database/instalar.php --seed
   ```
   Esse comando apaga e recria todas as tabelas.
4. **Iniciar o servidor:**
   ```
   php -S localhost:8000 -t public public/router.php
   ```
5. **Acessar:** abra <http://localhost:8000> no navegador.

## Contas de demonstração

A senha de todas as contas é `Abc@123`, **exceto a do administrador da plataforma**, que é diferente. A senha do administrador não é publicada neste repositório e é informada pelo grupo.

| Perfil | E-mail |
|---|---|
| Aluno | `aluno@conecta.com`, `aluna2@conecta.com`, `aluno.direito@conecta.com` |
| Professor | `professor@conecta.com`, `professor2@conecta.com` |
| Coordenação (Faculdade) | `coordenacao@conecta.com` (ADS), `coord.direito@conecta.com` (Direito) |
| Funcionário (Empresa) | `func1@exemplo.com`, `func2@exemplo.com` |
| Líder (Empresa) | `lider@exemplo.com` |
| Coordenação / RH (Empresa) | `gestor.ti@exemplo.com` (grupo TI), `rh@exemplo.com` (gestor global) |
| Administrador da plataforma | `admin@conecta.com` |
## Estrutura do projeto

```
public/      Única pasta acessada pelo navegador
  index.html, login.html, style.css
  js/        Código do frontend (api.js, ui.js, app.js e uma página por assunto em paginas/)
  api/       Ponto de entrada da API (index.php)
src/         Código PHP do servidor
  Controllers/   Um controller por assunto (comunicados, documentos, feed, agenda...)
  Escopo.php     Todas as regras de permissão do sistema
  Router.php, Auth.php, Sessao.php, Upload.php, Validador.php ...
database/    schema.sql (tabelas), seed.sql (dados de exemplo), seed-images/ (imagens do feed de exemplo), criar_banco.sql, instalar.php
storage/     Arquivos enviados pelos usuários (fora da pasta pública)
config.example.php   Modelo de configuração (copiar para config.php com a senha do banco)
```

## Banco de dados

São 22 tabelas, organizadas em módulos:

| Módulo | Tabelas |
|---|---|
| Organização e usuários | `organizacoes`, `usuarios`, `grupos`, `usuario_grupos` |
| Comunicação | `comunicados`, `comunicado_leituras`, `mensagens_contato` |
| Feed | `publicacoes`, `comentarios`, `curtidas`, `publicacoes_salvas`, `publicacao_visualizacoes` |
| Documentos | `documentos` |
| Agenda | `eventos`, `eventos_salvos` |
| Acadêmico | `disciplinas`, `disciplina_instrutores`, `disciplina_membros`, `avaliacoes`, `notas`, `aulas`, `frequencias` |

Toda tabela de conteúdo guarda a organização (e, quando for o caso, o grupo) a que pertence. É isso que garante o isolamento entre organizações.

## Segurança

- Senhas guardadas com `password_hash` (nunca em texto puro).
- Sessão em cookie `HttpOnly` e `SameSite=Lax`, com troca do identificador a cada login.
- Token CSRF em toda requisição que altera dados.
- Consultas ao banco com PDO e *prepared statements* (protege contra SQL injection).
- Todo texto exibido na tela é escapado (protege contra XSS).
- Upload validado pela extensão **e** pelo conteúdo real do arquivo, com limite de 10 MB, nome aleatório e armazenamento fora da pasta pública. O download passa pelo PHP, que confere a permissão.
- Todas as permissões são verificadas no servidor, a cada requisição. Esconder um botão na tela não é a única proteção.

## Feito por

- Ana Clara Gambini
- Beatriz Martins
- Isadora Arantes
- Julia Sgorlon
- Layane Valsecchi
- Sophia Melissa
