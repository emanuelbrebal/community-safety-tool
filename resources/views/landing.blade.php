<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ComunidadeAlerta — o aviso do condomínio que não some no grupo</title>
    <meta name="description" content="Quadro de avisos para o seu prédio ou bairro. Quem vê um problema publica, a comunidade acompanha e o síndico mostra o andamento.">
    <link rel="canonical" href="{{ url('/') }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <meta name="theme-color" content="#111315">

    <meta property="og:type" content="website">
    <meta property="og:locale" content="pt_BR">
    <meta property="og:site_name" content="ComunidadeAlerta">
    <meta property="og:title" content="ComunidadeAlerta — o aviso do condomínio que não some no grupo">
    <meta property="og:description" content="Quadro de avisos para o seu prédio ou bairro, com anonimato de verdade e acompanhamento até a resolução.">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ asset('og.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="ComunidadeAlerta: o aviso do condomínio que não some no grupo, ao lado do feed de avisos do aplicativo">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="ComunidadeAlerta — o aviso do condomínio que não some no grupo">
    <meta name="twitter:description" content="Quadro de avisos para o seu prédio ou bairro, com anonimato de verdade e acompanhamento até a resolução.">
    <meta name="twitter:image" content="{{ asset('og.png') }}">
    <meta name="twitter:image:alt" content="ComunidadeAlerta: o aviso do condomínio que não some no grupo, ao lado do feed de avisos do aplicativo">
    @vite(['resources/css/landing.css', 'resources/js/landing.js'])
</head>
<body>
@php
    $demo = config('app.demo');
    $repo = 'https://github.com/emanuelbrebal/community-safety-tool';
@endphp

<a class="skip-link" href="#conteudo">Pular para o conteúdo</a>

<div class="dots" aria-hidden="true"></div>

<header class="nav-wrap">
    <nav class="nav" aria-label="Principal">
        <a class="brand" href="{{ url('/') }}">
            <svg class="brand-logo" viewBox="0 0 32 32" width="28" height="28" aria-hidden="true" focusable="false">
                <circle cx="16" cy="16" r="15" fill="#C7FF2F"/>
                <path d="M16 7v10" stroke="#111315" stroke-width="3.2" stroke-linecap="round"/>
                <circle cx="16" cy="23" r="2.1" fill="#111315"/>
            </svg>
            <span>ComunidadeAlerta</span>
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="nav-links">
            <span class="sr-only">Abrir menu</span>
            <span aria-hidden="true">Menu</span>
        </button>
        <div class="nav-links" id="nav-links">
            <a href="#como-funciona">Como funciona</a>
            <a href="#recursos">Recursos</a>
            <a href="{{ $repo }}" rel="noopener">GitHub</a>
            @if ($demo)
                <form method="POST" action="{{ route('demoLogin', 'morador') }}">
                    @csrf
                    <button class="btn btn-lime btn-sm" type="submit">Entrar como visitante</button>
                </form>
            @else
                <a class="btn btn-lime btn-sm" href="{{ route('redirectLoginUser') }}">Entrar</a>
            @endif
        </div>
    </nav>
</header>

<main id="conteudo">
    <section class="hero" aria-labelledby="titulo-hero">
        <p class="eyebrow">Quadro de avisos para condomínios e bairros</p>
        <h1 id="titulo-hero">O aviso do condomínio que não some no grupo.</h1>
        <p class="lead">Um quadro de avisos para o seu prédio ou bairro. Quem vê um problema publica, a comunidade acompanha e o síndico mostra o andamento.</p>
        <div class="cta-row">
            @if ($demo)
                <form method="POST" action="{{ route('demoLogin', 'morador') }}">
                    @csrf
                    <button class="btn btn-lime" type="submit">Entrar como morador</button>
                </form>
                <form method="POST" action="{{ route('demoLogin', 'sindico') }}">
                    @csrf
                    <button class="btn btn-ghost" type="submit">Entrar como síndico</button>
                </form>
            @else
                <a class="btn btn-lime" href="{{ route('redirectLoginUser') }}">Entrar</a>
                <a class="btn btn-ghost" href="{{ route('redirectRegister') }}">Criar conta com código de convite</a>
            @endif
        </div>
        <p class="note">
            @if ($demo) Conta de demonstração, dados fictícios. @else Entre com a sua conta ou use o código de convite da sua comunidade. @endif
            <a class="link-quiet" href="{{ $repo }}" rel="noopener">Ver o código no GitHub</a>
        </p>
    </section>

    <section class="section reveal" aria-labelledby="titulo-problema">
        <h2 id="titulo-problema">No grupo, o aviso dura 5 minutos.</h2>
        <p class="section-text">A lâmpada queimada vira meme, o vazamento some entre bom-dias e ninguém sabe se alguém já avisou o síndico.</p>
    </section>

    <section class="section reveal" id="como-funciona" aria-labelledby="titulo-como">
        <h2 id="titulo-como">Como funciona</h2>
        <ol class="steps">
            <li class="card">
                <span class="step-n" aria-hidden="true">1</span>
                <h3>Publique</h3>
                <p>Foto, local e o que está acontecendo. Se preferir, sem mostrar seu nome.</p>
            </li>
            <li class="card">
                <span class="step-n" aria-hidden="true">2</span>
                <h3>Acompanhe</h3>
                <p>O aviso fica no quadro até ser resolvido, não some no meio da conversa.</p>
            </li>
            <li class="card">
                <span class="step-n" aria-hidden="true">3</span>
                <h3>Veja o andamento</h3>
                <p>O síndico marca quando foi resolvido.</p>
            </li>
        </ol>
    </section>

    <section class="section reveal" id="recursos" aria-labelledby="titulo-recursos">
        <h2 id="titulo-recursos">Recursos</h2>
        <ul class="features">
            <li class="card"><h3>Anônimo de verdade</h3><p>Seu nome não chega ao navegador dos vizinhos.</p></li>
            <li class="card"><h3>Só a sua comunidade</h3><p>Entra quem tem o código de convite.</p></li>
            <li class="card"><h3>Pede o mínimo</h3><p>Nome, e-mail e senha.</p></li>
            <li class="card"><h3>Fotos no aviso</h3><p>Mostre o problema em vez de descrevê-lo.</p></li>
        </ul>
    </section>

    <section class="section reveal" id="veja-por-dentro" aria-labelledby="titulo-veja">
        <h2 id="titulo-veja">Veja por dentro</h2>
        <figure class="shot">
            <img src="{{ asset('img/feed-demo.webp') }}" width="1280" height="800" loading="lazy" decoding="async"
                 alt="Feed de avisos da comunidade Residencial Exemplo, com publicações ordenadas por urgência, uma delas anônima e outra assinada por uma vizinha.">
            <figcaption>O feed do morador na conta de demonstração, com dados fictícios.</figcaption>
        </figure>
    </section>

    <section class="section reveal" id="por-dentro" aria-labelledby="titulo-dentro">
        <h2 id="titulo-dentro">Por dentro</h2>
        <p class="section-text">Para quem avalia o código.</p>
        <ul class="tech">
            <li>Laravel 12 + Inertia · PostgreSQL · testes automatizados no CI</li>
            <li>Anonimato garantido no servidor (API Resources), não só escondido na tela</li>
            <li>Permissões por comunidade com Policies</li>
            <li>Minimização de dados pessoais (LGPD)</li>
        </ul>
    </section>

    <section class="section final reveal" aria-labelledby="titulo-final">
        <h2 id="titulo-final">Veja funcionando.</h2>
        <div class="cta-row center">
            @if ($demo)
                <form method="POST" action="{{ route('demoLogin', 'morador') }}">
                    @csrf
                    <button class="btn btn-lime" type="submit">Entrar como morador</button>
                </form>
                <form method="POST" action="{{ route('demoLogin', 'sindico') }}">
                    @csrf
                    <button class="btn btn-ghost" type="submit">Entrar como síndico</button>
                </form>
            @else
                <a class="btn btn-lime" href="{{ route('redirectLoginUser') }}">Entrar</a>
            @endif
        </div>
    </section>
</main>

<footer class="footer">
    <p>Projeto de portfólio de Emanuel Brebal · <a href="{{ $repo }}" rel="noopener">GitHub</a></p>
</footer>
</body>
</html>
