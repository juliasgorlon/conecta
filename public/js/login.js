import { api, definirCsrf } from './api.js';
import { dadosDoForm, mostrarErroForm, limparErroForm, comEspera } from './ui.js';

api.get('/eu').then(() => { location.href = '/index.html'; }).catch(() => {});

const form = document.getElementById('formLogin');
form.addEventListener('submit', async (e) => {
  e.preventDefault();
  limparErroForm(form);
  const d = dadosDoForm(form);
  await comEspera(form.querySelector('button[type="submit"]'), async () => {
    try {
      const eu = await api.post('/login', { email: d.email, senha: d.senha });
      definirCsrf(eu.csrf);
      location.href = '/index.html';
    } catch (erro) {
      mostrarErroForm(form, erro);
    }
  });
});
