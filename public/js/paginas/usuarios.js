import { api } from '../api.js';
import { html, render as desenhar, modal, fecharModal, mensagem, dadosDoForm, mostrarErroForm, limparErroForm, comEspera, confirmar } from '../ui.js';

const SENHA_PADRAO = 'Abc@123';

export async function render(c, eu) {
  let [usuarios, grupos] = await Promise.all([api.get('/usuarios'), api.get('/grupos')]);
  const global = eu.gestor_global;
  const nomesGrupos = (ids) => ids.map((i) => grupos.find((g) => g.id === i)?.nome).filter(Boolean).join(', ') || '—';
  const podeGerenciar = (u) => u.id !== eu.id && (u.perfil !== 'gestor' || global);
  const perfisPermitidos = global ? ['membro', 'instrutor', 'gestor'] : ['membro', 'instrutor'];

  async function recarregar() {
    [usuarios, grupos] = await Promise.all([api.get('/usuarios'), api.get('/grupos')]);
    desenharTudo();
  }

  function desenharTudo() {
    desenhar(c.querySelector('#tabelaUsuarios'), html`${usuarios.map((u) => html`<tr>
      <td><b>${u.nome}</b></td><td>${u.email}</td><td>${eu.rotulos[u.perfil]}${u.gestor_global ? ' (global)' : ''}</td><td>${nomesGrupos(u.grupo_ids)}</td>
      <td>${u.ativo ? html`<span class="selo ok">Ativo</span>` : html`<span class="selo alerta">Inativo</span>`}</td>
      <td>${podeGerenciar(u) ? html`<button class="botao-link" data-editar="${u.id}" type="button">Editar</button>
        <button class="botao-link" data-resetar="${u.id}" type="button">Resetar senha</button>
        <button class="botao-link ${u.ativo ? 'perigo' : ''}" data-ativo="${u.id}" type="button">${u.ativo ? 'Desativar' : 'Reativar'}</button>
        ${u.id !== eu.id ? html`<button class="botao-link perigo" data-excluir="${u.id}" type="button">Excluir</button>` : ''}` : ''}</td></tr>`)}`);
    desenhar(c.querySelector('#tabelaGrupos'), html`${grupos.map((g) => html`<tr><td><b>${g.nome}</b></td><td>${g.codigo || '—'}</td>
      <td>${g.ativo ? html`<span class="selo ok">Ativo</span>` : html`<span class="selo alerta">Inativo</span>`}</td>
      <td><button class="botao-link" data-grupo-editar="${g.id}" type="button">Renomear</button>
        ${global ? html`<button class="botao-link ${g.ativo ? 'perigo' : ''}" data-grupo-ativo="${g.id}" type="button">${g.ativo ? 'Desativar' : 'Reativar'}</button>` : ''}</td></tr>`)}`);
  }

  function checksGrupos(marcados) {
    return html`<div class="lista-checks">${grupos.filter((g) => g.ativo).map((g) => html`<label><input type="checkbox" name="grupo_ids" value="${g.id}" ${marcados.includes(g.id) ? 'checked' : ''}> ${g.nome}</label>`)}</div>`;
  }
  const gruposMarcados = (form) => [...form.querySelectorAll('[name="grupo_ids"]:checked')].map((i) => Number(i.value));

  function formUsuario(u) {
    const editando = Boolean(u);
    const perfilInicial = u?.perfil ?? 'membro';
    const caixa = modal(html`<p class="subtitulo">${editando ? 'EDITAR' : 'NOVO'}</p><h2>${editando ? 'Editar usuário' : 'Novo usuário'}</h2>
      <form class="form-modal" novalidate>
        <label>Nome<input name="nome" maxlength="150" required value="${u?.nome ?? ''}"></label>
        ${editando ? '' : html`<label>E-mail<input type="email" name="email" maxlength="190" required></label>`}
        <label>Perfil</label>
        <input type="hidden" name="perfil" value="${perfilInicial}">
        <div class="grupo-escolha">${perfisPermitidos.map((p) => html`<button type="button" class="botao-escolha ${p === perfilInicial ? 'ativo' : ''}" data-perfil="${p}" aria-pressed="${p === perfilInicial}">${eu.rotulos[p]}</button>`)}</div>
        <label>Curso</label>${checksGrupos(u?.grupo_ids ?? [])}
        ${editando ? '' : html`<small class="texto-suave">A senha inicial é <b>${SENHA_PADRAO}</b>. A pessoa pode trocá-la depois, pelo próprio perfil.</small>`}
        <button class="botao" type="submit">${editando ? 'Salvar' : 'Criar usuário'}</button>
      </form>`);
    const form = caixa.querySelector('form');
    form.querySelector('.grupo-escolha').addEventListener('click', (e) => {
      const btn = e.target.closest('[data-perfil]');
      if (!btn) return;
      form.elements.perfil.value = btn.dataset.perfil;
      form.querySelectorAll('.botao-escolha').forEach((b) => {
        const ativo = b === btn;
        b.classList.toggle('ativo', ativo);
        b.setAttribute('aria-pressed', String(ativo));
      });
    });
    form.addEventListener('submit', async (e) => {
      e.preventDefault(); limparErroForm(form);
      const d = dadosDoForm(form);
      await comEspera(form.querySelector('button[type="submit"]'), async () => {
        try {
          if (editando) await api.put('/usuarios/' + u.id, { nome: d.nome, perfil: d.perfil, grupo_ids: gruposMarcados(form) });
          else await api.post('/usuarios', { nome: d.nome, email: d.email, perfil: d.perfil, grupo_ids: gruposMarcados(form) });
          fecharModal();
          mensagem(editando ? 'Usuário atualizado.' : `Usuário criado. Senha inicial: ${SENHA_PADRAO}`);
          await recarregar();
        } catch (erro) { mostrarErroForm(form, erro); }
      });
    });
    form.querySelector('input').focus();
  }

  function formGrupo(g) {
    const editando = Boolean(g);
    const caixa = modal(html`<p class="subtitulo">${editando ? 'RENOMEAR' : 'NOVO'}</p><h2>${editando ? 'Editar grupo' : 'Novo grupo'}</h2>
      <form class="form-modal" novalidate>
        <label>Nome<input name="nome" maxlength="150" required value="${g?.nome ?? ''}"></label>
        <label>Código (opcional)<input name="codigo" maxlength="30" value="${g?.codigo ?? ''}"></label>
        <button class="botao" type="submit">${editando ? 'Salvar' : 'Criar grupo'}</button></form>`);
    const form = caixa.querySelector('form');
    form.addEventListener('submit', async (e) => {
      e.preventDefault(); limparErroForm(form);
      const d = dadosDoForm(form);
      await comEspera(form.querySelector('button[type="submit"]'), async () => {
        try {
          if (editando) await api.put('/grupos/' + g.id, { nome: d.nome, codigo: d.codigo }); else await api.post('/grupos', { nome: d.nome, codigo: d.codigo });
          fecharModal(); mensagem(editando ? 'Grupo atualizado.' : 'Grupo criado.'); await recarregar();
        } catch (erro) { mostrarErroForm(form, erro); }
      });
    });
    form.querySelector('input').focus();
  }

  desenhar(c, html`
    <div class="cabecalho-pagina"><div><p class="subtitulo">${eu.org_nome.toUpperCase()}</p><h1>Usuários e cursos</h1><p class="descricao-pagina">Cadastre pessoas e organize os cursos do seu escopo.</p></div>
      <button class="botao" id="btnNovoUsuario" type="button">+ Novo usuário</button></div>
    <article class="caixa tabela-box"><div class="tabela-scroll"><table class="tabela-gerenciar"><thead><tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Curso</th><th>Situação</th><th>Ações</th></tr></thead><tbody id="tabelaUsuarios"></tbody></table></div></article>
    <div class="cabecalho-pagina" style="margin-top:28px"><div><h2>Curso</h2></div>${global ? html`<button class="botao secundario" id="btnNovoGrupo" type="button">+ Novo grupo</button>` : ''}</div>
    <article class="caixa tabela-box"><div class="tabela-scroll"><table class="tabela-gerenciar"><thead><tr><th>Nome</th><th>Código</th><th>Situação</th><th>Ações</th></tr></thead><tbody id="tabelaGrupos"></tbody></table></div></article>`);
  desenharTudo();

  c.querySelector('#btnNovoUsuario').addEventListener('click', () => formUsuario(null));
  c.querySelector('#btnNovoGrupo')?.addEventListener('click', () => formGrupo(null));
  c.addEventListener('click', async (e) => {
    const b = e.target.closest('button[data-editar],button[data-resetar],button[data-ativo],button[data-excluir],button[data-grupo-editar],button[data-grupo-ativo]');
    if (!b) return;
    try {
      if (b.dataset.editar) formUsuario(usuarios.find((u) => u.id === Number(b.dataset.editar)));
      else if (b.dataset.resetar) {
        const u = usuarios.find((x) => x.id === Number(b.dataset.resetar));
        if (confirmar(`Resetar a senha de ${u.nome} para a senha padrão (${SENHA_PADRAO})?`)) {
          await api.post(`/usuarios/${u.id}/resetar-senha`); mensagem('Senha resetada.'); await recarregar();
        }
      } else if (b.dataset.ativo) {
        const u = usuarios.find((x) => x.id === Number(b.dataset.ativo));
        if (!u.ativo || confirmar(`Desativar ${u.nome}? A pessoa não conseguirá mais entrar.`)) {
          await api.put('/usuarios/' + u.id, { ativo: !u.ativo }); mensagem(u.ativo ? 'Usuário desativado.' : 'Usuário reativado.'); await recarregar();
        }
      } else if (b.dataset.excluir) {
        const u = usuarios.find((x) => x.id === Number(b.dataset.excluir));
        if (confirmar(`Excluir permanentemente o usuário ${u.nome}? Esta ação não pode ser desfeita.`)) {
          await api.del('/usuarios/' + u.id); mensagem('Usuário excluído.'); await recarregar();
        }
      } else if (b.dataset.grupoEditar) formGrupo(grupos.find((g) => g.id === Number(b.dataset.grupoEditar)));
      else if (b.dataset.grupoAtivo) {
        const g = grupos.find((x) => x.id === Number(b.dataset.grupoAtivo));
        if (!g.ativo || confirmar(`Desativar o grupo "${g.nome}"?`)) { await api.put('/grupos/' + g.id, { ativo: !g.ativo }); mensagem('Grupo atualizado.'); await recarregar(); }
      }
    } catch (erro) { mensagem(erro.message, 'erro'); }
  });
}
