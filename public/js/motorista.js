(() => {
  const posicaoRestaurar = sessionStorage.getItem("motorista-posicao-recarregamento");
  const ancoraRestaurar = sessionStorage.getItem("motorista-ancora-recarregamento");
  if (posicaoRestaurar !== null) {
    sessionStorage.removeItem("motorista-posicao-recarregamento");
    sessionStorage.removeItem("motorista-ancora-recarregamento");
    window.requestAnimationFrame(() => {
      if (ancoraRestaurar) {
        document.getElementById(ancoraRestaurar)?.scrollIntoView({
          block: "start",
        });
      } else {
        window.scrollTo(0, Number.parseInt(posicaoRestaurar, 10) || 0);
      }
    });
  }

  document.querySelectorAll('form[method="post"], form:not([method])').forEach((formulario) => {
    if (formulario.matches(".formulario-sair-motorista")) return;
    formulario.addEventListener("submit", async (evento) => {
      evento.preventDefault();
      if (formulario.dataset.envioEmCurso === "true") return;
      formulario.dataset.envioEmCurso = "true";

      const botao = evento.submitter;
      if (botao) botao.disabled = true;
      const secao = formulario.closest("section, dialog");
      sessionStorage.setItem("motorista-posicao-recarregamento", String(window.scrollY));
      sessionStorage.setItem(
        "motorista-ancora-recarregamento",
        secao?.id || "",
      );

      try {
        const resposta = await fetch(formulario.action || "./motorista.php", {
          method: "POST",
          body: new FormData(formulario),
          headers: {
            Accept: "application/json",
            "X-Requested-With": "XMLHttpRequest",
          },
          credentials: "same-origin",
          cache: "no-store",
        });
        const dados = await resposta.json();
        if (!dados || typeof dados.mensagem !== "string") {
          throw new Error("Resposta inválida do servidor.");
        }

        if (dados.sucesso) {
          window.location.reload();
          return;
        }

        let aviso = formulario.querySelector(".aviso-acao-assincrona");
        if (!aviso) {
          aviso = document.createElement("p");
          aviso.className = "aviso-acao-assincrona aviso-erro-motorista";
          aviso.setAttribute("role", "alert");
          formulario.append(aviso);
        }
        aviso.textContent = dados.mensagem;
      } catch (erro) {
        let aviso = formulario.querySelector(".aviso-acao-assincrona");
        if (!aviso) {
          aviso = document.createElement("p");
          aviso.className = "aviso-acao-assincrona aviso-erro-motorista";
          aviso.setAttribute("role", "alert");
          formulario.append(aviso);
        }
        aviso.textContent =
          "Não foi possível concluir a ação. Tente novamente.";
        console.error("Falha ao enviar ação do motorista:", erro);
      } finally {
        formulario.dataset.envioEmCurso = "false";
        if (botao) botao.disabled = false;
      }
    });
  });

  const dialogoPerfil = document.getElementById("dialogo-perfil-motorista");
  const botaoAbrirPerfil = document.getElementById("abrir-perfil-motorista");
  const botaoFecharPerfil = document.getElementById("fechar-perfil-motorista");
  const botaoEditarPerfil = document.getElementById("editar-perfil-motorista");
  const botaoCancelarPerfil = document.getElementById("cancelar-perfil-motorista");
  const botaoSalvarPerfil = dialogoPerfil?.querySelector(".botao-perfil-salvar-motorista");
  const campoNomePerfil = document.getElementById("perfil-motorista-nome");
  const campoTelefonePerfil = document.getElementById("perfil-motorista-telefone");
  const botaoAvatar = document.getElementById("avatar-perfil-motorista");
  const ficheiroAvatar = document.getElementById("ficheiro-avatar-motorista");
  const imagemPerfil = document.getElementById("imagem-perfil-motorista");
  const imagemCabecalho = botaoAbrirPerfil?.querySelector("img");
  const dadosOriginaisPerfil = {
    nome: campoNomePerfil?.dataset.original || campoNomePerfil?.value || "",
    telefone: campoTelefonePerfil?.dataset.original || campoTelefonePerfil?.value || "",
  };

  const ativarModoEdicao = () => {
    [campoNomePerfil, campoTelefonePerfil].forEach((campo) => {
      if (campo) campo.readOnly = false;
    });
    dialogoPerfil?.classList.add("modo-edicao-perfil-motorista");
    if (botaoEditarPerfil) botaoEditarPerfil.hidden = true;
    if (botaoCancelarPerfil) botaoCancelarPerfil.hidden = false;
    if (botaoSalvarPerfil) botaoSalvarPerfil.hidden = false;
    campoNomePerfil?.focus();
  };

  const voltarModoVisualizacao = () => {
    if (campoNomePerfil) {
      campoNomePerfil.value = dadosOriginaisPerfil.nome;
      campoNomePerfil.readOnly = true;
    }
    if (campoTelefonePerfil) {
      campoTelefonePerfil.value = dadosOriginaisPerfil.telefone;
      campoTelefonePerfil.readOnly = true;
    }
    dialogoPerfil?.classList.remove("modo-edicao-perfil-motorista");
    if (botaoEditarPerfil) botaoEditarPerfil.hidden = false;
    if (botaoCancelarPerfil) botaoCancelarPerfil.hidden = true;
    if (botaoSalvarPerfil) botaoSalvarPerfil.hidden = true;
  };

  if (dialogoPerfil && botaoAbrirPerfil) {
    const fecharPerfil = () => {
      voltarModoVisualizacao();
      dialogoPerfil.close();
    };

    botaoAbrirPerfil.addEventListener("click", () => {
      voltarModoVisualizacao();
      dialogoPerfil.showModal();
    });
    botaoFecharPerfil?.addEventListener("click", fecharPerfil);
    botaoEditarPerfil?.addEventListener("click", ativarModoEdicao);
    botaoCancelarPerfil?.addEventListener("click", voltarModoVisualizacao);
    dialogoPerfil.addEventListener("cancel", voltarModoVisualizacao);

    const temErroPerfil = Boolean(
      dialogoPerfil.querySelector(".aviso-perfil-erro-motorista") ||
      dialogoPerfil.querySelector(".erro-perfil-motorista")
    );
    if (
      dialogoPerfil.querySelector(".aviso-perfil-sucesso-motorista") ||
      temErroPerfil
    ) {
      dialogoPerfil.showModal();
      if (temErroPerfil) ativarModoEdicao();
    }
  }

  botaoAvatar?.addEventListener("click", () => ficheiroAvatar?.click());
  ficheiroAvatar?.addEventListener("change", () => {
    const ficheiro = ficheiroAvatar.files?.[0];
    if (!ficheiro || !ficheiro.type.startsWith("image/")) return;
    if (ficheiro.size > 5 * 1024 * 1024) {
      window.alert("Escolha uma imagem com no máximo 5 MB.");
      ficheiroAvatar.value = "";
      return;
    }

    const leitor = new FileReader();
    leitor.addEventListener("load", () => {
      if (typeof leitor.result !== "string") return;
      if (imagemPerfil) imagemPerfil.src = leitor.result;
      if (imagemCabecalho) imagemCabecalho.src = leitor.result;
    });
    leitor.readAsDataURL(ficheiro);
  });

  const mapa = document.getElementById("mapa-viagem");

  if (mapa) {
    const estadoMapa = document.getElementById("estado-mapa-motorista");

    try {
      const configuracao = JSON.parse(mapa.dataset.configMapa || "{}");
      const coordenadas = [configuracao.origem, configuracao.destino];
      const tilesSeguros =
        typeof configuracao.tiles === "string" &&
        /^https:\/\//i.test(configuracao.tiles) &&
        ["{z}", "{x}", "{y}"].every((parte) =>
          configuracao.tiles.includes(parte),
        );
      const rotaValida =
        configuracao.rota?.type === "LineString" &&
        Array.isArray(configuracao.rota.coordinates) &&
        configuracao.rota.coordinates.length >= 2 &&
        configuracao.rota.coordinates.length <= 20000 &&
        configuracao.rota.coordinates.every(
          (coordenada) =>
            Array.isArray(coordenada) &&
            coordenada.length === 2 &&
            Number.isFinite(coordenada[0]) &&
            Number.isFinite(coordenada[1]) &&
            coordenada[0] >= -180 &&
            coordenada[0] <= 180 &&
            coordenada[1] >= -90 &&
            coordenada[1] <= 90,
        );
      const coordenadasValidas = coordenadas.every(
        (ponto) =>
          ponto &&
          Number.isFinite(ponto.latitude) &&
          Number.isFinite(ponto.longitude) &&
          ponto.latitude >= -90 &&
          ponto.latitude <= 90 &&
          ponto.longitude >= -180 &&
          ponto.longitude <= 180,
      );

      if (typeof L === "undefined" || !tilesSeguros || !coordenadasValidas) {
        throw new Error("A integração de mapas não está disponível.");
      }

      const instanciaMapa = L.map(mapa, {
        scrollWheelZoom: false,
        zoomAnimation: !window.matchMedia(
          "(prefers-reduced-motion: reduce)",
        ).matches,
      });

      L.tileLayer(configuracao.tiles, {
        attribution: configuracao.atribuicao,
        maxZoom: 19,
      })
        .on("tileerror", () => {
          estadoMapa.textContent =
            "Não foi possível carregar o mapa. As moradas continuam disponíveis acima.";
        })
        .addTo(instanciaMapa);

      let camadaRota = null;
      if (rotaValida) {
        camadaRota = L.geoJSON(configuracao.rota, {
          style: {
            color: "#ffffff",
            weight: 9,
            opacity: 0.94,
            lineCap: "round",
            lineJoin: "round",
          },
        }).addTo(instanciaMapa);
        L.geoJSON(configuracao.rota, {
          style: {
            color: "#2878c7",
            weight: 5,
            opacity: 0.96,
            lineCap: "round",
            lineJoin: "round",
          },
        }).addTo(instanciaMapa);
      }

      const pontos = [
        {
          coordenadas: [
            configuracao.origem.latitude,
            configuracao.origem.longitude,
          ],
          titulo: "Origem",
        },
        {
          coordenadas: [
            configuracao.destino.latitude,
            configuracao.destino.longitude,
          ],
          titulo: "Destino",
        },
      ];

      const marcadores = pontos.map((ponto) => {
        const etiqueta = document.createElement("span");
        etiqueta.textContent = ponto.titulo;
        return L.marker(ponto.coordenadas)
          .addTo(instanciaMapa)
          .bindPopup(etiqueta);
      });

      const limitesRota = camadaRota?.getBounds();
      const limites = limitesRota?.isValid()
        ? limitesRota
        : L.featureGroup(marcadores).getBounds();
      instanciaMapa.fitBounds(limites, {
        padding: [36, 36],
        maxZoom: 15,
        animate: false,
      });
      estadoMapa.textContent = rotaValida
        ? "Trajeto calculado no pedido do cliente. Confirme as moradas com o cliente."
        : "O pedido não inclui uma rota válida; o mapa mostra apenas a origem e o destino.";
    } catch (erro) {
      estadoMapa.textContent =
        "O mapa não está disponível. Consulte as moradas da origem e do destino acima.";
      console.error("Falha ao apresentar o mapa da viagem:", erro);
    }
  }

  const prazos = document.querySelectorAll(
    ".prazo-oferta-motorista[data-segundos-restantes]",
  );
  prazos.forEach((elemento) => {
    let segundos = Number.parseInt(elemento.dataset.segundosRestantes, 10);
    if (!Number.isFinite(segundos)) {
      return;
    }

    const atualizarPrazo = () => {
      if (segundos > 0) {
        elemento.innerHTML = `Responda em <strong>${segundos}s</strong>`;
        segundos -= 1;
      } else {
        elemento.textContent = "A confirmar prazo no servidor";
      }
    };

    atualizarPrazo();
    window.setInterval(atualizarPrazo, 1000);
  });

  const estadoAtualizacao = document.getElementById(
    "estado-atualizacao-motorista",
  );
  if (estadoAtualizacao && document.body.dataset.versao) {
    const versaoInicial = document.body.dataset.versao;
    let pedidoEmCurso = false;

    window.setInterval(async () => {
      if (pedidoEmCurso) {
        return;
      }
      pedidoEmCurso = true;

      try {
        const resposta = await fetch("./motorista-atualizar.php", {
          headers: { Accept: "application/json" },
          cache: "no-store",
          credentials: "same-origin",
        });
        if (!resposta.ok) {
          throw new Error(`O servidor respondeu com HTTP ${resposta.status}.`);
        }

        const dados = await resposta.json();
        if (typeof dados.versao !== "string") {
          throw new Error("A resposta de atualização está incompleta.");
        }
        if (dados.versao !== versaoInicial) {
          window.location.reload();
          return;
        }

        estadoAtualizacao.textContent =
          "Ofertas e estados atualizados automaticamente.";
        estadoAtualizacao.dataset.erro = "false";
      } catch (erro) {
        estadoAtualizacao.textContent =
          "A atualização automática está indisponível. Atualize a página para confirmar os pedidos.";
        estadoAtualizacao.dataset.erro = "true";
        console.error("Falha ao atualizar a área do motorista:", erro);
      } finally {
        pedidoEmCurso = false;
      }
    }, 6000);
  }
})();
