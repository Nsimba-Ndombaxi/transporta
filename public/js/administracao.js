(() => {
  const botaoMenu = document.getElementById("botao-menu");
  const barraLateral = document.getElementById("barra-lateral");

  if (botaoMenu && barraLateral) {
    botaoMenu.addEventListener("click", () => {
      const aberta = barraLateral.classList.toggle("aberta");
      botaoMenu.setAttribute("aria-expanded", String(aberta));
    });
  }

  document.querySelectorAll(".acao-confirmada").forEach((formulario) => {
    formulario.addEventListener("submit", (evento) => {
      const botao = formulario.querySelector("button[type='submit']");
      const mensagem = botao?.dataset.confirmacao;
      if (mensagem && !window.confirm(mensagem)) {
        evento.preventDefault();
        return;
      }
      if (botao) {
        botao.disabled = true;
        botao.textContent = "A processar...";
      }
    });
  });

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
