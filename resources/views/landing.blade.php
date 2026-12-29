<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avisa Aí — o aviso do condomínio que não some no grupo</title>
    <meta name="description" content="Quadro de avisos para o seu prédio ou bairro. Quem vê um problema publica, os vizinhos aprovam e o síndico mostra o andamento.">
    <link rel="canonical" href="{{ url('/') }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <meta name="theme-color" content="#EEF0F6">

    <meta property="og:type" content="website">
    <meta property="og:locale" content="pt_BR">
    <meta property="og:site_name" content="Avisa Aí">
    <meta property="og:title" content="Avisa Aí — o aviso do condomínio que não some no grupo">
    <meta property="og:description" content="Quadro de avisos para o seu prédio ou bairro, com anonimato de verdade e acompanhamento até a resolução.">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ asset('og.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Avisa Aí: o aviso do condomínio que não some no grupo, ao lado de avisos presos num quadro">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Avisa Aí — o aviso do condomínio que não some no grupo">
    <meta name="twitter:description" content="Quadro de avisos para o seu prédio ou bairro, com anonimato de verdade e acompanhamento até a resolução.">
    <meta name="twitter:image" content="{{ asset('og.png') }}">
    <meta name="twitter:image:alt" content="Avisa Aí: o aviso do condomínio que não some no grupo, ao lado de avisos presos num quadro">
    @vite(['resources/css/landing.css', 'resources/js/landing.js'])
</head>
<body class="dotted-canvas">
@php
    $demo = config('app.demo');
    $repo = 'https://github.com/emanuelbrebal/community-safety-tool';
    $btn = 'inline-flex min-h-12 items-center justify-center gap-2 rounded-full border-2 px-6 py-2.5 font-semibold no-underline transition-colors';
    $primario = $btn.' border-brand bg-brand text-brand-ink hover:border-brand-hover hover:bg-brand-hover';
    $secundario = $btn.' border-ink bg-surface text-ink hover:bg-ink hover:text-surface';
    $wrap = 'mx-auto w-full max-w-[1200px] px-5 sm:px-[5%]';
@endphp

<a class="absolute -top-20 left-4 z-50 rounded-full bg-brand px-4 py-2 font-semibold text-brand-ink no-underline focus:top-4" href="#conteudo">Pular para o conteúdo</a>

<header class="sticky top-0 z-40 px-3 pt-3 sm:px-[5%]">
    <nav class="mx-auto flex max-w-[1200px] flex-wrap items-center justify-between gap-2 rounded-[28px] border-2 border-line bg-surface/95 py-2 pr-2 pl-4 backdrop-blur" aria-label="Principal">
        <a class="flex items-center gap-2 text-ink no-underline" href="{{ url('/') }}">
            <svg viewBox="0 0 24 24" class="size-6 text-alert" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M12 8v4M12 16h.01"/></svg>
            <span class="display text-xl" translate="no">Avisa Aí</span>
        </a>
        <button class="nav-toggle grid size-11 place-items-center rounded-full border-2 border-field md:hidden" type="button" aria-expanded="false" aria-controls="nav-links">
            <x-landing.icone nome="menu" class="size-5" />
            <span class="sr-only">Abrir menu</span>
        </button>
        <div id="nav-links" class="hidden w-full flex-col gap-1 pb-1 md:flex md:w-auto md:flex-row md:items-center md:pb-0 [&.open]:flex">
            <a class="rounded-full px-4 py-2.5 text-ink no-underline hover:bg-ink/5" href="#como-funciona">Como funciona</a>
            <a class="rounded-full px-4 py-2.5 text-ink no-underline hover:bg-ink/5" href="#anonimato">Anonimato</a>
            <a class="rounded-full px-4 py-2.5 text-ink no-underline hover:bg-ink/5" href="#sindico">Para o síndico</a>
            <a class="rounded-full px-4 py-2.5 text-ink no-underline hover:bg-ink/5" href="{{ $repo }}" rel="noopener">GitHub</a>
            @if ($demo)
                <form method="POST" action="{{ route('demoLogin', 'morador') }}">
                    @csrf
                    <button class="{{ $primario }} min-h-11 w-full px-5 md:w-auto" type="submit">Entrar como visitante</button>
                </form>
            @else
                <a class="{{ $primario }} min-h-11 px-5" href="{{ route('redirectLoginUser') }}">Entrar</a>
            @endif
        </div>
    </nav>
</header>

<main id="conteudo" tabindex="-1" class="focus:outline-none">

    {{-- Hero: o quadro do hall, com os avisos de verdade do produto --}}
    <section class="{{ $wrap }} grid grid-cols-[minmax(0,1fr)] items-center gap-12 pt-14 pb-20 lg:grid-cols-[minmax(0,6fr)_minmax(0,5fr)] lg:pt-20 lg:pb-28" aria-labelledby="titulo-hero">
        <div class="flex flex-col gap-6">
            <h1 id="titulo-hero" class="display text-[clamp(min(2.9rem,14.5vw),6.6vw,5.4rem)] wrap-break-word leading-[0.95]">O aviso do condomínio que não some no grupo.</h1>
            <p class="max-w-[44ch] text-lg">Um quadro de avisos para o seu prédio ou bairro. Quem vê um problema publica, os vizinhos aprovam e o síndico marca quando resolveu.</p>
            <div class="flex flex-wrap gap-3">
                @if ($demo)
                    <form method="POST" action="{{ route('demoLogin', 'morador') }}">
                        @csrf
                        <button class="{{ $primario }}" type="submit">Entrar como morador</button>
                    </form>
                    <form method="POST" action="{{ route('demoLogin', 'sindico') }}">
                        @csrf
                        <button class="{{ $secundario }}" type="submit">Entrar como síndico</button>
                    </form>
                @else
                    <a class="{{ $primario }}" href="{{ route('redirectLoginUser') }}">Entrar</a>
                    <a class="{{ $secundario }}" href="{{ route('redirectRegister') }}">Criar conta com código de convite</a>
                @endif
            </div>
            <p class="text-sm text-muted">
                @if ($demo) Conta de demonstração, dados fictícios. @else Entre com a sua conta ou use o código de convite da sua comunidade. @endif
                <a class="font-semibold text-ink underline underline-offset-4" href="{{ $repo }}" rel="noopener">Ver o código no GitHub</a>
            </p>
        </div>

        <div class="relative mx-auto grid w-full max-w-[560px] grid-cols-[minmax(0,1fr)] gap-7 pt-3 sm:grid-cols-2 sm:gap-x-5 sm:gap-y-8" aria-label="Exemplos de avisos no quadro" role="group">
            <x-landing.aviso class="pinned pin-in sm:col-span-2 sm:mr-10 [--delay:120ms] [--tilt:-1.5deg]"
                titulo="Vazamento na garagem do bloco B" autor="Carla Andrade" quando="ontem"
                tipo="Manutenção" local="Garagem térrea, vaga 14" :urgencia="2"
                texto="Água escorrendo do teto perto da vaga 14. O chão está escorregadio." />
            <x-landing.aviso class="pinned pin-in [--delay:320ms] [--tilt:2deg]"
                titulo="Pessoa estranha no portão lateral" quando="há 6 dias"
                tipo="Atividade suspeita" :urgencia="2" />
            <x-landing.aviso class="pinned pin-in sm:mt-6 [--delay:520ms] [--tilt:-2.5deg]"
                titulo="Lâmpada queimada no 3º andar" autor="Lia Ferreira" quando="há 9 dias"
                tipo="Falta de iluminação" :urgencia="1" resolvido />
        </div>
    </section>

    {{-- O problema: o grupo empurra o aviso para cima; o quadro segura --}}
    <section class="border-y-2 border-line bg-surface py-20" aria-labelledby="titulo-problema">
        <div class="{{ $wrap }} grid grid-cols-[minmax(0,1fr)] items-center gap-12 lg:grid-cols-2">
            <div class="flex flex-col gap-5">
                <h2 id="titulo-problema" class="display text-[clamp(min(2.2rem,11vw),5vw,3.6rem)] wrap-break-word">No grupo, o aviso dura 5 minutos.</h2>
                <p class="max-w-[46ch]">A lâmpada queimada vira meme, o vazamento some entre bom-dias e ninguém sabe se alguém já avisou o síndico.</p>
                <p class="max-w-[46ch]">No quadro, cada aviso fica no lugar até alguém resolver. Dá para ver o que está aberto, o que é urgente e o que já foi feito, sem rolar a conversa.</p>
            </div>

            <div class="grid grid-cols-[minmax(0,1fr)] gap-6 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] sm:items-end">
                <figure class="flex flex-col gap-3">
                    <div class="chat-fade flex h-[340px] flex-col justify-end gap-2 overflow-hidden rounded-card border-2 border-line bg-canvas p-4" aria-hidden="true">
                        <p class="max-w-[85%] self-start rounded-2xl rounded-bl-sm bg-surface px-3 py-2 text-sm"><strong class="block text-xs text-alert">Carla, 302</strong>Tem água pingando na garagem, perto da vaga 14</p>
                        <p class="max-w-[85%] self-start rounded-2xl rounded-bl-sm bg-surface px-3 py-2 text-sm"><strong class="block text-xs text-brand">Seu Jorge, 101</strong>Bom dia, vizinhos! Que Deus abençoe a semana</p>
                        <p class="max-w-[85%] self-start rounded-2xl rounded-bl-sm bg-surface px-3 py-2 text-sm"><strong class="block text-xs text-brand">Dona Neide, 204</strong>Bom diaaa</p>
                        <p class="max-w-[85%] self-start rounded-2xl rounded-bl-sm bg-surface px-3 py-2 text-sm"><strong class="block text-xs text-brand">Rafa, 403</strong>Alguém sabe se a academia abre no feriado?</p>
                        <p class="max-w-[85%] self-end rounded-2xl rounded-br-sm bg-line px-3 py-2 text-sm">Abre sim, até meio-dia</p>
                        <p class="max-w-[85%] self-start rounded-2xl rounded-bl-sm bg-surface px-3 py-2 text-sm"><strong class="block text-xs text-brand">Seu Jorge, 101</strong>Bom dia!!</p>
                    </div>
                    <figcaption class="text-sm text-muted">O aviso da Carla já saiu da tela depois de quatro mensagens.</figcaption>
                </figure>
                <figure class="flex flex-col gap-3">
                    <x-landing.aviso class="pinned [--tilt:1.5deg]"
                        titulo="Vazamento na garagem do bloco B" autor="Carla Andrade" quando="ontem"
                        tipo="Manutenção" :urgencia="2" />
                    <figcaption class="text-sm text-muted">No quadro, o mesmo aviso continua aberto até o síndico resolver.</figcaption>
                </figure>
            </div>
        </div>
    </section>

    {{-- Como funciona: a vida de um aviso, em ordem --}}
    <section id="como-funciona" class="{{ $wrap }} flex flex-col gap-10 py-20" aria-labelledby="titulo-como">
        <div class="flex flex-col gap-3">
            <h2 id="titulo-como" class="display text-[clamp(min(2.2rem,11vw),5vw,3.6rem)] wrap-break-word">Como um aviso anda</h2>
            <p class="max-w-[52ch]">Do celular de quem viu até a marcação de resolvido, em três passos.</p>
        </div>
        <ol class="grid grid-cols-[minmax(0,1fr)] gap-8 md:grid-cols-3">
            <li class="flex flex-col gap-4">
                <p class="flex items-baseline gap-3"><span class="display text-5xl text-brand" aria-hidden="true">1</span><span class="display text-2xl">Quem viu publica</span></p>
                <p class="max-w-[38ch]">Título, tipo, local, hora e uma foto se quiser. A urgência vem do tipo de ocorrência, ninguém precisa adivinhar.</p>
                <div class="flex flex-wrap gap-2" aria-label="Níveis de urgência" role="group">
                    <span class="inline-flex items-center gap-1.5 rounded-full border-2 border-urg-low-edge bg-urg-low px-3 py-1 text-sm font-bold"><x-landing.icone nome="shield-check" /> Baixa</span>
                    <span class="inline-flex items-center gap-1.5 rounded-full border-2 border-urg-mid-edge bg-urg-mid px-3 py-1 text-sm font-bold"><x-landing.icone nome="circle-alert" /> Média</span>
                    <span class="inline-flex items-center gap-1.5 rounded-full border-2 border-urg-high-edge bg-urg-high px-3 py-1 text-sm font-bold"><x-landing.icone nome="triangle-alert" /> Alta</span>
                    <span class="inline-flex items-center gap-1.5 rounded-full border-2 border-urg-crit-edge bg-urg-crit px-3 py-1 text-sm font-bold"><x-landing.icone nome="octagon-alert" /> Crítica</span>
                </div>
            </li>
            <li class="flex flex-col gap-4">
                <p class="flex items-baseline gap-3"><span class="display text-5xl text-brand" aria-hidden="true">2</span><span class="display text-2xl">Os vizinhos aprovam</span></p>
                <p class="max-w-[38ch]">O aviso entra no quadro quando o síndico aprova ou quando 3 moradores aprovam. Ninguém precisa esperar um síndico ausente.</p>
                <x-landing.aviso titulo="Portão da garagem não fecha" quando="há 2 horas" tipo="Manutenção" :urgencia="2" />
            </li>
            <li class="flex flex-col gap-4">
                <p class="flex items-baseline gap-3"><span class="display text-5xl text-brand" aria-hidden="true">3</span><span class="display text-2xl">O síndico resolve</span></p>
                <p class="max-w-[38ch]">Quando o problema é tratado ou encaminhado às autoridades, o aviso é marcado como resolvido e vai para o fim do quadro.</p>
                <x-landing.aviso titulo="Portão da garagem não fecha" quando="hoje" tipo="Manutenção" :urgencia="2" resolvido />
            </li>
        </ol>
    </section>

    {{-- Anonimato: o mesmo aviso, duas visões --}}
    <section id="anonimato" class="border-y-2 border-line bg-surface py-20" aria-labelledby="titulo-anonimato">
        <div class="{{ $wrap }} grid grid-cols-[minmax(0,1fr)] items-center gap-12 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
            <div class="flex flex-col gap-5">
                <h2 id="titulo-anonimato" class="display text-[clamp(min(2.2rem,11vw),5vw,3.6rem)] wrap-break-word">Anônimo para os vizinhos. Não para o síndico.</h2>
                <p class="max-w-[44ch]">Quem publica decide se o nome aparece. No anônimo, os vizinhos veem a máscara e o seu nome nem chega ao navegador deles: o servidor não envia.</p>
                <p class="max-w-[44ch]">O síndico continua sabendo quem publicou, para poder responder e evitar abuso.</p>
            </div>
            <div class="grid grid-cols-[minmax(0,1fr)] gap-6 sm:grid-cols-2">
                <figure class="flex flex-col gap-3">
                    <figcaption class="font-semibold">O que o vizinho vê</figcaption>
                    <x-landing.aviso titulo="Som alto depois das 22h no bloco C" quando="há 3 dias" tipo="Perturbação do sossego" :urgencia="2" />
                </figure>
                <figure class="flex flex-col gap-3">
                    <figcaption class="font-semibold">O que o síndico vê</figcaption>
                    <x-landing.aviso titulo="Som alto depois das 22h no bloco C" autor="Paulo Nogueira" nota="Anônimo para moradores" quando="há 3 dias" tipo="Perturbação do sossego" :urgencia="2" />
                </figure>
            </div>
        </div>
    </section>

    {{-- Para o síndico: o painel em bento --}}
    <section id="sindico" class="{{ $wrap }} grid grid-cols-[minmax(0,1fr)] items-center gap-12 py-20 lg:grid-cols-[minmax(0,7fr)_minmax(0,5fr)]" aria-labelledby="titulo-sindico">
        <div class="order-2 grid grid-cols-2 gap-3 lg:order-1" aria-hidden="true">
            <div class="col-span-2 flex items-end justify-between gap-4 rounded-card border-2 border-ink bg-surface p-5 outline-3 outline-offset-2 outline-ink">
                <span class="flex flex-col"><span class="font-semibold">Avisos abertos</span><span class="text-sm text-muted">ativos e ainda não resolvidos</span></span>
                <span class="display text-7xl leading-[0.85]">9</span>
            </div>
            <div class="flex flex-col justify-between gap-4 rounded-card border-2 border-alert bg-surface p-5">
                <span class="inline-flex items-center gap-2 font-bold text-alert"><x-landing.icone nome="triangle-alert" class="size-5" /> Alta e crítica</span>
                <span class="display text-5xl leading-[0.85]">2</span>
            </div>
            <div class="flex flex-col justify-between gap-4 rounded-card bg-brand p-5 text-brand-ink">
                <span class="font-bold">Membros</span>
                <span class="display text-2xl">Ver, editar e banir</span>
            </div>
            <div class="col-span-2 flex items-center justify-between gap-4 rounded-card border-2 border-line bg-surface p-5">
                <span class="flex min-w-0 items-center gap-2 font-semibold"><x-landing.icone nome="check" class="size-5 shrink-0 text-urg-low-edge" /><span class="min-w-0 wrap-break-word">Resolvidos ou encaminhados</span></span>
                <span class="display text-5xl leading-none">3</span>
            </div>
        </div>
        <div class="order-1 flex flex-col gap-5 lg:order-2">
            <h2 id="titulo-sindico" class="display text-[clamp(min(2.2rem,11vw),5vw,3.6rem)] wrap-break-word">O síndico vê o que está aberto antes de tudo.</h2>
            <p class="max-w-[44ch]">O painel resume a comunidade em números, e cada número abre a lista daqueles avisos. Os mais urgentes aparecem primeiro.</p>
            <ul class="flex flex-col gap-2">
                <li class="flex gap-2"><x-landing.icone nome="check" class="mt-1 size-5 shrink-0 text-urg-low-edge" /> Marca avisos como resolvidos ou encaminhados às autoridades</li>
                <li class="flex gap-2"><x-landing.icone nome="check" class="mt-1 size-5 shrink-0 text-urg-low-edge" /> Edita ou desativa o que não deveria estar no quadro</li>
                <li class="flex gap-2"><x-landing.icone nome="check" class="mt-1 size-5 shrink-0 text-urg-low-edge" /> Gerencia quem entra, com código de convite</li>
            </ul>
        </div>
    </section>

    {{-- O app de verdade, com o resto do que importa --}}
    <section id="veja-por-dentro" class="border-y-2 border-line bg-surface py-20" aria-labelledby="titulo-veja">
        <div class="{{ $wrap }} flex flex-col gap-10">
            <div class="grid grid-cols-[minmax(0,1fr)] gap-8 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:items-end">
                <h2 id="titulo-veja" class="display text-[clamp(min(2.2rem,11vw),5vw,3.6rem)] wrap-break-word">Veja por dentro</h2>
                <dl class="grid gap-x-8 gap-y-4 sm:grid-cols-3">
                    <div><dt class="font-semibold">Só a sua comunidade</dt><dd class="text-muted">Entra quem tem o código de convite.</dd></div>
                    <div><dt class="font-semibold">Pede o mínimo</dt><dd class="text-muted">Nome, e-mail e senha no cadastro.</dd></div>
                    <div><dt class="font-semibold">Foto no aviso</dt><dd class="text-muted">Mostre o problema em vez de descrever.</dd></div>
                </dl>
            </div>
            <figure class="flex flex-col gap-3">
                <img class="w-full rounded-card border-2 border-line" src="{{ asset('img/feed-demo.webp') }}" width="1280" height="800" loading="lazy" decoding="async"
                     alt="Quadro de avisos da comunidade Residencial Exemplo, com dois avisos em votação, um deles anônimo, e os filtros por estado abaixo.">
                <figcaption class="text-sm text-muted">O quadro do morador na conta de demonstração, com dados fictícios.</figcaption>
            </figure>
        </div>
    </section>

    {{-- Para quem avalia o código --}}
    <section id="por-dentro" class="{{ $wrap }} grid grid-cols-[minmax(0,1fr)] gap-8 py-20 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]" aria-labelledby="titulo-dentro">
        <div class="flex flex-col gap-3">
            <h2 id="titulo-dentro" class="display text-[clamp(min(2rem,11vw),4vw,2.8rem)] wrap-break-word">Para quem avalia o código</h2>
            <a class="inline-flex items-center gap-2 self-start font-semibold text-ink underline underline-offset-4" href="{{ $repo }}" rel="noopener"><x-landing.icone nome="github" class="size-5" /> Repositório no GitHub</a>
        </div>
        <ul class="grid gap-4 sm:grid-cols-2">
            <li class="border-t-2 border-ink pt-3"><strong class="block">Laravel 12, Inertia e Vue 3</strong>PostgreSQL, Tailwind 4 e Reka UI, com testes automatizados no CI.</li>
            <li class="border-t-2 border-ink pt-3"><strong class="block">Anonimato no servidor</strong>API Resources removem o autor antes da resposta, não só da tela.</li>
            <li class="border-t-2 border-ink pt-3"><strong class="block">Permissões por comunidade</strong>Policies decidem quem edita, modera e convida.</li>
            <li class="border-t-2 border-ink pt-3"><strong class="block">Dados mínimos</strong>Cadastro só com o necessário, pensado para a LGPD.</li>
        </ul>
    </section>

    {{-- Chamada final --}}
    <section class="on-brand bg-brand py-20 text-brand-ink" aria-labelledby="titulo-final">
        <div class="{{ $wrap }} flex flex-col items-start gap-6 md:flex-row md:items-end md:justify-between">
            <div class="flex flex-col gap-3">
                <h2 id="titulo-final" class="display text-[clamp(min(2.4rem,12vw),6vw,4.4rem)] wrap-break-word">Veja funcionando.</h2>
                <p class="max-w-[44ch] text-brand-ink/90">@if ($demo) Entre como morador ou síndico na comunidade de demonstração. Nada do que você fizer afeta alguém de verdade. @else Entre com a sua conta ou crie uma com o código de convite. @endif</p>
            </div>
            <div class="flex flex-wrap gap-3">
                @if ($demo)
                    <form method="POST" action="{{ route('demoLogin', 'morador') }}">
                        @csrf
                        <button class="{{ $btn }} border-surface bg-surface text-brand hover:bg-canvas" type="submit">Entrar como morador</button>
                    </form>
                    <form method="POST" action="{{ route('demoLogin', 'sindico') }}">
                        @csrf
                        <button class="{{ $btn }} border-surface bg-transparent text-brand-ink hover:bg-surface hover:text-brand" type="submit">Entrar como síndico</button>
                    </form>
                @else
                    <a class="{{ $btn }} border-surface bg-surface text-brand hover:bg-canvas" href="{{ route('redirectLoginUser') }}">Entrar</a>
                @endif
            </div>
        </div>
    </section>
</main>

<footer class="bg-surface px-5 py-8 text-center text-sm text-muted">
    <p>Projeto de portfólio de Emanuel Brebal. <a class="font-semibold text-ink underline underline-offset-4" href="{{ $repo }}" rel="noopener">Código no GitHub</a></p>
</footer>
</body>
</html>
