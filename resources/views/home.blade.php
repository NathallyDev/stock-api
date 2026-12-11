<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Estoque API · Laravel</title>
    <meta name="description" content="API REST de controle de estoque de materiais elétricos, feita em Laravel.">
    <meta name="theme-color" content="#19110C">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        /* Paleta do portfólio: espresso, cobre, verde-hera, ouro, creme */
        @font-face{font-family:"Hanken Grotesk";font-weight:400;font-display:swap;src:url(/fonts/hanken-grotesk-latin-400-normal.woff2) format("woff2")}
        @font-face{font-family:"Hanken Grotesk";font-weight:600;font-display:swap;src:url(/fonts/hanken-grotesk-latin-600-normal.woff2) format("woff2")}
        @font-face{font-family:"Schibsted Grotesk";font-weight:700;font-display:swap;src:url(/fonts/schibsted-grotesk-latin-700-normal.woff2) format("woff2")}
        :root{color-scheme:light dark;--black:#19110C;--shelf:#2B1B12;--forest:#2B2E1D;--ivy:#6F7D3F;--eyes:#8A9A55;--copper:#B55A2E;--auburn:#8A3A1C;--gold:#C6A46A;--soft:#F6EFE9;--stone:#E8DCD2;--taupe:#6E5A4E;--sage:#C9B9AC;
            --bg:light-dark(#fff,var(--black));--pale:light-dark(var(--soft),#1F150F);--ink:light-dark(var(--black),var(--soft));--mut:light-dark(var(--taupe),var(--sage));--rule:light-dark(var(--stone),#3A2A20);--acc:light-dark(var(--auburn),var(--gold));--det:light-dark(var(--copper),var(--gold))}
        *{box-sizing:border-box}
        body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.6 "Hanken Grotesk",system-ui,sans-serif}
        a{color:var(--acc)}
        .hero{background:var(--black);color:var(--soft);padding:clamp(48px,8vw,96px) max(6vw,20px) clamp(40px,6vw,72px);border-bottom:3px solid var(--copper)}
        .wrap{max-width:1080px;margin:0 auto}
        .kicker{display:flex;align-items:center;gap:10px;color:var(--gold);font-weight:600;font-size:14px;margin:0 0 14px}
        .kicker::before{content:"";width:22px;height:2px;background:var(--copper)}
        h1{font:700 clamp(40px,6.5vw,72px)/1.02 "Schibsted Grotesk",system-ui,sans-serif;letter-spacing:-.025em;margin:0}
        h1 span{color:var(--copper)}
        .lead{font-size:clamp(17px,1.8vw,20px);color:var(--sage);max-width:620px;margin:18px 0 30px}
        .btns{display:flex;flex-wrap:wrap;gap:10px}
        .btn{display:inline-flex;align-items:center;padding:12px 20px;border-radius:9px;font-weight:600;text-decoration:none;border:1px solid #3A2A20;color:var(--soft)}
        .btn.main{background:var(--copper);border-color:var(--copper);color:#fff}
        .btn:hover{border-color:var(--gold)}
        .btn.main:hover{background:var(--auburn);border-color:var(--auburn)}
        section{padding:clamp(40px,6vw,72px) max(6vw,20px)}
        h2{font:700 13px/1 "Schibsted Grotesk",sans-serif;letter-spacing:.08em;text-transform:uppercase;color:var(--acc);display:flex;align-items:center;gap:10px;margin:0 0 22px}
        h2::before{content:"";width:18px;height:2px;background:var(--det)}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px}
        .card{border:1px solid var(--rule);border-radius:12px;padding:20px;background:var(--pale)}
        .card b{font:700 18px "Schibsted Grotesk",sans-serif;display:block;margin-bottom:4px}
        .card p{margin:0;color:var(--mut);font-size:15px}
        .routes{border:1px solid var(--rule);border-radius:12px;overflow:hidden}
        .route{display:grid;grid-template-columns:76px minmax(0,1fr) minmax(0,1.1fr);gap:12px;padding:11px 16px;border-top:1px solid var(--rule);align-items:center;font-size:15px}
        .route:first-child{border-top:0}
        .route code{font:600 13.5px ui-monospace,Menlo,Consolas,monospace;overflow-wrap:anywhere}
        .route span{color:var(--mut)}
        .m{font:700 11.5px ui-monospace,monospace;padding:3px 8px;border-radius:5px;text-align:center;color:#fff}
        .get{background:var(--ivy)}.post{background:var(--copper)}.put{background:#A8823E}.del{background:#8E3A3E}
        .alt{background:var(--pale);border-top:1px solid var(--rule);border-bottom:1px solid var(--rule)}
        pre{background:var(--black);color:var(--soft);padding:18px 20px;border-radius:12px;overflow-x:auto;font:13.5px/1.6 ui-monospace,Menlo,Consolas,monospace;margin:0}
        pre .c{color:var(--sage)}pre .k{color:var(--gold)}
        footer{padding:28px 20px 36px;text-align:center;color:var(--mut);font-size:14px}
        footer a{font-weight:600;text-decoration:none}
        @media(max-width:640px){.route{grid-template-columns:64px minmax(0,1fr)}.route span{grid-column:2}}
    </style>
</head>
<body>
<header class="hero">
    <div class="wrap">
        <p class="kicker">API REST · Laravel {{ app()->version() }}</p>
        <h1>Estoque API<span>.</span></h1>
        <p class="lead">Controle de estoque de materiais elétricos: produtos, fornecedores, entradas, saídas e inventário, com custo médio ponderado e histórico que não se apaga.</p>
        <div class="btns">
            <a class="btn main" href="/docs/api">Abrir a documentação</a>
            <a class="btn" href="https://github.com/NathallyDev/estoque-api">Código no GitHub</a>
        </div>
    </div>
</header>

<section>
    <div class="wrap">
        <h2>O que a API faz</h2>
        <div class="grid">
            <div class="card"><b>Cadastro completo</b><p>Categorias, fornecedores com CNPJ validado e produtos com SKU, unidade, preços e estoque mínimo.</p></div>
            <div class="card"><b>Movimentações seguras</b><p>Entrada, saída e ajuste em transação, com trava de linha. O estoque nunca fica negativo.</p></div>
            <div class="card"><b>Custo médio</b><p>Cada entrada com custo unitário recalcula o custo médio ponderado do produto.</p></div>
            <div class="card"><b>Perfis de acesso</b><p>Tokens Sanctum. Administradores cuidam do cadastro; operadores lançam entradas e saídas.</p></div>
        </div>
    </div>
</section>

<section class="alt">
    <div class="wrap">
        <h2>Principais rotas</h2>
        <div class="routes">
            <div class="route"><em class="m post">POST</em><code>/api/v1/auth/login</code><span>Troca e-mail e senha por um token</span></div>
            <div class="route"><em class="m get">GET</em><code>/api/v1/products?low_stock=1&amp;sort=-stock</code><span>Produtos com filtros, busca e ordenação</span></div>
            <div class="route"><em class="m post">POST</em><code>/api/v1/stock-movements</code><span>Registra entrada, saída ou ajuste</span></div>
            <div class="route"><em class="m get">GET</em><code>/api/v1/products/{id}/movements</code><span>Histórico de um produto</span></div>
            <div class="route"><em class="m get">GET</em><code>/api/v1/reports/low-stock</code><span>Produtos abaixo do mínimo</span></div>
            <div class="route"><em class="m get">GET</em><code>/api/v1/reports/stock-value</code><span>Valor do estoque a custo e a venda</span></div>
        </div>
    </div>
</section>

<section>
    <div class="wrap">
        <h2>Primeira chamada</h2>
<pre><span class="c"># 1. entrar (usuário de demonstração)</span>
curl -X POST {{ url('/api/v1/auth/login') }} \
  -H "Accept: application/json" \
  -d email=operador@estoque.test -d password=senha123

<span class="c"># 2. usar o token devolvido</span>
curl {{ url('/api/v1/reports/low-stock') }} \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <span class="k">SEU_TOKEN</span>"</pre>
    </div>
</section>

<footer>
    Feito por <a href="https://nathallydev.github.io/Portfolio/">Náthally Lima Arruda</a> ·
    <a href="https://github.com/NathallyDev">GitHub</a>
</footer>
</body>
</html>
