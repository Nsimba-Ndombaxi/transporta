const formularioCadastro = document.querySelector(".cadastro-form");
const campoSenha = document.getElementById("senha");
const campoConfirmarSenha = document.getElementById("confirmar-senha");
const mostrarSenha = document.getElementById("ver-senha");

if (formularioCadastro) {
  mostrarSenha.addEventListener("change", () => {
    const tipoSenha = mostrarSenha.checked ? "text" : "password";
    campoSenha.type = tipoSenha;
    campoConfirmarSenha.type = tipoSenha;
  });

function atualizarErro(campo, idMensagem, mensagem) {
  const mensagemErro = document.getElementById(idMensagem);
  const invalido = mensagem !== "";

  campo.setAttribute("aria-invalid", String(invalido));
  mensagemErro.textContent = mensagem;
  mensagemErro.hidden = !invalido;
  return invalido;
}

  const mensagensPorCampo = {
    "nome-completo": "erro-nome-completo",
    email: "erro-email",
    telefone: "erro-telefone",
    senha: "erro-senha",
    "confirmar-senha": "erro-confirmar-senha",
  };

  formularioCadastro.querySelectorAll("input:not([type='hidden'])").forEach((campo) => {
    campo.addEventListener("input", () => {
      const idMensagem = mensagensPorCampo[campo.id];
      const mensagem = idMensagem ? document.getElementById(idMensagem) : null;

      if (mensagem && !mensagem.hidden) {
        atualizarErro(campo, idMensagem, "");
      }
    });
  });

  formularioCadastro.addEventListener("submit", (evento) => {
    const nome = document.getElementById("nome-completo");
    const email = document.getElementById("email");
    const telefone = document.getElementById("telefone");
    const confirmarSenha = campoConfirmarSenha;
    const telefoneNormalizado = telefone.value.trim().replace(/[^0-9+]/g, "");
    const senhaEmBytes = new TextEncoder().encode(campoSenha.value).length;
    const camposInvalidos = [];

    if (atualizarErro(nome, "erro-nome-completo", nome.value.trim().length < 3 || nome.value.trim().length > 120 ? "Informe um nome com 3 a 120 caracteres." : "")) {
      camposInvalidos.push(nome);
    }

    if (atualizarErro(email, "erro-email", !email.validity.valid || email.value.length > 254 ? "Informe um endereço de e-mail válido." : "")) {
      camposInvalidos.push(email);
    }

    if (atualizarErro(telefone, "erro-telefone", /^\+?[0-9]{7,15}$/.test(telefoneNormalizado) ? "" : "Informe um telefone com código do país e 7 a 15 dígitos.")) {
      camposInvalidos.push(telefone);
    }

    if (atualizarErro(campoSenha, "erro-senha", [...campoSenha.value].length < 8 || senhaEmBytes > 72 ? "A senha deve ter pelo menos 8 caracteres e no máximo 72 bytes." : "")) {
      camposInvalidos.push(campoSenha);
    }

    if (atualizarErro(confirmarSenha, "erro-confirmar-senha", !confirmarSenha.value || confirmarSenha.value !== campoSenha.value ? "As senhas não coincidem." : "")) {
      camposInvalidos.push(confirmarSenha);
    }

    if (camposInvalidos.length > 0) {
      evento.preventDefault();
      camposInvalidos[0].focus();
    }
  });
}