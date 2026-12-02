import { api } from '../api.js';
import { html, render as desenhar, mensagem, formatarData, formatarTamanho, mostrarErroForm, limparErroForm, comEspera, confirmar } from '../ui.js';

const ICONES = { pdf: '▣', png: '▧', jpg: '▧', jpeg: '▧', doc: '◧', docx: '◧', xls: '▦', xlsx: '▦', ppt: '◫', pptx: '◫' };
const CATEGORIAS = ['geral', 'curso', 'institucional', 'pessoal'];

const extensao = (nome) => (String(nome).split('.').pop() || '').toLowerCase();

export async function render(c, eu) {
  const podeEnviar = ['instrutor', 'gestor'].includes(eu.perfil);
  let itens = (await api.get('/documentos')).itens;
  let categoria = 'todos';
  let busca = '';
  let grupos = null;
  let disciplinas = null;

  function desenharGrade() {
    const q = busca.trim().toLowerCase();
    const lista = itens.filter((d) => (categoria === 'todos' || d.categoria === categoria)
      && (!q || d.titulo.toLowerCase().includes(q) || d.nome_original.toLowerCase().includes(q)));
    desenhar(c.querySelector('#listaDocumentos'), lista.length
      ? html`${lista.map((d) => html`<article class="documento">
          <div class="documento-topo"><span class="doc-icone">${ICONES[extensao(d.nome_original)] || '◫'}</span><span class="tag">${extensao(d.nome_original).toUpperCase()}</span></div>
          <span class="categoria-doc">${d.categoria}${d.grupo_nome ? ' • ' + d.grupo_nome : ' • Toda a organização'}${d.disciplina_nome ? ' • ' + d.disciplina_nome : ''}</span>
          <h3>${d.titulo}</h3>
          <p>${d.autor_nome || 'Autor removido'} • ${formatarData(d.criado_em)} • ${formatarTamanho(d.tamanho)}</p>
          <a class="botao pequeno" href="/api/documentos/${d.id}/download">Baixar arquivo ↓</a>
          ${d.pode_editar ? html`<button class="botao-link perigo" data-apagar="${d.id}" type="button">Apagar</button>` : ''}
        </article>`)}`
      : html`<p class="estado-vazio">Nenhum documento encontrado.</p>`);
  }

  function desenharChips() {
    const cats = ['todos', ...new Set(itens.map((d) => d.categoria))];
    desenhar(c.querySelector('#chipsCategoria'), html`${cats.map((k) => html`<button class="chip ${k === categoria ? 'ativo' : ''}" data-cat="${k}">${k === 'todos' ? 'Todos' : k.charAt(0).toUpperCase() + k.slice(1)}</button>`)}`);
  }

  async function recarregar() {
    itens = (await api.get('/documentos')).itens;
    desenharChips();
    desenharGrade();
  }

  async function abrirFormulario() {
    if (grupos === null) grupos = await api.get('/grupos');
    if (disciplinas === null) disciplinas = eu.org_tipo === 'faculdade' ? (await api.get('/disciplinas')).itens : [];
    const area = c.querySelector('#areaFormulario');
    desenhar(area, html`<div class="caixa formulario"><h2>Enviar documento</h2>
      <form class="form-modal" novalidate>
        <label>Título<input name="titulo" maxlength="200" required></label>
        <div class="grade-form">
          <label>Categoria<input name="categoria" list="listaCategorias" value="geral" maxlength="40"><datalist id="listaCategorias">${CATEGORIAS.map((k) => html`<option value="${k}">`)}</datalist></label>
          <label>Quem pode ver<select name="grupo_id">${grupos.filter((g) => g.ativo).map((g) => html`<option value="${g.id}">${g.nome}</option>`)}${eu.perfil === 'gestor' && eu.gestor_global ? html`<option value="">Toda a organização</option>` : ''}</select></label>
          ${eu.org_tipo === 'faculdade' && disciplinas.length ? html`<label>Disciplina (opcional)<select name="disciplina_id"><option value="">Nenhuma (geral)</option>${disciplinas.map((x) => html`<option value="${x.id}">${x.nome}</option>`)}</select></label>` : ''}
        </div>
        <label>Arquivo (PDF, imagem ou Office — até 10 MB)<input type="file" name="arquivo" accept=".pdf,.png,.jpg,.jpeg,.doc,.docx,.xls,.xlsx,.ppt,.pptx" required></label>
        <div class="acoes-linha"><button class="botao" type="submit">Enviar</button><button class="botao secundario" type="button" data-cancelar>Cancelar</button></div>
      </form></div>`);
    const form = area.querySelector('form');
    form.querySelector('[data-cancelar]').addEventListener('click', () => desenhar(area, html``));
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      limparErroForm(form);
      const arquivo = form.elements.arquivo.files[0];
      if (!arquivo) { mostrarErroForm(form, { message: 'Escolha um arquivo.', campos: { arquivo: 1 } }); return; }
      if (arquivo.size > 10 * 1024 * 1024) { mostrarErroForm(form, { message: 'O arquivo excede 10 MB.', campos: { arquivo: 1 } }); return; }
      await comEspera(form.querySelector('button[type="submit"]'), async () => {
        try {
          await api.upload('/documentos', new FormData(form));
          mensagem('Documento enviado.');
          desenhar(area, html``);
          await recarregar();
        } catch (erro) { mostrarErroForm(form, erro); }
      });
    });
    form.querySelector('input').focus();
  }

  desenhar(c, html`
    <div class="cabecalho-pagina"><div><p class="subtitulo">CENTRAL DE ARQUIVOS</p><h1>Documentos</h1><p class="descricao-pagina">Arquivos institucionais, do curso e pessoais em uma única busca.</p></div>
      <div class="acoes-linha"><input id="busca" class="busca" placeholder="Buscar documento..." aria-label="Buscar documento">
      ${podeEnviar ? html`<button class="botao" id="btnEnviar" type="button">+ Enviar documento</button>` : ''}</div></div>
    <div id="chipsCategoria" class="barra-filtros"></div>
    <div id="areaFormulario"></div>
    <div id="listaDocumentos" class="grade-documentos"></div>`);
  desenharChips();
  desenharGrade();

  c.querySelector('#btnEnviar')?.addEventListener('click', abrirFormulario);
  c.querySelector('#busca').addEventListener('input', (e) => { busca = e.target.value; desenharGrade(); });
  c.querySelector('#chipsCategoria').addEventListener('click', (e) => {
    const b = e.target.closest('[data-cat]');
    if (!b) return;
    categoria = b.dataset.cat;
    desenharChips();
    desenharGrade();
  });
  c.querySelector('#listaDocumentos').addEventListener('click', async (e) => {
    const b = e.target.closest('[data-apagar]');
    if (!b || !confirmar('Apagar este documento? O arquivo será removido.')) return;
    try { await api.del('/documentos/' + b.dataset.apagar); mensagem('Documento apagado.'); await recarregar(); }
    catch (erro) { mensagem(erro.message, 'erro'); }
  });
}
