
export class Cru {
  constructor(texto) { this.texto = texto; }
  toString() { return this.texto; }
}

export const cru = (texto) => new Cru(texto);

export function escapar(valor) {
  return String(valor ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function converter(v) {
  if (v instanceof Cru) return v.texto;
  if (Array.isArray(v)) return v.map(converter).join('');
  return escapar(v);
}

export function html(partes, ...valores) {
  let saida = partes[0];
  valores.forEach((v, i) => { saida += converter(v) + partes[i + 1]; });
  return new Cru(saida);
}

export function render(elemento, conteudo) {
  elemento.innerHTML = conteudo instanceof Cru ? conteudo.texto : escapar(conteudo);
}

let temporizadorMensagem = null;
export function mensagem(texto, tipo = 'ok') {
  const el = document.getElementById('mensagem');
  if (!el) return;
  el.textContent = texto;
  el.classList.toggle('erro', tipo === 'erro');
  el.classList.add('mostrar');
  clearTimeout(temporizadorMensagem);
  temporizadorMensagem = setTimeout(() => el.classList.remove('mostrar'), tipo === 'erro' ? 4500 : 2600);
}

let modalFechavel = true;
export function modal(conteudo, { fechavel = true } = {}) {
  modalFechavel = fechavel;
  const raiz = document.getElementById('modal');
  render(document.getElementById('modalConteudo'), conteudo);
  document.getElementById('modalFechar').classList.toggle('escondido', !fechavel);
  raiz.classList.remove('escondido');
  return document.getElementById('modalConteudo');
}

export function fecharModal() {
  document.getElementById('modal')?.classList.add('escondido');
}

export function iniciarModal() {
  document.getElementById('modalFechar').addEventListener('click', fecharModal);
  document.getElementById('modal').addEventListener('click', (e) => { if (e.target.id === 'modal' && modalFechavel) fecharModal(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && modalFechavel) fecharModal(); });
}

export function formatarData(texto, comHora = false) {
  const m = /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/.exec(texto || '');
  if (!m) return '';
  return `${m[3]}/${m[2]}/${m[1]}` + (comHora && m[4] ? ` ${m[4]}:${m[5]}` : '');
}

const MESES_LONGOS = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
export function formatarDataLonga(texto, comAno = true) {
  const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(texto || '');
  if (!m) return '';
  return `${Number(m[3])} de ${MESES_LONGOS[Number(m[2]) - 1]}` + (comAno ? ` de ${m[1]}` : '');
}

const MESES = ['JAN', 'FEV', 'MAR', 'ABR', 'MAI', 'JUN', 'JUL', 'AGO', 'SET', 'OUT', 'NOV', 'DEZ'];
export function diaMes(texto) {
  const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(texto || '');
  return m ? { dia: m[3], mes: MESES[Number(m[2]) - 1], ano: m[1] } : { dia: '--', mes: '---', ano: '' };
}

export function hojeISO() {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

const CORES_TIPO = { prova: 'azul', avaliacao: 'azul', prazo: 'verde', entrega: 'verde', palestra: 'roxa', atividade: 'roxa', evento: 'rosa', reuniao: 'azul' };
export const corDoTipo = (tipo) => CORES_TIPO[String(tipo || '').toLowerCase()] || 'azul';

export const confirmar = (texto) => window.confirm(texto);

export function iniciais(nome) {
  const p = String(nome || '?').trim().split(/\s+/);
  return ((p[0]?.[0] || '') + (p.length > 1 ? p[p.length - 1][0] : '')).toUpperCase();
}

export function formatarTamanho(bytes) {
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1048576) return `${(bytes / 1024).toFixed(0)} KB`;
  return `${(bytes / 1048576).toFixed(1)} MB`;
}

export function dadosDoForm(form) {
  return Object.fromEntries(new FormData(form).entries());
}

export function mostrarErroForm(form, erro) {
  let alvo = form.querySelector('.erro-form');
  if (!alvo) {
    alvo = document.createElement('p');
    alvo.className = 'erro-form';
    alvo.setAttribute('role', 'alert');
    form.prepend(alvo);
  }
  alvo.textContent = erro.message || 'Não foi possível concluir.';
  form.querySelectorAll('.campo-invalido').forEach((c) => c.classList.remove('campo-invalido'));
  Object.keys(erro.campos || {}).forEach((nome) => form.querySelector(`[name="${nome}"]`)?.classList.add('campo-invalido'));
}

export function limparErroForm(form) {
  form.querySelector('.erro-form')?.remove();
  form.querySelectorAll('.campo-invalido').forEach((c) => c.classList.remove('campo-invalido'));
}

export async function comEspera(botao, acao) {
  botao.disabled = true;
  try { return await acao(); } finally { botao.disabled = false; }
}
