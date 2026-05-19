<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Scanner de Biometria de Íris — TCC 2026</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --bg:       #04090f;
      --surface:  #0a1220;
      --border:   rgba(79,195,247,0.15);
      --accent:   #4fc3f7;
      --accent2:  #00e5ff;
      --text:     #c9dde8;
      --muted:    #5a7a8a;
      --white:    #eaf4fb;
    }

    html, body { height: 100%; background: var(--bg); color: var(--text); font-family: 'IBM Plex Mono', monospace; overflow: hidden; }

    /* ── LAYOUT ── */
    #app { width: 100%; height: 100vh; position: relative; }
    .page { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: flex-start; overflow-y: auto; padding: 2rem 1.2rem 5rem; opacity: 0; pointer-events: none; transition: opacity .45s ease; }
    .page.active { opacity: 1; pointer-events: all; }

    /* ── NAV DOTS ── */
    .nav-dots { position: fixed; bottom: 1.4rem; left: 50%; transform: translateX(-50%); display: flex; gap: .6rem; z-index: 100; }
    .dot { width: 7px; height: 7px; border-radius: 50%; background: var(--muted); cursor: pointer; transition: background .3s, transform .3s; }
    .dot.active { background: var(--accent); transform: scale(1.4); }

    /* ── HAMBURGER MENU ── */
    .hamburger-btn {
      position: fixed;
      top: 1.2rem;
      right: 1.2rem;
      z-index: 200;
      width: 40px;
      height: 40px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 5px;
      cursor: pointer;
      background: rgba(10,18,32,0.85);
      border: 1px solid var(--border);
      backdrop-filter: blur(8px);
      padding: 10px;
      transition: border-color .3s;
    }
    .hamburger-btn:hover { border-color: var(--accent); }
    .hamburger-btn .bar {
      width: 20px;
      height: 1.5px;
      background: var(--accent);
      transition: transform .35s cubic-bezier(.4,0,.2,1), opacity .25s, width .3s;
      transform-origin: center;
    }
    .hamburger-btn.open .bar:nth-child(1) { transform: translateY(6.5px) rotate(45deg); }
    .hamburger-btn.open .bar:nth-child(2) { opacity: 0; width: 0; }
    .hamburger-btn.open .bar:nth-child(3) { transform: translateY(-6.5px) rotate(-45deg); }

    /* ── MENU OVERLAY ── */
    .menu-overlay {
      position: fixed;
      inset: 0;
      z-index: 150;
      background: rgba(4,9,15,0.0);
      pointer-events: none;
      transition: background .4s ease;
    }
    .menu-overlay.open {
      background: rgba(4,9,15,0.7);
      pointer-events: all;
    }

    /* ── MENU PANEL ── */
    .menu-panel {
      position: fixed;
      top: 0;
      right: 0;
      bottom: 0;
      width: min(280px, 85vw);
      background: var(--surface);
      border-left: 1px solid var(--border);
      z-index: 160;
      display: flex;
      flex-direction: column;
      padding: 5rem 2rem 2.5rem;
      gap: 0;
      transform: translateX(100%);
      transition: transform .4s cubic-bezier(.4,0,.2,1);
    }
    .menu-panel.open { transform: translateX(0); }

    /* scanline decorativa no painel */
    .menu-panel::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0;
      height: 2px;
      background: linear-gradient(90deg, transparent, var(--accent2), transparent);
      animation: menuScan 3s ease-in-out infinite;
    }
    @keyframes menuScan {
      0%,100% { opacity: .3; transform: scaleX(.6); }
      50% { opacity: 1; transform: scaleX(1); }
    }

    .menu-label {
      font-size: .58rem;
      letter-spacing: .25em;
      color: var(--muted);
      text-transform: uppercase;
      margin-bottom: 1.2rem;
    }

    .menu-nav { display: flex; flex-direction: column; gap: 0; flex: 1; }

    .menu-item {
      display: flex;
      align-items: center;
      gap: .9rem;
      padding: .9rem 0;
      border-bottom: 1px solid var(--border);
      cursor: pointer;
      transition: color .2s;
      position: relative;
      overflow: hidden;
    }
    .menu-item:last-child { border-bottom: none; }
    .menu-item::after {
      content: '';
      position: absolute;
      left: -100%;
      top: 0; bottom: 0;
      width: 100%;
      background: linear-gradient(90deg, transparent, rgba(79,195,247,.06), transparent);
      transition: left .35s ease;
    }
    .menu-item:hover::after { left: 100%; }
    .menu-item:hover .menu-item-title { color: var(--accent); }
    .menu-item:hover .menu-item-num { color: var(--accent2); }

    .menu-item-num {
      font-size: .6rem;
      color: var(--muted);
      font-family: 'IBM Plex Mono', monospace;
      letter-spacing: .05em;
      min-width: 20px;
      transition: color .2s;
    }
    .menu-item-title {
      font-family: 'Syne', sans-serif;
      font-weight: 700;
      font-size: .92rem;
      color: var(--white);
      transition: color .2s;
    }
    .menu-item-arrow {
      margin-left: auto;
      color: var(--muted);
      font-size: .8rem;
      transition: transform .2s, color .2s;
    }
    .menu-item:hover .menu-item-arrow { transform: translateX(4px); color: var(--accent); }

    /* active page indicator */
    .menu-item.current .menu-item-title { color: var(--accent); }
    .menu-item.current .menu-item-num { color: var(--accent2); }
    .menu-item.current::before {
      content: '';
      position: absolute;
      left: 0; top: 0; bottom: 0;
      width: 2px;
      background: var(--accent);
    }

    .menu-footer {
      font-size: .6rem;
      color: var(--muted);
      letter-spacing: .1em;
      margin-top: 1.5rem;
      padding-top: 1.2rem;
      border-top: 1px solid var(--border);
    }

    /* ── TYPOGRAPHY ── */
    .label { font-size: .68rem; letter-spacing: .2em; color: var(--accent); text-transform: uppercase; margin-bottom: .5rem; }
    h1, h2 { font-family: 'Syne', sans-serif; }
    h1 { font-size: clamp(2rem, 8vw, 3.4rem); font-weight: 800; color: var(--white); line-height: 1.05; }
    h2 { font-size: clamp(1.4rem, 5vw, 2rem); font-weight: 700; color: var(--white); line-height: 1.1; margin-bottom: 1rem; }
    .accent { color: var(--accent); }
    p { font-size: .82rem; line-height: 1.75; color: var(--text); }

    /* ── BUTTON ── */
    .btn { display: inline-flex; align-items: center; gap: .5rem; background: transparent; border: 1px solid var(--accent); color: var(--accent); font-family: 'IBM Plex Mono', monospace; font-size: .78rem; letter-spacing: .1em; padding: .7rem 1.5rem; cursor: pointer; transition: background .25s, color .25s; margin-top: 1.4rem; }
    .btn:hover { background: var(--accent); color: #04090f; }
    .btn svg { width: 14px; height: 14px; }

    /* ══ PAGE 0: HERO ══ */
    #p0 { justify-content: center; min-height: 100vh; }
    .hero-inner { display: flex; flex-direction: column; align-items: center; gap: 1.4rem; max-width: 480px; text-align: center; }

    .iris-wrap { position: relative; width: 160px; height: 160px; flex-shrink: 0; }
    .iris-svg { width: 100%; height: 100%; animation: irisRotate 25s linear infinite; }
    @keyframes irisRotate { to { transform: rotate(360deg); } }
    .scan-line { position: absolute; top: 0; left: 0; right: 0; height: 2px; background: linear-gradient(90deg, transparent, var(--accent2), transparent); animation: scanDown 2.2s ease-in-out infinite; box-shadow: 0 0 8px var(--accent2); }
    @keyframes scanDown { 0%,100%{top:0;opacity:0} 10%{opacity:1} 90%{opacity:1} 100%{top:100%} }
    .pulse-ring { position: absolute; inset: -14px; border-radius: 50%; border: 1px solid rgba(79,195,247,.3); animation: pulse 2.5s ease-out infinite; }
    .pulse-ring2 { position: absolute; inset: -28px; border-radius: 50%; border: 1px solid rgba(79,195,247,.15); animation: pulse 2.5s ease-out infinite .8s; }
    @keyframes pulse { 0%{transform:scale(.9);opacity:0} 50%{opacity:1} 100%{transform:scale(1.1);opacity:0} }

    .status { font-size: .62rem; letter-spacing: .25em; color: var(--accent2); text-transform: uppercase; margin-top: .4rem; }
    .tags { display: flex; flex-wrap: wrap; gap: .5rem; justify-content: center; }
    .tag { font-size: .65rem; letter-spacing: .1em; padding: .3rem .8rem; border: 1px solid var(--border); color: var(--muted); }

    /* ══ PAGE 1 ══ */
    .content { width: 100%; max-width: 520px; display: flex; flex-direction: column; gap: 1.2rem; }
    .stats-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .8rem; margin: .4rem 0; }
    .stat-box { border: 1px solid var(--border); padding: 1rem; background: var(--surface); }
    .stat-val { font-family: 'Syne', sans-serif; font-size: 1.6rem; font-weight: 800; color: var(--accent); line-height: 1; }
    .stat-lbl { font-size: .65rem; color: var(--muted); margin-top: .3rem; letter-spacing: .05em; }

    /* ══ PAGE 2 ══ */
    .steps { display: flex; flex-direction: column; gap: 0; }
    .step { display: flex; gap: 1rem; align-items: flex-start; padding: 1rem 0; border-bottom: 1px solid var(--border); }
    .step:last-child { border-bottom: none; }
    .step-num { width: 32px; height: 32px; border: 1px solid var(--accent); display: flex; align-items: center; justify-content: center; font-family: 'Syne', sans-serif; font-weight: 800; color: var(--accent); font-size: .9rem; flex-shrink: 0; }
    .step-title { font-family: 'Syne', sans-serif; font-weight: 700; color: var(--white); font-size: .9rem; margin-bottom: .25rem; }
    .step-desc { font-size: .75rem; color: var(--text); line-height: 1.6; }

    /* ══ PAGE 3 ══ */
    .cards { display: flex; flex-direction: column; gap: .7rem; }
    .card { display: flex; gap: 1rem; align-items: flex-start; border: 1px solid var(--border); padding: .9rem 1rem; background: var(--surface); }
    .card-icon { font-size: 1.3rem; color: var(--accent); flex-shrink: 0; width: 28px; text-align: center; margin-top: .1rem; }
    .card-title { font-family: 'Syne', sans-serif; font-weight: 700; color: var(--white); font-size: .88rem; margin-bottom: .2rem; }
    .card-text { font-size: .73rem; color: var(--text); line-height: 1.6; }
    .divider { border: none; border-top: 1px solid var(--border); margin: .8rem 0; }
    .compare { display: flex; flex-direction: column; gap: .5rem; }
    .compare-row { display: flex; align-items: center; gap: .8rem; font-size: .78rem; }
    .compare-label { color: var(--text); flex: 1; }
    .compare-bar-wrap { flex: 2; height: 4px; background: rgba(255,255,255,.06); }
    .compare-bar { height: 100%; background: var(--accent); }
    .compare-val { color: var(--accent); font-weight: 700; min-width: 42px; text-align: right; }
    .compare-row:not(:first-child) .compare-val { color: var(--muted); }
    .compare-row:not(:first-child) .compare-bar { background: var(--muted); }

    /* ══ PAGE 4 ══ */
    .team-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .6rem; }
    .member { border: 1px solid var(--border); padding: .8rem; background: var(--surface); }
    .member-name { font-family: 'Syne', sans-serif; font-size: .8rem; font-weight: 700; color: var(--white); }
    .member-role { font-size: .65rem; color: var(--muted); margin-top: .15rem; letter-spacing: .08em; }
    .school-box { border: 1px solid rgba(79,195,247,.25); padding: 1rem; text-align: center; background: rgba(79,195,247,.04); }
    .school-name { font-family: 'Syne', sans-serif; font-weight: 700; color: var(--accent); font-size: .9rem; }
    .school-sub { font-size: .7rem; color: var(--muted); margin-top: .3rem; }
    .problem-box { border-left: 2px solid var(--accent); padding: .8rem 1rem; background: var(--surface); font-size: .78rem; line-height: 1.7; color: var(--text); font-style: italic; }

    ::-webkit-scrollbar { width: 4px; }
    ::-webkit-scrollbar-thumb { background: var(--border); }
  </style>
</head>
<body>
<div id="app">

  <!-- ══ HAMBURGER BUTTON ══ -->
  <button class="hamburger-btn" id="hamburgerBtn" aria-label="Menu" onclick="toggleMenu()">
    <span class="bar"></span>
    <span class="bar"></span>
    <span class="bar"></span>
  </button>

  <!-- ══ MENU OVERLAY ══ -->
  <div class="menu-overlay" id="menuOverlay" onclick="closeMenu()"></div>

  <!-- ══ MENU PANEL ══ -->
  <nav class="menu-panel" id="menuPanel">
    <div class="menu-label"> Navegação</div>
    <div class="menu-nav">
      <div class="menu-item current" data-page="0" onclick="menuGoTo(0)">
        <span class="menu-item-num">00</span>
        <span class="menu-item-title">Início</span>
        <span class="menu-item-arrow">→</span>
      </div>
      <div class="menu-item" data-page="1" onclick="menuGoTo(1)">
        <span class="menu-item-num">01</span>
        <span class="menu-item-title">Introdução</span>
        <span class="menu-item-arrow">→</span>
      </div>
      <div class="menu-item" data-page="2" onclick="menuGoTo(2)">
        <span class="menu-item-num">02</span>
        <span class="menu-item-title">Como Funciona</span>
        <span class="menu-item-arrow">→</span>
      </div>
      <div class="menu-item" data-page="3" onclick="menuGoTo(3)">
        <span class="menu-item-num">03</span>
        <span class="menu-item-title">Tecnologias</span>
        <span class="menu-item-arrow">→</span>
      </div>
      <div class="menu-item" data-page="4" onclick="menuGoTo(4)">
        <span class="menu-item-num">04</span>
        <span class="menu-item-title">Equipe</span>
        <span class="menu-item-arrow">→</span>
      </div>
    </div>
    <div class="menu-footer">
      ETEC CEL. RAPHAEL BRANDÃO · TCC 2026<br>
      Biometria de Íris · Raspberry Pi
    </div>
  </nav>

  <!-- ══ PAGE 0: HERO ══ -->
  <div class="page active" id="p0">
    <div class="hero-inner">
      <div class="iris-wrap">
        <div class="pulse-ring"></div>
        <div class="pulse-ring2"></div>
        <svg class="iris-svg" viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg">
          <defs>
            <radialGradient id="g1" cx="50%" cy="50%">
              <stop offset="0%"   stop-color="#1a3a5c"/>
              <stop offset="40%"  stop-color="#0d2240"/>
              <stop offset="100%" stop-color="#030d1a"/>
            </radialGradient>
          </defs>
          <circle cx="100" cy="100" r="98" fill="#0d1520" stroke="rgba(79,195,247,0.2)" stroke-width="1"/>
          <circle cx="100" cy="100" r="85" fill="url(#g1)"/>
          <g opacity="0.6">
            <line x1="100" y1="20" x2="100" y2="180" stroke="rgba(79,195,247,0.12)" stroke-width="0.8"/>
            <line x1="20" y1="100" x2="180" y2="100" stroke="rgba(79,195,247,0.12)" stroke-width="0.8"/>
            <line x1="43" y1="43" x2="157" y2="157" stroke="rgba(79,195,247,0.1)" stroke-width="0.8"/>
            <line x1="157" y1="43" x2="43" y2="157" stroke="rgba(79,195,247,0.1)" stroke-width="0.8"/>
          </g>
          <g opacity="0.7">
            <ellipse cx="100" cy="100" rx="82" ry="20" fill="none" stroke="rgba(79,195,247,0.18)" stroke-width="0.8"/>
            <ellipse cx="100" cy="100" rx="70" ry="40" fill="none" stroke="rgba(79,195,247,0.15)" stroke-width="0.8"/>
            <ellipse cx="100" cy="100" rx="55" ry="55" fill="none" stroke="rgba(79,195,247,0.22)" stroke-width="0.8"/>
            <ellipse cx="100" cy="100" rx="68" ry="68" fill="none" stroke="rgba(79,195,247,0.12)" stroke-width="0.6"/>
            <ellipse cx="100" cy="100" rx="42" ry="75" fill="none" stroke="rgba(79,195,247,0.13)" stroke-width="0.6"/>
          </g>
          <g opacity="0.5">
            <path d="M100,25 Q115,55 100,70 Q85,55 100,25" fill="rgba(79,195,247,0.08)" stroke="rgba(79,195,247,0.2)" stroke-width="0.5"/>
            <path d="M175,100 Q145,115 130,100 Q145,85 175,100" fill="rgba(79,195,247,0.08)" stroke="rgba(79,195,247,0.2)" stroke-width="0.5"/>
            <path d="M100,175 Q85,145 100,130 Q115,145 100,175" fill="rgba(79,195,247,0.08)" stroke="rgba(79,195,247,0.2)" stroke-width="0.5"/>
            <path d="M25,100 Q55,85 70,100 Q55,115 25,100" fill="rgba(79,195,247,0.08)" stroke="rgba(79,195,247,0.2)" stroke-width="0.5"/>
          </g>
          <circle cx="100" cy="100" r="28" fill="#060e18" stroke="rgba(79,195,247,0.4)" stroke-width="1.5"/>
          <circle cx="100" cy="100" r="22" fill="#020810"/>
          <circle cx="100" cy="100" r="4"  fill="rgba(79,195,247,0.3)"/>
          <circle cx="108" cy="93"  r="5"  fill="rgba(255,255,255,0.12)"/>
          <circle cx="100" cy="100" r="98" fill="none" stroke="rgba(79,195,247,0.3)" stroke-width="1.5"/>
        </svg>
        <div class="scan-line"></div>
      </div>

      <div class="status">ETEC CEL. RAPHAEL BRANDÃO — 2026</div>

      <h1>Scanner de<br><span class="accent">Biometria<br>de Íris</span></h1>

      <p style="font-size:.78rem; color:var(--muted); text-align:center; max-width:340px;">
        Protótipo de sistema de controle de acesso baseado em reconhecimento biométrico da íris humana com Raspberry Pi e câmera infravermelha.
      </p>

      <div class="tags">
        <span class="tag">TCC 2026</span>
        <span class="tag">Biometria</span>
        <span class="tag">Visão Computacional</span>
        <span class="tag">Raspberry Pi</span>
        <span class="tag">Segurança</span>
      </div>

      <button class="btn" onclick="goTo(1)">
        Ver o projeto
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
      </button>
    </div>

    <nav class="nav-dots">
      <div class="dot active" onclick="goTo(0)"></div>
      <div class="dot" onclick="goTo(1)"></div>
      <div class="dot" onclick="goTo(2)"></div>
      <div class="dot" onclick="goTo(3)"></div>
      <div class="dot" onclick="goTo(4)"></div>
    </nav>
  </div>

  <!-- ══ PAGE 1: INTRODUÇÃO ══ -->
  <div class="page" id="p1">
    <div class="content">
      <div>
        <div class="label">Introdução</div>
        <h2>Por que biometria de íris?</h2>
        <p>A biometria tem se consolidado como alternativa superior a senhas e cartões, usando características físicas únicas de cada indivíduo. Entre as formas de identificação biométrica, o escaneamento de íris destaca-se pela elevada precisão, confiabilidade e baixo índice de falsificação.</p>
      </div>

      <div class="problem-box">
        "Quão eficaz é o escaneamento de íris como método de autenticação biométrica em comparação com outras técnicas, e quais são suas limitações em cenários práticos de segurança da informação?"
      </div>

      <div class="stats-grid">
        <div class="stat-box">
          <div class="stat-val">99.9%</div>
          <div class="stat-lbl">Precisão de autenticação</div>
        </div>
        <div class="stat-box">
          <div class="stat-val">266+</div>
          <div class="stat-lbl">Pontos biométricos únicos</div>
        </div>
        <div class="stat-box">
          <div class="stat-val">0%</div>
          <div class="stat-lbl">Chance de igualdade entre gêmeos</div>
        </div>
        <div class="stat-box">
          <div class="stat-val">Vitalícia</div>
          <div class="stat-lbl">Estabilidade do padrão da íris</div>
        </div>
      </div>

      <p>Os padrões da íris são compostos por características únicas que não se alteram ao longo da vida — tornando-a um dos traços biométricos mais estáveis e confiáveis existentes.</p>

      <button class="btn" onclick="goTo(2)">
        Como funciona
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
      </button>
    </div>

    <nav class="nav-dots">
      <div class="dot" onclick="goTo(0)"></div>
      <div class="dot active" onclick="goTo(1)"></div>
      <div class="dot" onclick="goTo(2)"></div>
      <div class="dot" onclick="goTo(3)"></div>
      <div class="dot" onclick="goTo(4)"></div>
    </nav>
  </div>

  <!-- ══ PAGE 2: COMO FUNCIONA ══ -->
  <div class="page" id="p2">
    <div class="content">
      <div>
        <div class="label">Metodologia</div>
        <h2>Como o reconhecimento funciona</h2>
        <p style="font-size:.76rem; color:var(--muted);">Pipeline completo do sistema — da captura até a liberação de acesso.</p>
      </div>

      <div class="steps">
        <div class="step">
          <div class="step-num">1</div>
          <div>
            <div class="step-title">Captura da imagem</div>
            <div class="step-desc">Câmeras de alta resolução com iluminação infravermelha capturam o olho, destacando os detalhes da íris independentemente da cor dos olhos ou condições de luz ambiente.</div>
          </div>
        </div>
        <div class="step">
          <div class="step-num">2</div>
          <div>
            <div class="step-title">Localização da pupila</div>
            <div class="step-desc">O sistema detecta a posição da pupila para localizar corretamente a íris, evitando interferência de cílios, pálpebras e reflexos de luz.</div>
          </div>
        </div>
        <div class="step">
          <div class="step-num">3</div>
          <div>
            <div class="step-title">Segmentação da íris</div>
            <div class="step-desc">O algoritmo separa a íris das demais regiões do olho, identificando seus limites precisos para isolar apenas a área relevante — tornando o processo mais rápido e eficiente.</div>
          </div>
        </div>
        <div class="step">
          <div class="step-num">4</div>
          <div>
            <div class="step-title">Extração de características</div>
            <div class="step-desc">A textura da íris é analisada e convertida em códigos matemáticos chamados <em>templates biométricos</em> — uma "assinatura digital" exclusiva de cada pessoa.</div>
          </div>
        </div>
        <div class="step">
          <div class="step-num">5</div>
          <div>
            <div class="step-title">Comparação biométrica</div>
            <div class="step-desc">O template é comparado com os padrões armazenados no banco de dados criptografado. Se compatível, o acesso é liberado automaticamente.</div>
          </div>
        </div>
      </div>

      <button class="btn" onclick="goTo(3)">
        Tecnologias usadas
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
      </button>
    </div>

    <nav class="nav-dots">
      <div class="dot" onclick="goTo(0)"></div>
      <div class="dot" onclick="goTo(1)"></div>
      <div class="dot active" onclick="goTo(2)"></div>
      <div class="dot" onclick="goTo(3)"></div>
      <div class="dot" onclick="goTo(4)"></div>
    </nav>
  </div>

  <!-- ══ PAGE 3: TECNOLOGIAS ══ -->
  <div class="page" id="p3">
    <div class="content">
      <div>
        <div class="label">Stack do projeto</div>
        <h2>Tecnologias e objetivos</h2>
      </div>

      <div class="cards">
        <div class="card">
          <div class="card-icon">⚙️</div>
          <div>
            <div class="card-title">Raspberry Pi + Câmera IR</div>
            <div class="card-text">Hardware compacto de baixo custo para captura de imagens com módulo de câmera infravermelha, tornando a tecnologia acessível fora de grandes empresas e governos.</div>
          </div>
        </div>
        <div class="card">
          <div class="card-icon">🔬</div>
          <div>
            <div class="card-title">Algoritmos de processamento de imagem</div>
            <div class="card-text">Pesquisa e implementação de algoritmos de visão computacional para segmentação da íris e extração de padrões biométricos únicos.</div>
          </div>
        </div>
        <div class="card">
          <div class="card-icon">🔐</div>
          <div>
            <div class="card-title">Banco de dados criptografado</div>
            <div class="card-text">Armazenamento seguro dos templates biométricos com criptografia — essencial pois, diferente de senhas, dados biométricos não podem ser alterados em caso de vazamento.</div>
          </div>
        </div>
      </div>

      <hr class="divider">

      <div class="label">Íris vs outras biometrias</div>
      <div class="compare">
        <div class="compare-row">
          <div class="compare-label">👁 Íris</div>
          <div class="compare-bar-wrap"><div class="compare-bar" style="width:100%"></div></div>
          <div class="compare-val" style="color:var(--accent);">≥99.9%</div>
        </div>
        <div class="compare-row">
          <div class="compare-label">🖐 Digital</div>
          <div class="compare-bar-wrap"><div class="compare-bar" style="width:86%"></div></div>
          <div class="compare-val">98.6%</div>
        </div>
        <div class="compare-row">
          <div class="compare-label">😶 Facial</div>
          <div class="compare-bar-wrap"><div class="compare-bar" style="width:70%"></div></div>
          <div class="compare-val">97.0%</div>
        </div>
      </div>

      <button class="btn" onclick="goTo(4)">
        Equipe
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
      </button>
    </div>

    <nav class="nav-dots">
      <div class="dot" onclick="goTo(0)"></div>
      <div class="dot" onclick="goTo(1)"></div>
      <div class="dot" onclick="goTo(2)"></div>
      <div class="dot active" onclick="goTo(3)"></div>
      <div class="dot" onclick="goTo(4)"></div>
    </nav>
  </div>

  <!-- ══ PAGE 4: EQUIPE ══ -->
  <div class="page" id="p4">
    <div class="content">
      <div>
        <div class="label">Sobre o projeto</div>
        <h2>Equipe & Instituição</h2>
      </div>

      <div class="school-box">
        <div class="school-name">ETEC CEL. RAPHAEL BRANDÃO</div>
        <div class="school-sub">Centro Paula Souza · Barretos, SP</div>
        <div class="school-sub" style="margin-top:.4rem;">Técnico em Desenvolvimento de Sistemas Integrado ao Ensino Médio · 2026</div>
      </div>

      <div class="label" style="margin-top:.4rem;">Integrantes</div>
      <div class="team-grid">
        <div class="member">
          <div class="member-name">Antony Hiago Gomes Nunes</div>
        </div>
        <div class="member">
          <div class="member-name">Juan Henrique Silvestre</div>
        </div>
        <div class="member">
          <div class="member-name">Lucas Teixeira Paro</div>
        </div>
        <div class="member">
          <div class="member-name">Luan Ficher Souza</div>
        </div>
        <div class="member">
          <div class="member-name">Ruan da Costa Araújo</div>
        </div>
        <div class="member">
          <div class="member-name">Otávio Augusto Gomes Rita</div>
        </div>
      </div>

      <div>
        <div class="label" style="margin-top:.2rem;">Objetivo geral</div>
        <p style="font-size:.78rem; border: 1px solid var(--border); padding: .9rem; background: var(--surface);">
          Desenvolver um protótipo de sistema com controle de acesso baseado em reconhecimento de íris, com foco na integridade e segurança de dados biométricos.
        </p>
      </div>

      <button class="btn" onclick="goTo(0)" style="align-self:center;">
        Voltar ao início
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M3 12a9 9 0 1 0 18 0 9 9 0 0 0-18 0M12 8v4l3 3"/></svg>
      </button>
    </div>

    <nav class="nav-dots">
      <div class="dot" onclick="goTo(0)"></div>
      <div class="dot" onclick="goTo(1)"></div>
      <div class="dot" onclick="goTo(2)"></div>
      <div class="dot" onclick="goTo(3)"></div>
      <div class="dot active" onclick="goTo(4)"></div>
    </nav>
  </div>

</div>

<script>
  let cur = 0;
  const total = 5;
  let menuOpen = false;

  const pages = ['Início', 'Introdução', 'Como Funciona', 'Tecnologias', 'Equipe'];

  function goTo(n) {
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.getElementById('p' + n).classList.add('active');
    document.getElementById('p' + n).scrollTop = 0;
    cur = n;
    updateMenuActive();
  }

  function updateMenuActive() {
    document.querySelectorAll('.menu-item').forEach((el, i) => {
      el.classList.toggle('current', i === cur);
    });
  }

  function toggleMenu() {
    menuOpen ? closeMenu() : openMenu();
  }

  function openMenu() {
    menuOpen = true;
    document.getElementById('hamburgerBtn').classList.add('open');
    document.getElementById('menuOverlay').classList.add('open');
    document.getElementById('menuPanel').classList.add('open');
  }

  function closeMenu() {
    menuOpen = false;
    document.getElementById('hamburgerBtn').classList.remove('open');
    document.getElementById('menuOverlay').classList.remove('open');
    document.getElementById('menuPanel').classList.remove('open');
  }

  function menuGoTo(n) {
    goTo(n);
    closeMenu();
  }

  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') { closeMenu(); return; }
    if (menuOpen) return;
    if (e.key === 'ArrowRight' && cur < total - 1) goTo(cur + 1);
    if (e.key === 'ArrowLeft'  && cur > 0)         goTo(cur - 1);
  });

  let tx = null;
  document.addEventListener('touchstart', e => { tx = e.touches[0].clientX; });
  document.addEventListener('touchend', e => {
    if (tx === null || menuOpen) return;
    const dx = e.changedTouches[0].clientX - tx;
    if (Math.abs(dx) > 50) {
      if (dx < 0 && cur < total - 1) goTo(cur + 1);
      if (dx > 0 && cur > 0)         goTo(cur - 1);
    }
    tx = null;
  });
</script>
</body>
</html>