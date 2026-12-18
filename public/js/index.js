(() => {
  const nomeCookieConsentimento = "transporta_consentimento";
  const duracaoConsentimento = 60 * 60 * 24 * 180;

  function lerCookie(nome) {
    const prefixo = `${nome}=`;
    return document.cookie
      .split(";")
      .map((cookie) => cookie.trim())
      .find((cookie) => cookie.startsWith(prefixo))
      ?.slice(prefixo.length) || null;
  }

  function guardarConsentimento(valor) {
    const seguro = window.location.protocol === "https:" ? "; Secure" : "";
    document.cookie =
      `${nomeCookieConsentimento}=${encodeURIComponent(valor)}`
      + `; Max-Age=${duracaoConsentimento}; Path=/; SameSite=Lax${seguro}`;
    window.transportaConsentimento = valor;
  }

  function reporConsentimento() {
    const seguro = window.location.protocol === "https:" ? "; Secure" : "";
    document.cookie =
      `${nomeCookieConsentimento}=; Max-Age=0; Path=/; SameSite=Lax${seguro}`;
    window.transportaConsentimento = null;
  }

  const avisoCookies = document.getElementById("aviso-cookies");
  const dialogoCookies = document.getElementById("dialogo-cookies");
  const botaoAceitar = document.getElementById("aceitar-cookies");
  const botaoRejeitar = document.getElementById("rejeitar-cookies");
  const botaoConfigurar = document.getElementById("configurar-cookies");
  const botaoAbrirPreferencias = document.getElementById("abrir-preferencias-cookies");
  const botaoRepor = document.getElementById("repor-preferencias-cookies");

  function fecharAviso() {
    if (avisoCookies) {
      avisoCookies.hidden = true;
    }
  }

  function abrirDialogoPreferencias() {
    if (!dialogoCookies) {
      return;
    }

    if (typeof dialogoCookies.showModal === "function") {
      dialogoCookies.showModal();
    } else {
      dialogoCookies.setAttribute("open", "");
    }
  }

  function fecharDialogoPreferencias() {
    if (!dialogoCookies) {
      return;
    }

    if (typeof dialogoCookies.close === "function") {
      dialogoCookies.close();
    } else {
      dialogoCookies.removeAttribute("open");
    }
  }

  function escolherConsentimento(valor) {
    guardarConsentimento(valor);
    fecharAviso();
  }

  const escolhaGuardada = lerCookie(nomeCookieConsentimento);
  window.transportaConsentimento = escolhaGuardada;

  if (avisoCookies) {
    avisoCookies.hidden = escolhaGuardada !== null;
  }

  botaoAceitar?.addEventListener("click", () => escolherConsentimento("todos"));
  botaoRejeitar?.addEventListener("click", () => escolherConsentimento("essenciais"));
  botaoConfigurar?.addEventListener("click", abrirDialogoPreferencias);
  botaoAbrirPreferencias?.addEventListener("click", abrirDialogoPreferencias);

  botaoRepor?.addEventListener("click", () => {
    reporConsentimento();
    fecharDialogoPreferencias();
    if (avisoCookies) {
      avisoCookies.hidden = false;
    }
  });

  document
    .getElementById("formulario-preferencias-cookies")
    ?.addEventListener("submit", (evento) => {
      const submetedor = evento.submitter;
      if (submetedor?.value === "guardar") {
        escolherConsentimento("essenciais");
      }
    });

  const navegacao = document.querySelector(".navegacao");
  const botaoMenu = document.getElementById("navegacao-hamburguer");
  const painelMenu = document.getElementById("navegacao-acoes");
  const fundoMenu = document.getElementById("navegacao-fundo");

  function fecharMenu(devolverFoco = false) {
    if (!navegacao || !botaoMenu) {
      return;
    }

    navegacao.classList.remove("menu-aberto");
    botaoMenu.setAttribute("aria-expanded", "false");
    botaoMenu.setAttribute("aria-label", "Abrir menu principal");
    fundoMenu?.classList.remove("visivel");

    if (devolverFoco) {
      botaoMenu.focus();
    }
  }

  function abrirMenu() {
    if (!navegacao || !botaoMenu) {
      return;
    }

    navegacao.classList.add("menu-aberto");
    botaoMenu.setAttribute("aria-expanded", "true");
    botaoMenu.setAttribute("aria-label", "Fechar menu principal");
    fundoMenu?.classList.add("visivel");
  }

  if (navegacao && botaoMenu && painelMenu) {
    botaoMenu.addEventListener("click", () => {
      if (botaoMenu.getAttribute("aria-expanded") === "true") {
        fecharMenu();
      } else {
        abrirMenu();
      }
    });

    fundoMenu?.addEventListener("click", () => fecharMenu(true));

    painelMenu.querySelectorAll("a").forEach((link) => {
      link.addEventListener("click", () => fecharMenu());
    });

    document.addEventListener("keydown", (evento) => {
      if (evento.key === "Escape" && botaoMenu.getAttribute("aria-expanded") === "true") {
        fecharMenu(true);
      }
    });

    document.addEventListener("pointerdown", (evento) => {
      if (
        botaoMenu.getAttribute("aria-expanded") === "true" &&
        !navegacao.contains(evento.target)
      ) {
        fecharMenu();
      }
    });

    window.addEventListener("resize", () => {
      if (window.innerWidth > 760) {
        fecharMenu();
      }
    });
  }

  const prefereMovimentoReduzido = window.matchMedia(
    "(prefers-reduced-motion: reduce)"
  );

  function iniciarRevelacoes() {
    if (
      prefereMovimentoReduzido.matches ||
      !("IntersectionObserver" in window)
    ) {
      return;
    }

    const elementos = Array.from(document.querySelectorAll("[data-revelar]"));

    if (!elementos.length) {
      return;
    }

    const observador = new IntersectionObserver(
      (entradas, instancia) => {
        entradas.forEach((entrada) => {
          if (entrada.isIntersecting) {
            entrada.target.classList.add("revelado");
            instancia.unobserve(entrada.target);
          }
        });
      },
      { threshold: 0.12, rootMargin: "0px 0px -32px 0px" }
    );

    elementos.forEach((elemento) => observador.observe(elemento));
    document.documentElement.classList.add("revelacao-ativa");
  }

  iniciarRevelacoes();

  function iniciarAnimacaoEscrita() {
    const contentor = document.querySelector("[data-frase-destaque]");
    const texto = contentor?.querySelector("[data-frase-texto]");

    if (!contentor || !texto) {
      return;
    }

    const frases = [
      "Encontre o transporte certo para a sua viagem.",
      "Reboque seguro quando o seu veículo precisar.",
      "Aluguer de autocarro para viagens e eventos.",
      "Transporte de materiais com mais comodidade.",
    ];
    let indiceFrase = 0;
    let temporizador;

    function atualizarAnimacao() {
      window.clearTimeout(temporizador);

      if (prefereMovimentoReduzido.matches) {
        contentor.classList.remove("animacao-escrita-ativa", "a-desaparecer");
        texto.textContent = frases[0];
        return;
      }

      contentor.classList.add("animacao-escrita-ativa");
      indiceFrase = 0;
      escreverFrase();
    }

    function desaparecerFrase() {
      contentor.classList.add("a-desaparecer");
      temporizador = window.setTimeout(() => {
        indiceFrase = (indiceFrase + 1) % frases.length;
        escreverFrase();
      }, 360);
    }

    function escreverFrase() {
      const frase = frases[indiceFrase];
      let indiceCaractere = 0;

      contentor.classList.remove("a-desaparecer");
      texto.textContent = "";

      function escreverCaractere() {
        if (prefereMovimentoReduzido.matches) {
          atualizarAnimacao();
          return;
        }

        texto.textContent = frase.slice(0, indiceCaractere + 1);
        indiceCaractere += 1;

        if (indiceCaractere < frase.length) {
          temporizador = window.setTimeout(escreverCaractere, 38);
        } else {
          temporizador = window.setTimeout(desaparecerFrase, 2500);
        }
      }

      escreverCaractere();
    }

    atualizarAnimacao();

    if (prefereMovimentoReduzido.addEventListener) {
      prefereMovimentoReduzido.addEventListener("change", atualizarAnimacao);
    } else {
      prefereMovimentoReduzido.addListener(atualizarAnimacao);
    }
  }

  iniciarAnimacaoEscrita();

  const tela = document.getElementById("animacao-percurso");

  if (!tela) {
    return;
  }

  const contexto = tela.getContext("2d", { alpha: true });

  if (!contexto) {
    return;
  }

  const contentor = tela.parentElement;
  const veiculos = [
    {
      tipo: "reboque",
      cor: "#d72e3f",
      progresso: 0.18,
      faixa: -13,
      duracao: 39000,
    },
    {
      tipo: "autocarro",
      cor: "#557c64",
      progresso: 0.52,
      faixa: 0,
      duracao: 46000,
    },
    {
      tipo: "carga",
      cor: "#b88747",
      progresso: 0.84,
      faixa: 13,
      duracao: 42000,
    },
  ];

  let largura = 0;
  let altura = 0;
  let escala = 1;
  let percurso;
  let tempo = 0;
  let instanteAnterior = 0;
  let quadro = 0;
  let dentroDoEcra = true;
  let ativo = false;
  let observadorTamanho;
  let observadorVisibilidade;

  function criarPercursos() {
    if (largura < 700) {
      return [
        {
          inicio: { x: -0.08 * largura, y: 1.15 * altura },
          curvas: [
            {
              controlo1: { x: 0.08 * largura, y: 0.59 * altura },
              controlo2: { x: 0.31 * largura, y: 0.84 * altura },
              fim: { x: 0.48 * largura, y: 0.57 * altura },
            },
            {
              controlo1: { x: 0.64 * largura, y: 0.32 * altura },
              controlo2: { x: 0.79 * largura, y: 0.75 * altura },
              fim: { x: 1.06 * largura, y: 0.49 * altura },
            },
            {
              controlo1: { x: 1.27 * largura, y: 0.3 * altura },
              controlo2: { x: 0.84 * largura, y: 0.1 * altura },
              fim: { x: 1.05 * largura, y: -0.2 * altura },
            },
          ],
        },
      ];
    }

    return [
      {
        inicio: { x: 0.4 * largura, y: 1.12 * altura },
        curvas: [
          {
            controlo1: { x: 0.44 * largura, y: 0.76 * altura },
            controlo2: { x: 0.58 * largura, y: 0.92 * altura },
            fim: { x: 0.66 * largura, y: 0.66 * altura },
          },
          {
            controlo1: { x: 0.75 * largura, y: 0.38 * altura },
            controlo2: { x: 0.85 * largura, y: 0.79 * altura },
            fim: { x: 0.94 * largura, y: 0.56 * altura },
          },
          {
            controlo1: { x: 1.04 * largura, y: 0.33 * altura },
            controlo2: { x: 0.84 * largura, y: 0.15 * altura },
            fim: { x: 1.04 * largura, y: -0.2 * altura },
          },
        ],
      },
    ];
  }

  function ajustarPercursoHorizontal(percurso) {
    const fatorHorizontal = largura < 700 ? 0.62 : 0.92;
    const deslocamentoHorizontal =
      largura * (largura < 700 ? 0.12 : -0.02);
    const ajustarPonto = (ponto) => {
      ponto.x = ponto.x * fatorHorizontal + deslocamentoHorizontal;
    };

    ajustarPonto(percurso.inicio);
    percurso.curvas.forEach((curva) => {
      ajustarPonto(curva.controlo1);
      ajustarPonto(curva.controlo2);
      ajustarPonto(curva.fim);
    });

    return percurso;
  }

  function desenharCurva(percurso) {
    contexto.beginPath();
    contexto.moveTo(percurso.inicio.x, percurso.inicio.y);

    percurso.curvas.forEach((curva) => {
      contexto.bezierCurveTo(
        curva.controlo1.x,
        curva.controlo1.y,
        curva.controlo2.x,
        curva.controlo2.y,
        curva.fim.x,
        curva.fim.y
      );
    });
  }

  function prepararPercurso(percurso) {
    const amostras = [];
    let distancia = 0;

    percurso.curvas.forEach((curva, indiceCurva) => {
      const inicio =
        indiceCurva === 0
          ? percurso.inicio
          : percurso.curvas[indiceCurva - 1].fim;

      for (let passo = indiceCurva === 0 ? 0 : 1; passo <= 32; passo += 1) {
        const fracao = passo / 32;
        const inversa = 1 - fracao;
        const ponto = {
          x:
            inversa ** 3 * inicio.x +
            3 * inversa ** 2 * fracao * curva.controlo1.x +
            3 * inversa * fracao ** 2 * curva.controlo2.x +
            fracao ** 3 * curva.fim.x,
          y:
            inversa ** 3 * inicio.y +
            3 * inversa ** 2 * fracao * curva.controlo1.y +
            3 * inversa * fracao ** 2 * curva.controlo2.y +
            fracao ** 3 * curva.fim.y,
        };
        const anterior = amostras[amostras.length - 1];

        if (anterior) {
          distancia += Math.hypot(ponto.x - anterior.x, ponto.y - anterior.y);
        }

        amostras.push({ ...ponto, distancia });
      }
    });

    return { ...percurso, amostras, comprimento: distancia };
  }

  function obterPosicao(percurso, progresso, deslocamento) {
    const distanciaAlvo = progresso * percurso.comprimento;
    let inicioAmostra = 0;
    let fimAmostra = percurso.amostras.length - 1;

    while (inicioAmostra < fimAmostra) {
      const meio = Math.floor((inicioAmostra + fimAmostra) / 2);

      if (percurso.amostras[meio].distancia < distanciaAlvo) {
        inicioAmostra = meio + 1;
      } else {
        fimAmostra = meio;
      }
    }

    const amostraFinal = percurso.amostras[inicioAmostra];
    const amostraInicial =
      percurso.amostras[Math.max(0, inicioAmostra - 1)];
    const intervalo =
      amostraFinal.distancia - amostraInicial.distancia || 1;
    const fracao =
      (distanciaAlvo - amostraInicial.distancia) / intervalo;
    const dx = amostraFinal.x - amostraInicial.x;
    const dy = amostraFinal.y - amostraInicial.y;
    const comprimento = Math.hypot(dx, dy) || 1;
    const x = amostraInicial.x + dx * fracao;
    const y = amostraInicial.y + dy * fracao;

    return {
      x: x - (dy / comprimento) * deslocamento,
      y: y + (dx / comprimento) * deslocamento,
      angulo: Math.atan2(dy, dx),
    };
  }

  function desenharRoda(x, y) {
    contexto.beginPath();
    contexto.arc(x, y, 4, 0, Math.PI * 2);
    contexto.fillStyle = "#26353d";
    contexto.fill();

    contexto.beginPath();
    contexto.arc(x, y, 1.5, 0, Math.PI * 2);
    contexto.fillStyle = "#fffaf8";
    contexto.fill();
  }

  function desenharRetanguloArredondado(x, y, larguraRetangulo, alturaRetangulo, raio) {
    const canto = Math.min(raio, larguraRetangulo / 2, alturaRetangulo / 2);

    contexto.beginPath();
    contexto.moveTo(x + canto, y);
    contexto.lineTo(x + larguraRetangulo - canto, y);
    contexto.quadraticCurveTo(
      x + larguraRetangulo,
      y,
      x + larguraRetangulo,
      y + canto
    );
    contexto.lineTo(x + larguraRetangulo, y + alturaRetangulo - canto);
    contexto.quadraticCurveTo(
      x + larguraRetangulo,
      y + alturaRetangulo,
      x + larguraRetangulo - canto,
      y + alturaRetangulo
    );
    contexto.lineTo(x + canto, y + alturaRetangulo);
    contexto.quadraticCurveTo(
      x,
      y + alturaRetangulo,
      x,
      y + alturaRetangulo - canto
    );
    contexto.lineTo(x, y + canto);
    contexto.quadraticCurveTo(x, y, x + canto, y);
    contexto.closePath();
  }

  function desenharCarroReboque() {
    contexto.beginPath();
    contexto.moveTo(-26, 4);
    contexto.lineTo(-26, -5);
    contexto.quadraticCurveTo(-26, -9, -22, -9);
    contexto.lineTo(-3, -9);
    contexto.lineTo(3, -3);
    contexto.lineTo(16, -3);
    contexto.quadraticCurveTo(20, -3, 21, 1);
    contexto.lineTo(23, 4);
    contexto.lineTo(20, 5);
    contexto.arc(15, 5, 5, Math.PI * 2, Math.PI, true);
    contexto.lineTo(-10, 5);
    contexto.arc(-15, 5, 5, Math.PI * 2, Math.PI, true);
    contexto.closePath();
    contexto.fill();

    contexto.beginPath();
    contexto.moveTo(2, -2);
    contexto.lineTo(-2, -7);
    contexto.lineTo(-12, -7);
    contexto.lineTo(-12, -2);
    contexto.closePath();
    contexto.fillStyle = "#fffaf8";
    contexto.globalAlpha = 0.9;
    contexto.fill();
    contexto.globalAlpha = 1;
    desenharRoda(-15, 5);
    desenharRoda(15, 5);
  }

  function desenharAutocarro() {
    desenharRetanguloArredondado(-34, -11, 68, 20, 5);
    contexto.fill();

    contexto.fillStyle = "#fffaf8";
    contexto.globalAlpha = 0.9;
    for (let indice = 0; indice < 4; indice += 1) {
      desenharRetanguloArredondado(-27 + indice * 13, -7, 10, 7, 1.5);
      contexto.fill();
    }
    contexto.globalAlpha = 1;
    desenharRoda(-23, 8);
    desenharRoda(23, 8);
  }

  function desenharVeiculoCarga() {
    contexto.fillRect(-28, -10, 35, 18);

    contexto.beginPath();
    contexto.moveTo(7, -6);
    contexto.lineTo(17, -6);
    contexto.quadraticCurveTo(20, -6, 22, -2);
    contexto.lineTo(27, 3);
    contexto.lineTo(27, 8);
    contexto.lineTo(7, 8);
    contexto.closePath();
    contexto.fill();

    contexto.beginPath();
    contexto.moveTo(12, -4);
    contexto.lineTo(17, -4);
    contexto.lineTo(22, 2);
    contexto.lineTo(12, 2);
    contexto.closePath();
    contexto.fillStyle = "#fffaf8";
    contexto.globalAlpha = 0.9;
    contexto.fill();
    contexto.globalAlpha = 1;
    desenharRoda(-17, 8);
    desenharRoda(17, 8);
  }

  function desenharVeiculo(veiculo, percurso, progresso) {
    const ecrasPequeno = largura < 700;
    const escalaVeiculo = ecrasPequeno ? 0.8 : 1;
    const posicao = obterPosicao(
      percurso,
      progresso,
      veiculo.faixa * (ecrasPequeno ? 0.7 : 1)
    );

    contexto.save();
    contexto.translate(posicao.x, posicao.y);
    contexto.rotate(posicao.angulo);
    contexto.scale(escalaVeiculo, escalaVeiculo);
    contexto.fillStyle = veiculo.cor;
    contexto.shadowColor = "rgb(22 45 58 / 16%)";
    contexto.shadowBlur = 7;
    contexto.shadowOffsetY = 3;

    if (veiculo.tipo === "reboque") {
      desenharCarroReboque();
    } else if (veiculo.tipo === "autocarro") {
      desenharAutocarro();
    } else {
      desenharVeiculoCarga();
    }

    contexto.restore();
  }

  function desenharMarcador(ponto, cor) {
    contexto.beginPath();
    contexto.arc(ponto.x, ponto.y, 6, 0, Math.PI * 2);
    contexto.fillStyle = "#ffffff";
    contexto.fill();
    contexto.lineWidth = 2;
    contexto.strokeStyle = cor;
    contexto.stroke();
  }

  function desenharCena() {
    contexto.clearRect(0, 0, largura, altura);

    if (!percurso) {
      return;
    }

    const ecrasPequeno = largura < 700;
    const larguraEstrada = ecrasPequeno ? 54 : 66;

    desenharCurva(percurso);
    contexto.lineCap = "round";
    contexto.lineJoin = "round";
    contexto.strokeStyle = "rgb(22 45 58 / 8%)";
    contexto.lineWidth = larguraEstrada + 18;
    contexto.stroke();

    desenharCurva(percurso);
    contexto.strokeStyle = "#ffffff";
    contexto.lineWidth = larguraEstrada + 10;
    contexto.stroke();

    const gradienteEstrada = contexto.createLinearGradient(
      largura * 0.42,
      altura,
      largura,
      0
    );
    gradienteEstrada.addColorStop(0, "#f7efec");
    gradienteEstrada.addColorStop(1, "#edf2ee");

    desenharCurva(percurso);
    contexto.strokeStyle = gradienteEstrada;
    contexto.lineWidth = larguraEstrada;
    contexto.stroke();

    desenharCurva(percurso);
    contexto.strokeStyle = "rgb(215 46 63 / 38%)";
    contexto.lineWidth = 2;
    contexto.setLineDash([3, 13]);
    contexto.lineDashOffset = -tempo * 0.014;
    contexto.stroke();
    contexto.setLineDash([]);

    const inicio = obterPosicao(percurso, 0.2, 0);
    const fim = obterPosicao(percurso, 0.8, 0);
    desenharMarcador(inicio, "#d7a09a");
    desenharMarcador(fim, "#8ca495");

    veiculos.forEach((veiculo) => {
      const progresso = prefereMovimentoReduzido.matches
        ? veiculo.progresso
        : (veiculo.progresso + tempo / veiculo.duracao) % 1;
      desenharVeiculo(veiculo, percurso, progresso);
    });
  }

  function atualizarTamanho() {
    const dimensoes = contentor.getBoundingClientRect();
    const novaLargura = dimensoes.width;
    const novaAltura = dimensoes.height;
    const novaEscala = Math.min(window.devicePixelRatio || 1, 2);

    if (
      novaLargura === largura &&
      novaAltura === altura &&
      novaEscala === escala
    ) {
      return;
    }

    largura = novaLargura;
    altura = novaAltura;
    escala = novaEscala;
    percurso = prepararPercurso(
      ajustarPercursoHorizontal(criarPercursos()[0])
    );
    tela.width = Math.round(largura * escala);
    tela.height = Math.round(altura * escala);
    contexto.setTransform(escala, 0, 0, escala, 0, 0);
    desenharCena();
  }

  function pararAnimacao() {
    if (quadro) {
      window.cancelAnimationFrame(quadro);
      quadro = 0;
    }
    instanteAnterior = 0;
  }

  function animar(instante) {
    quadro = 0;

    if (!ativo || document.hidden || !dentroDoEcra) {
      return;
    }

    if (instanteAnterior) {
      tempo += Math.min(instante - instanteAnterior, 50);
    }
    instanteAnterior = instante;
    desenharCena();
    quadro = window.requestAnimationFrame(animar);
  }

  function atualizarAnimacao() {
    pararAnimacao();

    if (prefereMovimentoReduzido.matches) {
      desenharCena();
      return;
    }

    if (ativo && !document.hidden && dentroDoEcra) {
      quadro = window.requestAnimationFrame(animar);
    }
  }

  function alterarVisibilidade() {
    atualizarAnimacao();
  }

  function alterarPreferenciaMovimento() {
    atualizarAnimacao();
  }

  function ouvirPreferenciaMovimento() {
    if (prefereMovimentoReduzido.addEventListener) {
      prefereMovimentoReduzido.addEventListener(
        "change",
        alterarPreferenciaMovimento
      );
    } else {
      prefereMovimentoReduzido.addListener(alterarPreferenciaMovimento);
    }
  }

  function deixarDeOuvirPreferenciaMovimento() {
    if (prefereMovimentoReduzido.removeEventListener) {
      prefereMovimentoReduzido.removeEventListener(
        "change",
        alterarPreferenciaMovimento
      );
    } else {
      prefereMovimentoReduzido.removeListener(alterarPreferenciaMovimento);
    }
  }

  function iniciar() {
    if (ativo) {
      return;
    }

    ativo = true;
    atualizarTamanho();

    if ("ResizeObserver" in window) {
      observadorTamanho = new ResizeObserver(atualizarTamanho);
      observadorTamanho.observe(contentor);
    }

    if ("IntersectionObserver" in window) {
      observadorVisibilidade = new IntersectionObserver(([entrada]) => {
        dentroDoEcra = entrada.isIntersecting;
        atualizarAnimacao();
      });
      observadorVisibilidade.observe(contentor);
    }

    window.addEventListener("resize", atualizarTamanho, { passive: true });
    document.addEventListener("visibilitychange", alterarVisibilidade);
    ouvirPreferenciaMovimento();
    atualizarAnimacao();
  }

  function limpar() {
    if (!ativo) {
      return;
    }

    ativo = false;
    pararAnimacao();
    observadorTamanho?.disconnect();
    observadorVisibilidade?.disconnect();
    window.removeEventListener("resize", atualizarTamanho);
    document.removeEventListener("visibilitychange", alterarVisibilidade);
    deixarDeOuvirPreferenciaMovimento();
    observadorTamanho = undefined;
    observadorVisibilidade = undefined;
  }

  iniciar();
  window.addEventListener("pagehide", limpar);
  window.addEventListener("pageshow", iniciar);
})();
