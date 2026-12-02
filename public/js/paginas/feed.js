import { api } from '../api.js';
import { html, cru, render as desenhar, mensagem, formatarDataLonga, diaMes, iniciais, hojeISO, mostrarErroForm, limparErroForm, comEspera, confirmar } from '../ui.js';

const CATEGORIAS = { institucional: 'Institucional', curso: 'Meu curso', evento: 'Eventos' };
const FILTROS = { todos: 'Para você', ...CATEGORIAS };

const ICONES = {
  agenda: '<svg viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/></svg>',
  contato: '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>',
  salvos: '<svg viewBox="0 0 24 24"><path d="M6 4h12v17l-6-4-6 4z"/></svg>',
  marcador: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4h12v17l-6-4-6 4z"/></svg>',
};

export async function render(c, eu) {
  const podePublicar = ['instrutor', 'gestor'].includes(eu.perfil);
  let filtro = 'todos';
  let itens = [];
  let totalSalvos = 0;
  let fixado = null;
  let grupos = [];
  let disciplinas = null;
  let agenda = [];
  const comentariosAbertos = new Set();

  async function carregar() {
    const r = await api.get('/feed?filtro=' + encodeURIComponent(filtro));
    itens = r.itens;
    totalSalvos = r.total_salvos;
    if (filtro === 'todos') fixado = itens.find((i) => i.fixada) || null;
    desenharTudo();
  }

  async function carregarAgenda() {
    agenda = (await api.get('/agenda?de=' + hojeISO())).itens;
    desenharDireita();
  }

  function cartao(p) {
    const selo = (p.selo || CATEGORIAS[p.categoria] || p.categoria).toUpperCase();
    return html`<article class="post" id="post-${p.id}">
      <div class="post-conteudo">
        <div class="post-cabecalho"><div class="avatar">${iniciais(p.autor_nome || '?')}</div>
          <div><b>${p.autor_nome || 'Autor removido'}</b><p>${formatarDataLonga(p.criado_em)} • ${p.grupo_nome || 'Toda a organização'}${p.disciplina_nome ? ' • ' + p.disciplina_nome : ''}</p></div>
          <button class="marcar-visto ${p.visto ? 'visto' : ''}" data-visto="${p.id}" type="button" ${p.visto ? 'disabled' : ''}><span class="icone-olho">◉</span> ${p.visto ? '✓ Visto' : 'Marcar como visto'}</button></div>
        <span class="post-categoria">${selo}</span>
        <h3 class="post-titulo">${p.titulo}</h3>
        <p class="post-texto" style="white-space:pre-line">${p.texto}</p>
      </div>
      ${p.imagem_url ? html`<img class="post-imagem" src="${p.imagem_url}" alt="${p.titulo}" loading="lazy">` : ''}
      <div class="post-conteudo" style="padding-top:0">
        <div class="post-acoes">
          <button class="${p.curtiu ? 'curtido' : ''}" data-curtir="${p.id}" type="button" aria-pressed="${p.curtiu}">♥ ${p.curtidas}</button>
          <button data-comentarios="${p.id}" type="button">💬 ${p.total_comentarios}</button>
          <button class="salvar-btn ${p.salvo ? 'salvo' : ''}" data-salvar="${p.id}" type="button" aria-label="${p.salvo ? 'Remover dos salvos' : 'Salvar publicação'}" aria-pressed="${p.salvo}">${cru(ICONES.marcador)}</button>
          ${p.pode_fixar ? html`<button class="botao-link" data-fixar="${p.id}" type="button">${p.fixada ? 'Desafixar' : 'Fixar'}</button>` : ''}
          ${p.pode_editar ? html`<button class="botao-link perigo" data-apagar="${p.id}" type="button">Apagar</button>` : ''}
          <span class="visualizacoes"><span class="icone-olho">◉</span> ${p.visualizacoes} visualizações</span>
        </div>
      </div>
      <div class="comentarios-post ${comentariosAbertos.has(p.id) ? '' : 'escondido'}" id="comentarios-${p.id}"></div>
    </article>`;
  }

  function desenharAviso() {
    desenhar(c.querySelector('#avisoFixado'), fixado
      ? html`<div class="aviso-fixado"><span>FIXADO</span><div><b>${fixado.titulo}</b>${fixado.chamada ? html`<p>${fixado.chamada}</p>` : ''}</div><button data-ver-fixado="${fixado.id}" type="button">Ver publicação</button></div>`
      : html``);
  }

  function desenharPosts() {
    desenhar(c.querySelector('#listaPosts'), itens.length
      ? html`${itens.map(cartao)}`
      : html`<p class="estado-vazio">${filtro === 'salvos' ? 'Você ainda não salvou nenhuma publicação.' : 'Nenhuma publicação por aqui ainda.'}</p>`);
    comentariosAbertos.forEach((id) => carregarComentarios(id));
  }

  function desenharEsquerda() {
    const nomes = grupos.filter((g) => g.ativo).map((g) => g.nome);
    desenhar(c.querySelector('#colunaEsquerda'), html`
      <div class="perfil-feed"><div class="avatar grande">${iniciais(eu.nome)}</div><h3>${eu.nome}</h3><p>${nomes.length ? nomes.join(' • ') : eu.org_nome}</p></div>
      <div class="menu-feed">
        <button data-ir="agenda" type="button"><span class="menu-icone">${cru(ICONES.agenda)}</span> Agenda</button>
        <button data-ir="contato" type="button"><span class="menu-icone">${cru(ICONES.contato)}</span> Contato</button>
        <button data-salvos type="button" class="${filtro === 'salvos' ? 'ativo' : ''}"><span class="menu-icone">${cru(ICONES.salvos)}</span> Salvos <b>${totalSalvos}</b></button>
      </div>
      <div class="perfil-rodape"><span>Organização</span><b>${eu.org_nome}</b></div>`);
  }

  function desenharDireita() {
    const ativos = grupos.filter((g) => g.ativo);
    const proximo = agenda.find((a) => a.oficial && a.tipo !== 'prazo') || agenda.find((a) => a.tipo !== 'prazo');
    const prazo = agenda.find((a) => a.tipo === 'prazo');
    const tag = ativos.length ? (ativos[0].codigo || '') : '';
    const d = proximo ? diaMes(proximo.data) : null;
    desenhar(c.querySelector('#colunaDireita'), html`
      <article class="caixa para-voce"><div class="titulo-lateral"><h3>Para você</h3>${tag ? html`<span class="tag-ads">${tag}</span>` : ''}</div>
        ${proximo ? html`<div class="mini-evento"><span class="data-mini"><b>${d.dia}</b>${d.mes}</span><div><b>${proximo.titulo}</b>${proximo.descricao ? html`<small>${proximo.descricao}</small>` : ''}
          <button data-agenda-salvar="${proximo.id}" type="button">${proximo.salvo ? '✓ Na agenda' : '+ Agenda'}</button></div></div>` : html`<p class="texto-suave">Nenhum evento próximo.</p>`}
      </article>
      ${prazo ? html`<article class="caixa prazo-importante"><span>PRAZO IMPORTANTE</span><b>${prazo.titulo}</b><small>${formatarDataLonga(prazo.data, false)}${prazo.hora_inicio ? ' • ' + prazo.hora_inicio.replace(':', 'h') : ''}</small></article>` : ''}
      <article class="caixa contatos-feed"><h3>Contatos Institucionais</h3>
        ${ativos.length ? ativos.map((g) => html`<button data-ir="contato" type="button"><span class="contato-avatar">${iniciais(eu.rotulos.gestor + ' ' + (g.codigo || g.nome))}</span><b>${eu.rotulos.gestor} ${g.codigo || g.nome}</b><i>›</i></button>`) : html`<p class="texto-suave">Sem contatos disponíveis.</p>`}
      </article>`);
  }

  function desenharTudo() {
    c.querySelectorAll('[data-filtro]').forEach((b) => b.classList.toggle('ativo', b.dataset.filtro === filtro));
    desenharAviso();
    desenharPosts();
    desenharEsquerda();
  }

  async function carregarComentarios(id) {
    const caixa = c.querySelector('#comentarios-' + id);
    if (!caixa) return;
    const { itens: lista } = await api.get(`/feed/${id}/comentarios`);
    desenhar(caixa, html`${lista.map((m) => html`<div class="comentario"><b>${m.autor_nome}</b>${m.texto}</div>`)}
      <form class="form-comentario" data-comentar="${id}"><input name="texto" maxlength="1000" placeholder="Escreva um comentário..." aria-label="Comentário" required><button class="botao pequeno" type="submit">Enviar</button></form>`);
  }

  async function formularioNovo() {
    if (disciplinas === null) disciplinas = eu.org_tipo === 'faculdade' ? (await api.get('/disciplinas')).itens : [];
    const area = c.querySelector('#areaFormulario');
    const opcoesGrupo = grupos.filter((g) => g.ativo).map((g) => html`<option value="${g.id}">${g.nome}</option>`);
    desenhar(area, html`<div class="caixa formulario"><h2>Nova publicação</h2>
      <form class="form-modal" novalidate>
        <label>Título<input name="titulo" maxlength="200" required></label>
        <label>Texto<textarea name="texto" required></textarea></label>
        <div class="grade-form">
          <label>Categoria<select name="categoria">${Object.entries(CATEGORIAS).map(([v, r]) => html`<option value="${v}">${r}</option>`)}</select></label>
          <label>Quem vê<select name="grupo_id">${opcoesGrupo}${eu.perfil === 'gestor' && eu.gestor_global ? html`<option value="">Toda a organização</option>` : ''}</select></label>
          ${eu.org_tipo === 'faculdade' && disciplinas.length ? html`<label>Disciplina (opcional)<select name="disciplina_id"><option value="">Nenhuma (geral)</option>${disciplinas.map((x) => html`<option value="${x.id}">${x.nome}</option>`)}</select></label>` : ''}
          <label>Selo (opcional)<input name="selo" maxlength="40" placeholder="Ex.: IMPORTANTE"></label>
          <label>Chamada para o aviso fixado (opcional)<input name="chamada" maxlength="160" placeholder="Ex.: Prazo final em 05 de dezembro."></label>
        </div>
        <label>Imagem (opcional, PNG ou JPG, até 10 MB)<input type="file" name="imagem" accept=".png,.jpg,.jpeg"></label>
        ${eu.perfil === 'gestor' ? html`<label style="display:flex;gap:8px;align-items:center;font-weight:400"><input type="checkbox" name="fixada" style="width:auto;margin:0"> Fixar no topo do feed</label>` : ''}
        <div class="acoes-linha"><button class="botao" type="submit">Publicar</button><button class="botao secundario" type="button" data-cancelar>Cancelar</button></div>
      </form></div>`);
    const form = area.querySelector('form');
    form.querySelector('[data-cancelar]').addEventListener('click', () => desenhar(area, html``));
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      limparErroForm(form);
      await comEspera(form.querySelector('button[type="submit"]'), async () => {
        try {
          const fd = new FormData(form);
          if (!form.elements.imagem.files.length) fd.delete('imagem');
          await api.upload('/feed', fd);
          mensagem('Publicação criada.');
          desenhar(area, html``);
          filtro = 'todos';
          await carregar();
        } catch (erro) { mostrarErroForm(form, erro); }
      });
    });
    form.querySelector('input').focus();
  }

  desenhar(c, html`
    <div class="cabecalho-pagina feed-cabecalho"><div><p class="subtitulo">INFORMAÇÃO PARA VOCÊ</p><h1>Feed institucional</h1></div>
      ${podePublicar ? html`<button class="botao" id="btnNovo" type="button">+ Nova publicação</button>` : ''}</div>
    <div class="filtros-feed">${Object.entries(FILTROS).map(([v, r]) => html`<button class="filtro-feed ${v === filtro ? 'ativo' : ''}" data-filtro="${v}" type="button">${r}</button>`)}</div>
    <div id="areaFormulario"></div>
    <div class="feed-layout canva-feed">
      <aside class="feed-lateral caixa" id="colunaEsquerda"></aside>
      <div class="feed-centro"><div id="avisoFixado"></div><div id="listaPosts" class="posts"></div></div>
      <aside class="feed-direita" id="colunaDireita"></aside>
    </div>`);

  const [, g] = await Promise.all([carregar(), api.get('/grupos')]);
  grupos = g;
  desenharEsquerda();
  await carregarAgenda();

  c.addEventListener('click', async (e) => {
    const alvo = (seletor) => e.target.closest(seletor);
    const botaoFiltro = alvo('[data-filtro]');
    const ir = alvo('[data-ir]');
    try {
      if (alvo('#btnNovo')) { formularioNovo(); return; }
      if (botaoFiltro) { filtro = botaoFiltro.dataset.filtro; await carregar(); return; }
      if (alvo('[data-salvos]')) { filtro = filtro === 'salvos' ? 'todos' : 'salvos'; await carregar(); return; }
      if (ir) { location.hash = '#/' + ir.dataset.ir; return; }
      const ver = alvo('[data-ver-fixado]');
      if (ver) {
        if (!document.getElementById('post-' + ver.dataset.verFixado)) { filtro = 'todos'; await carregar(); }
        const cartaoFixado = document.getElementById('post-' + ver.dataset.verFixado);
        cartaoFixado?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        cartaoFixado?.classList.add('destaque');
        setTimeout(() => cartaoFixado?.classList.remove('destaque'), 2200);
        return;
      }
      const visto = alvo('[data-visto]');
      if (visto) {
        const r = await api.post(`/feed/${visto.dataset.visto}/visto`);
        Object.assign(itens.find((i) => i.id === Number(visto.dataset.visto)), { visto: true, visualizacoes: r.visualizacoes });
        desenharPosts();
        return;
      }
      const curtir = alvo('[data-curtir]');
      if (curtir) {
        const r = await api.post(`/feed/${curtir.dataset.curtir}/curtir`);
        Object.assign(itens.find((i) => i.id === Number(curtir.dataset.curtir)), { curtiu: r.curtiu, curtidas: r.curtidas });
        desenharPosts();
        return;
      }
      const salvar = alvo('[data-salvar]');
      if (salvar) {
        const r = await api.post(`/feed/${salvar.dataset.salvar}/salvar`);
        itens.find((i) => i.id === Number(salvar.dataset.salvar)).salvo = r.salvo;
        mensagem(r.salvo ? 'Publicação salva.' : 'Removida dos salvos.');
        await carregar();
        return;
      }
      const coment = alvo('[data-comentarios]');
      if (coment) {
        const id = Number(coment.dataset.comentarios);
        if (comentariosAbertos.has(id)) comentariosAbertos.delete(id); else comentariosAbertos.add(id);
        c.querySelector('#comentarios-' + id).classList.toggle('escondido', !comentariosAbertos.has(id));
        if (comentariosAbertos.has(id)) await carregarComentarios(id);
        return;
      }
      const fixar = alvo('[data-fixar]');
      if (fixar) {
        const r = await api.post(`/feed/${fixar.dataset.fixar}/fixar`);
        mensagem(r.fixada ? 'Publicação fixada no topo.' : 'Publicação desafixada.');
        filtro = 'todos';
        await carregar();
        return;
      }
      const apagar = alvo('[data-apagar]');
      if (apagar && confirmar('Apagar esta publicação?')) {
        await api.del('/feed/' + apagar.dataset.apagar);
        mensagem('Publicação apagada.');
        await carregar();
        return;
      }
      const agendaSalvar = alvo('[data-agenda-salvar]');
      if (agendaSalvar) {
        const r = await api.post(`/agenda/${agendaSalvar.dataset.agendaSalvar}/salvar`);
        mensagem(r.salvo ? 'Evento adicionado à sua agenda.' : 'Evento removido da sua agenda.');
        await carregarAgenda();
      }
    } catch (erro) { mensagem(erro.message, 'erro'); }
  });

  c.addEventListener('submit', async (e) => {
    const f = e.target.closest('[data-comentar]');
    if (!f) return;
    e.preventDefault();
    const id = Number(f.dataset.comentar);
    const texto = f.elements.texto.value.trim();
    if (!texto) return;
    await comEspera(f.querySelector('button'), async () => {
      try {
        await api.post(`/feed/${id}/comentarios`, { texto });
        itens.find((i) => i.id === id).total_comentarios += 1;
        desenharPosts();
      } catch (erro) { mensagem(erro.message, 'erro'); }
    });
  });
}
