import { api, definirCsrf } from './api.js';
import { html, render, mensagem, modal, fecharModal, iniciarModal, iniciais, dadosDoForm, mostrarErroForm, limparErroForm, comEspera } from './ui.js';

const ROTULOS = {
  inicio: 'Início', comunicados: 'Comunicados', documentos: 'Documentos', agenda: 'Agenda',
  disciplinas: 'Disciplinas', feed: 'Feed', contato: 'Contato', usuarios: 'Usuários', organizacoes: 'Organizações',
};

let eu = null;
let versaoRota = 0;

function paginasDoUsuario(u) {
  if (u.perfil === 'admin_plataforma') return ['organizacoes'];
  const lista = ['inicio', 'comunicados', 'documentos', 'agenda'];
  if (u.org_tipo === 'faculdade') lista.push('disciplinas');
  lista.push('feed', 'contato');
  if (u.perfil === 'gestor') lista.push('usuarios');
  return lista;
}

function montarCabecalho() {
  const nav = document.getElementById('nav');
  render(nav, html`${paginasDoUsuario(eu).map((p) => html`<button class="nav-btn" data-pagina="${p}">${ROTULOS[p]}</button>`)}`);
  nav.querySelectorAll('.nav-btn').forEach((b) => b.addEventListener('click', () => { location.hash = '#/' + b.dataset.pagina; }));
  document.getElementById('avatarUsuario').textContent = iniciais(eu.nome);
  document.getElementById('btnPerfil').setAttribute('aria-label', 'Perfil de ' + eu.nome);
  document.querySelector('header .logo').addEventListener('click', () => { location.hash = '#/' + paginasDoUsuario(eu)[0]; });
  document.getElementById('btnPerfil').addEventListener('click', abrirPerfil);
  document.getElementById('btnSair').addEventListener('click', sair);
  const sino = document.getElementById('btnNotificacoes');
  if (eu.perfil === 'admin_plataforma') sino.classList.add('escondido');
  sino.addEventListener('click', () => { location.hash = '#/comunicados'; });
}

function marcarNav(nome) {
  document.querySelectorAll('.nav-btn').forEach((b) => b.classList.toggle('ativo', b.dataset.pagina === nome));
}

async function atualizarSino() {
  if (!eu || eu.perfil === 'admin_plataforma') return;
  try {
    const { total_nao_lidos: total } = await api.get('/comunicados');
    const c = document.getElementById('contadorNotificacoes');
    c.textContent = total > 99 ? '99+' : String(total);
    c.classList.toggle('escondido', total === 0);
  } catch {}
}

async function rotear() {
  const permitidas = paginasDoUsuario(eu);
  let nome = location.hash.replace(/^#\/?/, '').split('/')[0] || permitidas[0];
  if (!permitidas.includes(nome)) nome = permitidas[0];
  marcarNav(nome);
  const minha = ++versaoRota;
  const pagina = document.createElement('div');
  render(pagina, html`<p class="texto-suave carregando">Carregando…</p>`);
  document.getElementById('conteudo').replaceChildren(pagina);
  try {
    const modulo = await import(`./paginas/${nome}.js`);
    if (minha !== versaoRota) return;
    await modulo.render(pagina, eu);
  } catch (e) {
    if (minha !== versaoRota || e.status === 401) return;
    render(pagina, html`<div class="caixa"><h2>Não foi possível carregar</h2><p class="texto-suave">${e.message || 'Erro inesperado.'}</p></div>`);
  }
  if (minha === versaoRota) window.scrollTo(0, 0);
}

function formularioSenha() {
  return html`<p class="subtitulo">SEGURANÇA</p>
    <h2>Trocar senha</h2>
    <form id="formSenha" class="form-modal" novalidate>
      <label>Senha atual<input type="password" name="senha_atual" autocomplete="current-password" required></label>
      <label>Nova senha<input type="password" name="nova_senha" autocomplete="new-password" required minlength="8"></label>
      <label>Confirmar nova senha<input type="password" name="confirmar" autocomplete="new-password" required></label>
      <small class="texto-suave">Mínimo de 8 caracteres, com letra e número.</small>
      <button class="botao" type="submit">Salvar nova senha</button>
    </form>`;
}

function pedirTrocaSenha() {
  const caixa = modal(formularioSenha());
  const form = caixa.querySelector('#formSenha');
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    limparErroForm(form);
    const d = dadosDoForm(form);
    if (d.nova_senha !== d.confirmar) { mostrarErroForm(form, { message: 'A confirmação não confere com a nova senha.', campos: { confirmar: 1 } }); return; }
    await comEspera(form.querySelector('button'), async () => {
      try {
        await api.post('/trocar-senha', { senha_atual: d.senha_atual, nova_senha: d.nova_senha });
        mensagem('Senha alterada com sucesso.');
        fecharModal();
      } catch (erro) { mostrarErroForm(form, erro); }
    });
  });
}

function abrirPerfil() {
  const caixa = modal(html`<p class="subtitulo">MEU PERFIL</p><h2>${eu.nome}</h2>
    <dl class="dados-curso perfil-modal">
      <div><dt>E-mail</dt><dd>${eu.email}</dd></div>
      <div><dt>Perfil</dt><dd>${eu.perfil === 'admin_plataforma' ? 'Administrador da plataforma' : eu.rotulos[eu.perfil]}</dd></div>
      ${eu.org_nome ? html`<div><dt>Organização</dt><dd>${eu.org_nome}</dd></div>` : ''}
    </dl>
    <button class="botao secundario largura-total" id="btnTrocarSenha" type="button">Trocar senha</button>`);
  caixa.querySelector('#btnTrocarSenha').addEventListener('click', pedirTrocaSenha);
}

async function sair() {
  try { await api.post('/logout'); } catch {}
  location.href = '/login.html';
}

async function iniciar() {
  iniciarModal();
  try {
    eu = await api.get('/eu');
  } catch (e) {
    if (e.status !== 401) mensagem(e.message, 'erro');
    return;
  }
  definirCsrf(eu.csrf);
  montarCabecalho();
  window.addEventListener('hashchange', rotear);
  window.addEventListener('conecta:atualizar-sino', atualizarSino);
  atualizarSino();
  rotear();
}

iniciar();
