import { api } from '../api.js';
import { html, render as desenhar, mensagem, formatarData, dadosDoForm, mostrarErroForm, limparErroForm, comEspera, confirmar } from '../ui.js';

const PRIORIDADES = { normal: 'Normal', importante: 'Importante', urgente: 'Urgente' };

function opcoesDestino(grupos, eu) {
  const opcoes = grupos.filter((g) => g.ativo).map((g) => html`<option value="${g.id}">${g.nome}</option>`);
  if (eu.perfil === 'gestor' && eu.gestor_global) opcoes.push(html`<option value="">Toda a organização</option>`);
  return opcoes;
}

function formulario(grupos, disciplinas, eu, comunicado) {
  const editando = Boolean(comunicado);
  const mostrarDisc = !editando && eu.org_tipo === 'faculdade' && disciplinas.length > 0;
  return html`<div id="formComunicado" class="caixa formulario">
    <h2>${editando ? 'Editar comunicado' : 'Novo comunicado'}</h2>
    <form class="form-modal" novalidate>
      <label>Título<input name="titulo" maxlength="200" required value="${comunicado?.titulo ?? ''}"></label>
      <label>Mensagem<textarea name="corpo" required>${comunicado?.corpo ?? ''}</textarea></label>
      <div class="grade-form">
        ${editando ? '' : html`<label>Destino<select name="grupo_id">${opcoesDestino(grupos, eu)}</select></label>`}
        ${mostrarDisc ? html`<label>Disciplina (opcional)<select name="disciplina_id"><option value="">Nenhuma (geral)</option>${disciplinas.map((x) => html`<option value="${x.id}">${x.nome}</option>`)}</select></label>` : ''}
        <label>Prioridade<select name="prioridade">${Object.entries(PRIORIDADES).map(([v, r]) => html`<option value="${v}" ${v === (comunicado?.prioridade ?? 'normal') ? 'selected' : ''}>${r}</option>`)}</select></label>
      </div>
      <div class="acoes-linha"><button class="botao" type="submit">${editando ? 'Salvar' : 'Publicar'}</button><button class="botao secundario" type="button" data-cancelar>Cancelar</button></div>
    </form>
  </div>`;
}

export async function render(c, eu) {
  const podePublicar = ['instrutor', 'gestor'].includes(eu.perfil);
  let filtro = 'todos';
  let dados = await api.get('/comunicados');
  let grupos = null;
  let disciplinas = null;

  async function recarregar() {
    dados = await api.get('/comunicados');
    window.dispatchEvent(new Event('conecta:atualizar-sino'));
    desenharLista();
  }

  function desenharLista() {
    const itens = dados.itens.filter((i) => filtro === 'todos' || (filtro === 'nao-lidos' && !i.lido) || (filtro === 'importantes' && i.prioridade !== 'normal'));
    desenhar(c.querySelector('#listaComunicados'), itens.length
      ? html`${itens.map((i) => html`<article class="item-comunicado ${i.lido ? '' : 'nao-lido'}">
          <div class="comunicado-topo"><span class="tag ${i.prioridade !== 'normal' ? 'importante' : ''}">${PRIORIDADES[i.prioridade].toUpperCase()}</span>
            ${i.lido ? html`<span class="selo ok">Lido</span>` : html`<button class="marcar-lido" data-lido="${i.id}">Marcar como lido</button>`}</div>
          <h3>${i.titulo}</h3><p style="white-space:pre-line">${i.corpo}</p>
          <div class="comunicado-rodape"><div class="meta">${i.autor_nome || 'Autor removido'} • ${i.grupo_nome || 'Toda a organização'}${i.disciplina_nome ? ' • ' + i.disciplina_nome : ''}</div><time>${formatarData(i.criado_em, true)}</time></div>
          ${i.pode_editar ? html`<div class="acoes-linha"><button class="botao-link" data-editar="${i.id}">Editar</button><button class="botao-link perigo" data-apagar="${i.id}">Apagar</button></div>` : ''}
        </article>`)}`
      : html`<p class="estado-vazio">Nenhum comunicado para mostrar.</p>`);
  }

  async function abrirFormulario(comunicado) {
    if (grupos === null) grupos = await api.get('/grupos');
    if (disciplinas === null) disciplinas = eu.org_tipo === 'faculdade' ? (await api.get('/disciplinas')).itens : [];
    const area = c.querySelector('#areaFormulario');
    desenhar(area, formulario(grupos, disciplinas, eu, comunicado));
    const form = area.querySelector('form');
    form.querySelector('[data-cancelar]').addEventListener('click', () => desenhar(area, html``));
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      limparErroForm(form);
      const d = dadosDoForm(form);
      await comEspera(form.querySelector('button[type="submit"]'), async () => {
        try {
          if (comunicado) await api.put('/comunicados/' + comunicado.id, { titulo: d.titulo, corpo: d.corpo, prioridade: d.prioridade });
          else await api.post('/comunicados', { titulo: d.titulo, corpo: d.corpo, prioridade: d.prioridade, grupo_id: d.grupo_id === '' ? null : Number(d.grupo_id), disciplina_id: d.disciplina_id ? Number(d.disciplina_id) : null });
          mensagem(comunicado ? 'Comunicado atualizado.' : 'Comunicado publicado.');
          desenhar(area, html``);
          await recarregar();
        } catch (erro) { mostrarErroForm(form, erro); }
      });
    });
    form.querySelector('input').focus();
  }

  desenhar(c, html`
    <div class="cabecalho-pagina"><div><p class="subtitulo">${eu.org_nome.toUpperCase()}</p><h1>Comunicados</h1><p class="descricao-pagina">Avisos de Professores e Coordenação de ADS.</p></div>
      ${podePublicar ? html`<button class="botao" id="btnNovo" type="button">+ Novo comunicado</button>` : ''}</div>
    <div class="barra-filtros">
      <button class="chip ativo" data-filtro="todos">Todos</button><button class="chip" data-filtro="nao-lidos">Não lidos</button><button class="chip" data-filtro="importantes">Importantes</button>
    </div>
    <div id="areaFormulario"></div>
    <div id="listaComunicados" class="lista"></div>`);
  desenharLista();

  c.querySelector('#btnNovo')?.addEventListener('click', () => abrirFormulario(null));
  c.querySelectorAll('[data-filtro]').forEach((b) => b.addEventListener('click', () => {
    filtro = b.dataset.filtro;
    c.querySelectorAll('[data-filtro]').forEach((x) => x.classList.toggle('ativo', x === b));
    desenharLista();
  }));
  c.querySelector('#listaComunicados').addEventListener('click', async (e) => {
    const lido = e.target.closest('[data-lido]');
    const editar = e.target.closest('[data-editar]');
    const apagar = e.target.closest('[data-apagar]');
    try {
      if (lido) { await api.post(`/comunicados/${lido.dataset.lido}/lido`); await recarregar(); }
      if (editar) { await abrirFormulario(dados.itens.find((i) => i.id === Number(editar.dataset.editar))); window.scrollTo(0, 0); }
      if (apagar && confirmar('Apagar este comunicado?')) { await api.del('/comunicados/' + apagar.dataset.apagar); mensagem('Comunicado apagado.'); await recarregar(); }
    } catch (erro) { mensagem(erro.message, 'erro'); }
  });
}
