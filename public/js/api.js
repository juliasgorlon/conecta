let tokenCsrf = null;

export function definirCsrf(token) { tokenCsrf = token; }

export class ErroApi extends Error {
  constructor(status, mensagem, campos = {}) {
    super(mensagem);
    this.status = status;
    this.campos = campos;
  }
}

async function chamar(metodo, caminho, corpo, formData) {
  const opcoes = { method: metodo, credentials: 'same-origin', headers: { Accept: 'application/json' } };
  if (tokenCsrf && metodo !== 'GET') opcoes.headers['X-CSRF-Token'] = tokenCsrf;
  if (formData) {
    opcoes.body = formData;
  } else if (corpo !== undefined) {
    opcoes.headers['Content-Type'] = 'application/json';
    opcoes.body = JSON.stringify(corpo);
  }
  let resposta;
  try {
    resposta = await fetch('/api' + caminho, opcoes);
  } catch {
    throw new ErroApi(0, 'Sem conexão com o servidor. Tente novamente.');
  }
  let dados = null;
  try { dados = await resposta.json(); } catch {}

  if (resposta.status === 401 && !location.pathname.endsWith('login.html')) {
    location.href = '/login.html';
    throw new ErroApi(401, 'Sessão expirada');
  }
  if (!resposta.ok) {
    throw new ErroApi(resposta.status, dados?.erro || 'Erro inesperado no servidor', dados?.campos || {});
  }
  return dados;
}

export const api = {
  get: (caminho) => chamar('GET', caminho),
  post: (caminho, corpo = {}) => chamar('POST', caminho, corpo),
  put: (caminho, corpo = {}) => chamar('PUT', caminho, corpo),
  del: (caminho) => chamar('DELETE', caminho),
  upload: (caminho, formData) => chamar('POST', caminho, undefined, formData),
};
