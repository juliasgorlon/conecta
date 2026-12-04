<?php
Router::add('GET', '/ping', fn() => ['ok' => true], true);

Router::add('POST', '/login', ['AuthController', 'login'], true);
Router::add('GET', '/eu', ['AuthController', 'eu']);
Router::add('POST', '/logout', ['AuthController', 'logout']);
Router::add('POST', '/trocar-senha', ['AuthController', 'trocarSenha']);

Router::add('GET', '/plataforma/organizacoes', ['PlataformaController', 'listar']);
Router::add('POST', '/plataforma/organizacoes', ['PlataformaController', 'criar']);
Router::add('PUT', '/plataforma/organizacoes/{id}', ['PlataformaController', 'atualizar']);
Router::add('POST', '/plataforma/organizacoes/{id}/gestor', ['PlataformaController', 'criarGestor']);

Router::add('GET', '/grupos', ['GruposController', 'listar']);
Router::add('POST', '/grupos', ['GruposController', 'criar']);
Router::add('PUT', '/grupos/{id}', ['GruposController', 'atualizar']);
Router::add('GET', '/usuarios', ['UsuariosController', 'listar']);
Router::add('POST', '/usuarios', ['UsuariosController', 'criar']);
Router::add('PUT', '/usuarios/{id}', ['UsuariosController', 'atualizar']);
Router::add('DELETE', '/usuarios/{id}', ['UsuariosController', 'apagar']);
Router::add('POST', '/usuarios/{id}/resetar-senha', ['UsuariosController', 'resetarSenha']);

Router::add('GET', '/comunicados', ['ComunicadosController', 'listar']);
Router::add('POST', '/comunicados', ['ComunicadosController', 'criar']);
Router::add('GET', '/comunicados/{id}', ['ComunicadosController', 'obter']);
Router::add('PUT', '/comunicados/{id}', ['ComunicadosController', 'atualizar']);
Router::add('DELETE', '/comunicados/{id}', ['ComunicadosController', 'apagar']);
Router::add('POST', '/comunicados/{id}/lido', ['ComunicadosController', 'marcarLido']);

Router::add('GET', '/documentos', ['DocumentosController', 'listar']);
Router::add('POST', '/documentos', ['DocumentosController', 'criar']);
Router::add('GET', '/documentos/{id}/download', ['DocumentosController', 'baixar']);
Router::add('DELETE', '/documentos/{id}', ['DocumentosController', 'apagar']);

Router::add('GET', '/feed', ['FeedController', 'listar']);
Router::add('POST', '/feed', ['FeedController', 'criar']);
Router::add('DELETE', '/feed/{id}', ['FeedController', 'apagar']);
Router::add('GET', '/feed/{id}/imagem', ['FeedController', 'imagem']);
Router::add('POST', '/feed/{id}/curtir', ['FeedController', 'curtir']);
Router::add('POST', '/feed/{id}/salvar', ['FeedController', 'salvar']);
Router::add('POST', '/feed/{id}/visto', ['FeedController', 'visto']);
Router::add('POST', '/feed/{id}/fixar', ['FeedController', 'fixar']);
Router::add('GET', '/feed/{id}/comentarios', ['FeedController', 'comentarios']);
Router::add('POST', '/feed/{id}/comentarios', ['FeedController', 'comentar']);

Router::add('GET', '/agenda', ['AgendaController', 'listar']);
Router::add('POST', '/agenda', ['AgendaController', 'criar']);
Router::add('PUT', '/agenda/{id}', ['AgendaController', 'atualizar']);
Router::add('DELETE', '/agenda/{id}', ['AgendaController', 'apagar']);
Router::add('POST', '/agenda/{id}/salvar', ['AgendaController', 'salvar']);

Router::add('GET', '/disciplinas', ['AcademicoController', 'listar']);
Router::add('POST', '/disciplinas', ['AcademicoController', 'criar']);
Router::add('GET', '/disciplinas/{id}', ['AcademicoController', 'obter']);
Router::add('PUT', '/disciplinas/{id}', ['AcademicoController', 'atualizar']);
Router::add('POST', '/disciplinas/{id}/avaliacoes', ['AcademicoController', 'criarAvaliacao']);
Router::add('POST', '/disciplinas/{id}/aulas', ['AcademicoController', 'criarAula']);
Router::add('PUT', '/notas', ['AcademicoController', 'lancarNota']);
Router::add('PUT', '/faltas', ['AcademicoController', 'lancarFalta']);

Router::add('GET', '/contato', ['ContatoController', 'listar']);
Router::add('POST', '/contato', ['ContatoController', 'criar']);
Router::add('GET', '/contato/{id}', ['ContatoController', 'obter']);
Router::add('POST', '/contato/{id}/responder', ['ContatoController', 'responder']);
