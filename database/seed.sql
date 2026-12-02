INSERT INTO organizacoes (id, nome, tipo) VALUES (1, 'Universidade de Marília', 'faculdade'), (2, 'Empresa Exemplo', 'empresa');

INSERT INTO grupos (id, organizacao_id, nome, codigo) VALUES
 (1, 1, 'Análise e Desenvolvimento de Sistemas', 'ADS'),
 (2, 1, 'Direito', 'DIR'),
 (3, 2, 'Recursos Humanos', 'RH'),
 (4, 2, 'Tecnologia da Informação', 'TI');

INSERT INTO usuarios (id, organizacao_id, nome, email, senha_hash, perfil, gestor_global) VALUES
 (1, NULL, 'Administrador da Plataforma', 'admin@conecta.com', '$2y$12$eK44orrptQs9LXpzBjoDKe1gMYTQIHvcpXrWlfJjfezczNy66CYCy', 'admin_plataforma', 0),
 (2, 1, 'Marta Coordenadora ADS', 'coordenacao@conecta.com', '$2y$12$eK44orrptQs9LXpzBjoDKe1gMYTQIHvcpXrWlfJjfezczNy66CYCy', 'gestor', 0),
 (3, 1, 'Paulo Coordenador Direito', 'coord.direito@conecta.com', '$2y$12$eK44orrptQs9LXpzBjoDKe1gMYTQIHvcpXrWlfJjfezczNy66CYCy', 'gestor', 0),
 (4, 1, 'Carlos Professor', 'professor@conecta.com', '$2y$12$eK44orrptQs9LXpzBjoDKe1gMYTQIHvcpXrWlfJjfezczNy66CYCy', 'instrutor', 0),
 (5, 1, 'Helena Professora', 'professor2@conecta.com', '$2y$12$eK44orrptQs9LXpzBjoDKe1gMYTQIHvcpXrWlfJjfezczNy66CYCy', 'instrutor', 0),
 (6, 1, 'João Silva', 'aluno@conecta.com', '$2y$12$eK44orrptQs9LXpzBjoDKe1gMYTQIHvcpXrWlfJjfezczNy66CYCy', 'membro', 0),
 (7, 1, 'Ana Souza', 'aluna2@conecta.com', '$2y$12$eK44orrptQs9LXpzBjoDKe1gMYTQIHvcpXrWlfJjfezczNy66CYCy', 'membro', 0),
 (8, 1, 'Pedro Lima', 'aluno.direito@conecta.com', '$2y$12$eK44orrptQs9LXpzBjoDKe1gMYTQIHvcpXrWlfJjfezczNy66CYCy', 'membro', 0),
 (9, 2, 'Renata RH', 'rh@exemplo.com', '$2y$12$eK44orrptQs9LXpzBjoDKe1gMYTQIHvcpXrWlfJjfezczNy66CYCy', 'gestor', 1),
 (10, 2, 'Tiago Gestor TI', 'gestor.ti@exemplo.com', '$2y$12$eK44orrptQs9LXpzBjoDKe1gMYTQIHvcpXrWlfJjfezczNy66CYCy', 'gestor', 0),
 (11, 2, 'Lívia Líder TI', 'lider@exemplo.com', '$2y$12$eK44orrptQs9LXpzBjoDKe1gMYTQIHvcpXrWlfJjfezczNy66CYCy', 'instrutor', 0),
 (12, 2, 'Fábio Funcionário TI', 'func1@exemplo.com', '$2y$12$eK44orrptQs9LXpzBjoDKe1gMYTQIHvcpXrWlfJjfezczNy66CYCy', 'membro', 0),
 (13, 2, 'Bruna Funcionária RH', 'func2@exemplo.com', '$2y$12$eK44orrptQs9LXpzBjoDKe1gMYTQIHvcpXrWlfJjfezczNy66CYCy', 'membro', 0);
INSERT INTO usuario_grupos (usuario_id, grupo_id) VALUES
 (2, 1), (3, 2), (4, 1), (5, 2), (6, 1), (7, 1), (8, 2),
 (10, 4), (11, 4), (12, 4), (13, 3);

INSERT INTO comunicados (id, organizacao_id, grupo_id, titulo, corpo, prioridade, criado_por) VALUES
 (1, 1, 1, 'Prova de Banco de Dados adiada', 'A prova foi remarcada para a próxima semana. Revisem os capítulos 3 e 4.', 'importante', 4),
 (2, 1, 2, 'Aula de Direito Civil no auditório', 'A aula de quinta será no auditório principal.', 'normal', 5),
 (3, 2, NULL, 'Recesso de fim de ano', 'O expediente será encerrado às 12h na véspera do recesso.', 'normal', 9),
 (4, 2, 4, 'Manutenção do servidor', 'Sábado haverá manutenção programada. Salvem seus trabalhos.', 'urgente', 11);

INSERT INTO publicacoes (id, organizacao_id, grupo_id, titulo, texto, categoria, selo, chamada, fixada, imagem_caminho, imagem_mime, criado_por, criado_em) VALUES
 (1, 1, NULL, 'Renovação do ProUni', 'A renovação mantém a regularidade do benefício para o próximo período letivo. Consulte sua situação com antecedência e procure a Coordenação caso precise de orientação.', 'institucional', 'IMPORTANTE', 'Prazo final em 05 de dezembro.', 1, '1/seed-prouni.jpg', 'image/jpeg', 2, DATE_SUB(NOW(), INTERVAL 1 DAY)),
 (2, 1, 1, 'Hackathon de Tecnologia', 'Uma maratona para transformar conhecimento em solução. O desafio valoriza colaboração, criatividade e apresentação de ideias, uma oportunidade de ampliar o portfólio e conhecer estudantes de diferentes áreas.', 'curso', 'TECNOLOGIA E INOVAÇÃO', NULL, 0, '1/seed-hackathon.jpg', 'image/jpeg', 2, DATE_SUB(NOW(), INTERVAL 3 DAY)),
 (3, 1, NULL, 'Semana de Psicologia', 'A programação propõe diferentes olhares sobre a escuta, os vínculos e a vida contemporânea. Um espaço de troca entre estudantes, profissionais convidados e comunidade acadêmica.', 'evento', 'EVENTO ACADÊMICO', NULL, 0, '1/seed-psicologia.jpg', 'image/jpeg', 3, DATE_SUB(NOW(), INTERVAL 10 DAY)),
 (4, 1, NULL, 'Ação de vacinação', 'A ação extensionista aproxima formação e cuidado coletivo. Além de contribuir com a prevenção, os estudantes vivenciam na prática o atendimento e a orientação em saúde.', 'evento', 'SAÚDE E COMUNIDADE', NULL, 0, '1/seed-vacinacao.jpg', 'image/jpeg', 3, DATE_SUB(NOW(), INTERVAL 20 DAY)),
 (5, 1, NULL, 'Suspensão das aulas presenciais', 'A medida preventiva prioriza a segurança de estudantes e colaboradores diante das condições climáticas previstas. Acompanhe os canais oficiais para eventuais atualizações.', 'institucional', 'COMUNICADO OFICIAL', NULL, 0, '1/seed-suspensao-aulas.jpg', 'image/jpeg', 2, DATE_SUB(NOW(), INTERVAL 30 DAY)),
 (6, 1, 2, 'Palestra de Direito Digital', 'Palestra aberta aos alunos de Direito sobre proteção de dados e a LGPD. Traga suas dúvidas.', 'curso', 'PALESTRA', NULL, 0, NULL, NULL, 5, DATE_SUB(NOW(), INTERVAL 2 DAY)),
 (7, 2, 4, 'Treinamento de segurança da informação', 'Todos da TI devem concluir o treinamento até sexta.', 'curso', 'TREINAMENTO', NULL, 0, NULL, NULL, 10, DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO comentarios (organizacao_id, publicacao_id, autor_id, texto) VALUES
 (1, 2, 7, 'As equipes podem reunir alunos de cursos diferentes?'),
 (1, 2, 2, 'Sim! Cada equipe pode ter até 5 integrantes de qualquer curso.'),
 (1, 1, 6, 'Obrigado pelo aviso!');

INSERT INTO curtidas (publicacao_id, usuario_id) VALUES (1, 6), (1, 7), (1, 8), (2, 6), (2, 7), (3, 7);

INSERT INTO publicacao_visualizacoes (publicacao_id, usuario_id) VALUES
 (1, 2), (1, 3), (1, 4), (1, 5), (1, 7), (1, 8),
 (2, 3), (2, 4), (2, 7),
 (3, 4), (3, 5),
 (4, 3),
 (5, 2), (5, 3), (5, 4), (5, 5), (5, 7), (5, 8);

INSERT INTO eventos (id, organizacao_id, grupo_id, usuario_id, titulo, descricao, tipo, data, hora_inicio, oficial, criado_por) VALUES
 (1, 1, 1, NULL, 'Prova de Banco de Dados', 'Prova P1', 'prova', DATE_ADD(CURDATE(), INTERVAL 7 DAY), '19:00:00', 1, 4),
 (2, 1, 2, NULL, 'Palestra de Direito Digital', NULL, 'palestra', DATE_ADD(CURDATE(), INTERVAL 10 DAY), '20:00:00', 1, 5),
 (3, 2, 4, NULL, 'Reunião de planejamento TI', NULL, 'reuniao', DATE_ADD(CURDATE(), INTERVAL 3 DAY), '10:00:00', 1, 11),
 (4, 1, 1, NULL, 'Hackathon de Tecnologia', 'Bloco 6', 'evento', DATE_ADD(CURDATE(), INTERVAL 5 DAY), '18:00:00', 1, 2),
 (5, 1, 1, NULL, 'Entrega do Projeto Web', 'Portal acadêmico', 'atividade', DATE_ADD(CURDATE(), INTERVAL 4 DAY), '23:59:00', 1, 4);

INSERT INTO disciplinas (id, organizacao_id, grupo_id, nome, codigo, limite_faltas) VALUES
 (1, 1, 1, 'Banco de Dados', 'BD01', 10),
 (2, 1, 2, 'Direito Civil', 'DC01', 12);

INSERT INTO disciplina_instrutores (disciplina_id, usuario_id) VALUES (1, 4), (2, 5);
INSERT INTO disciplina_membros (disciplina_id, usuario_id) VALUES (1, 6), (1, 7), (2, 8);

INSERT INTO avaliacoes (id, organizacao_id, disciplina_id, nome, nota_maxima) VALUES
 (1, 1, 1, 'P1', 10), (2, 1, 2, 'Trabalho 1', 10);
INSERT INTO notas (organizacao_id, avaliacao_id, nota_maxima, membro_id, valor) VALUES
 (1, 1, 10, 6, 8.50), (1, 2, 10, 8, 7.00);

INSERT INTO aulas (id, organizacao_id, disciplina_id, data) VALUES
 (1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 14 DAY)),
 (2, 1, 1, DATE_SUB(CURDATE(), INTERVAL 7 DAY));
INSERT INTO frequencias (organizacao_id, aula_id, membro_id, presente) VALUES
 (1, 1, 6, 1), (1, 1, 7, 0), (1, 2, 6, 1), (1, 2, 7, 1);
