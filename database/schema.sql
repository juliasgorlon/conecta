SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS frequencias, aulas, notas, avaliacoes, disciplina_membros, disciplina_instrutores, disciplinas,
  eventos_salvos, eventos, documentos, publicacao_visualizacoes, publicacoes_salvas, curtidas, comentarios, publicacoes,
  mensagens_contato, comunicado_leituras, comunicados, usuario_grupos, grupos, usuarios, organizacoes;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE organizacoes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(150) NOT NULL,
  tipo ENUM('faculdade','empresa') NOT NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE usuarios (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organizacao_id BIGINT UNSIGNED NULL,
  nome VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL,
  senha_hash VARCHAR(255) NOT NULL,
  perfil ENUM('membro','instrutor','gestor','admin_plataforma') NOT NULL,
  gestor_global TINYINT(1) NOT NULL DEFAULT 0,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_usuarios_email (email),
  KEY ix_usuarios_org (organizacao_id, perfil),
  CONSTRAINT fk_usuarios_org FOREIGN KEY (organizacao_id) REFERENCES organizacoes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE grupos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organizacao_id BIGINT UNSIGNED NOT NULL,
  nome VARCHAR(150) NOT NULL,
  codigo VARCHAR(30) NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_grupos_nome (organizacao_id, nome),
  CONSTRAINT fk_grupos_org FOREIGN KEY (organizacao_id) REFERENCES organizacoes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE usuario_grupos (
  usuario_id BIGINT UNSIGNED NOT NULL,
  grupo_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (usuario_id, grupo_id),
  CONSTRAINT fk_ug_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  CONSTRAINT fk_ug_grupo FOREIGN KEY (grupo_id) REFERENCES grupos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE comunicados (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organizacao_id BIGINT UNSIGNED NOT NULL,
  grupo_id BIGINT UNSIGNED NULL,
  disciplina_id BIGINT UNSIGNED NULL,
  titulo VARCHAR(200) NOT NULL,
  corpo TEXT NOT NULL,
  prioridade ENUM('normal','importante','urgente') NOT NULL DEFAULT 'normal',
  criado_por BIGINT UNSIGNED NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_com_org (organizacao_id, grupo_id, criado_em),
  CONSTRAINT fk_com_org FOREIGN KEY (organizacao_id) REFERENCES organizacoes(id) ON DELETE CASCADE,
  CONSTRAINT fk_com_grupo FOREIGN KEY (grupo_id) REFERENCES grupos(id) ON DELETE CASCADE,
  CONSTRAINT fk_com_autor FOREIGN KEY (criado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE comunicado_leituras (
  comunicado_id BIGINT UNSIGNED NOT NULL,
  usuario_id BIGINT UNSIGNED NOT NULL,
  lido_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (comunicado_id, usuario_id),
  CONSTRAINT fk_cl_com FOREIGN KEY (comunicado_id) REFERENCES comunicados(id) ON DELETE CASCADE,
  CONSTRAINT fk_cl_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE mensagens_contato (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organizacao_id BIGINT UNSIGNED NOT NULL,
  grupo_id BIGINT UNSIGNED NOT NULL,
  disciplina_id BIGINT UNSIGNED NULL,
  destinatario_id BIGINT UNSIGNED NULL,
  autor_id BIGINT UNSIGNED NOT NULL,
  assunto VARCHAR(200) NOT NULL,
  mensagem TEXT NOT NULL,
  resposta TEXT NULL,
  respondido_por BIGINT UNSIGNED NULL,
  respondido_em TIMESTAMP NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_mc_grupo (organizacao_id, grupo_id),
  CONSTRAINT fk_mc_org FOREIGN KEY (organizacao_id) REFERENCES organizacoes(id) ON DELETE CASCADE,
  CONSTRAINT fk_mc_grupo FOREIGN KEY (grupo_id) REFERENCES grupos(id) ON DELETE CASCADE,
  CONSTRAINT fk_mc_autor FOREIGN KEY (autor_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  CONSTRAINT fk_mc_resp FOREIGN KEY (respondido_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE publicacoes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organizacao_id BIGINT UNSIGNED NOT NULL,
  grupo_id BIGINT UNSIGNED NULL,
  disciplina_id BIGINT UNSIGNED NULL,
  titulo VARCHAR(200) NOT NULL,
  texto TEXT NOT NULL,
  categoria VARCHAR(40) NOT NULL DEFAULT 'institucional',
  selo VARCHAR(40) NULL,
  chamada VARCHAR(160) NULL,
  fixada TINYINT(1) NOT NULL DEFAULT 0,
  imagem_caminho VARCHAR(255) NULL,
  imagem_mime VARCHAR(100) NULL,
  criado_por BIGINT UNSIGNED NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_pub_org (organizacao_id, grupo_id, criado_em),
  CONSTRAINT fk_pub_org FOREIGN KEY (organizacao_id) REFERENCES organizacoes(id) ON DELETE CASCADE,
  CONSTRAINT fk_pub_grupo FOREIGN KEY (grupo_id) REFERENCES grupos(id) ON DELETE CASCADE,
  CONSTRAINT fk_pub_autor FOREIGN KEY (criado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE comentarios (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organizacao_id BIGINT UNSIGNED NOT NULL,
  publicacao_id BIGINT UNSIGNED NOT NULL,
  autor_id BIGINT UNSIGNED NOT NULL,
  texto VARCHAR(1000) NOT NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_comentarios_pub (publicacao_id, criado_em),
  CONSTRAINT fk_cm_org FOREIGN KEY (organizacao_id) REFERENCES organizacoes(id) ON DELETE CASCADE,
  CONSTRAINT fk_cm_pub FOREIGN KEY (publicacao_id) REFERENCES publicacoes(id) ON DELETE CASCADE,
  CONSTRAINT fk_cm_autor FOREIGN KEY (autor_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE curtidas (
  publicacao_id BIGINT UNSIGNED NOT NULL,
  usuario_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (publicacao_id, usuario_id),
  CONSTRAINT fk_cu_pub FOREIGN KEY (publicacao_id) REFERENCES publicacoes(id) ON DELETE CASCADE,
  CONSTRAINT fk_cu_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE publicacoes_salvas (
  publicacao_id BIGINT UNSIGNED NOT NULL,
  usuario_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (publicacao_id, usuario_id),
  CONSTRAINT fk_ps_pub FOREIGN KEY (publicacao_id) REFERENCES publicacoes(id) ON DELETE CASCADE,
  CONSTRAINT fk_ps_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE publicacao_visualizacoes (
  publicacao_id BIGINT UNSIGNED NOT NULL,
  usuario_id BIGINT UNSIGNED NOT NULL,
  visto_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (publicacao_id, usuario_id),
  CONSTRAINT fk_pv_pub FOREIGN KEY (publicacao_id) REFERENCES publicacoes(id) ON DELETE CASCADE,
  CONSTRAINT fk_pv_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE documentos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organizacao_id BIGINT UNSIGNED NOT NULL,
  grupo_id BIGINT UNSIGNED NULL,
  disciplina_id BIGINT UNSIGNED NULL,
  titulo VARCHAR(200) NOT NULL,
  categoria VARCHAR(40) NOT NULL DEFAULT 'geral',
  caminho VARCHAR(255) NOT NULL,
  nome_original VARCHAR(255) NOT NULL,
  mime VARCHAR(100) NOT NULL,
  tamanho INT UNSIGNED NOT NULL,
  criado_por BIGINT UNSIGNED NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_doc_org (organizacao_id, grupo_id),
  CONSTRAINT fk_doc_org FOREIGN KEY (organizacao_id) REFERENCES organizacoes(id) ON DELETE CASCADE,
  CONSTRAINT fk_doc_grupo FOREIGN KEY (grupo_id) REFERENCES grupos(id) ON DELETE CASCADE,
  CONSTRAINT fk_doc_autor FOREIGN KEY (criado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE eventos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organizacao_id BIGINT UNSIGNED NOT NULL,
  grupo_id BIGINT UNSIGNED NULL,
  usuario_id BIGINT UNSIGNED NULL,
  titulo VARCHAR(200) NOT NULL,
  descricao TEXT NULL,
  tipo VARCHAR(30) NOT NULL DEFAULT 'atividade',
  data DATE NOT NULL,
  hora_inicio TIME NULL,
  hora_fim TIME NULL,
  oficial TINYINT(1) NOT NULL DEFAULT 0,
  criado_por BIGINT UNSIGNED NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_ev_org (organizacao_id, data),
  KEY ix_ev_usuario (usuario_id, data),
  CONSTRAINT fk_ev_org FOREIGN KEY (organizacao_id) REFERENCES organizacoes(id) ON DELETE CASCADE,
  CONSTRAINT fk_ev_grupo FOREIGN KEY (grupo_id) REFERENCES grupos(id) ON DELETE CASCADE,
  CONSTRAINT fk_ev_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  CONSTRAINT fk_ev_autor FOREIGN KEY (criado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE eventos_salvos (
  evento_id BIGINT UNSIGNED NOT NULL,
  usuario_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (evento_id, usuario_id),
  CONSTRAINT fk_es_evento FOREIGN KEY (evento_id) REFERENCES eventos(id) ON DELETE CASCADE,
  CONSTRAINT fk_es_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE disciplinas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organizacao_id BIGINT UNSIGNED NOT NULL,
  grupo_id BIGINT UNSIGNED NOT NULL,
  nome VARCHAR(150) NOT NULL,
  codigo VARCHAR(30) NULL,
  limite_faltas INT UNSIGNED NOT NULL DEFAULT 10,
  KEY ix_disc_grupo (organizacao_id, grupo_id),
  CONSTRAINT fk_disc_org FOREIGN KEY (organizacao_id) REFERENCES organizacoes(id) ON DELETE CASCADE,
  CONSTRAINT fk_disc_grupo FOREIGN KEY (grupo_id) REFERENCES grupos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE disciplina_instrutores (
  disciplina_id BIGINT UNSIGNED NOT NULL,
  usuario_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (disciplina_id, usuario_id),
  CONSTRAINT fk_di_disc FOREIGN KEY (disciplina_id) REFERENCES disciplinas(id) ON DELETE CASCADE,
  CONSTRAINT fk_di_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE disciplina_membros (
  disciplina_id BIGINT UNSIGNED NOT NULL,
  usuario_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (disciplina_id, usuario_id),
  CONSTRAINT fk_dm_disc FOREIGN KEY (disciplina_id) REFERENCES disciplinas(id) ON DELETE CASCADE,
  CONSTRAINT fk_dm_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE avaliacoes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organizacao_id BIGINT UNSIGNED NOT NULL,
  disciplina_id BIGINT UNSIGNED NOT NULL,
  nome VARCHAR(150) NOT NULL,
  nota_maxima DECIMAL(5,2) NOT NULL DEFAULT 10,
  UNIQUE KEY uq_av_max (id, nota_maxima),
  CONSTRAINT ck_av_max CHECK (nota_maxima > 0),
  CONSTRAINT fk_av_org FOREIGN KEY (organizacao_id) REFERENCES organizacoes(id) ON DELETE CASCADE,
  CONSTRAINT fk_av_disc FOREIGN KEY (disciplina_id) REFERENCES disciplinas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE notas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organizacao_id BIGINT UNSIGNED NOT NULL,
  avaliacao_id BIGINT UNSIGNED NOT NULL,
  membro_id BIGINT UNSIGNED NOT NULL,
  nota_maxima DECIMAL(5,2) NOT NULL,
  valor DECIMAL(5,2) NOT NULL,
  UNIQUE KEY uq_notas (avaliacao_id, membro_id),
  CONSTRAINT ck_notas_valor CHECK (valor >= 0 AND valor <= nota_maxima),
  CONSTRAINT fk_nt_org FOREIGN KEY (organizacao_id) REFERENCES organizacoes(id) ON DELETE CASCADE,
  CONSTRAINT fk_nt_av FOREIGN KEY (avaliacao_id, nota_maxima) REFERENCES avaliacoes(id, nota_maxima) ON DELETE CASCADE,
  CONSTRAINT fk_nt_membro FOREIGN KEY (membro_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE aulas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organizacao_id BIGINT UNSIGNED NOT NULL,
  disciplina_id BIGINT UNSIGNED NOT NULL,
  data DATE NOT NULL,
  UNIQUE KEY uq_aulas (disciplina_id, data),
  CONSTRAINT fk_au_org FOREIGN KEY (organizacao_id) REFERENCES organizacoes(id) ON DELETE CASCADE,
  CONSTRAINT fk_au_disc FOREIGN KEY (disciplina_id) REFERENCES disciplinas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE frequencias (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organizacao_id BIGINT UNSIGNED NOT NULL,
  aula_id BIGINT UNSIGNED NOT NULL,
  membro_id BIGINT UNSIGNED NOT NULL,
  presente TINYINT(1) NOT NULL,
  UNIQUE KEY uq_freq (aula_id, membro_id),
  CONSTRAINT fk_fr_org FOREIGN KEY (organizacao_id) REFERENCES organizacoes(id) ON DELETE CASCADE,
  CONSTRAINT fk_fr_aula FOREIGN KEY (aula_id) REFERENCES aulas(id) ON DELETE CASCADE,
  CONSTRAINT fk_fr_membro FOREIGN KEY (membro_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
