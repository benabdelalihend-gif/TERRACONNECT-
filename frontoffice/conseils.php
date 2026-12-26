<?php
declare(strict_types=1);
require_once __DIR__ . '/../modules/dechets/config/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TerraConnect - Conseils agricoles</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <script src="../js/theme.js"></script>
    <style>
        /* Styles propres à la page Conseils : les autres pages ne sont pas affectées. */
        .conseils-page { max-width: 1240px; margin: 0 auto; }
        .conseils-page { --terra-ink:var(--c-203b2c,#203b2c); --terra-muted:#65766a; }
        .conseils-page > section { margin-bottom: 24px; }
        .conseils-page .carte { padding: 24px; border-radius: 18px; border-color: var(--c-e1e9dc,#e1e9dc); box-shadow: 0 8px 24px rgba(var(--rgb-35-68-45,35,68,45),.045); }
        .conseils-page .section-heading h2 { color: var(--c-244a34,#244a34); font-size: 19px; letter-spacing: -.2px; }
        .conseils-page .section-heading p { margin-top: 5px; font-size: 13px; }
        .conseils-hero {
            min-height: 270px;
            background-image: linear-gradient(90deg, rgba(var(--rgb-19-55-36,19,55,36),.92) 0%, rgba(var(--rgb-28-78-48,28,78,48),.78) 48%, rgba(var(--rgb-28-78-48,28,78,48),.18) 100%), url('https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=1800&q=85');
            background-size: cover; background-position: center 54%;
            box-shadow: 0 14px 32px rgba(var(--rgb-27-73-45,27,73,45),.16);
        }
        .conseils-hero::after { content: none; }
        .conseils-hero .hero-text { max-width: 680px; }
        .conseils-hero h1 { font-size: clamp(30px, 4vw, 44px); letter-spacing: -.8px; }
        .conseils-hero p { max-width: 590px; font-size: 15px; }
        .conseils-hero .surtitle { padding: 7px 11px; border: 1px solid rgba(255,255,255,.25); border-radius: 30px; background: rgba(255,255,255,.1); }
        .conseils-hero .hero-icon { width: 84px; height: 84px; border-radius: 24px; font-size: 34px; backdrop-filter: blur(5px); }
        .conseils-photo-band { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:16px; margin: -2px 0 26px; }
        .conseils-photo-card { position:relative; min-height:155px; overflow:hidden; border-radius:16px; background:var(--c-31553d,#31553d); isolation:isolate; box-shadow:0 7px 20px rgba(var(--rgb-31-65-43,31,65,43),.09); }
        .conseils-photo-card img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; transition:transform .45s ease; z-index:-2; }
        .conseils-photo-card::after { content:""; position:absolute; inset:0; z-index:-1; background:linear-gradient(0deg,rgba(var(--rgb-14-39-25,14,39,25),.83),rgba(var(--rgb-14-39-25,14,39,25),.04) 80%); }
        .conseils-photo-card:hover img { transform:scale(1.05); }
        .conseils-photo-card div { position:absolute; left:17px; right:17px; bottom:15px; color:#fff; }
        .conseils-photo-card strong { display:block; font-size:15px; margin-bottom:3px; }
        .conseils-photo-card span { color:var(--c-e7f1e6,#e7f1e6); font-size:11px; }
        .diagnostic-panel { box-shadow:0 10px 28px rgba(var(--rgb-35-68-45,35,68,45),.055); border-radius:18px; padding:26px; }
        .conseil-card { padding:0 0 18px; overflow:hidden; border-radius:16px; min-height:310px; box-shadow:0 5px 18px rgba(var(--rgb-35-68-45,35,68,45),.035); }
        .conseil-card:hover { box-shadow:0 14px 28px rgba(var(--rgb-36-83-55,36,83,55),.12); }
        .conseil-card-photo { height:148px; overflow:hidden; margin-bottom:17px; background:var(--c-e8f3df,#e8f3df); }
        .conseil-card-photo img { width:100%; height:100%; object-fit:cover; display:block; transition:transform .45s ease; }
        .conseil-card:hover .conseil-card-photo img { transform:scale(1.045); }
        .conseil-card-top, .conseil-card h3, .conseil-card p, .conseil-card .conseil-meta { margin-left:19px; margin-right:19px; }
        .conseil-card-top { margin-bottom:12px; }
        .conseil-card h3 { font-size:17px; }
        .conseil-card p { margin-bottom:14px; }
        .conseil-card .conseil-meta { padding-top:10px; }
        .conseils-stat { border-radius:15px; box-shadow:0 5px 18px rgba(var(--rgb-35-68-45,35,68,45),.035); }
        .conseil-details { border-radius:17px; padding:25px; }
        @media (max-width:760px) { .conseils-photo-band { grid-template-columns:1fr; } .conseils-photo-card { min-height:135px; } }
        @media (max-width:640px) { main { padding:18px 14px; } .conseils-hero { min-height:240px; background-position:center; } .conseils-page .carte { padding:18px; } }
        .conseils-hero {
            position: relative; overflow: hidden; display: flex; align-items: center;
            justify-content: space-between; gap: 24px; padding: 30px 32px;
            margin-bottom: 22px; border-radius: 16px;
            background: linear-gradient(120deg, var(--c-1f6045,#1f6045), var(--c-438b5b,#438b5b));
            color: #fff;
        }
        .conseils-hero::after {
            content: "\\f06c"; font-family: "Font Awesome 6 Free"; font-weight: 900;
            position: absolute; right: 38px; top: 50%; transform: translateY(-50%);
            font-size: 112px; color: rgba(255,255,255,.12);
        }
        .conseils-hero .hero-text { position: relative; z-index: 1; max-width: 650px; }
        .conseils-hero .surtitle { display: inline-block; margin-bottom: 9px; color: var(--c-d9f2d8,#d9f2d8); font-size: 12px; font-weight: 700; letter-spacing: 1.3px; text-transform: uppercase; }
        .conseils-hero h1 { color: #fff; font-size: clamp(25px, 3vw, 34px); margin-bottom: 9px; }
        .conseils-hero p { color: var(--c-edf8ed,#edf8ed); font-size: 14px; line-height: 1.7; }
        .conseils-hero .hero-icon { position: relative; z-index: 1; width: 72px; height: 72px; flex: 0 0 72px; display: grid; place-items: center; border: 1px solid rgba(255,255,255,.35); border-radius: 20px; background: rgba(255,255,255,.12); font-size: 30px; }
        .conseils-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 22px; }
        .conseils-stat { display: flex; align-items: center; gap: 13px; padding: 16px; background: #fff; border: 1px solid var(--c-dfe8d9,#dfe8d9); border-radius: 12px; }
        .conseils-stat .stat-icon { width: 42px; height: 42px; display: grid; place-items: center; border-radius: 12px; background: var(--c-e8f3df,#e8f3df); color: var(--c-276749,#276749); font-size: 18px; }
        .conseils-stat strong { display: block; color: var(--c-276749,#276749); font-size: 18px; }
        .conseils-stat span { color: var(--c-607568,#607568); font-size: 12px; }
        .conseils-filtres { display: grid; grid-template-columns: 1fr 1fr auto; gap: 14px; align-items: end; }
        .conseils-filtres .form-group { min-width: 0; }
        .conseils-filtres button { min-height: 39px; justify-content: center; }
        .section-heading { display: flex; align-items: end; justify-content: space-between; gap: 12px; margin-bottom: 15px; }
        .section-heading h2 { margin: 0; }
        .section-heading p { color: var(--c-607568,#607568); font-size: 12px; }
        .conseils-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
        .conseil-card { display: flex; flex-direction: column; min-height: 220px; padding: 19px; border: 1px solid var(--c-e0e9dc,#e0e9dc); border-radius: 13px; background: #fff; transition: transform .2s ease, box-shadow .2s ease; }
        .conseil-card:hover { transform: translateY(-3px); box-shadow: 0 9px 22px rgba(var(--rgb-36-83-55,36,83,55),.09); }
        .conseil-card-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
        .conseil-icon { width: 44px; height: 44px; display: grid; place-items: center; border-radius: 13px; background: var(--c-e8f3df,#e8f3df); color: var(--c-276749,#276749); font-size: 19px; }
        .conseil-tag { padding: 5px 9px; border-radius: 20px; background: var(--c-f0f6eb,#f0f6eb); color: var(--c-276749,#276749); font-size: 11px; font-weight: 700; }
        .conseil-card h3 { margin-bottom: 8px; font-size: 16px; color: var(--c-254333,#254333); }
        .conseil-card p { color: var(--c-607568,#607568); font-size: 13px; line-height: 1.65; }
        .conseil-meta { display: flex; gap: 7px; align-items: center; margin-top: auto; padding-top: 17px; color: #718477; font-size: 11px; }
        .conseil-meta i { color: var(--c-79a86a,#79a86a); }
        .aucun-resultat { display: none; padding: 24px; text-align: center; color: var(--c-607568,#607568); background: #fff; border: 1px dashed var(--c-cbd9c8,#cbd9c8); border-radius: 12px; }
        @media (max-width: 900px) { .conseils-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 640px) {
            .conseils-hero { padding: 24px 20px; }
            .conseils-hero .hero-icon { display: none; }
            .conseils-stats { grid-template-columns: 1fr; gap: 9px; }
            .conseils-filtres, .conseils-grid { grid-template-columns: 1fr; }
            .conseils-filtres button { width: 100%; }
            .section-heading { align-items: start; flex-direction: column; }
        }

        .conseils-stat {
            width: 100%; text-align: left; color: inherit; font: inherit; cursor: pointer;
            transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease;
        }
        .conseils-stat:hover, .conseils-stat:focus-visible {
            transform: translateY(-2px); border-color: var(--c-8dbb83,#8dbb83);
            box-shadow: 0 7px 18px rgba(var(--rgb-36-83-55,36,83,55),.10); outline: none;
        }
        .conseils-stat[aria-expanded="true"] { border-color: var(--c-4c8b59,#4c8b59); background: var(--c-f5faf1,#f5faf1); }
        .conseils-stat .stat-arrow { margin-left: auto; color: var(--c-6b8d70,#6b8d70); transition: transform .2s ease; }
        .conseils-stat[aria-expanded="true"] .stat-arrow { transform: rotate(180deg); }
        .conseil-details {
            display: none; margin: -8px 0 22px; padding: 22px;
            border: 1px solid var(--c-dce9d8,#dce9d8); border-radius: 14px; background: #fff;
            box-shadow: 0 8px 24px rgba(var(--rgb-36-83-55,36,83,55),.06);
            animation: conseilIn .22s ease both;
        }
        .conseil-details.visible { display: block; }
        @keyframes conseilIn { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: translateY(0); } }
        .details-heading { display: flex; align-items: flex-start; gap: 13px; margin-bottom: 17px; }
        .details-heading .stat-icon { flex: 0 0 44px; }
        .details-heading h3 { margin: 1px 0 5px; color: var(--c-254333,#254333); font-size: 19px; }
        .details-heading p { margin: 0; color: var(--c-607568,#607568); font-size: 13px; line-height: 1.6; }
        .details-tips { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
        .detail-tip { padding: 14px; border-radius: 11px; background: var(--c-f5f8f2,#f5f8f2); }
        .detail-tip i { color: var(--c-4b8a58,#4b8a58); font-size: 17px; margin-bottom: 9px; }
        .detail-tip strong { display: block; margin-bottom: 5px; color: var(--c-31553d,#31553d); font-size: 13px; }
        .detail-tip p { margin: 0; color: var(--c-64766a,#64766a); font-size: 12px; line-height: 1.55; }
        .details-note { display: flex; gap: 9px; align-items: flex-start; margin-top: 14px; padding: 12px 14px; border-left: 3px solid var(--c-75a66b,#75a66b); border-radius: 7px; background: var(--c-f7faf4,#f7faf4); color: var(--c-526b58,#526b58); font-size: 12px; line-height: 1.55; }
        .details-note i { margin-top: 2px; color: var(--c-4b8a58,#4b8a58); }
        @media (max-width: 700px) { .details-tips { grid-template-columns: 1fr; } }

        /* Assistant de diagnostic agricole */
        .diagnostic-section { margin: 22px 0; }
        .diagnostic-panel {
            display: grid; grid-template-columns: 1fr 1fr; gap: 22px;
            padding: 23px; background: #fff; border: 1px solid var(--c-dfe8d9,#dfe8d9);
            border-radius: 14px; box-shadow: 0 5px 18px rgba(var(--rgb-36-83-55,36,83,55),.05);
        }
        .diagnostic-intro { grid-column: 1 / -1; }
        .diagnostic-intro h2 { color: var(--c-276749,#276749); font-size: 20px; margin-bottom: 6px; }
        .diagnostic-intro p { color: var(--c-607568,#607568); font-size: 13px; line-height: 1.6; }
        .diagnostic-form { display: grid; grid-template-columns: 1fr 1fr; gap: 13px; }
        .diagnostic-form .form-group { display: flex; flex-direction: column; gap: 6px; }
        .diagnostic-form .full { grid-column: 1 / -1; }
        .diagnostic-form label { font-size: 13px; }
        .diagnostic-form button { justify-content: center; min-height: 42px; }
        .diagnostic-result {
            min-height: 100%; padding: 18px; border-radius: 12px;
            background: var(--c-f5f8f2,#f5f8f2); border: 1px dashed var(--c-cbd9c8,#cbd9c8);
        }
        .diagnostic-result.empty { display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; color: #718477; }
        .diagnostic-result.empty i { font-size: 30px; color: var(--c-79a86a,#79a86a); margin-bottom: 12px; }
        .diagnostic-result h3 { color: var(--c-276749,#276749); margin-bottom: 9px; font-size: 17px; }
        .diagnostic-result p, .diagnostic-result li { color: var(--c-526b58,#526b58); font-size: 13px; line-height: 1.65; }
        .diagnostic-result ul { padding-left: 19px; margin: 8px 0 12px; }
        .diagnostic-result .result-label {
            display: inline-block; margin-bottom: 9px; padding: 5px 9px;
            color: var(--c-276749,#276749); background: var(--c-e5f1df,#e5f1df); border-radius: 20px;
            font-size: 11px; font-weight: 700;
        }
        .diagnostic-warning {
            margin-top: 12px; padding: 11px 12px; border-left: 3px solid #d6a34a;
            background: #fff9ed; border-radius: 6px; color: #735b2e;
            font-size: 12px; line-height: 1.55;
        }
        @media (max-width: 760px) {
            .diagnostic-panel { grid-template-columns: 1fr; }
            .diagnostic-form { grid-template-columns: 1fr; }
            .diagnostic-form .full { grid-column: auto; }
        }

    
        /* TerraBot — assistant agricole latéral */
        .terrabot-launcher {
            position: fixed; right: 26px; bottom: 24px; z-index: 1000;
            display: inline-flex; align-items: center; gap: 10px;
            padding: 13px 18px; border: 0; border-radius: 999px;
            background: var(--c-31553d,#31553d); color: #fff; box-shadow: 0 8px 24px rgba(var(--rgb-28-65-43,28,65,43),.25);
            font-size: 14px; font-weight: 700; cursor: pointer;
        }
        .terrabot-launcher:hover { background: var(--c-47794d,#47794d); color: #fff; transform: translateY(-1px); }
        .terrabot-launcher .bot-mark { width: 30px; height: 30px; display:grid; place-items:center; border-radius:50%; background:var(--c-b6d28a,#b6d28a); color:var(--c-31553d,#31553d); }
        .terrabot-panel {
            position: fixed; z-index: 1001; top: 0; right: 0; height: 100dvh; width: min(410px, 100vw);
            display: flex; flex-direction: column; background: #fff; border-left: 1px solid var(--c-dce7d7,#dce7d7);
            box-shadow: -12px 0 35px rgba(var(--rgb-25-55-35,25,55,35),.16); transform: translateX(105%);
            transition: transform .28s ease; visibility: hidden;
        }
        .terrabot-panel.open { transform: translateX(0); visibility: visible; }
        .terrabot-head { display:flex; align-items:center; gap:11px; padding:17px 18px; background:var(--c-31553d,#31553d); color:#fff; }
        .terrabot-avatar { width:42px; height:42px; flex:0 0 42px; display:grid; place-items:center; border-radius:14px; background:var(--c-b6d28a,#b6d28a); color:var(--c-31553d,#31553d); font-size:19px; }
        .terrabot-head-copy { flex:1; min-width:0; }
        .terrabot-head-copy strong { display:block; font-size:15px; }
        .terrabot-head-copy span { display:block; margin-top:3px; color:var(--c-e1efd9,#e1efd9); font-size:11px; }
        .terrabot-head-actions { display:flex; gap:6px; }
        .terrabot-head-actions button { width:34px; height:34px; display:grid; place-items:center; padding:0; border:0; border-radius:9px; background:rgba(255,255,255,.12); color:#fff; cursor:pointer; }
        .terrabot-head-actions button:hover { background:rgba(255,255,255,.22); color:#fff; }
        .terrabot-scope { padding:9px 16px; background:var(--c-f2f6ed,#f2f6ed); border-bottom:1px solid var(--c-e5ecdf,#e5ecdf); color:var(--c-5c765f,#5c765f); font-size:11px; }
        .terrabot-messages { flex:1; overflow-y:auto; display:flex; flex-direction:column; gap:12px; padding:17px 14px; background:var(--c-fcfdfb,#fcfdfb); }
        .terrabot-message { max-width:88%; padding:11px 13px; border-radius:13px; font-size:13px; line-height:1.55; white-space:pre-wrap; overflow-wrap:anywhere; }
        .terrabot-message.bot { align-self:flex-start; background:var(--c-eef4e9,#eef4e9); color:var(--c-31513a,#31513a); border-bottom-left-radius:4px; }
        .terrabot-message.user { align-self:flex-end; background:var(--c-31553d,#31553d); color:#fff; border-bottom-right-radius:4px; }
        .terrabot-message small { display:block; margin-top:6px; opacity:.7; font-size:10px; }
        .terrabot-quick { display:flex; flex-wrap:wrap; gap:7px; padding:0 14px 12px; background:var(--c-fcfdfb,#fcfdfb); }
        .terrabot-quick button { padding:7px 10px; border:1px solid var(--c-d6e3ce,#d6e3ce); border-radius:20px; background:#fff; color:var(--c-45694a,#45694a); font-size:11px; cursor:pointer; }
        .terrabot-quick button:hover { background:var(--c-edf5e8,#edf5e8); color:var(--c-31553d,#31553d); }
        .terrabot-compose { display:flex; align-items:flex-end; gap:8px; padding:13px; border-top:1px solid var(--c-e4ebe0,#e4ebe0); background:#fff; }
        .terrabot-compose textarea { flex:1; min-height:42px; max-height:115px; resize:none; border:1px solid var(--c-d7e3d2,#d7e3d2); border-radius:11px; padding:11px 12px; font:inherit; font-size:13px; outline:none; }
        .terrabot-compose textarea:focus { border-color:var(--c-83a96e,#83a96e); box-shadow:0 0 0 3px rgba(var(--rgb-182-210-138,182,210,138),.22); }
        .terrabot-send { width:42px; height:42px; flex:0 0 42px; display:grid; place-items:center; padding:0; border:0; border-radius:11px; background:var(--c-31553d,#31553d); color:#fff; cursor:pointer; }
        .terrabot-send:disabled { opacity:.5; cursor:wait; }
        .terrabot-note { padding:0 14px 11px; color:#879589; background:#fff; font-size:10px; line-height:1.45; }
        .terrabot-typing { display:flex; gap:4px; align-items:center; min-width:48px; }
        .terrabot-typing i { width:5px; height:5px; border-radius:50%; background:var(--c-77936e,#77936e); animation:terraDot 1s infinite ease-in-out; }
        .terrabot-typing i:nth-child(2) { animation-delay:.15s; }.terrabot-typing i:nth-child(3) { animation-delay:.3s; }
        @keyframes terraDot { 0%,60%,100% { transform:translateY(0); opacity:.5; } 30% { transform:translateY(-4px); opacity:1; } }
        @media(max-width:640px) {
            .terrabot-launcher { right:15px; bottom:15px; padding:11px 14px; }
            .terrabot-panel { width:100vw; }
        }


        /* ===== Thème (Paramètres) : sombre + couleurs d'accent, pilotés par <html data-theme / data-accent> via js/theme.js ===== */
        html[data-theme="sombre"] .conseils-page { --terra-ink:var(--c-e4eee7,#e4eee7); --terra-muted:var(--c-9fb3a6,#9fb3a6); }
        html[data-theme="sombre"] .conseils-page .carte,
        html[data-theme="sombre"] .conseils-stat, html[data-theme="sombre"] .conseil-card,
        html[data-theme="sombre"] .aucun-resultat, html[data-theme="sombre"] .conseil-details,
        html[data-theme="sombre"] .diagnostic-panel, html[data-theme="sombre"] .diagnostic-card,
        html[data-theme="sombre"] .terrabot-panel, html[data-theme="sombre"] .terrabot-compose,
        html[data-theme="sombre"] .terrabot-note, html[data-theme="sombre"] .terrabot-quick button { background:var(--c-17221b,#17221b); border-color:var(--c-2a3a2f,#2a3a2f); color:var(--c-e4eee7,#e4eee7); }
        html[data-theme="sombre"] .conseils-stat[aria-expanded="true"] { background:var(--c-1d2b22,#1d2b22); border-color:var(--c-5fbf8a,#5fbf8a); }
        html[data-theme="sombre"] .conseil-card-photo, html[data-theme="sombre"] .conseils-stat .stat-icon, html[data-theme="sombre"] .conseil-icon,
        html[data-theme="sombre"] .conseil-tag, html[data-theme="sombre"] .detail-tip, html[data-theme="sombre"] .diagnostic-result,
        html[data-theme="sombre"] .terrabot-scope, html[data-theme="sombre"] .terrabot-messages, html[data-theme="sombre"] .terrabot-quick,
        html[data-theme="sombre"] .terrabot-message.bot { background:var(--c-1a261f,#1a261f); color:var(--c-e4eee7,#e4eee7); }
        html[data-theme="sombre"] .conseils-page h2, html[data-theme="sombre"] .conseils-page h3,
        html[data-theme="sombre"] .conseils-page .section-heading h2, html[data-theme="sombre"] .conseil-card h3,
        html[data-theme="sombre"] .details-heading h3, html[data-theme="sombre"] .detail-tip strong,
        html[data-theme="sombre"] .diagnostic-intro h2, html[data-theme="sombre"] .diagnostic-result h3,
        html[data-theme="sombre"] .conseils-stat strong { color:var(--c-8fd3ab,#8fd3ab); }
        html[data-theme="sombre"] .conseil-card p, html[data-theme="sombre"] .conseils-stat span, html[data-theme="sombre"] .section-heading p,
        html[data-theme="sombre"] .details-heading p, html[data-theme="sombre"] .detail-tip p, html[data-theme="sombre"] .diagnostic-intro p,
        html[data-theme="sombre"] .diagnostic-result p, html[data-theme="sombre"] .diagnostic-result li,
        html[data-theme="sombre"] .conseil-meta, html[data-theme="sombre"] .aucun-resultat { color:var(--c-9fb3a6,#9fb3a6); }
        html[data-theme="sombre"] .conseils-page label, html[data-theme="sombre"] .conseils-page legend { color:var(--c-cfe0d4,#cfe0d4); }
        html[data-theme="sombre"] .terrabot-compose textarea { background:var(--c-1a261f,#1a261f); border-color:var(--c-36493d,#36493d); color:var(--c-e4eee7,#e4eee7); }
        html[data-theme="sombre"] .details-note { background:#2a2417; color:#e6cf9a; }
        html[data-theme="sombre"] .diagnostic-warning { background:#2a2417; color:#e6cf9a; }
        html[data-accent="bleu"] .conseils-hero { background: linear-gradient(120deg, #164a6c, #2a76a8); }
        html[data-accent="terre"] .conseils-hero { background: linear-gradient(120deg, #6e3a19, #a15d2f); }
        html[data-accent="bleu"] .conseils-stat strong, html[data-accent="bleu"] .conseil-icon, html[data-accent="bleu"] .diagnostic-intro h2 { color:#1f5f8b; }
        html[data-accent="terre"] .conseils-stat strong, html[data-accent="terre"] .conseil-icon, html[data-accent="terre"] .diagnostic-intro h2 { color:#8a4b22; }
    </style>
    <script src="../js/topbar.js" defer></script>
</head>
<body>
    <aside class="sidebar" data-actif="conseils"></aside>
    <script src="../js/menu.js"></script>

    <div class="contenu">
<?php require __DIR__ . '/_topbar.php'; ?>
        <main class="conseils-page">
            <section class="conseils-hero">
                <div class="hero-text">
                    <span class="surtitle">TerraConnect · Espace agricole</span>
                    <h1>Conseils agricoles</h1>
                    <p>Des gestes simples et de bonnes pratiques pour prendre soin de vos cultures, préserver les ressources et améliorer vos récoltes.</p>
                </div>
                <div class="hero-icon"><i class="fa-solid fa-seedling"></i></div>
            </section>

            <section class="conseils-photo-band" aria-label="Les essentiels d'une agriculture durable">
                <article class="conseils-photo-card">
                    <img src="https://images.unsplash.com/photo-1416879595882-3373a0480b5b?auto=format&fit=crop&w=900&q=82" alt="Main qui prend soin d'une jeune plante" loading="lazy">
                    <div><strong>Des cultures en bonne santé</strong><span>Observer, prévenir et agir au bon moment</span></div>
                </article>
                <article class="conseils-photo-card">
                    <img src="https://images.unsplash.com/photo-1464226184884-fa280b87c399?auto=format&fit=crop&w=900&q=82" alt="Récolte de légumes frais" loading="lazy">
                    <div><strong>Des récoltes de qualité</strong><span>Adopter les bons gestes à chaque saison</span></div>
                </article>
                <article class="conseils-photo-card">
                    <img src="https://images.unsplash.com/photo-1501004318641-b39e6451bec6?auto=format&fit=crop&w=900&q=82" alt="Feuilles vertes dans un jardin" loading="lazy">
                    <div><strong>Un sol vivant et durable</strong><span>Préserver les ressources naturelles</span></div>
                </article>
            </section>

            <section class="diagnostic-section">
                <div class="section-heading">
                    <div>
                        <h2><i class="fa-solid fa-stethoscope"></i> Assistant de diagnostic agricole</h2>
                        <p>Décrivez ce que vous observez pour obtenir des pistes de vérification et des conseils pratiques.</p>
                    </div>
                </div>
                <div class="diagnostic-panel">
                    <div class="diagnostic-intro">
                        <span class="conseil-tag">Outil interactif</span>
                        <h2>Que se passe-t-il dans votre culture ?</h2>
                        <p>Choisissez votre culture et le symptôme observé. L'assistant propose des causes possibles et les premières vérifications à effectuer.</p>
                    </div>

                    <form class="diagnostic-form" id="diagnosticForm">
                        <div class="form-group">
                            <label for="diagCategorie">Catégorie de culture</label>
                            <select id="diagCategorie" required>
                                <option value="">Choisir une catégorie</option>
                                <option value="maraicher">Cultures maraîchères</option>
                                <option value="cereales">Céréales</option>
                                <option value="arboriculture">Cultures arboricoles</option>
                                <option value="agrumes">Agrumes</option>
                                <option value="viticulture">Viticulture</option>
                                <option value="legumineuses">Légumineuses</option>
                                <option value="oleagineuses">Cultures oléagineuses</option>
                                <option value="fourrageres">Cultures fourragères</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="diagCulture">Culture spécifique</label>
                            <select id="diagCulture" required disabled>
                                <option value="">Choisir d'abord une catégorie</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="diagSaison">Saison actuelle</label>
                            <select id="diagSaison" required>
                                <option value="">Choisir une saison</option>
                                <option value="printemps">Printemps</option>
                                <option value="ete">Été</option>
                                <option value="automne">Automne</option>
                                <option value="hiver">Hiver</option>
                            </select>
                        </div>
                        <div class="form-group full">
                            <label for="diagSymptome">Que remarquez-vous ?</label>
                            <select id="diagSymptome" required>
                                <option value="">Choisir un symptôme</option>
                                <option value="jaunissement">Feuilles jaunes ou pâles</option>
                                <option value="fletrissement">Plante flétrie ou feuilles tombantes</option>
                                <option value="taches">Taches ou marques sur les feuilles</option>
                                <option value="croissance">Croissance faible</option>
                                <option value="insectes">Présence d'insectes</option>
                            </select>
                        </div>
                        <div class="form-group full">
                            <label for="diagSol">État du sol au toucher</label>
                            <select id="diagSol" required>
                                <option value="">Choisir l'état du sol</option>
                                <option value="sec">Sec</option>
                                <option value="normal">Légèrement humide</option>
                                <option value="mouille">Très humide / détrempé</option>
                                <option value="inconnu">Je ne sais pas</option>
                            </select>
                        </div>
                        <div class="form-group full">
                            <button type="submit"><i class="fa-solid fa-magnifying-glass-chart"></i> Obtenir des recommandations</button>
                        </div>
                    </form>

                    <div class="diagnostic-result empty" id="diagnosticResult" aria-live="polite">
                        <i class="fa-solid fa-seedling"></i>
                        <h3>Votre analyse apparaîtra ici</h3>
                        <p>Complétez les quatre champs puis cliquez sur « Obtenir des recommandations ».</p>
                    </div>
                </div>
            </section>

            <section class="conseils-stats" aria-label="Choisir un thème de conseils">
                <button class="conseils-stat" type="button" data-detail="eau" aria-expanded="false" aria-controls="detail-eau">
                    <span class="stat-icon"><i class="fa-solid fa-droplet"></i></span>
                    <span><strong>Économiser</strong><span>l'eau d'irrigation</span></span>
                    <i class="fa-solid fa-chevron-down stat-arrow" aria-hidden="true"></i>
                </button>
                <button class="conseils-stat" type="button" data-detail="protection" aria-expanded="false" aria-controls="detail-protection">
                    <span class="stat-icon"><i class="fa-solid fa-leaf"></i></span>
                    <span><strong>Protéger</strong><span>vos cultures</span></span>
                    <i class="fa-solid fa-chevron-down stat-arrow" aria-hidden="true"></i>
                </button>
                <button class="conseils-stat" type="button" data-detail="sol" aria-expanded="false" aria-controls="detail-sol">
                    <span class="stat-icon"><i class="fa-solid fa-seedling"></i></span>
                    <span><strong>Améliorer</strong><span>la qualité du sol</span></span>
                    <i class="fa-solid fa-chevron-down stat-arrow" aria-hidden="true"></i>
                </button>
            </section>

            <section class="conseil-details" id="detail-eau" aria-hidden="true">
                <div class="details-heading">
                    <div class="stat-icon"><i class="fa-solid fa-droplet"></i></div>
                    <div><h3>Économiser chaque goutte</h3><p>Une irrigation bien organisée aide à préserver l'eau tout en répondant aux besoins des plantes.</p></div>
                </div>
                <div class="details-tips">
                    <article class="detail-tip"><i class="fa-solid fa-clock"></i><strong>Choisir le bon moment</strong><p>Arrosez tôt le matin ou en soirée pour réduire les pertes d'eau dues à la chaleur.</p></article>
                    <article class="detail-tip"><i class="fa-solid fa-water"></i><strong>Arroser au pied</strong><p>Dirigez l'eau vers les racines plutôt que sur les feuilles et les zones sans plantation.</p></article>
                    <article class="detail-tip"><i class="fa-solid fa-cloud-rain"></i><strong>Observer la météo</strong><p>Après une pluie, vérifiez l'humidité du sol avant de relancer l'arrosage.</p></article>
                </div>
                <div class="details-note"><i class="fa-solid fa-lightbulb"></i><span><strong>Astuce :</strong> touchez la terre à quelques centimètres de profondeur. Si elle est encore humide, il n'est peut-être pas nécessaire d'arroser tout de suite.</span></div>
            </section>

            <section class="conseil-details" id="detail-protection" aria-hidden="true">
                <div class="details-heading">
                    <div class="stat-icon"><i class="fa-solid fa-leaf"></i></div>
                    <div><h3>Protéger naturellement vos cultures</h3><p>La prévention et l'observation régulière permettent de détecter les problèmes avant qu'ils ne se propagent.</p></div>
                </div>
                <div class="details-tips">
                    <article class="detail-tip"><i class="fa-solid fa-magnifying-glass"></i><strong>Inspecter les feuilles</strong><p>Recherchez les taches, les trous, les déformations ou les changements inhabituels de couleur.</p></article>
                    <article class="detail-tip"><i class="fa-solid fa-bug"></i><strong>Repérer les parasites</strong><p>Regardez aussi sous les feuilles et autour des jeunes pousses pour détecter leur présence tôt.</p></article>
                    <article class="detail-tip"><i class="fa-solid fa-scissors"></i><strong>Entretenir les plants</strong><p>Retirez les parties mortes ou très abîmées avec des outils propres et évitez de blesser la plante.</p></article>
                </div>
                <div class="details-note"><i class="fa-solid fa-lightbulb"></i><span><strong>Astuce :</strong> prenez une photo lorsqu'un symptôme apparaît. Vous pourrez suivre son évolution et mieux le décrire à un spécialiste.</span></div>
            </section>

            <section class="conseil-details" id="detail-sol" aria-hidden="true">
                <div class="details-heading">
                    <div class="stat-icon"><i class="fa-solid fa-seedling"></i></div>
                    <div><h3>Donner un bon départ à vos plantes</h3><p>Un sol vivant et équilibré favorise le développement des racines et la croissance des cultures.</p></div>
                </div>
                <div class="details-tips">
                    <article class="detail-tip"><i class="fa-solid fa-recycle"></i><strong>Valoriser les déchets verts</strong><p>Compostez les résidus végétaux adaptés pour produire une matière organique utile au sol.</p></article>
                    <article class="detail-tip"><i class="fa-solid fa-layer-group"></i><strong>Protéger la surface</strong><p>Un paillage adapté limite l'évaporation et réduit le développement de certaines mauvaises herbes.</p></article>
                    <article class="detail-tip"><i class="fa-solid fa-flask"></i><strong>Connaître son sol</strong><p>Si possible, faites analyser le sol avant de choisir un amendement ou un fertilisant.</p></article>
                </div>
                <div class="details-note"><i class="fa-solid fa-lightbulb"></i><span><strong>Astuce :</strong> évitez d'ajouter de l'engrais au hasard. Un apport adapté dépend de la culture, de la période et des caractéristiques du sol.</span></div>
            </section>

            <section class="carte">
                <div class="section-heading">
                    <div><h2> Trouver un conseil </h2><p>Filtrez les recommandations selon votre culture et la saison.</p></div>
                </div>
                <form class="conseils-filtres" id="filtreConseils">
                    <div class="form-group">
                        <label for="categorieCulture">Catégorie de culture</label>
                        <select id="categorieCulture">
                            <option value="toutes">Toutes les catégories</option>
                            <option value="maraicher">Cultures maraîchères</option>
                            <option value="cereales">Céréales</option>
                            <option value="arboriculture">Cultures arboricoles</option>
                            <option value="agrumes">Agrumes</option>
                            <option value="viticulture">Viticulture</option>
                            <option value="legumineuses">Légumineuses</option>
                            <option value="oleagineuses">Cultures oléagineuses</option>
                            <option value="fourrageres">Cultures fourragères</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="culture">Culture spécifique (facultatif)</label>
                        <select id="culture" disabled>
                            <option value="toutes">Toutes les cultures</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="saison">Saison</label>
                        <select id="saison">
                            <option value="toutes">Toutes les saisons</option>
                            <option value="printemps">Printemps</option>
                            <option value="ete">Été</option>
                            <option value="automne">Automne</option>
                            <option value="hiver">Hiver</option>
                        </select>
                    </div>
                    <button type="submit"><i class="fa-solid fa-magnifying-glass"></i> Rechercher</button>
                </form>
            </section>

            <section class="carte">
                <div class="section-heading">
                    <div><h2>Nos conseils pratiques</h2><p id="compteurConseils">3 conseils disponibles</p></div>
                </div>
                <div class="conseils-grid" id="listeConseils">
                    <article class="conseil-card" data-cultures="toutes" data-categories="maraicher cereales arboriculture agrumes viticulture legumineuses oleagineuses fourrageres" data-saisons="printemps ete">
                        <div class="conseil-card-photo"><img src="https://images.unsplash.com/photo-1523348837708-15d4a09cfac2?auto=format&fit=crop&w=900&q=82" alt="Arrosage de plantes cultivées" loading="lazy"></div>
                        <div class="conseil-card-top"><div class="conseil-icon"><i class="fa-solid fa-droplet"></i></div><span class="conseil-tag">Irrigation</span></div>
                        <h3>Bien gérer l'arrosage</h3>
                        <p>Adaptez la quantité d'eau aux besoins de vos cultures. Arrosez de préférence tôt le matin ou en fin de journée pour limiter l'évaporation.</p>
                        <div class="conseil-meta"><i class="fa-regular fa-calendar"></i> Printemps · Été</div>
                    </article>
                    <article class="conseil-card" data-cultures="toutes" data-categories="maraicher cereales arboriculture agrumes viticulture legumineuses oleagineuses fourrageres" data-saisons="printemps automne">
                        <div class="conseil-card-photo"><img src="https://images.unsplash.com/photo-1499529112087-3cb3b73cec95?auto=format&fit=crop&w=900&q=82" alt="Feuilles et végétation d'une culture" loading="lazy"></div>
                        <div class="conseil-card-top"><div class="conseil-icon"><i class="fa-solid fa-shield-halved"></i></div><span class="conseil-tag">Protection</span></div>
                        <h3>Surveiller la santé des plantes</h3>
                        <p>Observez régulièrement les feuilles et les tiges. Repérez rapidement les taches, changements de couleur ou signes de parasites.</p>
                        <div class="conseil-meta"><i class="fa-regular fa-calendar"></i> Printemps · Automne</div>
                    </article>
                    <article class="conseil-card" data-cultures="toutes" data-categories="maraicher cereales arboriculture agrumes viticulture legumineuses oleagineuses fourrageres" data-saisons="automne hiver">
                        <div class="conseil-card-photo"><img src="https://images.unsplash.com/photo-1501004318641-b39e6451bec6?auto=format&fit=crop&w=900&q=82" alt="Plantes vertes et sol fertile" loading="lazy"></div>
                        <div class="conseil-card-top"><div class="conseil-icon"><i class="fa-solid fa-seedling"></i></div><span class="conseil-tag">Fertilisation</span></div>
                        <h3>Prendre soin du sol</h3>
                        <p>Choisissez une fertilisation adaptée à votre culture et à votre sol. Évitez les apports excessifs et privilégiez un suivi régulier.</p>
                        <div class="conseil-meta"><i class="fa-regular fa-calendar"></i> Automne · Hiver</div>
                    </article>
                </div>
                <div class="aucun-resultat" id="aucunResultat"><i class="fa-regular fa-face-meh"></i><p>Aucun conseil ne correspond à ces filtres. Essayez une autre sélection.</p></div>
            </section>
        </main>
        <footer>© 2026 TerraConnect - Agriculture durable</footer>
    </div>

    
<button class="terrabot-launcher" id="terrabotLauncher" type="button" aria-label="Ouvrir TerraBot" aria-expanded="false">
    <span class="bot-mark"><i class="fa-solid fa-seedling"></i></span>
    <span>Parler à TerraBot</span>
</button>

<aside class="terrabot-panel" id="terrabotPanel" aria-label="Assistant agricole TerraBot" aria-hidden="true">
    <header class="terrabot-head">
        <div class="terrabot-avatar"><i class="fa-solid fa-seedling"></i></div>
        <div class="terrabot-head-copy">
            <strong>TerraBot</strong>
            <span><i class="fa-solid fa-circle" style="font-size:7px;color:var(--c-b6d28a,#b6d28a)"></i> Assistant agricole</span>
        </div>
        <div class="terrabot-head-actions">
            <button id="terrabotClear" type="button" title="Nouvelle conversation" aria-label="Nouvelle conversation"><i class="fa-solid fa-rotate-left"></i></button>
            <button id="terrabotClose" type="button" title="Fermer" aria-label="Fermer TerraBot"><i class="fa-solid fa-xmark"></i></button>
        </div>
    </header>
    <div class="terrabot-scope"><i class="fa-solid fa-shield-halved"></i> Assistant limité à l’agriculture et aux fonctionnalités TerraConnect</div>
    <div class="terrabot-messages" id="terrabotMessages" aria-live="polite">
        <div class="terrabot-message bot">Bonjour ! Je suis TerraBot 🌱

Je peux vous aider sur les cultures, l’irrigation, la protection des plantes, les maladies, le sol et les pratiques agricoles.

Que souhaitez-vous savoir ?</div>
    </div>
    <div class="terrabot-quick" id="terrabotQuick">
        <button type="button">Comment économiser l’eau ?</button>
        <button type="button">Comment protéger mes cultures ?</button>
        <button type="button">Comment améliorer mon sol ?</button>
    </div>
    <form class="terrabot-compose" id="terrabotForm">
        <textarea id="terrabotInput" rows="1" maxlength="1200" placeholder="Écrivez votre question agricole..." aria-label="Votre question" required></textarea>
        <button class="terrabot-send" id="terrabotSend" type="submit" aria-label="Envoyer"><i class="fa-solid fa-paper-plane"></i></button>
    </form>
    <div class="terrabot-note">Les réponses sont informatives. Pour un traitement phytosanitaire ou un problème grave, confirmez toujours le diagnostic auprès d’un conseiller agricole local.</div>
</aside>

    <script>

        // Assistant de diagnostic : suggestions indicatives basées sur les réponses.
        const diagnosticForm = document.getElementById('diagnosticForm');
        const diagnosticResult = document.getElementById('diagnosticResult');

        const culturesParCategorie = {
            maraicher: [
                ['tomate', 'Tomate'], ['pomme-de-terre', 'Pomme de terre'], ['poivron', 'Poivron'], ['piment', 'Piment'],
                ['aubergine', 'Aubergine'], ['courgette', 'Courgette'], ['concombre', 'Concombre'], ['laitue', 'Laitue'],
                ['oignon', 'Oignon'], ['ail', 'Ail'], ['carotte', 'Carotte'], ['navet', 'Navet'], ['chou', 'Chou'],
                ['chou-fleur', 'Chou-fleur'], ['brocoli', 'Brocoli'], ['epinard', 'Épinard'], ['haricot-vert', 'Haricot vert'],
                ['petit-pois', 'Petit pois'], ['artichaut', 'Artichaut'], ['melon', 'Melon'], ['pasteque', 'Pastèque'], ['autre', 'Autre culture']
            ],
            cereales: [
                ['ble-dur', 'Blé dur'], ['ble-tendre', 'Blé tendre'], ['orge', 'Orge'], ['mais', 'Maïs'], ['avoine', 'Avoine'],
                ['triticale', 'Triticale'], ['sorgho', 'Sorgho'], ['autre', 'Autre culture']
            ],
            arboriculture: [
                ['olivier', 'Olivier'], ['amandier', 'Amandier'], ['figuier', 'Figuier'], ['pommier', 'Pommier'],
                ['poirier', 'Poirier'], ['pecher', 'Pêcher'], ['abricotier', 'Abricotier'], ['prunier', 'Prunier'],
                ['grenadier', 'Grenadier'], ['neflier', 'Néflier'], ['caroubier', 'Caroubier'], ['autre', 'Autre culture']
            ],
            agrumes: [
                ['oranger', 'Oranger'], ['citronnier', 'Citronnier'], ['mandarinier', 'Mandarinier'],
                ['clementinier', 'Clémentinier'], ['pamplemoussier', 'Pamplemoussier'], ['autre', 'Autre culture']
            ],
            viticulture: [
                ['raisin-table', 'Raisin de table'], ['raisin-cuve', 'Raisin de cuve'], ['autre', 'Autre culture']
            ],
            legumineuses: [
                ['feve', 'Fève'], ['pois-chiche', 'Pois chiche'], ['lentille', 'Lentille'], ['haricot-sec', 'Haricot sec'],
                ['petit-pois-sec', 'Petit pois sec'], ['pois-fourrager', 'Pois fourrager'], ['autre', 'Autre culture']
            ],
            oleagineuses: [
                ['tournesol', 'Tournesol'], ['colza', 'Colza'], ['sesame', 'Sésame'], ['arachide', 'Arachide'], ['autre', 'Autre culture']
            ],
            fourrageres: [
                ['luzerne', 'Luzerne'], ['trefle', 'Trèfle'], ['bersim', 'Bersim'], ['sorgho-fourrager', 'Sorgho fourrager'],
                ['mais-fourrager', 'Maïs fourrager'], ['ray-grass', 'Ray-grass'], ['autre', 'Autre culture']
            ]
        };

        function remplirCultures(select, categorie, libelleInitial) {
            select.innerHTML = `<option value="">${libelleInitial}</option>`;
            (culturesParCategorie[categorie] || []).forEach(([value, label]) => {
                const option = document.createElement('option');
                option.value = value;
                option.textContent = label;
                select.appendChild(option);
            });
            select.disabled = !categorie;
        }

        const categorieDiagnostic = document.getElementById('diagCategorie');
        const cultureDiagnostic = document.getElementById('diagCulture');
        categorieDiagnostic.addEventListener('change', () => {
            remplirCultures(cultureDiagnostic, categorieDiagnostic.value, 'Choisir une culture');
        });

        const categorieFiltre = document.getElementById('categorieCulture');
        const cultureFiltre = document.getElementById('culture');
        categorieFiltre.addEventListener('change', () => {
            if (categorieFiltre.value === 'toutes') {
                cultureFiltre.innerHTML = '<option value="toutes">Toutes les cultures</option>';
                cultureFiltre.disabled = true;
            } else {
                remplirCultures(cultureFiltre, categorieFiltre.value, 'Toutes les cultures');
                cultureFiltre.options[0].value = 'toutes';
                cultureFiltre.disabled = false;
            }
        });

        const recommandationsDiagnostic = {
            jaunissement: {
                titre: 'Feuilles jaunes ou pâles',
                causes: [
                    'Un excès ou un manque d’eau peut perturber l’absorption des éléments nutritifs.',
                    'Une carence nutritive ou un problème de racines peut aussi être en cause.',
                    'Le jaunissement peut avoir plusieurs origines : observez quelles feuilles sont touchées et comment le phénomène évolue.'
                ],
                actions: [
                    'Vérifiez l’humidité du sol avant de modifier l’arrosage.',
                    'Observez si les feuilles anciennes, les jeunes feuilles ou toute la plante sont concernées.',
                    'Évitez d’ajouter de l’engrais sans connaître le besoin réel de la culture.'
                ]
            },
            fletrissement: {
                titre: 'Plante flétrie ou feuilles tombantes',
                causes: [
                    'Le sol peut être trop sec et la plante manquer d’eau.',
                    'Un sol détrempé peut asphyxier les racines et provoquer un flétrissement.',
                    'La chaleur ou un problème racinaire peut accentuer les symptômes.'
                ],
                actions: [
                    'Contrôlez l’humidité du sol à quelques centimètres de profondeur.',
                    'Si le sol est détrempé, vérifiez le drainage et évitez d’ajouter de l’eau.',
                    'Comparez l’état de la plante tôt le matin et pendant les heures chaudes.'
                ]
            },
            taches: {
                titre: 'Taches ou marques sur les feuilles',
                causes: [
                    'Des maladies, des insectes ou des dégâts physiques peuvent provoquer des taches.',
                    'L’humidité persistante sur le feuillage peut favoriser certains problèmes.',
                    'La forme, la couleur et la progression des taches aident à identifier leur origine.'
                ],
                actions: [
                    'Examinez les deux faces des feuilles et les tiges.',
                    'Prenez une photo nette et notez la date d’apparition.',
                    'Évitez de mouiller inutilement le feuillage et nettoyez les outils utilisés.'
                ]
            },
            croissance: {
                titre: 'Croissance faible',
                causes: [
                    'La croissance peut être limitée par l’eau, la lumière ou les caractéristiques du sol.',
                    'Un sol compacté ou un drainage insuffisant peut gêner le développement des racines.',
                    'Un manque ou un excès de nutriments est également possible.'
                ],
                actions: [
                    'Vérifiez l’exposition à la lumière et l’humidité du sol.',
                    'Observez si plusieurs plants de la même parcelle présentent le même problème.',
                    'Privilégiez une analyse du sol avant tout apport important de fertilisant.'
                ]
            },
            insectes: {
                titre: 'Présence d’insectes',
                causes: [
                    'Certains insectes sont nuisibles, tandis que d’autres sont utiles à la culture.',
                    'Des feuilles déformées, collantes ou trouées peuvent aider à repérer le type de dégât.',
                    'L’identification précise de l’insecte est nécessaire avant de choisir une méthode de lutte.'
                ],
                actions: [
                    'Observez les insectes, les feuilles touchées et l’étendue de la présence.',
                    'Prenez une photo pour faciliter l’identification.',
                    'Évitez tout traitement avant d’avoir identifié le problème et vérifié les recommandations locales.'
                ]
            }
        };

        diagnosticForm.addEventListener('submit', function(event) {
            event.preventDefault();

            const cultureSelect = document.getElementById('diagCulture');
            const culture = cultureSelect.value;
            const categorieSelect = document.getElementById('diagCategorie');
            const categorieLabel = categorieSelect.options[categorieSelect.selectedIndex].textContent;
            const cultureLabel = cultureSelect.options[cultureSelect.selectedIndex].textContent;
            const saison = document.getElementById('diagSaison').value;
            const symptome = document.getElementById('diagSymptome').value;
            const sol = document.getElementById('diagSol').value;

            if (!culture || !saison || !symptome || !sol) return;

            const resultat = recommandationsDiagnostic[symptome];
            const etatSol = {
                sec: 'Le sol est indiqué comme sec.',
                normal: 'Le sol est indiqué comme légèrement humide.',
                mouille: 'Le sol est indiqué comme très humide ou détrempé.',
                inconnu: 'L’humidité du sol n’a pas pu être déterminée.'
            };

            let conseilEau = '';
            if (sol === 'sec' && symptome === 'fletrissement') {
                conseilEau = 'Le sol sec peut contribuer au flétrissement. Vérifiez les besoins propres à cette culture avant un arrosage progressif.';
            } else if (sol === 'mouille') {
                conseilEau = 'Comme le sol est très humide, vérifiez le drainage et évitez d’augmenter l’arrosage pour le moment.';
            } else if (sol === 'normal') {
                conseilEau = 'L’humidité semble modérée selon votre observation ; examinez aussi les racines, les feuilles et les conditions météo.';
            } else {
                conseilEau = 'Continuez à surveiller l’humidité du sol et comparez vos observations sur plusieurs jours.';
            }

            diagnosticResult.classList.remove('empty');
            diagnosticResult.innerHTML = `
                <span class="result-label"><i class="fa-solid fa-circle-check"></i> Résultat indicatif</span>
                <h3>${resultat.titre}</h3>
                <p><strong>Votre situation :</strong> ${categorieLabel} · ${cultureLabel} · ${saison.charAt(0).toUpperCase() + saison.slice(1)}</p>
                <p>${etatSol[sol]}</p>
                <p style="margin-top:12px"><strong>Causes possibles à vérifier</strong></p>
                <ul>${resultat.causes.map(item => `<li>${item}</li>`).join('')}</ul>
                <p><strong>Premières actions conseillées</strong></p>
                <ul>${resultat.actions.map(item => `<li>${item}</li>`).join('')}</ul>
                <div class="diagnostic-warning"><strong>À retenir :</strong> ${conseilEau}<br>Ce résultat est une aide à l’observation, pas un diagnostic certain. En cas de propagation rapide ou de dégâts importants, demandez l’avis d’un conseiller agricole local.</div>
            `;
        });

        const themesConseils = [...document.querySelectorAll('.conseils-stat[data-detail]')];
        const panneauxConseils = [...document.querySelectorAll('.conseil-details')];

        themesConseils.forEach(function (bouton) {
            bouton.addEventListener('click', function () {
                const cible = document.getElementById('detail-' + bouton.dataset.detail);
                const doitOuvrir = bouton.getAttribute('aria-expanded') !== 'true';

                themesConseils.forEach(function (autreBouton) {
                    autreBouton.setAttribute('aria-expanded', 'false');
                });
                panneauxConseils.forEach(function (panneau) {
                    panneau.classList.remove('visible');
                    panneau.setAttribute('aria-hidden', 'true');
                });

                if (doitOuvrir) {
                    bouton.setAttribute('aria-expanded', 'true');
                    cible.classList.add('visible');
                    cible.setAttribute('aria-hidden', 'false');
                }
            });
        });

        const formulaire = document.getElementById('filtreConseils');
        const cartes = [...document.querySelectorAll('.conseil-card')];
        const compteur = document.getElementById('compteurConseils');
        const aucun = document.getElementById('aucunResultat');

        formulaire.addEventListener('submit', function (event) {
            event.preventDefault();
            const categorie = document.getElementById('categorieCulture').value;
            const culture = document.getElementById('culture').value;
            const saison = document.getElementById('saison').value;
            let visibles = 0;

            cartes.forEach(function (carte) {
                const cultures = carte.dataset.cultures.split(' ');
                const categories = (carte.dataset.categories || '').split(' ');
                const saisons = carte.dataset.saisons.split(' ');
                const correspondCulture = culture === 'toutes' || cultures.includes('toutes') || cultures.includes(culture);
                const correspondCategorie = categorie === 'toutes' || categories.includes(categorie);
                const correspondSaison = saison === 'toutes' || saisons.includes(saison);
                const afficher = correspondCategorie && correspondCulture && correspondSaison;
                carte.style.display = afficher ? 'flex' : 'none';
                if (afficher) visibles++;
            });

            compteur.textContent = visibles + (visibles > 1 ? ' conseils disponibles' : ' conseil disponible');
            aucun.style.display = visibles === 0 ? 'block' : 'none';
        });
    </script>

    <script>
    (function () {
        const launcher = document.getElementById('terrabotLauncher');
        const panel = document.getElementById('terrabotPanel');
        const closeBtn = document.getElementById('terrabotClose');
        const clearBtn = document.getElementById('terrabotClear');
        const form = document.getElementById('terrabotForm');
        const input = document.getElementById('terrabotInput');
        const sendBtn = document.getElementById('terrabotSend');
        const messages = document.getElementById('terrabotMessages');
        const quick = document.getElementById('terrabotQuick');
        const STORAGE_KEY = 'terraconnect_terrabot_history_v1';
        let history = [];
        let busy = false;

        function openPanel() {
            panel.classList.add('open');
            panel.setAttribute('aria-hidden', 'false');
            launcher.setAttribute('aria-expanded', 'true');
            input.focus();
        }
        function closePanel() {
            panel.classList.remove('open');
            panel.setAttribute('aria-hidden', 'true');
            launcher.setAttribute('aria-expanded', 'false');
        }
        function addMessage(role, text, save = true) {
            const bubble = document.createElement('div');
            bubble.className = 'terrabot-message ' + (role === 'assistant' ? 'bot' : 'user');
            bubble.textContent = text;
            messages.appendChild(bubble);
            messages.scrollTop = messages.scrollHeight;
            if (save && (role === 'user' || role === 'assistant')) {
                history.push({ role, content: text });
                history = history.slice(-12);
                try { localStorage.setItem(STORAGE_KEY, JSON.stringify(history)); } catch (_) {}
            }
            return bubble;
        }
        function restoreHistory() {
            try {
                const stored = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
                if (!Array.isArray(stored)) return;
                history = stored.filter(m => m && ['user','assistant'].includes(m.role) && typeof m.content === 'string').slice(-12);
                if (history.length) messages.innerHTML = '';
                history.forEach(m => addMessage(m.role, m.content, false));
            } catch (_) { history = []; }
        }
        async function sendMessage(text) {
            const question = (text || '').trim();
            if (!question || busy) return;
            addMessage('user', question);
            input.value = '';
            input.style.height = 'auto';
            busy = true;
            sendBtn.disabled = true;
            const typing = document.createElement('div');
            typing.className = 'terrabot-message bot terrabot-typing';
            typing.innerHTML = '<i></i><i></i><i></i>';
            typing.setAttribute('aria-label', 'TerraBot rédige une réponse');
            messages.appendChild(typing);
            messages.scrollTop = messages.scrollHeight;
            try {
                const response = await fetch('http://localhost:3000/api/terrabot/chat', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ message: question, history: history.slice(0, -1) })
                });
                const data = await response.json().catch(() => ({}));
                typing.remove();
                if (!response.ok) throw new Error(data.error || 'Le service est momentanément indisponible.');
                addMessage('assistant', data.reply || 'Je n’ai pas pu formuler une réponse. Pouvez-vous reformuler ?');
            } catch (error) {
                typing.remove();
                const isLocal = location.protocol === 'file:';
                addMessage('assistant', isLocal
                    ? 'Pour utiliser TerraBot, lancez le projet avec le serveur fourni (instructions dans README-TERRABOT.md), puis ouvrez la page depuis http://localhost:3000.'
                    : (error.message || 'Connexion impossible. Vérifiez que le serveur TerraConnect est démarré et réessayez.'));
            } finally {
                busy = false;
                sendBtn.disabled = false;
                input.focus();
            }
        }
        launcher.addEventListener('click', openPanel);
        closeBtn.addEventListener('click', closePanel);
        clearBtn.addEventListener('click', function () {
            history = [];
            try { localStorage.removeItem(STORAGE_KEY); } catch (_) {}
            messages.innerHTML = '';
            addMessage('assistant', 'Nouvelle conversation ! Posez-moi une question sur l’agriculture.');
            input.focus();
        });
        form.addEventListener('submit', event => {
            event.preventDefault();
            sendMessage(input.value);
        });
        input.addEventListener('keydown', event => {
            if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault();
                form.requestSubmit();
            }
        });
        input.addEventListener('input', () => {
            input.style.height = 'auto';
            input.style.height = Math.min(input.scrollHeight, 115) + 'px';
        });
        quick.addEventListener('click', event => {
            const button = event.target.closest('button');
            if (button) sendMessage(button.textContent);
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && panel.classList.contains('open')) closePanel();
        });
        restoreHistory();
    })();
    </script>

<script src="../js/menu-profil.js" defer></script>
</body>
</html>
