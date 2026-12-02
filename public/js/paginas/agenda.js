import { api } from '../api.js';
import { html, render as desenhar, modal, fecharModal, mensagem, diaMes, corDoTipo, hojeISO, dadosDoForm, mostrarErroForm, limparErroForm, comEspera, confirmar } from '../ui.js';

const TIPOS = { prova: 'Prova', prazo: 'Prazo', atividade: 'Atividade', palestra: 'Palestra', evento: 'Evento', reuniao: 'Reunião' };
const MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

const nomeMes = (data) => `${MESES[Number(data.slice(5, 7)) - 1]} de ${data.slice(0, 4)}`;

export async function render(c, eu) {
  const podeOficial = ['instrutor', 'gestor'].includes(eu.perfil);
  let itens = (await api.get('/agenda')).itens;
  const tiposVisiveis = new Set(Object.keys(TIPOS));
  let grupos = null;

  function itemHtml(a) {
    const d = diaMes(a.data);
    const horario = a.hora_inicio ? `${a.hora_inicio}${a.hora_fim ? '–' + a.hora_fim : ''}` : 'dia todo';
    return html`<article class="agenda-item ${a.oficial ? '' : 'pessoal'}">
      <div class="data data-${corDoTipo(a.tipo)}"><strong>${d.dia}</strong><span>${d.mes}</span></div>
      <div class="agenda-conteudo"><span class="tag">${(TIPOS[a.tipo] || a.tipo).toUpperCase()}</span> <span class="selo ${a.oficial ? 'info' : ''}">${a.oficial ? 'Oficial' : 'Pessoal'}</span>
        <h3>${a.titulo}</h3><p>◷ ${horario}${a.oficial ? ' • ' + (a.grupo_nome || 'Toda a organização') : ''}</p>
        ${a.descricao ? html`<p style="white-space:pre-line">${a.descricao}</p>` : ''}
        ${a.pode_editar ? html`<div class="acoes-linha"><button class="botao-link" data-editar="${a.id}" type="button">Editar</button><button class="botao-link perigo" data-apagar="${a.id}" type="button">Apagar</button></div>` : ''}</div>
      <button class="icone-btn salvar-agenda" data-salvar="${a.id}" type="button" aria-label="${a.salvo ? 'Remover dos salvos' : 'Salvar compromisso'}" aria-pressed="${a.salvo}">${a.salvo ? '★' : '☆'}</button>
    </article>`;
  }

  function desenharLinha() {
    const hoje = hojeISO();
    const visiveis = itens.filter((a) => tiposVisiveis.has(a.tipo) || !(a.tipo in TIPOS));
    const proximos = visiveis.filter((a) => a.data >= hoje);
    const antigos = visiveis.filter((a) => a.data < hoje).reverse();
    const porMes = new Map();
    proximos.forEach((a) => { const m = nomeMes(a.data); porMes.set(m, [...(porMes.get(m) || []), a]); });
    desenhar(c.querySelector('#listaAgenda'), html`
      ${proximos.length ? [...porMes].map(([mes, lista]) => html`<h2 class="mes-agenda">${mes}</h2>${lista.map(itemHtml)}`) : html`<p class="estado-vazio">Nenhum compromisso futuro. Use "+ Adicionar compromisso".</p>`}
      ${antigos.length ? html`<details class="caixa" style="margin-top:20px"><summary><b>Eventos anteriores (${antigos.length})</b></summary><div style="margin-top:12px">${antigos.map(itemHtml)}</div></details>` : ''}`);
  }

  async function recarregar() {
    itens = (await api.get('/agenda')).itens;
    desenharLinha();
  }

  async function abrirFormulario(evento) {
    if (podeOficial && grupos === null) grupos = await api.get('/grupos');
    const editando = Boolean(evento);
    const caixa = modal(html`<p class="subtitulo">${editando ? 'EDITAR' : 'NOVO'}</p><h2>${editando ? 'Editar compromisso' : 'Adicionar compromisso'}</h2>
      <form class="form-modal" novalidate>
        <label>Título<input name="titulo" maxlength="200" required value="${evento?.titulo ?? ''}"></label>
        <div class="grade-form">
          <label>Data<input type="date" name="data" required value="${evento?.data ?? hojeISO()}"></label>
          <label>Tipo<select name="tipo">${Object.entries(TIPOS).map(([v, r]) => html`<option value="${v}" ${v === (evento?.tipo ?? 'atividade') ? 'selected' : ''}>${r}</option>`)}</select></label>
          <label>Início<input type="time" name="hora_inicio" value="${evento?.hora_inicio ?? ''}"></label>
          <label>Término<input type="time" name="hora_fim" value="${evento?.hora_fim ?? ''}"></label>
        </div>
        <label>Descrição (opcional)<textarea name="descricao">${evento?.descricao ?? ''}</textarea></label>
        ${podeOficial && !editando ? html`
          <label style="display:flex;gap:8px;align-items:center;font-weight:400"><input type="checkbox" name="oficial" style="width:auto;margin:0"> Evento oficial (visível para o grupo)</label>
          <label>Grupo do evento oficial<select name="grupo_id">${grupos.filter((g) => g.ativo).map((g) => html`<option value="${g.id}">${g.nome}</option>`)}${eu.perfil === 'gestor' && eu.gestor_global ? html`<option value="">Toda a organização</option>` : ''}</select></label>` : ''}
        <button class="botao" type="submit">${editando ? 'Salvar' : 'Adicionar'}</button>
      </form>`);
    const form = caixa.querySelector('form');
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      limparErroForm(form);
      const d = dadosDoForm(form);
      const base = { titulo: d.titulo, data: d.data, tipo: d.tipo, hora_inicio: d.hora_inicio, hora_fim: d.hora_fim, descricao: d.descricao };
      await comEspera(form.querySelector('button[type="submit"]'), async () => {
        try {
          if (editando) await api.put('/agenda/' + evento.id, base);
          else await api.post('/agenda', { ...base, oficial: Boolean(d.oficial), grupo_id: d.grupo_id === '' ? null : Number(d.grupo_id) });
          mensagem(editando ? 'Compromisso atualizado.' : 'Compromisso adicionado.');
          fecharModal();
          await recarregar();
        } catch (erro) { mostrarErroForm(form, erro); }
      });
    });
    form.querySelector('input').focus();
  }

  desenhar(c, html`
    <div class="cabecalho-pagina"><div><p class="subtitulo">SUAS DATAS</p><h1>Agenda</h1><p class="descricao-pagina">Adicione seus lembretes pessoais e veja os eventos oficiais.</p></div>
      <button class="botao" id="btnNovo" type="button">+ Adicionar compromisso</button></div>
    <div class="agenda-layout">
      <aside class="caixa agenda-filtros"><h3>Visualizar</h3>
        ${Object.entries(TIPOS).filter(([v]) => v !== 'prazo').map(([v, r]) => html`<label><input type="checkbox" data-tipo="${v}" checked> ${r}</label>`)}</aside>
      <div id="listaAgenda" class="linha-do-tempo"></div>
    </div>`);
  desenharLinha();

  c.querySelector('#btnNovo').addEventListener('click', () => abrirFormulario(null));
  c.querySelector('.agenda-filtros').addEventListener('change', (e) => {
    const t = e.target.dataset.tipo;
    if (!t) return;
    if (e.target.checked) tiposVisiveis.add(t); else tiposVisiveis.delete(t);
    desenharLinha();
  });
  c.querySelector('#listaAgenda').addEventListener('click', async (e) => {
    const editar = e.target.closest('[data-editar]');
    const apagar = e.target.closest('[data-apagar]');
    const salvar = e.target.closest('[data-salvar]');
    try {
      if (editar) await abrirFormulario(itens.find((a) => a.id === Number(editar.dataset.editar)));
      else if (apagar && confirmar('Apagar este compromisso?')) { await api.del('/agenda/' + apagar.dataset.apagar); mensagem('Compromisso apagado.'); await recarregar(); }
      else if (salvar) {
        const r = await api.post(`/agenda/${salvar.dataset.salvar}/salvar`);
        itens.find((a) => a.id === Number(salvar.dataset.salvar)).salvo = r.salvo;
        mensagem(r.salvo ? 'Compromisso salvo.' : 'Removido dos salvos.');
        desenharLinha();
      }
    } catch (erro) { mensagem(erro.message, 'erro'); }
  });
}
