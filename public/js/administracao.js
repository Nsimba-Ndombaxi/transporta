(() => {
  const botaoMenu = document.getElementById("botao-menu");
  const barraLateral = document.getElementById("barra-lateral");
  const fundoMenu = document.getElementById("fundo-menu");

  const fecharMenu = () => {
    barraLateral?.classList.remove("aberta");
    fundoMenu?.classList.remove("visivel");
    botaoMenu?.setAttribute("aria-expanded", "false");
  };

  if (botaoMenu && barraLateral) {
    botaoMenu.addEventListener("click", () => {
      const aberta = !barraLateral.classList.contains("aberta");
      barraLateral.classList.toggle("aberta", aberta);
      fundoMenu?.classList.toggle("visivel", aberta);
      botaoMenu.setAttribute("aria-expanded", String(aberta));
    });
    fundoMenu?.addEventListener("click", fecharMenu);
    document.addEventListener("keydown", (evento) => {
      if (evento.key === "Escape") fecharMenu();
    });
    window.addEventListener("resize", () => {
      if (window.innerWidth > 760) fecharMenu();
    });
  }

  const dialogo = document.getElementById("dialogo-confirmacao");
  const textoConfirmacao = document.getElementById("texto-confirmacao");
  const cancelarConfirmacao = document.getElementById("cancelar-confirmacao");
  const confirmarAcao = document.getElementById("confirmar-acao");
  let formularioConfirmado = null;

  if (dialogo && textoConfirmacao && cancelarConfirmacao && confirmarAcao) {
    document.querySelectorAll(".acao-confirmada").forEach((formulario) => {
      formulario.addEventListener("submit", (evento) => {
        evento.preventDefault();
        const botao = formulario.querySelector("button[type='submit']");
        const mensagem = botao?.dataset.confirmacao;
        if (!mensagem) {
          formulario.submit();
          return;
        }
        formularioConfirmado = formulario;
        textoConfirmacao.textContent = mensagem;
        dialogo.showModal();
      });
    });

    cancelarConfirmacao.addEventListener("click", () => {
      formularioConfirmado = null;
      dialogo.close();
    });

    confirmarAcao.addEventListener("click", () => {
      if (!formularioConfirmado) return;
      const formulario = formularioConfirmado;
      const botao = formulario.querySelector("button[type='submit']");
      formularioConfirmado = null;
      dialogo.close();
      if (botao) {
        botao.disabled = true;
        botao.textContent = "A processar...";
      }
      formulario.submit();
    });

    dialogo.addEventListener("cancel", () => {
      formularioConfirmado = null;
    });
  }

  document.querySelectorAll("main form").forEach((formulario) => {
    formulario.addEventListener("submit", () => {
      const botao = formulario.querySelector("button[type='submit']");
      if (!botao || botao.disabled) return;
      if (formulario.classList.contains("acao-confirmada")) return;
      botao.dataset.textoOriginal = botao.textContent;
      botao.disabled = true;
      botao.textContent = "A processar...";
    });
  });

  const graficoMensal = document.getElementById("grafico-pedidos-mensais");
  if (graficoMensal) {
    new window.Chart(graficoMensal, {
      type: "bar",
      data: {
        labels: JSON.parse(graficoMensal.dataset.labels),
        datasets: [{
          label: "Pedidos",
          data: JSON.parse(graficoMensal.dataset.valores),
          backgroundColor: "#d72e3f",
          borderRadius: 5,
          maxBarThickness: 44,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: { precision: 0 },
          },
        },
      },
    });
  }

  const graficoEstado = document.getElementById("grafico-pedidos-estado");
  if (graficoEstado) {
    new window.Chart(graficoEstado, {
      type: "doughnut",
      data: {
        labels: JSON.parse(graficoEstado.dataset.labels),
        datasets: [{
          data: JSON.parse(graficoEstado.dataset.valores),
          backgroundColor: ["#d72e3f", "#e98a45", "#397e96", "#557c64", "#7689b2", "#ac74a3", "#b7a24a", "#6d7880", "#b65b5b", "#489889"],
          borderColor: "#ffffff",
          borderWidth: 2,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: "bottom",
          },
        },
      },
    });
  }
})();
