import { api } from '../api.js';
import { html, render as desenhar, modal, fecharModal, mensagem, dadosDoForm, mostrarErroForm, limparErroForm, comEspera, confirmar } from '../ui.js';

const SENHA_PADRAO = 'Abc@123';
const TIPOS = { faculdade: 'Faculdade', empresa: 'Empresa' };

export async function render(c, eu) {
  let orgs = await api.get('/plataforma/organizacoes');

  async function recarregar() {
    orgs = await api.get('/plataforma/organizacoes');
    desenharTabela();
  }

  function desenharTabela() {
    desenhar(c.querySelector('#tabelaOrgs'), orgs.length ? html`${orgs.map((o) => html`<tr>
      <td><b>${o.nome}</b></td><td>${TIPOS[o.tipo]}</td><td>${o.usuarios}</td><td>${o.grupos}</td>
      <td>${o.ativo ? html`<span class="selo ok">Ativa</span>` : html`<span class="selo alerta">Inativa</span>`}</td>
      <td><button class="botao-link" data-gestor="${o.id}" type="button">Criar gestor</button>
        <button class="botao-link ${o.ativo ? 'perigo' : ''}" data-ativo="${o.id}" type="button">${o.ativo ? 'Desativar' : 'Reativar'}</button></td></tr>`)}`
      : html`<tr><td colspan="6" class="estado-vazio">Nenhuma organização cadastrada.</td></tr>`);
  }

  function formOrg() {
    const caixa = modal(html`<p class="subtitulo">NOVA</p><h2>Nova organização</h2><form class="form-modal" novalidate>
      <label>Nome<input name="nome" maxlength="150" required></label>
      <label>Tipo<select name="tipo"><option value="faculdade">Faculdade (com módulo acadêmico)</option><option value="empresa">Empresa</option></select></label>
      <button class="botao" type="submit">Criar organização</button></form>`);
    const form = caixa.querySelector('form');
    form.addEventListener('submit', async (e) => {
      e.preventDefault(); limparErroForm(form);
      const d = dadosDoForm(form);
      await comEspera(form.querySelector('button'), async () => {
        try { await api.post('/plataforma/organizacoes', { nome: d.nome, tipo: d.tipo }); fecharModal(); mensagem('Organização criada. Agora crie o primeiro gestor.'); await recarregar(); }
        catch (erro) { mostrarErroForm(form, erro); }
      });
    });
    form.querySelector('input').focus();
  }

  function formGestor(org) {
    const caixa = modal(html`<p class="subtitulo">${org.nome.toUpperCase()}</p><h2>Primeiro gestor</h2><form class="form-modal" novalidate>
      <label>Nome<input name="nome" maxlength="150" required></label>
      <label>E-mail<input type="email" name="email" maxlength="190" required></label>
      <small class="texto-suave">A senha inicial é <b>${SENHA_PADRAO}</b>; o gestor pode trocá-la depois, pelo perfil. O gestor poderá criar grupos e cadastrar as demais pessoas.</small>
      <button class="botao" type="submit">Criar gestor</button></form>`);
    const form = caixa.querySelector('form');
    form.addEventListener('submit', async (e) => {
      e.preventDefault(); limparErroForm(form);
      const d = dadosDoForm(form);
      await comEspera(form.querySelector('button'), async () => {
        try { await api.post(`/plataforma/organizacoes/${org.id}/gestor`, { nome: d.nome, email: d.email }); fecharModal(); mensagem('Gestor criado.'); await recarregar(); }
        catch (erro) { mostrarErroForm(form, erro); }
      });
    });
    form.querySelector('input').focus();
  }

  desenhar(c, html`
    <div class="cabecalho-pagina"><div><p class="subtitulo">ADMINISTRAÇÃO DA PLATAFORMA</p><h1>Organizações</h1><p class="descricao-pagina">Faculdades e empresas que usam o Conecta.</p></div>
      <button class="botao" id="btnNova" type="button">+ Nova organização</button></div>
    <article class="caixa tabela-box"><div class="tabela-scroll"><table class="tabela-gerenciar"><thead><tr><th>Nome</th><th>Tipo</th><th>Usuários</th><th>Grupos</th><th>Situação</th><th>Ações</th></tr></thead><tbody id="tabelaOrgs"></tbody></table></div></article>`);
  desenharTabela();

  c.querySelector('#btnNova').addEventListener('click', formOrg);
  c.querySelector('#tabelaOrgs').addEventListener('click', async (e) => {
    const b = e.target.closest('button');
    if (!b) return;
    try {
      if (b.dataset.gestor) formGestor(orgs.find((o) => o.id === Number(b.dataset.gestor)));
      else if (b.dataset.ativo) {
        const o = orgs.find((x) => x.id === Number(b.dataset.ativo));
        if (!o.ativo || confirmar(`Desativar "${o.nome}"? Ninguém dessa organização conseguirá entrar.`)) {
          await api.put('/plataforma/organizacoes/' + o.id, { ativo: !o.ativo }); mensagem(o.ativo ? 'Organização desativada.' : 'Organização reativada.'); await recarregar();
        }
      }
    } catch (erro) { mensagem(erro.message, 'erro'); }
  });
}
