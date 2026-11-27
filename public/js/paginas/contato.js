import { api } from '../api.js';
import { html, render as desenhar, mensagem, formatarData, dadosDoForm, mostrarErroForm, limparErroForm, comEspera } from '../ui.js';

export async function render(c, eu) {
  const [grupos, inicial] = await Promise.all([api.get('/grupos'), api.get('/contato')]);
  let itens = inicial.itens;
  const gestor = eu.perfil === 'gestor';
  const rotuloGestor = eu.rotulos.gestor;

  function desenharLista() {
    desenhar(c.querySelector('#listaContatos'), itens.length
      ? html`${itens.map((i) => html`<article class="caixa item-contato">
          <div class="comunicado-topo"><span class="tag">${i.grupo_nome}</span>${i.resposta ? html`<span class="selo ok">Respondida</span>` : html`<span class="selo alerta">Aguardando resposta</span>`}</div>
          <h3>${i.assunto}</h3>
          <p style="white-space:pre-line">${i.mensagem}</p>
          <div class="comunicado-rodape"><div class="meta">${i.autor_id === eu.id ? 'Você' : i.autor_nome}</div><time>${formatarData(i.criado_em, true)}</time></div>
          ${i.resposta ? html`<div class="resposta-contato"><b>${i.respondido_por_nome || rotuloGestor}</b> respondeu em ${formatarData(i.respondido_em, true)}<p style="white-space:pre-line;margin-top:6px">${i.resposta}</p></div>` : ''}
          ${i.pode_responder ? html`<form class="form-modal" data-responder="${i.id}" novalidate><label>${i.resposta ? 'Corrigir resposta' : 'Responder'}<textarea name="resposta" required></textarea></label><div class="acoes-linha"><button class="botao pequeno" type="submit">Enviar resposta</button></div></form>` : ''}
        </article>`)}`
      : html`<p class="estado-vazio">${gestor ? 'Nenhuma solicitação recebida.' : 'Você ainda não enviou nenhuma solicitação.'}</p>`);
  }

  desenhar(c, html`
    <div class="cabecalho-pagina"><div><p class="subtitulo">FALE COM A ${rotuloGestor.toUpperCase()}</p><h1>Contato</h1><p class="descricao-pagina">Envie uma solicitação ao responsável pelo seu grupo e acompanhe a resposta.</p></div></div>
    <div class="caixa formulario"><h2>Nova solicitação</h2>
      <form id="formContato" class="form-modal" novalidate>
        <label>Para<select name="grupo_id" required>${grupos.filter((g) => g.ativo).map((g) => html`<option value="${g.id}">${rotuloGestor} — ${g.nome}</option>`)}</select></label>
        <label>Assunto<input name="assunto" maxlength="200" required></label>
        <label>Mensagem<textarea name="mensagem" required></textarea></label>
        <div class="acoes-linha"><button class="botao" type="submit">Enviar mensagem</button></div>
      </form>
    </div>
    <h2 style="margin:24px 0 12px">${gestor ? 'Solicitações' : 'Minhas solicitações'}</h2>
    <div id="listaContatos" class="lista"></div>`);
  desenharLista();

  const form = c.querySelector('#formContato');
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    limparErroForm(form);
    const d = dadosDoForm(form);
    await comEspera(form.querySelector('button'), async () => {
      try {
        await api.post('/contato', { grupo_id: Number(d.grupo_id), assunto: d.assunto, mensagem: d.mensagem });
        mensagem('Mensagem enviada. Você receberá a resposta aqui.');
        form.reset();
        itens = (await api.get('/contato')).itens;
        desenharLista();
      } catch (erro) { mostrarErroForm(form, erro); }
    });
  });

  c.querySelector('#listaContatos').addEventListener('submit', async (e) => {
    const f = e.target.closest('[data-responder]');
    if (!f) return;
    e.preventDefault();
    limparErroForm(f);
    await comEspera(f.querySelector('button'), async () => {
      try {
        await api.post(`/contato/${f.dataset.responder}/responder`, { resposta: dadosDoForm(f).resposta });
        mensagem('Resposta enviada.');
        itens = (await api.get('/contato')).itens;
        desenharLista();
      } catch (erro) { mostrarErroForm(f, erro); }
    });
  });
}
