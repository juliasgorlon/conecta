import { api } from '../api.js';
import { html, render as desenhar, formatarData, diaMes, corDoTipo, hojeISO } from '../ui.js';

export async function render(c, eu) {
  const [com, ag] = await Promise.all([api.get('/comunicados'), api.get('/agenda?de=' + hojeISO())]);
  const primeiroNome = eu.nome.split(' ')[0];
  const naoLidos = com.itens.filter((i) => !i.lido);
  const recentes = com.itens.slice(0, 3);
  const proximos = ag.itens.slice(0, 3);
  desenhar(c, html`<div class="inicio-leve">
    <section class="inicio-hero"><div><p>${eu.org_nome.toUpperCase()}</p><h1>Olá, ${primeiroNome}! Seja bem-vindo ao Conecta.</h1><span>Encontre as principais informações em um só lugar.</span></div><img src="assets/logo-conecta.svg" alt=""></section>
    <div class="inicio-contadores">
      <article><span class="contador-icone rosa">⚑</span><div><b>${naoLidos.length}</b><p>Comunicados não lidos</p></div></article>
      <article><span class="contador-icone lilas">▤</span><div><b>${com.itens.length}</b><p>Comunicados no total</p></div></article>
      <article><span class="contador-icone azul">▦</span><div><b>${ag.itens.length}</b><p>Próximos compromissos</p></div></article>
    </div>
    <div class="inicio-resumos">
      <article class="caixa"><div class="titulo-caixa"><h2><span>⚑</span> Comunicados recentes</h2><a class="link-btn" href="#/comunicados">Ver todos</a></div>
        ${recentes.length ? recentes.map((i) => html`<div class="comunicado-resumo"><div><b>${i.titulo}</b><p>${i.corpo.length > 140 ? i.corpo.slice(0, 140) + '…' : i.corpo}</p></div></div>`) : html`<p class="estado-vazio">Nenhum comunicado ainda.</p>`}
      </article>
      <article class="caixa"><div class="titulo-caixa"><h2><span>▦</span> Próximos compromissos</h2><a class="link-btn" href="#/agenda">Ver agenda</a></div>
        ${proximos.length ? proximos.map((a) => { const d = diaMes(a.data); return html`<div class="evento-resumo"><div class="data data-${corDoTipo(a.tipo)}"><strong>${d.dia}</strong><span>${d.mes}</span></div><div><b>${a.titulo}</b><p>${formatarData(a.data)}${a.hora_inicio ? ' • ' + a.hora_inicio : ''}</p></div></div>`; }) : html`<p class="estado-vazio">Nada marcado para os próximos dias.</p>`}
      </article>
    </div>
  </div>`);
}
