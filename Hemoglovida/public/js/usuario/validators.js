/* ===================================================
   VALIDATORS.JS
   Regras compartilhadas por Cadastro, Login e
   Confirmação. As funções de validação são puras;
   apenas mostrarErro/limparErro tocam o DOM.
=================================================== */

const TIPOS_SANGUINEOS = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"];

function resultado(valido, mensagem) {
  return { valido, mensagem: valido ? "" : mensagem };
}

function somenteDigitos(valor) {
  return String(valor == null ? "" : valor).replace(/\D/g, "");
}

function validarNome(valor) {
  const nome = String(valor == null ? "" : valor).trim();
  if (!nome) return resultado(false, "Informe seu nome completo.");
  if (nome.length < 5 || nome.length > 150) {
    return resultado(false, "O nome deve ter entre 5 e 150 caracteres.");
  }
  if (!/^[\p{L} .'\-]+$/u.test(nome)) {
    return resultado(false, "O nome deve conter apenas letras, espaços, apóstrofo, hífen ou ponto.");
  }
  const palavras = nome.split(/\s+/u).filter((palavra) => (palavra.match(/\p{L}/gu) || []).length >= 2);
  if (palavras.length < 2) return resultado(false, "Informe nome e sobrenome.");
  return resultado(true, "");
}

function validarEmail(valor) {
  const email = String(valor == null ? "" : valor).trim();
  if (!email) return resultado(false, "Informe seu e-mail.");
  if (email.length > 150) return resultado(false, "O e-mail deve ter no máximo 150 caracteres.");
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return resultado(false, "Informe um e-mail válido.");
  return resultado(true, "");
}

function validarCpf(valor) {
  const cpf = somenteDigitos(valor);
  if (!cpf) return resultado(false, "Informe seu CPF.");
  if (cpf.length !== 11) return resultado(false, "O CPF deve ter 11 dígitos.");
  if (/^(\d)\1{10}$/.test(cpf)) return resultado(false, "Informe um CPF válido.");

  for (let posicao = 9; posicao <= 10; posicao++) {
    let soma = 0;
    for (let indice = 0; indice < posicao; indice++) {
      soma += Number(cpf[indice]) * (posicao + 1 - indice);
    }
    let digito = (soma * 10) % 11;
    if (digito === 10) digito = 0;
    if (Number(cpf[posicao]) !== digito) return resultado(false, "Informe um CPF válido.");
  }
  return resultado(true, "");
}

function validarDataNascimento(valor) {
  const texto = String(valor == null ? "" : valor).trim();
  if (!texto) return resultado(false, "Informe sua data de nascimento.");
  const partes = texto.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
  if (!partes) return resultado(false, "Use o formato dd/mm/aaaa.");

  const dia = Number(partes[1]);
  const mes = Number(partes[2]);
  const ano = Number(partes[3]);
  const data = new Date(ano, mes - 1, dia);
  if (data.getFullYear() !== ano || data.getMonth() !== mes - 1 || data.getDate() !== dia) {
    return resultado(false, "Informe uma data real.");
  }

  const hoje = new Date();
  hoje.setHours(0, 0, 0, 0);
  if (data > hoje) return resultado(false, "A data de nascimento não pode ser futura.");

  let idade = hoje.getFullYear() - ano;
  if (hoje.getMonth() < mes - 1 || (hoje.getMonth() === mes - 1 && hoje.getDate() < dia)) idade--;
  if (idade < 16 || idade > 69) return resultado(false, "A idade deve estar entre 16 e 69 anos.");
  return resultado(true, "");
}

function validarTelefone(valor) {
  const telefone = somenteDigitos(valor);
  if (!telefone) return resultado(false, "Informe seu telefone.");
  if (telefone.length !== 10 && telefone.length !== 11) {
    return resultado(false, "O telefone deve ter 10 ou 11 dígitos.");
  }
  const ddd = Number(telefone.slice(0, 2));
  if (ddd < 11 || ddd > 99) return resultado(false, "Informe um DDD válido.");
  if (telefone.length === 11 && telefone[2] !== "9") return resultado(false, "Informe um celular válido.");
  return resultado(true, "");
}

function validarSenha(valor) {
  const senha = String(valor == null ? "" : valor);
  if (!senha) return resultado(false, "Informe sua senha.");
  const faltantes = [];
  if (senha.length < 8) faltantes.push("mínimo de 8 caracteres");
  if (!/[A-Z]/.test(senha)) faltantes.push("letra maiúscula");
  if (!/[a-z]/.test(senha)) faltantes.push("letra minúscula");
  if (!/\d/.test(senha)) faltantes.push("número");
  if (!/[^\p{L}\p{N}]/u.test(senha)) faltantes.push("símbolo");
  if (faltantes.length) return resultado(false, `A senha precisa de: ${faltantes.join(", ")}.`);
  return resultado(true, "");
}

function validarConfirmacaoSenha(confirmacao, senha) {
  const valor = String(confirmacao == null ? "" : confirmacao);
  if (!valor) return resultado(false, "Confirme sua senha.");
  if (valor !== String(senha == null ? "" : senha)) return resultado(false, "As senhas não coincidem.");
  return resultado(true, "");
}

function validarTipoSanguineo(valor) {
  if (!valor) return resultado(false, "Selecione seu tipo sanguíneo.");
  if (!TIPOS_SANGUINEOS.includes(valor)) return resultado(false, "Selecione um tipo sanguíneo válido.");
  return resultado(true, "");
}

function validarGenero(selecionado) {
  return selecionado
    ? resultado(true, "")
    : resultado(false, "Selecione seu gênero.");
}

function validarTermos(marcado) {
  return marcado
    ? resultado(true, "")
    : resultado(false, "Você precisa aceitar os termos de uso.");
}

function alvoDoErro(input) {
  if (input.type === "checkbox") return input.closest(".form-terms") || input;
  return input;
}

function elementoErro(input) {
  const id = `erro-${input.id}`;
  let erro = document.getElementById(id);
  if (erro) return erro;

  erro = document.createElement("p");
  erro.className = "form-error";
  erro.id = id;
  erro.setAttribute("role", "alert");

  const alvo = alvoDoErro(input);
  const wrapper = input.closest(".form-input-wrapper") || alvo.parentNode;
  wrapper.parentNode.insertBefore(erro, wrapper.nextSibling);
  return erro;
}

function mostrarErro(input, mensagem) {
  if (!input) return;
  const alvo = alvoDoErro(input);
  const erro = elementoErro(input);
  erro.textContent = mensagem;
  erro.hidden = false;
  alvo.classList.add("form-input--invalid");
  input.setAttribute("aria-invalid", "true");
  input.setAttribute("aria-describedby", erro.id);
}

function limparErro(input) {
  if (!input) return;
  const alvo = alvoDoErro(input);
  const erro = document.getElementById(`erro-${input.id}`);
  alvo.classList.remove("form-input--invalid");
  input.removeAttribute("aria-invalid");
  input.removeAttribute("aria-describedby");
  if (erro) {
    erro.textContent = "";
    erro.hidden = true;
  }
}
