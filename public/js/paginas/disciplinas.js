import { api } from '../api.js';
import { html, render as desenhar, modal, fecharModal, mensagem, formatarData, dadosDoForm, mostrarErroForm, limparErroForm, comEspera } from '../ui.js';

const nota = (v) => (v === null || v === undefined ? '—' : String(v).replace('.', ','));

export async function render(c, eu) {
  const id = /^#\/disciplinas\/(\d+)/.exec(location.hash)?.[1];
  if (id) return detalhe(c, eu, Number(id));
  if (eu.perfil === 'membro') return visaoAluno(c, eu);
  return listaGestao(c, eu);
}

async function visaoAluno(c, eu) {
  const { itens } = await api.get('/disciplinas');
  desenhar(c, html`
    <div class="cabecalho-pagina"><div><p class="subtitulo">${eu.org_nome.toUpperCase()}</p><h1>Minhas disciplinas</h1><p class="descricao-pagina">Disciplinas, notas e faltas.</p></div></div>
    ${itens.length ? html`
      <div class="grade-disciplinas">${itens.map((d) => html`<article class="caixa disciplina-card"><span class="disciplina-icone">▤</span><div><h3>${d.nome}</h3><p>${d.instrutores.join(', ') || 'Sem professor definido'}</p></div></article>`)}</div>
      <article class="caixa tabela-box"><div class="titulo-caixa"><div><p class="subtitulo">ACOMPANHAMENTO</p><h2>Notas e faltas</h2></div></div>
        <div class="tabela-scroll"><table><thead><tr><th>Disciplina</th><th>Avaliações</th><th>Faltas</th><th>Limite</th><th>Situação</th></tr></thead><tbody>
          ${itens.map((d) => html`<tr><td><b>${d.nome}</b></td>
            <td>${d.avaliacoes.length ? d.avaliacoes.map((a) => html`<div>${a.nome}: <b>${nota(a.nota)}</b> / ${nota(a.nota_maxima)}</div>`) : '—'}</td>
            <td>${String(d.faltas).padStart(2, '0')} de ${d.aulas_total} aulas</td><td>${d.limite_faltas}</td>
            <td>${d.em_risco ? html`<span class="nota-risco">Em risco por faltas</span>` : html`<span class="situacao-ok">Regular</span>`}</td></tr>`)}
        </tbody></table></div></article>`
      : html`<p class="estado-vazio">Você ainda não está matriculado em nenhuma disciplina.</p>`}`);
}

async function listaGestao(c, eu) {
  const { itens } = await api.get('/disciplinas');
  const gestor = eu.perfil === 'gestor';
  desenhar(c, html`
    <div class="cabecalho-pagina"><div><p class="subtitulo">${eu.org_nome.toUpperCase()}</p><h1>Disciplinas</h1><p class="descricao-pagina">${gestor ? 'Disciplinas dos seus cursos.' : 'Disciplinas em que você leciona. Abra uma para lançar notas e faltas.'}</p></div>
      ${gestor ? html`<button class="botao" id="btnNova" type="button">+ Nova disciplina</button>` : ''}</div>
    ${itens.length ? html`<div class="grade-disciplinas">${itens.map((d) => html`<article class="caixa disciplina-card"><span class="disciplina-icone">▤</span><div><h3>${d.nome}</h3><p>${d.grupo_nome} • ${d.total_membros} aluno(s) • ${d.avaliacoes.length} avaliação(ões)</p>
        <p>${d.instrutores.join(', ') || 'Sem professor definido'}</p><div class="acoes-linha"><a class="botao pequeno" href="#/disciplinas/${d.id}">${gestor ? 'Abrir' : 'Lançar notas e faltas'}</a></div></div></article>`)}</div>`
      : html`<p class="estado-vazio">Nenhuma disciplina ${gestor ? 'cadastrada ainda.' : 'atribuída a você.'}</p>`}`);
  c.querySelector('#btnNova')?.addEventListener('click', () => formularioDisciplina(eu, null, () => render(c, eu)));
}

function listaChecks(nome, pessoas, marcados) {
  return html`<div class="lista-checks">${pessoas.length
    ? pessoas.map((p) => html`<label><input type="checkbox" name="${nome}" value="${p.id}" ${marcados.includes(p.id) ? 'checked' : ''}> ${p.nome}</label>`)
    : html`<span class="texto-suave">Ninguém disponível neste grupo.</span>`}</div>`;
}

async function formularioDisciplina(eu, disc, aoSalvar) {
  const [grupos, usuarios] = await Promise.all([api.get('/grupos'), api.get('/usuarios')]);
  const editando = Boolean(disc);
  const estado = {
    nome: disc?.nome ?? '', codigo: disc?.codigo ?? '', limite: disc?.limite_faltas ?? 10,
    grupoId: disc?.grupo_id ?? grupos.find((g) => g.ativo)?.id, inst: disc?.instrutor_ids ?? [], alunos: disc?.membro_ids ?? [],
  };
  const pessoasDo = (perfil) => usuarios.filter((u) => u.ativo && u.perfil === perfil && u.grupo_ids.includes(estado.grupoId));

  const caixa = modal(html`<p class="subtitulo">${editando ? 'EDITAR' : 'NOVA'}</p><h2>${editando ? 'Editar disciplina' : 'Nova disciplina'}</h2><form class="form-modal" novalidate></form>`);
  const form = caixa.querySelector('form');
  const marcados = (nome) => [...form.querySelectorAll(`[name="${nome}"]:checked`)].map((i) => Number(i.value));

  function ler() {
    if (!form.elements.nome) return;
    Object.assign(estado, { nome: form.elements.nome.value, codigo: form.elements.codigo.value, limite: form.elements.limite_faltas.value, inst: marcados('instrutor_ids'), alunos: marcados('membro_ids') });
  }

  function desenharForm() {
    const alunos = pessoasDo('membro');
    const todosMarcados = () => alunos.length > 0 && alunos.every((a) => estado.alunos.includes(a.id));
    desenhar(form, html`
      <label>Nome<input name="nome" maxlength="150" required value="${estado.nome}"></label>
      <div class="grade-form">
        <label>Código<input name="codigo" maxlength="30" value="${estado.codigo}"></label>
        <label>Limite de faltas<input type="number" name="limite_faltas" min="0" max="200" value="${estado.limite}"></label>
      </div>
      ${editando ? '' : html`<label>Curso<select name="grupo_id">${grupos.filter((g) => g.ativo).map((g) => html`<option value="${g.id}" ${g.id === estado.grupoId ? 'selected' : ''}>${g.nome}</option>`)}</select></label>`}
      <label>Professores</label>${listaChecks('instrutor_ids', pessoasDo('instrutor'), estado.inst)}
      <label style="display:flex;justify-content:space-between;align-items:center"><span>Alunos</span>${alunos.length ? html`<button class="botao-link" id="btnTodosAlunos" type="button">${todosMarcados() ? 'Desmarcar todos' : 'Selecionar todos'}</button>` : ''}</label>${listaChecks('membro_ids', alunos, estado.alunos)}
      <button class="botao" type="submit">${editando ? 'Salvar' : 'Criar disciplina'}</button>`);
    form.elements.grupo_id?.addEventListener('change', (e) => {
      ler();
      Object.assign(estado, { grupoId: Number(e.target.value), inst: [], alunos: [] });
      desenharForm();
    });
    form.querySelector('#btnTodosAlunos')?.addEventListener('click', () => {
      ler();
      estado.alunos = todosMarcados() ? [] : alunos.map((a) => a.id);
      desenharForm();
    });
    form.querySelectorAll('[name="membro_ids"]').forEach((cb) => cb.addEventListener('change', () => {
      ler();
      const btn = form.querySelector('#btnTodosAlunos');
      if (btn) btn.textContent = todosMarcados() ? 'Desmarcar todos' : 'Selecionar todos';
    }));
  }
  desenharForm();

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    limparErroForm(form);
    ler();
    const corpo = { nome: estado.nome, codigo: estado.codigo, limite_faltas: Number(estado.limite), instrutor_ids: estado.inst, membro_ids: estado.alunos };
    await comEspera(form.querySelector('button[type="submit"]'), async () => {
      try {
        if (editando) await api.put('/disciplinas/' + disc.id, corpo);
        else await api.post('/disciplinas', { ...corpo, grupo_id: estado.grupoId });
        mensagem(editando ? 'Disciplina atualizada.' : 'Disciplina criada.');
        fecharModal();
        await aoSalvar();
      } catch (erro) { mostrarErroForm(form, erro); }
    });
  });
}
async function detalhe(c, eu, id) {
  if (eu.perfil === 'membro') {
    const d = await api.get('/disciplinas/' + id);
    return desenhar(c, html`<div class="cabecalho-pagina"><div><h1>${d.nome}</h1></div><a class="botao secundario" href="#/disciplinas">← Voltar</a></div>
      <article class="caixa"><p>${d.instrutores.join(', ')}</p>${d.avaliacoes.map((a) => html`<p>${a.nome}: <b>${nota(a.nota)}</b> / ${nota(a.nota_maxima)}</p>`)}<p>Faltas: <b>${d.faltas}</b> (limite ${d.limite_faltas})</p></article>`);
  }
  const d = await api.get('/disciplinas/' + id);
  const gestor = eu.perfil === 'gestor';
  const presencasDe = (m) => m.presencas;

  function linhaAluno(m) {
    const faltas = Object.values(presencasDe(m)).filter((p) => p === false).length;
    return html`<tr data-membro="${m.id}"><td><b>${m.nome}</b></td>
      ${d.avaliacoes.map((a) => html`<td><input type="number" min="0" max="${a.nota_maxima}" step="0.01" data-nota data-av="${a.id}" aria-label="Nota de ${m.nome} em ${a.nome}" value="${m.notas[a.id] ?? ''}"></td>`)}
      <td class="${faltas > d.limite_faltas ? 'nota-risco' : ''}" data-faltas>${faltas}</td>
      ${d.aulas.map((a) => { const p = m.presencas[a.id]; return html`<td><select data-aula="${a.id}" aria-label="Presença de ${m.nome} em ${formatarData(a.data)}">${p === undefined ? html`<option value="">—</option>` : ''}<option value="1" ${p === true ? 'selected' : ''}>Presente</option><option value="0" ${p === false ? 'selected' : ''}>Falta</option></select></td>`; })}</tr>`;
  }

  desenhar(c, html`
    <div class="cabecalho-pagina"><div><p class="subtitulo">${d.grupo_nome} • limite de ${d.limite_faltas} faltas</p><h1>${d.nome}</h1><p class="descricao-pagina">${d.instrutores.join(', ') || 'Sem professor definido'}</p></div>
      <div class="acoes-linha"><a class="botao secundario" href="#/disciplinas">← Voltar</a>${gestor ? html`<button class="botao secundario" id="btnEditar" type="button">Editar disciplina</button>` : ''}<button class="botao" id="btnAv" type="button">+ Avaliação</button><button class="botao" id="btnAula" type="button">+ Aula</button></div></div>
    <article class="caixa tabela-box"><div class="tabela-scroll"><table class="tabela-gerenciar"><thead><tr><th>Aluno</th>
      ${d.avaliacoes.map((a) => html`<th>${a.nome}<br><small>(0 a ${nota(a.nota_maxima)})</small></th>`)}<th>Faltas</th>${d.aulas.map((a) => html`<th>${formatarData(a.data)}</th>`)}</tr></thead>
      <tbody>${d.membros.length ? d.membros.map(linhaAluno) : html`<tr><td colspan="${3 + d.avaliacoes.length + d.aulas.length}" class="estado-vazio">Nenhum aluno matriculado.</td></tr>`}</tbody></table></div>
      <p class="texto-suave" style="margin-top:10px">As alterações são salvas automaticamente.</p></article>`);

  const recarregar = () => render(c, eu);
  c.querySelector('#btnEditar')?.addEventListener('click', () => formularioDisciplina(eu, d, recarregar));
  c.querySelector('#btnAv').addEventListener('click', () => {
    const caixa = modal(html`<p class="subtitulo">NOVA</p><h2>Nova avaliação</h2><form class="form-modal" novalidate>
      <label>Nome<input name="nome" maxlength="150" required placeholder="Ex.: Prova 1"></label>
      <label>Nota máxima<input type="number" name="nota_maxima" min="0.01" max="100" step="0.01" value="10" required></label>
      <button class="botao" type="submit">Criar avaliação</button></form>`);
    const form = caixa.querySelector('form');
    form.addEventListener('submit', async (e) => {
      e.preventDefault(); limparErroForm(form);
      const f = dadosDoForm(form);
      await comEspera(form.querySelector('button'), async () => {
        try { await api.post(`/disciplinas/${id}/avaliacoes`, { nome: f.nome, nota_maxima: Number(f.nota_maxima) }); fecharModal(); mensagem('Avaliação criada.'); await recarregar(); }
        catch (erro) { mostrarErroForm(form, erro); }
      });
    });
  });
  c.querySelector('#btnAula').addEventListener('click', () => {
    const caixa = modal(html`<p class="subtitulo">NOVA</p><h2>Nova aula</h2><form class="form-modal" novalidate>
      <label>Data da aula<input type="date" name="data" required></label><button class="botao" type="submit">Criar aula</button></form>`);
    const form = caixa.querySelector('form');
    form.addEventListener('submit', async (e) => {
      e.preventDefault(); limparErroForm(form);
      await comEspera(form.querySelector('button'), async () => {
        try { await api.post(`/disciplinas/${id}/aulas`, { data: dadosDoForm(form).data }); fecharModal(); mensagem('Aula criada.'); await recarregar(); }
        catch (erro) { mostrarErroForm(form, erro); }
      });
    });
  });

  c.querySelector('tbody').addEventListener('change', async (e) => {
    const linha = e.target.closest('tr[data-membro]');
    if (!linha) return;
    const membro = Number(linha.dataset.membro);
    const aluno = d.membros.find((m) => m.id === membro);
    try {
      if (e.target.matches('[data-nota]')) {
        const valor = e.target.value === '' ? null : Number(e.target.value);
        await api.put('/notas', { avaliacao_id: Number(e.target.dataset.av), membro_id: membro, valor });
        mensagem('Nota salva.');
      } else if (e.target.matches('[data-aula]')) {
        if (e.target.value === '') return;
        const presente = e.target.value === '1';
        await api.put('/faltas', { aula_id: Number(e.target.dataset.aula), membro_id: membro, presente });
        aluno.presencas[e.target.dataset.aula] = presente;
        const faltas = Object.values(aluno.presencas).filter((p) => p === false).length;
        const celula = linha.querySelector('[data-faltas]');
        celula.textContent = String(faltas);
        celula.classList.toggle('nota-risco', faltas > d.limite_faltas);
        mensagem('Presença salva.');
      }
    } catch (erro) { mensagem(erro.message, 'erro'); await recarregar(); }
  });
}
