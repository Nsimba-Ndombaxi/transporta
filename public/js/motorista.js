(() => {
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

      instanciaMapa.fitBounds(
        L.featureGroup(marcadores).getBounds(),
        { padding: [36, 36], maxZoom: 15, animate: false },
      );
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
