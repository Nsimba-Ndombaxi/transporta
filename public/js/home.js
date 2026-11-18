(() => {
  const formulario = document.getElementById("formulario-pedido");
  const opcoesServico = document.querySelectorAll('input[name="servico"]');
  const gruposDetalhes = document.querySelectorAll(".detalhe-servico");
  const autorizarGps = document.getElementById("autorizar-gps");
  const botaoLocalizacao = document.getElementById("localizar-me");
  const estadoLocalizacao = document.getElementById("estado-localizacao");
  const origem = document.getElementById("origem");
  const latitudeCliente = document.getElementById("latitude-cliente");
  const longitudeCliente = document.getElementById("longitude-cliente");
  const campoGpsAutorizado = document.getElementById("gps-autorizado");
  const painelMapa = document.querySelector(".painel-mapa");
  const estadoMapa = document.getElementById("estado-mapa");
  const elementoMapa = document.getElementById("mapa");

  function atualizarDetalhesServico() {
    const servicoSelecionado = document.querySelector('input[name="servico"]:checked');

    gruposDetalhes.forEach((grupo) => {
      const ativo = grupo.dataset.servico === servicoSelecionado?.value;
      grupo.hidden = !ativo;
      grupo.querySelectorAll("input, textarea").forEach((campo) => {
        campo.disabled = !ativo;
        campo.required = ativo && campo.id !== "matricula" && campo.id !== "dimensoes";
      });
    });
  }

  opcoesServico.forEach((opcao) => {
    opcao.addEventListener("change", atualizarDetalhesServico);
  });
  atualizarDetalhesServico();

  const dataHora = document.getElementById("data-hora");
  if (dataHora) {
    const agora = new Date();
    agora.setMinutes(agora.getMinutes() + 1);
    agora.setSeconds(0, 0);
    const diferencaFuso = agora.getTimezoneOffset() * 60000;
    dataHora.min = new Date(agora.getTime() - diferencaFuso).toISOString().slice(0, 16);
  }

  autorizarGps.addEventListener("change", () => {
    botaoLocalizacao.disabled = !autorizarGps.checked;
    campoGpsAutorizado.value = autorizarGps.checked ? "1" : "0";

    if (!autorizarGps.checked) {
      latitudeCliente.value = "";
      longitudeCliente.value = "";
      if (origem.dataset.preenchidaPorGps === "true") {
        origem.value = "";
        delete origem.dataset.preenchidaPorGps;
      }
      estadoLocalizacao.textContent =
        "A autorização foi retirada. Pode introduzir a origem manualmente.";
      estadoMapa.textContent =
        "Sem localização partilhada. Nenhuma posição é apresentada sem autorização.";
    }
  });

  let mapa;
  let marcadorCliente;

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
      .bindPopup(etiqueta);
  }

  function mostrarLocalizacaoCliente(latitude, longitude) {
    const coordenadas = obterCoordenada({ latitude, longitude });
    if (!coordenadas || !mapa) {
      return;
    }

    if (marcadorCliente) {
      marcadorCliente.setLatLng(coordenadas);
    } else {
      marcadorCliente = adicionarMarcador(
        coordenadas,
        "marcador-utilizador",
        "A sua localização partilhada"
      );
    }
    mapa.setView(coordenadas, 15);
    estadoMapa.textContent = "A sua localização foi partilhada para este pedido.";
  }

  if (typeof L === "undefined") {
    estadoMapa.textContent =
      "O mapa não está disponível. Pode introduzir a origem manualmente; nenhuma posição foi inventada.";
  } else {
    try {
      mapa = L.map(elementoMapa).setView([0, 0], 2);
      let mapaComTiles = false;
      const camadaMapa = L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution:
          '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        maxZoom: 19,
      });
      camadaMapa.on("tileload", () => {
        mapaComTiles = true;
      });
      camadaMapa.on("tileerror", () => {
        if (!mapaComTiles) {
          estadoMapa.textContent =
            "Não foi possível carregar o mapa. A sua origem pode ser introduzida manualmente.";
        }
      });
      camadaMapa.addTo(mapa);
      L.control.scale({ imperial: false }).addTo(mapa);

      const dadosMapa = JSON.parse(painelMapa.dataset.localizacoes || "{}");
      const coordenadasCliente = obterCoordenada(dadosMapa.cliente);
      const coordenadasMotorista = obterCoordenada(dadosMapa.motorista);
      const marcadores = [];

      if (coordenadasCliente) {
        marcadorCliente = adicionarMarcador(
          coordenadasCliente,
          "marcador-utilizador",
          "Localização partilhada para o seu pedido"
        );
        marcadores.push(marcadorCliente);
        estadoMapa.textContent = "A localização partilhada para o seu pedido está indicada no mapa.";
      }

      if (coordenadasMotorista) {
        marcadores.push(
          adicionarMarcador(
            coordenadasMotorista,
            "marcador-motorista",
            "Localização do motorista partilhada com autorização"
          )
        );
        estadoMapa.textContent = coordenadasCliente
          ? "Localizações partilhadas para o pedido."
          : "Localização do motorista partilhada com autorização.";
      }

      if (marcadores.length > 1) {
        mapa.fitBounds(L.featureGroup(marcadores).getBounds().pad(0.25));
      } else if (marcadores.length === 1) {
        mapa.setView(marcadores[0].getLatLng(), 15);
      }
    } catch (erro) {
      estadoMapa.textContent =
        "Não foi possível carregar o mapa. A sua origem pode ser introduzida manualmente.";
      console.error("Falha ao carregar o mapa:", erro);
    }
  }

  botaoLocalizacao.addEventListener("click", () => {
    if (!autorizarGps.checked) {
      estadoLocalizacao.textContent =
        "Autorize a partilha da localização antes de pedir a posição GPS.";
      return;
    }

    if (!window.isSecureContext) {
      estadoLocalizacao.textContent =
        "A localização requer uma ligação segura (HTTPS ou localhost).";
      return;
    }

    if (!navigator.geolocation) {
      estadoLocalizacao.textContent =
        "Este navegador não disponibiliza a localização. Introduza a origem manualmente.";
      return;
    }

    botaoLocalizacao.disabled = true;
    estadoLocalizacao.textContent = "A obter a localização após a sua autorização...";

    navigator.geolocation.getCurrentPosition(
      (posicao) => {
        const latitude = posicao.coords.latitude;
        const longitude = posicao.coords.longitude;
        latitudeCliente.value = String(latitude);
        longitudeCliente.value = String(longitude);
        campoGpsAutorizado.value = "1";
        origem.value = `GPS: ${latitude.toFixed(6)}, ${longitude.toFixed(6)}`;
        origem.dataset.preenchidaPorGps = "true";
        estadoLocalizacao.textContent =
          "Localização obtida. Será enviada apenas com este pedido.";
        botaoLocalizacao.disabled = false;
        mostrarLocalizacaoCliente(latitude, longitude);
      },
      (erro) => {
        if (erro.code === erro.PERMISSION_DENIED) {
          estadoLocalizacao.textContent =
            "A permissão de localização foi recusada. Introduza a origem manualmente.";
        } else if (erro.code === erro.POSITION_UNAVAILABLE) {
          estadoLocalizacao.textContent =
            "Não foi possível determinar a localização. Introduza a origem manualmente.";
        } else if (erro.code === erro.TIMEOUT) {
          estadoLocalizacao.textContent =
            "A localização demorou demasiado tempo. Tente novamente ou introduza a origem manualmente.";
        } else {
          estadoLocalizacao.textContent =
            "Ocorreu um erro ao obter a localização. Introduza a origem manualmente.";
        }
        botaoLocalizacao.disabled = false;
      },
      { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
    );
  });

  formulario.addEventListener("submit", (evento) => {
    const opcaoSelecionada = document.querySelector(
      'input[name="opcao_transporte"]:checked'
    );
    if (!opcaoSelecionada || opcaoSelecionada.value !== "analise") {
      evento.preventDefault();
      document.getElementById("opcao-orcamento").focus();
    }
  });
})();
