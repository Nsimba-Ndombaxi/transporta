(() => {
  const dialogoPerfil = document.getElementById("dialogo-perfil");
  const botaoAbrirPerfil = document.getElementById("abrir-perfil");
  const botaoFecharPerfil = document.getElementById("fechar-perfil");
  const botaoCancelarPerfil = document.getElementById("cancelar-perfil");
  const botaoEditarPerfil = document.getElementById("editar-perfil");
  const botaoSalvarPerfil = dialogoPerfil?.querySelector(".botao-perfil-salvar");
  const campoNomePerfil = document.getElementById("perfil-nome");
  const campoTelefonePerfil = document.getElementById("perfil-telefone");
  const botaoAvatar = document.getElementById("avatar-perfil");
  const ficheiroAvatar = document.getElementById("ficheiro-avatar");
  const imagemPerfil = document.getElementById("imagem-perfil");
  const imagemCabecalho = botaoAbrirPerfil?.querySelector("img");
  let dadosOriginaisPerfil = {
    nome: campoNomePerfil?.dataset.original || campoNomePerfil?.value || "",
    telefone: campoTelefonePerfil?.dataset.original || campoTelefonePerfil?.value || "",
  };

  const ativarModoEdicao = () => {
    [campoNomePerfil, campoTelefonePerfil].forEach((campo) => {
      if (campo) campo.readOnly = false;
    });
    dialogoPerfil?.classList.add("modo-edicao");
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
    dialogoPerfil?.classList.remove("modo-edicao");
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
      dialogoPerfil.querySelector(".aviso-perfil-erro") ||
      dialogoPerfil.querySelector(".erro-perfil")
    );
    if (
      dialogoPerfil.querySelector(".aviso-perfil-sucesso") ||
      temErroPerfil
    ) {
      dialogoPerfil.showModal();
      if (temErroPerfil) ativarModoEdicao();
    }
  }

  const dialogoNotificacoes = document.getElementById("dialogo-notificacoes");
  const botaoAbrirNotificacoes = document.getElementById("abrir-notificacoes");
  const botaoFecharNotificacoes = document.getElementById("fechar-notificacoes");

  if (dialogoNotificacoes && botaoAbrirNotificacoes) {
    botaoAbrirNotificacoes.addEventListener("click", () => {
      dialogoNotificacoes.showModal();
    });
    if (dialogoNotificacoes.querySelector(".aviso-notificacoes")) {
      dialogoNotificacoes.showModal();
    }
    botaoFecharNotificacoes?.addEventListener("click", () => {
      dialogoNotificacoes.close();
    });
    dialogoNotificacoes.addEventListener("click", (evento) => {
      if (evento.target === dialogoNotificacoes) {
        dialogoNotificacoes.close();
      }
    });

    dialogoNotificacoes.querySelectorAll(".formulario-acao-pedido").forEach((formulario) => {
      formulario.addEventListener("submit", (evento) => {
        const botao = evento.submitter;
        const confirmacao = botao?.dataset.confirmacao;
        if (confirmacao && !window.confirm(confirmacao)) {
          evento.preventDefault();
        }
      });
    });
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

  const formulario = document.getElementById("formulario-pedido");
  if (!formulario) {
    return;
  }

  const opcoesServico = document.querySelectorAll('input[name="servico"]');
  const gruposDetalhes = document.querySelectorAll(".detalhe-servico");
  const origemInput = document.getElementById("origem");
  const destinoInput = document.getElementById("destino");
  const origemLatitude = document.getElementById("origem-latitude");
  const origemLongitude = document.getElementById("origem-longitude");
  const destinoLatitude = document.getElementById("destino-latitude");
  const destinoLongitude = document.getElementById("destino-longitude");
  const rotaGeojson = document.getElementById("rota-geojson");
  const botaoRota = document.getElementById("encontrar-rota");
  const estadoRota = document.getElementById("estado-rota");
  const estadoMapa = document.getElementById("estado-mapa");
  const elementoMapa = document.getElementById("mapa");
  const painelMapa = document.querySelector(".painel-mapa");
  const resumoRota = document.getElementById("resumo-rota");
  const locaisEmCache = new Map();

  function atualizarDetalhesServico() {
    const servicoSelecionado = document.querySelector(
      'input[name="servico"]:checked'
    );

    gruposDetalhes.forEach((grupo) => {
      const ativo = grupo.dataset.servico === servicoSelecionado?.value;
      grupo.hidden = !ativo;
      grupo.querySelectorAll("input, textarea").forEach((campo) => {
        campo.disabled = !ativo;
        campo.required =
          ativo && campo.id !== "matricula" && campo.id !== "dimensoes";
      });
    });
  }

  opcoesServico.forEach((opcao) => {
    opcao.addEventListener("change", atualizarDetalhesServico);
  });
  atualizarDetalhesServico();

  let mapa;
  let camadaRota;
  let controladorCalculo;
  let pedidoRota = 0;
  let ultimaPesquisaNominatim = 0;

  function atualizarEstadoRota(mensagem, { erro = false, carregando = false } = {}) {
    estadoRota.textContent = mensagem;
    estadoRota.dataset.erro = erro ? "true" : "false";
    estadoRota.dataset.carregando = carregando ? "true" : "false";
    botaoRota.disabled = carregando;
    botaoRota.textContent = carregando
      ? "A procurar e calcular..."
      : "Encontrar caminho";
    elementoMapa.setAttribute("aria-busy", carregando ? "true" : "false");
  }

  function limparCoordenadasSelecionadas() {
    origemLatitude.value = "";
    origemLongitude.value = "";
    destinoLatitude.value = "";
    destinoLongitude.value = "";
    rotaGeojson.value = "";
  }

  function limparRota(mensagem) {
    pedidoRota += 1;
    controladorCalculo?.abort();
    controladorCalculo = null;
    camadaRota?.clearLayers();
    resumoRota.hidden = true;
    limparCoordenadasSelecionadas();
    atualizarEstadoRota(mensagem);
    estadoMapa.textContent = "A rota calculada será apresentada neste mapa.";
  }

  function aguardar(milisegundos, sinal) {
    return new Promise((resolver, rejeitar) => {
      const cancelar = () => {
        window.clearTimeout(temporizador);
        const erro = new Error("Pesquisa cancelada.");
        erro.name = "AbortError";
        rejeitar(erro);
      };
      const temporizador = window.setTimeout(() => {
        sinal.removeEventListener("abort", cancelar);
        resolver();
      }, milisegundos);

      if (sinal.aborted) {
        cancelar();
      } else {
        sinal.addEventListener("abort", cancelar, { once: true });
      }
    });
  }

  async function procurarLugar(nome, sinal) {
    const consulta = nome.trim();
    const chaveCache = consulta.toLocaleLowerCase();
    if (locaisEmCache.has(chaveCache)) {
      return locaisEmCache.get(chaveCache);
    }

    const espera = Math.max(
      0,
      1100 - (Date.now() - ultimaPesquisaNominatim)
    );
    if (espera > 0) {
      await aguardar(espera, sinal);
    }

    const parametros = new URLSearchParams({
      q: `${consulta}, Angola`,
      format: "jsonv2",
      limit: "1",
      countrycodes: "ao",
      "accept-language": "pt",
    });
    ultimaPesquisaNominatim = Date.now();
    const resposta = await fetch(
      `https://nominatim.openstreetmap.org/search?${parametros.toString()}`,
      {
        headers: { Accept: "application/json" },
        signal: sinal,
      }
    );
    if (!resposta.ok) {
      throw new Error(
        `O serviço de pesquisa de localidades respondeu com HTTP ${resposta.status}.`
      );
    }

    const resultados = await resposta.json();
    if (!Array.isArray(resultados) || resultados.length === 0) {
      throw new Error(`Localização não encontrada: ${consulta}.`);
    }

    const latitude = Number.parseFloat(resultados[0].lat);
    const longitude = Number.parseFloat(resultados[0].lon);
    if (
      !Number.isFinite(latitude) ||
      !Number.isFinite(longitude) ||
      latitude < -90 ||
      latitude > 90 ||
      longitude < -180 ||
      longitude > 180
    ) {
      throw new Error(`O serviço devolveu coordenadas inválidas para ${consulta}.`);
    }

    const local = {
      latitude,
      longitude,
      nome: resultados[0].display_name || consulta,
    };
    locaisEmCache.set(chaveCache, local);

    return local;
  }

  function formatarDuracao(segundos) {
    const minutos = Math.max(1, Math.round(segundos / 60));
    const horas = Math.floor(minutos / 60);
    const minutosRestantes = minutos % 60;

    if (horas === 0) {
      return `${minutos} minutos`;
    }
    return minutosRestantes
      ? `${horas} h ${minutosRestantes} min`
      : `${horas} h`;
  }

  function criarMarcadorRota(local, classe, etiqueta) {
    const destino = classe === "marcador-rota-destino";
    const simbolo = destino
      ? `<svg class="simbolo-marcador simbolo-marcador-destino" viewBox="0 0 36 42" aria-hidden="true" focusable="false">
          <path d="M18 1.5C9.4 1.5 2.5 8.4 2.5 17c0 11.1 15.5 23 15.5 23S33.5 28.1 33.5 17C33.5 8.4 26.6 1.5 18 1.5Z"></path>
          <circle cx="18" cy="17" r="5.5"></circle>
        </svg>`
      : '<span class="simbolo-marcador simbolo-marcador-origem" aria-hidden="true"><span></span></span>';
    const etiquetaCurta = destino ? "DESTINO" : "ORIGEM";
    const marcador = L.marker([local.latitude, local.longitude], {
      icon: L.divIcon({
        className: "marcador-rota-icone",
        html: `<span class="marcador-rota-conjunto">
          <span class="marcador-rota-etiqueta marcador-rota-etiqueta-${destino ? "destino" : "origem"}">${etiquetaCurta}</span>
          ${simbolo}
        </span>`,
        iconSize: [90, 62],
        iconAnchor: destino ? [45, 59] : [45, 37],
      }),
      title: etiqueta,
      alt: etiqueta,
      keyboard: true,
    });
    const popup = document.createElement("span");
    popup.textContent = etiqueta;
    marcador.bindPopup(popup);

    return marcador.addTo(camadaRota);
  }

  function apresentarRota(rota, origem, destino, origemTexto, destinoTexto) {
    camadaRota.clearLayers();
    L.geoJSON(rota.geometry, {
      style: {
        color: "#ffffff",
        weight: 10,
        opacity: 0.94,
        lineCap: "round",
        lineJoin: "round",
      },
    }).addTo(camadaRota);
    L.geoJSON(rota.geometry, {
      style: {
        color: "#d72e3f",
        weight: 5,
        opacity: 0.96,
        lineCap: "round",
        lineJoin: "round",
      },
    }).addTo(camadaRota);
    criarMarcadorRota(
      origem,
      "marcador-rota-origem",
      `Origem: ${origemTexto}`
    );
    criarMarcadorRota(
      destino,
      "marcador-rota-destino",
      `Destino: ${destinoTexto}`
    );

    const limites = camadaRota.getBounds();
    if (limites.isValid()) {
      const margem = window.matchMedia("(max-width: 700px)").matches ? 54 : 88;
      mapa.fitBounds(limites, { padding: [margem, margem], maxZoom: 16 });
    }

    document.getElementById("resumo-origem").textContent =
      origemTexto;
    document.getElementById("resumo-destino").textContent =
      destinoTexto;
    document.getElementById("resumo-distancia").textContent = `${
      new Intl.NumberFormat("pt-PT", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
      }).format(rota.distance / 1000)
    } km`;
    document.getElementById("resumo-duracao").textContent =
      formatarDuracao(rota.duration);
    resumoRota.hidden = false;
  }

  async function encontrarRota() {
    const origemTexto = origemInput.value.trim();
    const destinoTexto = destinoInput.value.trim();
    if (!origemTexto || !destinoTexto) {
      atualizarEstadoRota("Preencha a origem e o destino.", { erro: true });
      (!origemTexto ? origemInput : destinoInput).focus();
      return;
    }

    if (!mapa || !camadaRota) {
      atualizarEstadoRota(
        "O mapa não está disponível. Verifique a ligação e tente novamente.",
        { erro: true }
      );
      return;
    }

    pedidoRota += 1;
    const idPedido = pedidoRota;
    controladorCalculo?.abort();
    const controlador = new AbortController();
    controladorCalculo = controlador;
    let tempoEsgotado = false;
    const tempoLimite = window.setTimeout(() => {
      tempoEsgotado = true;
      controlador.abort();
    }, 35000);

    camadaRota.clearLayers();
    resumoRota.hidden = true;
    limparCoordenadasSelecionadas();
    atualizarEstadoRota("A procurar localizações...", { carregando: true });

    try {
      const origem = await procurarLugar(origemTexto, controlador.signal);
      if (idPedido !== pedidoRota) {
        return;
      }

      atualizarEstadoRota("A procurar o destino...", { carregando: true });
      const destino = await procurarLugar(destinoTexto, controlador.signal);
      if (idPedido !== pedidoRota) {
        return;
      }

      if (
        origem.latitude === destino.latitude &&
        origem.longitude === destino.longitude
      ) {
        throw new Error("A origem e o destino devem ser diferentes.");
      }

      atualizarEstadoRota("A calcular caminho...", { carregando: true });
      const coordenadas = [
        `${origem.longitude},${origem.latitude}`,
        `${destino.longitude},${destino.latitude}`,
      ].join(";");
      const parametrosRota = new URLSearchParams({
        overview: "full",
        geometries: "geojson",
        steps: "false",
      });
      const respostaRota = await fetch(
        `https://router.project-osrm.org/route/v1/driving/${coordenadas}?${parametrosRota.toString()}`,
        { signal: controlador.signal }
      );
      if (!respostaRota.ok) {
        throw new Error(
          `O serviço de rotas respondeu com HTTP ${respostaRota.status}.`
        );
      }

      const dadosRota = await respostaRota.json();
      if (
        dadosRota.code !== "Ok" ||
        !Array.isArray(dadosRota.routes) ||
        !dadosRota.routes[0]
      ) {
        throw new Error("Não foi possível calcular a rota entre estes locais.");
      }

      const rota = dadosRota.routes[0];
      if (
        !Number.isFinite(rota.distance) ||
        !Number.isFinite(rota.duration) ||
        !rota.geometry?.coordinates
      ) {
        throw new Error("O serviço de rotas devolveu dados incompletos.");
      }
      if (idPedido !== pedidoRota) {
        return;
      }

      apresentarRota(rota, origem, destino, origemTexto, destinoTexto);
      origemLatitude.value = String(origem.latitude);
      origemLongitude.value = String(origem.longitude);
      destinoLatitude.value = String(destino.latitude);
      destinoLongitude.value = String(destino.longitude);
      rotaGeojson.value = JSON.stringify(rota.geometry);
      atualizarEstadoRota("Rota encontrada com sucesso!");
      estadoMapa.textContent = "Trajeto calculado entre a origem e o destino.";
    } catch (erro) {
      if (idPedido !== pedidoRota) {
        return;
      }
      if (erro.name === "AbortError" && !tempoEsgotado) {
        return;
      }

      console.error("Falha ao encontrar a rota:", erro);
      camadaRota.clearLayers();
      limparCoordenadasSelecionadas();
      atualizarEstadoRota(
        tempoEsgotado
          ? "A pesquisa demorou demasiado. Tente novamente."
          : erro.name === "TypeError"
            ? "Não foi possível contactar os serviços de localização e rotas. Verifique a ligação."
          : erro.message || "Não foi possível encontrar a rota.",
        { erro: true }
      );
      estadoMapa.textContent = "Não foi possível calcular a rota.";
    } finally {
      window.clearTimeout(tempoLimite);
      if (idPedido === pedidoRota) {
        controladorCalculo = null;
        elementoMapa.setAttribute("aria-busy", "false");
      }
    }
  }

  function obterCoordenada(valores) {
    if (
      !valores ||
      typeof valores.latitude !== "number" ||
      typeof valores.longitude !== "number" ||
      !Number.isFinite(valores.latitude) ||
      !Number.isFinite(valores.longitude) ||
      valores.latitude < -90 ||
      valores.latitude > 90 ||
      valores.longitude < -180 ||
      valores.longitude > 180
    ) {
      return null;
    }

    return [valores.latitude, valores.longitude];
  }

  function adicionarMarcador(coordenadas, classe, etiqueta) {
    const popup = document.createElement("span");
    popup.textContent = etiqueta;

    return L.marker(coordenadas, {
      icon: L.divIcon({
        className: "",
        html: `<span class="${classe}" aria-hidden="true"></span>`,
        iconSize: [20, 20],
        iconAnchor: [10, 10],
      }),
      title: etiqueta,
      alt: etiqueta,
    })
      .addTo(mapa)
      .bindPopup(popup);
  }

  function inicializarMapa() {
    if (typeof L === "undefined") {
      atualizarEstadoRota(
        "O mapa não está disponível. Verifique a ligação e tente novamente.",
        { erro: true }
      );
      return;
    }

    try {
      mapa = L.map(elementoMapa).setView([-8.8383, 13.2344], 12);
      const camadaMapa = L.tileLayer(
        "https://tile.openstreetmap.org/{z}/{x}/{y}.png",
        {
          attribution:
            '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
          maxZoom: 19,
        }
      );
      camadaMapa.on("tileerror", () => {
        atualizarEstadoRota(
          "Não foi possível carregar o mapa. Verifique a ligação.",
          { erro: true }
        );
      });
      camadaMapa.addTo(mapa);
      L.control.scale({ imperial: false }).addTo(mapa);
      camadaRota = L.featureGroup().addTo(mapa);

      const dadosMapa = JSON.parse(painelMapa.dataset.localizacoes || "{}");
      const coordenadasCliente = obterCoordenada(dadosMapa.cliente);
      const coordenadasMotorista = obterCoordenada(dadosMapa.motorista);

      if (coordenadasCliente) {
        adicionarMarcador(
          coordenadasCliente,
          "marcador-utilizador",
          "Localização partilhada para o seu pedido"
        );
      }
      if (coordenadasMotorista) {
        adicionarMarcador(
          coordenadasMotorista,
          "marcador-motorista",
          "Localização do motorista partilhada com autorização"
        );
      }
    } catch (erro) {
      console.error("Falha ao inicializar o mapa:", erro);
      atualizarEstadoRota(
        "Não foi possível carregar o mapa. Verifique a ligação.",
        { erro: true }
      );
    }
  }

  [origemInput, destinoInput].forEach((campo) => {
    campo.addEventListener("input", () => {
      limparRota(
        "Os locais foram alterados. Calcule novamente o percurso."
      );
    });
  });

  botaoRota.addEventListener("click", encontrarRota);
  inicializarMapa();

  formulario.addEventListener("submit", async (evento) => {
    evento.preventDefault();
    const botaoEnviar = formulario.querySelector(".botao-enviar");

    const coordenadasValidas = [
      [origemLatitude.value, origemLongitude.value],
      [destinoLatitude.value, destinoLongitude.value],
    ].every(
      ([latitude, longitude]) =>
        latitude !== "" &&
        longitude !== "" &&
        Number.isFinite(Number(latitude)) &&
        Number.isFinite(Number(longitude)) &&
        Number(latitude) >= -90 &&
        Number(latitude) <= 90 &&
        Number(longitude) >= -180 &&
        Number(longitude) <= 180
    );
    if (!coordenadasValidas) {
      evento.preventDefault();
      atualizarEstadoRota(
        "Calcule uma rota válida antes de enviar o pedido.",
        { erro: true }
      );
      botaoRota.focus();
    }

    const opcaoSelecionada = document.querySelector(
      'input[name="opcao_transporte"]:checked'
    );
    if (!opcaoSelecionada || opcaoSelecionada.value !== "analise") {
      evento.preventDefault();
      document.getElementById("opcao-orcamento").focus();
    }

    if (botaoEnviar?.disabled) {
      return;
    }

    if (!coordenadasValidas) {
      return;
    }
    const opcaoSelecionadaValida = Boolean(
      document.querySelector('input[name="opcao_transporte"]:checked')
    );
    if (!opcaoSelecionadaValida) {
      return;
    }

    botaoEnviar.disabled = true;
    const textoOriginal = botaoEnviar.innerHTML;
    botaoEnviar.textContent = "A enviar...";

    try {
      const resposta = await fetch(formulario.action, {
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

      let avisoPedido = formulario.parentElement.querySelector(
        ":scope > .aviso-pedido-async"
      );
      if (!avisoPedido) {
        avisoPedido = document.createElement("div");
        avisoPedido.className =
          "aviso-pedido aviso-pedido-async";
        avisoPedido.setAttribute("role", "status");
        formulario.before(avisoPedido);
      }
      avisoPedido.className =
        `aviso-pedido aviso-pedido-async ${
          dados.sucesso ? "aviso-sucesso" : "aviso-erro"
        }`;
      avisoPedido.setAttribute(
        "role",
        dados.sucesso ? "status" : "alert"
      );
      const erros = dados.erros && typeof dados.erros === "object"
        ? Object.values(dados.erros).filter((erro) => typeof erro === "string")
        : [];
      avisoPedido.textContent =
        erros.length > 0
          ? `${dados.mensagem} ${erros.join(" ")}`
          : dados.mensagem;

      if (typeof dados.csrf_token === "string") {
        const csrf = formulario.querySelector('[name="csrf_token"]');
        if (csrf) csrf.value = dados.csrf_token;
      }

      if (dados.sucesso && dados.limpar_pedido) {
        formulario.reset();
        formulario.querySelector('input[name="servico"][value="reboque"]')
          ?.setAttribute("checked", "checked");
        limparCoordenadasSelecionadas();
        limparRota("Pedido enviado. Calcule um novo percurso para outro pedido.");
        resumoRota.hidden = true;
        atualizarDetalhesServico();
        botaoEnviar.disabled = false;
        botaoEnviar.innerHTML = textoOriginal;
        return;
      }
    } catch (erro) {
      const avisoPedido = formulario.parentElement.querySelector(
        ":scope > .aviso-pedido-async"
      ) || document.createElement("div");
      if (!avisoPedido.parentElement) formulario.before(avisoPedido);
      avisoPedido.className = "aviso-pedido aviso-pedido-async aviso-erro";
      avisoPedido.setAttribute("role", "alert");
      avisoPedido.textContent =
        "Não foi possível enviar o pedido agora. Os dados preenchidos foram preservados.";
      console.error("Falha ao enviar pedido:", erro);
    } finally {
      botaoEnviar.disabled = false;
      botaoEnviar.innerHTML = textoOriginal;
    }
  });
})();
