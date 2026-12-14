<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Masuk — STOKKU ERP Warung Adhi Jaya</title>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" id="theme-color-meta" content="#0f6e57">
<meta name="csrf-token" content="{{ csrf_token() }}">
<script>(function(){try{var d=localStorage.getItem('stokku_theme')==='dark';document.documentElement.classList.toggle('dark',d);var m=document.getElementById('theme-color-meta');if(m)m.setAttribute('content',d?'#0c4034':'#0f6e57');document.documentElement.style.backgroundColor=d?'#0b0d0e':'#f4f8f8';}catch(e){}})();</script>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
<style>
:root{
  --bg:#f4f8f8;
  --surface:#fff;
  --text:#0f1b2d;
  --muted:#4b5a6a;
  --border:#d7e0df;
  --field:#fff;
  --link:#0b7a5c;
  --ring:rgba(15,138,108,.22);
  --seg:#e6eded;
  --hero1:#0f6e57;
  --hero2:#0a4c3d;
  --hero3:#05231d;
  --shadow:0 8px 22px rgba(15,138,108,.28);
  --err:#c62828;
  color-scheme:light;
  box-sizing:border-box;
  padding-top:env(safe-area-inset-top,0px);
  padding-bottom:env(safe-area-inset-bottom,0px);
}
:root.dark{
  --bg:#0b0d0e;
  --surface:#141719;
  --text:#f1f5f4;
  --muted:#8e9996;
  --border:#23272a;
  --field:#101315;
  --link:#22c593;
  --ring:rgba(34,197,147,.25);
  --seg:#1c2023;
  --hero1:#0c4034;
  --hero2:#082d25;
  --hero3:#051a15;
  --shadow:0 8px 22px rgba(0,0,0,.5);
  --err:#ff8a80;
  color-scheme:dark;
}
html{background:var(--bg);scroll-padding-top:env(safe-area-inset-top,0px)}
*,*::before,*::after{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--text);font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;-webkit-font-smoothing:antialiased;transition:background .25s,color .25s}
body::before{content:"";position:fixed;inset:0 0 auto;height:env(safe-area-inset-top,0px);background:var(--hero1);z-index:10}
button,input{font:inherit;color:inherit}
.ic{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}

/* Split-screen Desktop Layout */
.page{display:grid;grid-template-columns:1fr 1fr;min-height:100dvh}

/* Left Hero Panel */
.hero{
  position:relative;
  overflow:hidden;
  color:#fff;
  display:flex;
  flex-direction:column;
  padding:56px clamp(28px,5.5vw,70px) 26px;
  background:
    radial-gradient(circle at 85% 8%,rgba(255,255,255,.07) 0 190px,transparent 191px),
    linear-gradient(rgba(255,255,255,.045) 1px,transparent 1px) 0 0/44px 44px,
    linear-gradient(90deg,rgba(255,255,255,.045) 1px,transparent 1px) 0 0/44px 44px,
    linear-gradient(165deg,var(--hero1),var(--hero2) 55%,var(--hero3));
}
.hero-top{display:flex;justify-content:space-between;align-items:center}
.brand{display:flex;align-items:center;gap:14px}
.brand .logo{width:54px;height:54px}
.brand b{display:block;font-size:24px;font-weight:800;letter-spacing:-.01em;line-height:1.1}
.tag{display:inline-block;margin-top:5px;padding:3px 11px;border-radius:7px;background:rgba(250,204,21,.18);color:#f7d86a;font-size:13px;font-weight:500}
.pill{align-self:flex-start;display:flex;align-items:center;gap:9px;margin:44px 0 18px;padding:7px 16px;border:1px solid rgba(255,255,255,.2);border-radius:999px;background:rgba(255,255,255,.07);font-size:13px;font-weight:500}
.pill i{width:8px;height:8px;border-radius:50%;background:#4ade80;box-shadow:0 0 0 3px rgba(74,222,128,.25)}
h1{margin:0;font-size:clamp(26px,2.7vw,36px);line-height:1.2;font-weight:800;letter-spacing:-.02em;max-width:540px}
.lead{margin:16px 0 0;max-width:500px;font-size:15.5px;line-height:1.6;color:rgba(255,255,255,.85)}

/* Isometric Illustration & Floating Glass Chips */
.art-wrap{flex:1;display:flex;align-items:center;justify-content:center;padding:14px 0;min-height:0}
.art{position:relative;width:min(540px,100%);aspect-ratio:540/400}
.art>svg{width:100%;height:100%;display:block;overflow:visible}
.chip{position:absolute;display:flex;align-items:center;gap:8px;padding:7px 14px 7px 10px;border-radius:9px;background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.22);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);font-size:12.5px;font-weight:500;white-space:nowrap;box-shadow:0 6px 16px rgba(0,0,0,.18)}
.chip .ic{width:16px;height:16px;color:#7ee7bd}
.c1{left:0%;top:14%}
.c2{right:-2%;top:68%}
.c3{left:-3%;top:84%}
.c4{right:-4%;top:85%}
.hero-foot{margin:0;text-align:center;font-size:12.5px;color:rgba(255,255,255,.7)}
.m-actions{display:none}

/* Right Login Form Panel */
.panel{display:flex;flex-direction:column;padding:24px clamp(24px,4vw,40px) 20px;background:var(--bg)}
.topbar{display:flex;justify-content:flex-end;align-items:center;gap:6px}
.seg{display:inline-flex;background:var(--seg);border-radius:999px;padding:3px}
.seg button{width:32px;height:32px;border:0;border-radius:50%;background:transparent;color:var(--muted);display:grid;place-items:center;cursor:pointer;transition:background .15s,color .15s}
.seg button[aria-pressed=true]{background:var(--surface);color:var(--text);box-shadow:0 1px 4px rgba(0,0,0,.2)}
.help{margin-left:8px;padding:6px 6px 6px 18px;border:0;border-left:1px solid var(--border);background:none;font-weight:600;font-size:15px;cursor:pointer;color:var(--text)}
main{flex:1;display:flex;align-items:center;justify-content:center;padding:12px 0}
.card{width:100%;max-width:400px}
.form-logo{display:block;width:64px;height:64px;margin:0 auto 14px}
h2{margin:0;text-align:center;font-size:28px;font-weight:800;letter-spacing:-.02em}
.sub{margin:10px 0 28px;text-align:center;font-size:14px;line-height:1.6;color:var(--muted)}
label{display:block;margin:0 0 7px;font-size:14px;font-weight:600}
.field{display:flex;align-items:center;gap:10px;height:44px;padding:0 12px;background:var(--field);border:1px solid var(--border);border-radius:10px;color:var(--muted);transition:border-color .15s,box-shadow .15s}
.field:focus-within{border-color:var(--link);box-shadow:0 0 0 3px var(--ring)}
.field input{flex:1;min-width:0;height:100%;border:0;outline:0;background:transparent;color:var(--text);font-size:14px}
.field input::placeholder{color:var(--muted);opacity:.75}
.field input:-webkit-autofill,
.field input:-webkit-autofill:hover,
.field input:-webkit-autofill:focus{
  -webkit-box-shadow:0 0 0 1000px var(--field) inset !important;
  -webkit-text-fill-color:var(--text) !important;
}
.eye{border:0;background:none;padding:4px;cursor:pointer;color:var(--muted);display:grid;border-radius:6px}
.row{display:flex;justify-content:space-between;align-items:center;margin:16px 0 20px;font-size:14px}
.chk{display:flex;align-items:center;gap:9px;margin:0;font-weight:400;cursor:pointer}
.chk input{width:18px;height:18px;margin:0;accent-color:#0f8a6c}
.link{border:0;background:none;padding:0;font-weight:600;font-size:14px;color:var(--link);cursor:pointer}
.btn{position:relative;width:100%;height:46px;border:0;border-radius:10px;background:linear-gradient(135deg,#14977a,#0c725a);color:#fff;font-weight:700;font-size:15px;display:flex;align-items:center;justify-content:center;gap:10px;cursor:pointer;box-shadow:var(--shadow);transition:transform .12s,filter .15s}
.btn:hover{filter:brightness(1.07)}
.btn:active{transform:translateY(1px)}
.btn:disabled{cursor:progress;filter:saturate(.7)}
.spin{display:none;width:18px;height:18px;border:2px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:sp .7s linear infinite}
.btn.loading .ic{display:none}
.btn.loading .spin{display:block}
@keyframes sp{to{transform:rotate(360deg)}}
.err{min-height:0;margin:10px 0 0;font-size:13px;color:var(--err)}
.err:empty{display:none}
.foot{margin-top:34px;padding-top:24px;border-top:1px solid var(--border);text-align:center;font-size:13.5px;color:var(--muted);line-height:1.8}
.foot small{font-size:12.5px}
:focus-visible{outline:2px solid var(--link);outline-offset:2px}
.field :focus-visible{outline:0}

/* Modal & Toast */
.overlay{position:fixed;inset:0;z-index:50;display:grid;place-items:center;padding:20px;background:rgba(4,14,11,.62);backdrop-filter:blur(3px);animation:fd .18s}
.overlay[hidden]{display:none}
.modal{width:100%;max-width:420px;padding:24px;border-radius:18px;background:var(--surface);border:1px solid var(--border);box-shadow:0 24px 60px rgba(0,0,0,.35);animation:pp .2s}
.modal header{display:flex;justify-content:space-between;align-items:center;margin-bottom:6px}
.modal h3{margin:0;font-size:20px;font-weight:800}
.x{border:0;background:var(--seg);width:32px;height:32px;border-radius:50%;display:grid;place-items:center;cursor:pointer;color:var(--muted)}
.modal>p{margin:0 0 16px;font-size:14px;color:var(--muted);line-height:1.6}
.item{display:flex;gap:12px;padding:12px;border:1px solid var(--border);border-radius:12px;margin-bottom:10px;font-size:14px;line-height:1.5}
.item .ic{color:var(--link);margin-top:2px}
.item b{display:block;font-weight:600}
.item span{color:var(--muted)}
.modal .btn{margin-top:14px;text-decoration:none}
.toast{position:fixed;left:50%;bottom:calc(20px + env(safe-area-inset-bottom,0px));transform:translate(-50%,20px);opacity:0;pointer-events:none;max-width:calc(100% - 32px);padding:12px 18px;border-radius:12px;background:#0b3b30;color:#fff;font-size:14px;box-shadow:0 10px 30px rgba(0,0,0,.3);transition:.25s;z-index:60}
.toast.on{opacity:1;transform:translate(-50%,0)}
@keyframes fd{from{opacity:0}}
@keyframes pp{from{opacity:0;transform:translateY(10px) scale(.97)}}
@keyframes fl{50%{transform:translateY(-5px)}}
@media(prefers-reduced-motion:no-preference){
  .chip{animation:fl 5s ease-in-out infinite}
  .c2{animation-delay:-1.5s}
  .c3{animation-delay:-3s}
  .c4{animation-delay:-4s}
}

/* Desktop Layout (>= 900px): Pas 1 layar penuh di zoom 100% (tanpa scrollbar) */
@media (min-width: 900px) {
  .page {
    height: 100dvh;
    overflow: hidden;
  }
  .hero {
    height: 100dvh;
    padding: clamp(18px, 3dvh, 34px) clamp(28px, 4.5vw, 58px) clamp(12px, 2dvh, 20px);
  }
  .brand .logo { width: 42px; height: 42px; }
  .brand b { font-size: 20px; }
  .tag { font-size: 11.5px; margin-top: 3px; padding: 2px 9px; }

  .pill {
    margin: clamp(14px, 2.2dvh, 26px) 0 12px;
    padding: 5px 13px;
    font-size: 12px;
  }
  h1 {
    font-size: clamp(22px, 2.2vw, 30px);
    line-height: 1.18;
    max-width: 480px;
  }
  .lead {
    margin: 10px 0 0;
    font-size: 13.5px;
    line-height: 1.5;
    max-width: 450px;
  }

  .art-wrap {
    padding: 6px 0;
    flex: 1;
    min-height: 0;
  }
  .art {
    width: min(440px, 100%, calc(46dvh * 540 / 400));
  }
  .chip {
    padding: 5px 11px 5px 8px;
    font-size: 11.5px;
    gap: 6px;
  }
  .chip .ic { width: 14px; height: 14px; }
  .hero-foot { font-size: 11.5px; }

  .panel {
    height: 100dvh;
    padding: 18px clamp(24px, 3.5vw, 40px) 16px;
    overflow: hidden;
  }
  main { padding: 0; }
  .card { max-width: 420px; }
  .form-logo { width: 56px; height: 56px; margin: 0 auto 10px; }
  h2 { font-size: 26px; }
  .sub { margin: 8px 0 22px; font-size: 13.5px; }
  .row { margin: 14px 0 18px; }
  .foot { margin-top: 24px; padding-top: 16px; font-size: 13px; }
}

/* Mobile Layout (< 900px): Persis prototipe — hero berisi & panel putih penuh sampai bawah */
@media (max-width: 899px) {
  :root {
    padding-top: 0;
    padding-bottom: 0;
  }
  .page {
    display: flex;
    flex-direction: column;
    min-height: 100dvh;
    height: auto;
  }
  .hero {
    padding: calc(18px + env(safe-area-inset-top, 0px)) 20px 46px;
  }
  .hero-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
  }
  .brand {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
  }
  .brand .logo {
    width: 36px;
    height: 36px;
    flex-shrink: 0;
  }
  .brand b {
    font-size: 16px;
    line-height: 1.1;
    white-space: nowrap;
  }
  .tag {
    font-size: 10.5px;
    margin-top: 3px;
    padding: 2px 8px;
    white-space: nowrap;
  }
  .art-wrap, .hero-foot { display: none; }
  .m-actions {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
    --seg: rgba(255,255,255,.16);
    --muted: #d6efe7;
    --surface: #fff;
    --text: #0f1b2d;
  }
  .m-actions .seg { padding: 3px; }
  .m-actions .seg button { width: 28px; height: 28px; }
  .m-actions .seg .ic { width: 15px; height: 15px; }
  .m-actions .help {
    margin-left: 2px;
    padding: 4px 0 4px 10px;
    border-left-color: rgba(255,255,255,.3);
    color: #fff;
    font-size: 11.5px;
    line-height: 1.2;
    white-space: nowrap;
  }
  .pill {
    margin: 18px 0 12px;
    padding: 5px 12px;
    font-size: 11px;
  }
  h1 {
    font-size: 22px;
    line-height: 1.22;
    max-width: 100%;
  }
  .lead {
    display: block;
    margin: 10px 0 0;
    font-size: 13px;
    line-height: 1.5;
    color: rgba(255,255,255,.82);
  }
  .panel {
    flex: 1;
    display: flex;
    flex-direction: column;
    position: relative;
    z-index: 1;
    margin-top: -24px;
    padding: 24px 20px calc(18px + env(safe-area-inset-bottom, 0px));
    border-radius: 26px 26px 0 0;
    background: var(--surface);
    box-shadow: 0 -12px 30px rgba(0,0,0,.2);
  }
  .topbar, .form-logo { display: none; }
  main {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: stretch;
    padding: 0;
  }
  .card {
    flex: 1;
    display: flex;
    flex-direction: column;
    width: 100%;
    max-width: 520px;
    margin: 0 auto;
  }
  h2, .sub { text-align: left; }
  h2 { font-size: 23px; }
  .sub {
    margin: 6px 0 20px;
    font-size: 13px;
    line-height: 1.48;
  }
  label {
    margin-bottom: 6px;
    font-size: 13px;
  }
  .field {
    height: 44px;
    border-radius: 10px;
  }
  .field input { font-size: 14px; }
  .field[style*="margin-bottom:18px"] { margin-bottom: 14px !important; }
  .row {
    margin: 14px 0 18px;
    font-size: 13px;
  }
  .chk input { width: 17px; height: 17px; }
  .link {
    font-size: 13px;
    white-space: nowrap;
  }
  .btn {
    height: 46px;
    font-size: 14.5px;
    border-radius: 10px;
  }
  .foot {
    margin-top: auto;
    padding-top: 16px;
    font-size: 11.5px;
    line-height: 1.6;
  }
  .foot small { font-size: 10.5px; }
}
</style>
</head>
<body>

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
<defs>
  <linearGradient id="sk-roof" x1="18%" y1="28%" x2="82%" y2="28%">
    <stop offset="0%" stop-color="#07533f"/>
    <stop offset="55%" stop-color="#19936f"/>
    <stop offset="100%" stop-color="#4be3ac"/>
  </linearGradient>
  <linearGradient id="sk-wall-r" x1="83%" y1="30%" x2="51%" y2="88%">
    <stop offset="0%" stop-color="#209c76"/>
    <stop offset="100%" stop-color="#064c39"/>
  </linearGradient>
  <linearGradient id="sk-wall-l" x1="0%" y1="0%" x2="0%" y2="100%">
    <stop offset="0%" stop-color="#095e47"/>
    <stop offset="100%" stop-color="#053d2e"/>
  </linearGradient>
  <linearGradient id="sk-back-ring" x1="0%" y1="100%" x2="100%" y2="0%">
    <stop offset="0%" stop-color="#064d3a"/>
    <stop offset="48%" stop-color="#138d6a"/>
    <stop offset="100%" stop-color="#5af0bb"/>
  </linearGradient>
  <linearGradient id="sk-arrow-main" x1="5%" y1="75%" x2="82%" y2="42%">
    <stop offset="0%" stop-color="#044232"/>
    <stop offset="32%" stop-color="#0e6b51"/>
    <stop offset="58%" stop-color="#6a8a30"/>
    <stop offset="82%" stop-color="#f6be37"/>
    <stop offset="100%" stop-color="#fdd65b"/>
  </linearGradient>
  <linearGradient id="sk-arrow-shade" x1="0%" y1="0%" x2="100%" y2="100%">
    <stop offset="0%" stop-color="#e89d1e"/>
    <stop offset="100%" stop-color="#c9740c"/>
  </linearGradient>
  <linearGradient id="sk-gold-tri" x1="0%" y1="0%" x2="100%" y2="100%">
    <stop offset="0%" stop-color="#f6b62e"/>
    <stop offset="100%" stop-color="#d47e10"/>
  </linearGradient>
  <mask id="sk-cut" maskUnits="userSpaceOnUse" x="-10" y="-10" width="120" height="120">
    <rect x="-10" y="-10" width="120" height="120" fill="#fff"/>
    <path d="M 11.8 50.8 C 3.5 67.5 17.5 83.8 42 79.5 C 51 77.8 58 72 62.5 66.5 L 74.8 63.2 L 78.0 43.0 L 58.5 46.2 L 63.2 50.6 C 56 56.5 51 60.5 46 63.5 C 35 69.5 27 72.5 22 72.5 C 12 72.5 6.5 68 9.2 64.5 C 10.2 60 11 55 11.8 50.8 Z" fill="#000" stroke="#000" stroke-width="5.2" stroke-linejoin="miter"/>
  </mask>

  <symbol id="logo" viewBox="0 0 100 100">
    <g mask="url(#sk-cut)">
      <path d="M 63 16.5 C 77 12.5 89 15.5 86 24.5 C 82 20.5 74 19.5 67.5 20.5 Z" fill="#064e3b"/>
      <path d="M 71 13.5 C 89 10.5 98 20.5 95.5 34 C 93.5 44 85 52 75 58 L 72 48 C 80.5 42 86.5 34.5 87.5 26 C 88.5 18.5 82 14.5 71 13.5 Z" fill="url(#sk-back-ring)"/>
      <path d="M 14 51.5 C 9.5 58 9.5 65.5 13 71 L 17.5 68 C 14.5 63.5 14 57.5 15.5 52.5 Z" fill="#064e3b"/>
    </g>
    <path d="M 50 11 L 81.5 28 L 50 45.5 L 18.5 28.5 Z M 28.0 28.1 L 49.4 16.2 L 58.5 21.1 L 37.1 33.0 Z M 41.5 35.4 L 62.9 23.5 L 72.1 28.4 L 50.6 40.3 Z" fill="url(#sk-roof)" fill-rule="evenodd"/>
    <g mask="url(#sk-cut)">
      <path d="M 16.5 41 L 21.8 43.8 L 21.8 66.2 L 28 69.5 L 28 70 L 16.5 70 Z" fill="url(#sk-wall-l)"/>
      <path d="M 43.2 52 L 48.6 48.5 L 48.6 70 L 43.2 70 Z" fill="url(#sk-wall-l)"/>
      <path d="M 51.4 47.4 L 83 30.4 L 83 70.5 L 51.4 88.5 Z" fill="url(#sk-wall-r)"/>
      <path d="M 36.2 81.2 L 48.6 74.8 L 48.6 88.5 Z" fill="url(#sk-gold-tri)"/>
    </g>
    <path d="M 16.5 30.2 L 24.5 34.5 L 18.5 40.2 L 10.5 35.9 Z" fill="#085843"/>
    <path d="M 10.5 35.9 L 18.5 40.2 C 18.5 44.8 10.5 44.8 10.5 35.9 Z" fill="#053d2e"/>
    <path d="M 24.5 34.5 L 32.5 38.8 L 26.5 44.5 L 18.5 40.2 Z" fill="#21a079"/>
    <path d="M 18.5 40.2 L 26.5 44.5 C 26.5 49.1 18.5 49.1 18.5 40.2 Z" fill="#147b5c"/>
    <path d="M 32.5 38.8 L 40.5 43.1 L 34.5 48.8 L 26.5 44.5 Z" fill="#0c6a51"/>
    <path d="M 26.5 44.5 L 34.5 48.8 C 34.5 53.4 26.5 53.4 26.5 44.5 Z" fill="#074c39"/>
    <path d="M 40.5 43.1 L 48.5 47.4 L 42.5 53.1 L 34.5 48.8 Z" fill="#5eeeb9"/>
    <path d="M 34.5 48.8 L 42.5 53.1 C 42.5 57.7 34.5 57.7 34.5 48.8 Z" fill="#2ec995"/>
    <path d="M 11.8 50.8 C 3.5 67.5 17.5 83.8 42 79.5 C 51 77.8 58 72 62.5 66.5 L 74.8 63.2 L 78.0 43.0 L 58.5 46.2 L 63.2 50.6 C 56 56.5 51 60.5 46 63.5 C 35 69.5 27 72.5 22 72.5 C 12 72.5 6.5 68 9.2 64.5 C 10.2 60 11 55 11.8 50.8 Z" fill="url(#sk-arrow-main)"/>
    <path d="M 11.8 50.8 C 3.5 67.5 17.5 83.8 42 79.5 C 31 80.5 16 78.5 9.5 70.5 C 6.2 66.5 7.5 58.5 11.8 50.8 Z" fill="#033124" opacity="0.35"/>
    <path d="M 56 61.5 L 78.0 43.0 L 74.8 63.2 L 69.8 58.6 Z" fill="url(#sk-arrow-shade)"/>
  </symbol>

  <symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></symbol>
  <symbol id="i-lock" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></symbol>
  <symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></symbol>
  <symbol id="i-eyeoff" viewBox="0 0 24 24"><path d="M3 3l18 18M10.6 6.1A10 10 0 0 1 12 6c6.5 0 10 6 10 6a17 17 0 0 1-3.2 3.9M6.6 6.7A17 17 0 0 0 2 12s3.5 7 10 7c1.6 0 3-.4 4.3-1M9.9 9.9a3 3 0 0 0 4.2 4.2"/></symbol>
  <symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></symbol>
  <symbol id="i-moon" viewBox="0 0 24 24"><path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10Z"/></symbol>
  <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
  <symbol id="i-x" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></symbol>
  <symbol id="i-box" viewBox="0 0 24 24"><path d="M21 8 12 3 3 8v8l9 5 9-5Z"/><path d="m3 8 9 5 9-5M12 13v8"/></symbol>
  <symbol id="i-trend" viewBox="0 0 24 24"><path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/></symbol>
  <symbol id="i-cart" viewBox="0 0 24 24"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.5 12h11L21 7H6"/></symbol>
  <symbol id="i-phone" viewBox="0 0 24 24"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/></symbol>
  <symbol id="i-chat" viewBox="0 0 24 24"><path d="M21 12a9 9 0 0 1-13.3 7.9L3 21l1.2-4.5A9 9 0 1 1 21 12Z"/></symbol>
  <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
  <symbol id="i-key" viewBox="0 0 24 24"><circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M16 7l3 3"/></symbol>
</defs>
</svg>

<div class="page">
  <section class="hero">
    <div class="hero-top">
      <div class="brand">
        <svg class="logo" viewBox="0 0 100 100" aria-hidden="true"><use href="#logo"/></svg>
        <div><b>STOKKU ERP</b><span class="tag">Warung Adhi Jaya</span></div>
      </div>
      <div class="m-actions">
        <div class="seg" role="group" aria-label="Tema">
          <button type="button" data-set-theme="light" aria-label="Tema terang"><svg class="ic"><use href="#i-sun"/></svg></button>
          <button type="button" data-set-theme="dark" aria-label="Tema gelap"><svg class="ic"><use href="#i-moon"/></svg></button>
        </div>
        <button type="button" class="help" data-help>Butuh Bantuan?</button>
      </div>
    </div>

    <div class="pill"><i></i>Sistem Manajemen Warung</div>
    <h1>Kelola Stok, Belanja Pasar, &amp; Keuntungan Warung Lebih Mudah.</h1>
    <p class="lead">Sistem ERP terpadu untuk efisiensi operasional, pencatatan stok rak, belanja pasar, dan pemantauan laba Warung Adhi Jaya.</p>

    <div class="art-wrap"><div class="art">
      <svg viewBox="0 0 540 400" role="img" aria-label="Ilustrasi toko STOKKU isometrik">
        <defs>
          <clipPath id="floor-clip"><path d="M270 168 L474 270 L270 372 L66 270 Z"/></clipPath>
          <pattern id="prod" width="44" height="16" patternUnits="userSpaceOnUse">
            <rect x="1" y="3" width="7" height="13" rx="1.2" fill="#ef4444"/>
            <rect x="10" y="6" width="7" height="10" rx="1.2" fill="#facc15"/>
            <rect x="19" y="2" width="7" height="14" rx="1.2" fill="#3b82f6"/>
            <rect x="28" y="5" width="7" height="11" rx="1.2" fill="#f97316"/>
            <rect x="37" y="3" width="6" height="13" rx="1.2" fill="#22c55e"/>
          </pattern>
          <g id="cr">
            <path d="M-24 18 L4 32 L32 18 L4 4 Z" fill="#0a2e25" opacity=".16"/>
            <path d="M0 -13.5 L27 0 L0 13.5 L-27 0 Z" fill="#5a3a1c"/>
            <path d="M-27 0 L0 13.5 V29.5 L-27 16 Z" fill="#b8793e"/>
            <path d="M0 13.5 L27 0 V16 L0 29.5 Z" fill="#8f5a2a"/>
            <path d="M-27 5.5 L0 19 M-27 11 L0 24.5" stroke="#7a4a20" stroke-width="1.4" opacity=".6"/>
            <path d="M0 19 L27 5.5 M0 24.5 L27 11" stroke="#613a18" stroke-width="1.4" opacity=".55"/>
          </g>
          <g id="bx">
            <path d="M-20 14 L4 26 L28 14 L4 2 Z" fill="#0a2e25" opacity=".15"/>
            <path d="M0 -12 L24 0 L0 12 L-24 0 Z" fill="#ecc88b"/>
            <path d="M-24 0 L0 12 V30 L-24 18 Z" fill="#cfa15d"/>
            <path d="M0 12 L24 0 V18 L0 30 Z" fill="#b5873f"/>
            <path d="M-12 6 L12 -6" stroke="#b5873f" stroke-width="2.6"/>
          </g>
        </defs>

        <ellipse cx="270" cy="368" rx="236" ry="30" fill="#000" opacity=".26"/>
        <path d="M270 158 L494 270 L270 382 L46 270 Z" fill="#eef4f2"/>
        <path d="M46 270 L270 382 V396 L46 284 Z" fill="#b8c7c3"/>
        <path d="M494 270 L270 382 V396 L494 284 Z" fill="#8ea29d"/>
        <path d="M270 168 L474 270 L270 372 L66 270 Z" fill="#e2ebe8"/>
        <g clip-path="url(#floor-clip)" stroke="#cfdcd8" stroke-width="1" opacity=".7">
          <path d="M117 244.5 L321 346.5 M168 219 L372 321 M219 193.5 L423 295.5"/>
          <path d="M117 295.5 L321 193.5 M168 321 L372 219 M219 346.5 L423 244.5"/>
        </g>

        <path d="M96 267 L110 274 L160 249 L146 242 Z" fill="#0a2e25" opacity=".15"/>
        <path d="M88 185 L138 160 L152 167 L102 192 Z" fill="#dce6e3"/>
        <path d="M88 185 L102 192 V270 L88 263 Z" fill="#a8b8b4"/>
        <g transform="matrix(1 -.5 0 1 102 192)">
          <rect width="50" height="78" fill="#d0ddd9"/>
          <rect x="3" y="4" width="44" height="15" fill="url(#prod)"/>
          <rect x="3" y="22" width="44" height="15" fill="url(#prod)"/>
          <rect x="3" y="40" width="44" height="15" fill="url(#prod)"/>
          <rect x="3" y="58" width="44" height="15" fill="url(#prod)"/>
          <rect y="19" width="50" height="2.8" fill="#95a7a2"/>
          <rect y="37" width="50" height="2.8" fill="#95a7a2"/>
          <rect y="55" width="50" height="2.8" fill="#95a7a2"/>
          <rect y="73" width="50" height="3.2" fill="#95a7a2"/>
        </g>

        <path d="M170 232 L274 284 L372 235 L268 183 Z" fill="#0a2e25" opacity=".15"/>
        <path d="M236 265 L260 277 L244 285 L220 273 Z" fill="#0f7a60"/>
        <path d="M236 267.5 L255 277 L244 282.5 L225 273 Z" fill="#179473"/>

        <g transform="matrix(1 .5 0 1 162 126)">
          <rect width="104" height="102" fill="#eef7f4"/>
          <rect x="6" y="10" width="92" height="22" rx="2.5" fill="#0f7a60"/>
          <text x="17" y="26.5" font-family="Inter,Arial,sans-serif" font-size="16.5" font-weight="800" fill="#fff">STOKKU</text>
          <rect x="0" y="37" width="17.3" height="17" fill="#fff"/><rect x="17.3" y="37" width="17.3" height="17" fill="#179473"/>
          <rect x="34.6" y="37" width="17.3" height="17" fill="#fff"/><rect x="51.9" y="37" width="17.3" height="17" fill="#179473"/>
          <rect x="69.2" y="37" width="17.4" height="17" fill="#fff"/><rect x="86.6" y="37" width="17.4" height="17" fill="#179473"/>
          <rect y="54" width="104" height="3.5" fill="#000" opacity=".14"/>
          <rect x="8" y="63" width="52" height="33" fill="#b8e3d6" stroke="#0f7a60" stroke-width="2"/>
          <rect x="12" y="72" width="44" height="2.8" rx="1" fill="#77b8a5" opacity=".75"/>
          <rect x="14" y="67" width="9" height="5" rx="1" fill="#f59e0b" opacity=".65"/>
          <rect x="26" y="66" width="10" height="6" rx="1" fill="#0f7a60" opacity=".55"/>
          <rect x="39" y="68" width="12" height="4" rx="1" fill="#ef4444" opacity=".55"/>
          <rect x="12" y="85" width="44" height="2.8" rx="1" fill="#77b8a5" opacity=".75"/>
          <rect x="16" y="80" width="12" height="5" rx="1" fill="#3b82f6" opacity=".5"/>
          <rect x="31" y="79" width="16" height="6" rx="1" fill="#10b981" opacity=".55"/>
          <rect x="67" y="61" width="29" height="41" fill="#cdece2" stroke="#0f7a60" stroke-width="2"/>
          <circle cx="73" cy="82" r="1.8" fill="#0f7a60"/>
        </g>

        <g transform="matrix(1 -.5 0 1 266 178)">
          <rect width="96" height="102" fill="#c7e3da"/>
          <rect x="0" y="29" width="16" height="16" fill="#fff"/><rect x="16" y="29" width="16" height="16" fill="#158668"/>
          <rect x="32" y="29" width="16" height="16" fill="#fff"/><rect x="48" y="29" width="16" height="16" fill="#158668"/>
          <rect x="64" y="29" width="16" height="16" fill="#fff"/><rect x="80" y="29" width="16" height="16" fill="#158668"/>
          <rect y="45" width="96" height="3.5" fill="#000" opacity=".15"/>
          <rect x="10" y="56" width="33" height="35" fill="#9fd1c1" stroke="#0c6a52" stroke-width="2"/>
          <rect x="14" y="68" width="25" height="3" rx="1" fill="#639e8c" opacity=".65"/>
          <rect x="14" y="80" width="25" height="3" rx="1" fill="#639e8c" opacity=".65"/>
          <rect x="53" y="56" width="33" height="35" fill="#9fd1c1" stroke="#0c6a52" stroke-width="2"/>
          <rect x="57" y="68" width="25" height="3" rx="1" fill="#639e8c" opacity=".65"/>
          <rect x="57" y="80" width="25" height="3" rx="1" fill="#639e8c" opacity=".65"/>
        </g>

        <path d="M156 123 L260 71 L368 125 L266 178 Z" fill="#12896b"/>
        <path d="M156 123 L266 178 V190 L156 135 Z" fill="#0b5f4a"/>
        <path d="M368 125 L266 178 V190 L368 137 Z" fill="#084d3c"/>
        <path d="M238 121 L262 109 L286 121 L262 133 Z" fill="#c9dfd8"/>
        <path d="M246 121 L262 113 L278 121 L262 129 Z" fill="#7fa89c"/>

        <ellipse cx="282" cy="288" rx="9" ry="4.5" fill="#0a2e25" opacity=".15"/>
        <g transform="translate(279 278)">
          <path d="M-7 -2 L0 1.5 L7 -2 L5.5 8 L0 11 L-5.5 8 Z" fill="#c27442"/>
          <path d="M-7 -2 L0 1.5 L7 -2 L0 -5.5 Z" fill="#7c4724"/>
          <ellipse cx="-3" cy="-7.5" rx="4" ry="6.5" transform="rotate(-24 -3 -7.5)" fill="#16a34a"/>
          <ellipse cx="3.5" cy="-7.5" rx="4" ry="6.5" transform="rotate(24 3.5 -7.5)" fill="#22c55e"/>
          <ellipse cx="0" cy="-10" rx="3.5" ry="7" fill="#4ade80"/>
        </g>

        <g transform="translate(152 272)">
          <use href="#cr"/>
          <circle cx="-10" cy="-2" r="5.8" fill="#ef4444"/>
          <circle cx="3" cy="-6" r="5.8" fill="#dc2626"/>
          <circle cx="11" cy="0" r="5.8" fill="#ef4444"/>
          <circle cx="-2" cy="3" r="5.8" fill="#f87171"/>
          <path d="M-10 -7.5 L-10 -9 M3 -11.5 L3 -13 M11 -5.5 L11 -7 M-2 -2.5 L-2 -4" stroke="#16a34a" stroke-width="1.8" stroke-linecap="round"/>
        </g>
        <g transform="translate(188 290)">
          <use href="#cr"/>
          <circle cx="-10" cy="-3" r="3.4" fill="#f97316"/>
          <circle cx="-3" cy="-6" r="3.4" fill="#fb923c"/>
          <circle cx="5" cy="-2" r="3.4" fill="#f97316"/>
          <circle cx="11" cy="-6" r="3.4" fill="#ea580c"/>
          <circle cx="0" cy="2" r="3.4" fill="#fb923c"/>
          <path d="M-10 -6 L-12 -11 M-3 -9 L-3 -14 M5 -5 L8 -10 M11 -9 L14 -13" stroke="#22c55e" stroke-width="2.2" stroke-linecap="round"/>
        </g>
        <g transform="translate(224 308)">
          <use href="#cr"/>
          <circle cx="-7" cy="-2" r="7.8" fill="#22c55e"/>
          <circle cx="8" cy="-3" r="7.8" fill="#16a34a"/>
          <circle cx="0" cy="3" r="7" fill="#4ade80"/>
        </g>

        <g transform="translate(336 286)"><use href="#bx"/></g>
        <g transform="translate(304 302)"><use href="#bx"/></g>
        <g transform="translate(320 274)"><use href="#bx"/></g>

        <ellipse cx="412" cy="288" rx="40" ry="13" fill="#0a2e25" opacity=".15"/>
        <ellipse cx="414" cy="188" rx="18" ry="6.5" fill="#0a2e25" opacity=".10"/>

        <g transform="matrix(1 -.5 0 1 394 102)">
          <rect width="42" height="76" rx="7" fill="#12332c" stroke="#0a1714" stroke-width="2"/>
          <rect x="3" y="3" width="36" height="70" rx="5" fill="#eef8f4"/>
          <path d="M7 25 C13 15 18 32 25 21 S31 17 35 21" fill="none" stroke="#149e7b" stroke-width="2.2" stroke-linecap="round"/>
          <rect x="7" y="37" width="28" height="6" rx="2" fill="#d7e6e1"/><circle cx="10.5" cy="40" r="1.9" fill="#ef4444"/>
          <rect x="7" y="47" width="28" height="6" rx="2" fill="#d7e6e1"/><circle cx="10.5" cy="50" r="1.9" fill="#f59e0b"/>
          <rect x="7" y="57" width="22" height="6" rx="2" fill="#d7e6e1"/><circle cx="10.5" cy="60" r="1.9" fill="#149e7b"/>
        </g>

        <g transform="matrix(1 -.5 0 1 364 208)">
          <rect width="94" height="94" rx="7" fill="#17302b" stroke="#0a1714" stroke-width="2"/>
          <rect x="4" y="4" width="86" height="86" rx="4" fill="#f3faf8"/>
          <rect x="4" y="4" width="86" height="9" fill="#fff"/>
          <rect x="4" y="13" width="15" height="77" fill="#e4eeeb"/>
          <rect x="8" y="19" width="7" height="2.6" rx="1.3" fill="#9bb5ad"/>
          <rect x="8" y="26" width="7" height="2.6" rx="1.3" fill="#9bb5ad"/>
          <rect x="8" y="33" width="7" height="2.6" rx="1.3" fill="#9bb5ad"/>
          <rect x="24" y="18" width="26" height="4" rx="2" fill="#cfe1db"/>
          <path d="M24 48 C34 34 42 54 54 41 S70 30 84 38" fill="none" stroke="#149e7b" stroke-width="2.2" stroke-linecap="round"/>
          <rect x="28" y="66" width="8.5" height="17" rx="1.5" fill="#149e7b"/>
          <rect x="41" y="59" width="8.5" height="24" rx="1.5" fill="#f59e0b"/>
          <rect x="54" y="63" width="8.5" height="20" rx="1.5" fill="#149e7b"/>
          <rect x="67" y="53" width="8.5" height="30" rx="1.5" fill="#f59e0b"/>
        </g>

        <g transform="translate(230 34)">
          <rect width="44" height="32" rx="9" fill="#2cd499"/>
          <path d="M12 32 L8 41 L21 32 Z" fill="#2cd499"/>
          <path d="M11 17 q5 -7 10.5 0 t10.5 0" fill="none" stroke="#fff" stroke-width="2.8" stroke-linecap="round"/>
        </g>
        <circle cx="198" cy="56" r="3.2" fill="#6ee7b7"/>
        <circle cx="308" cy="30" r="3" fill="#6ee7b7"/>
      </svg>

      <div class="chip c1"><svg class="ic"><use href="#i-box"/></svg>Manajemen Stok Rak</div>
      <div class="chip c2"><svg class="ic"><use href="#i-trend"/></svg>Analisis Margin &amp; Laba</div>
      <div class="chip c3"><svg class="ic"><use href="#i-cart"/></svg>Belanja Pasar Terencana</div>
      <div class="chip c4"><svg class="ic"><use href="#i-phone"/></svg>Rekap Laporan WhatsApp</div>
    </div></div>

    <p class="hero-foot">Dipercaya oleh Owner &amp; Karyawan Warung Adhi Jaya • 100% Real-time &amp; Aman</p>
  </section>

  <section class="panel">
    <div class="topbar">
      <div class="seg" role="group" aria-label="Tema">
        <button type="button" data-set-theme="light" aria-label="Tema terang"><svg class="ic"><use href="#i-sun"/></svg></button>
        <button type="button" data-set-theme="dark" aria-label="Tema gelap"><svg class="ic"><use href="#i-moon"/></svg></button>
      </div>
      <button type="button" class="help" data-help>Butuh Bantuan?</button>
    </div>

    <main>
      <div class="card">
        <svg class="form-logo" viewBox="0 0 100 100" aria-hidden="true"><use href="#logo"/></svg>
        <h2>Selamat Datang</h2>
        <p class="sub">Silakan masuk untuk mengelola stok rak, mencatat belanja pasar, dan melihat keuntungan warung hari ini.</p>

        <form id="f" method="POST" action="{{ route('login') }}" novalidate>
          @csrf
          <label for="em">Alamat Email Akun</label>
          <div class="field" style="margin-bottom:18px">
            <svg class="ic"><use href="#i-mail"/></svg>
            <input id="em" type="email" name="email" value="{{ old('email') }}" placeholder="owner@@stokku.com" autocomplete="username" autofocus>
          </div>

          <label for="pw">Kata Sandi</label>
          <div class="field">
            <svg class="ic"><use href="#i-lock"/></svg>
            <input id="pw" type="password" name="password" placeholder="••••••••••••" autocomplete="current-password">
            <button type="button" class="eye" id="eye" aria-label="Tampilkan kata sandi"><svg class="ic"><use href="#i-eye"/></svg></button>
          </div>

          @if(session('status'))<p class="err" style="color:var(--link)" role="status">{{ session('status') }}</p>@endif
          @if(session('warning'))<p class="err" style="color:var(--err)" role="status">{{ session('warning') }}</p>@endif
          <p class="err" id="err" role="alert">@if($errors->any()){{ $errors->first() }}@endif</p>

          <div class="row">
            <label class="chk"><input type="checkbox" name="remember" checked> Ingat saya di perangkat ini</label>
            <button type="button" class="link" data-help>Lupa Kata Sandi?</button>
          </div>

          <button class="btn" id="go" type="submit">
            Masuk ke Aplikasi Warung
            <svg class="ic"><use href="#i-arrow"/></svg>
            <span class="spin"></span>
          </button>
        </form>

        <div class="foot">
          Mengalami kendala? Hubungi Administrator Warung<br>
          <small>© 2026 STOKKU ERP • Warung Adhi Jaya. Hak Cipta Dilindungi.</small>
        </div>
      </div>
    </main>
  </section>
</div>

<div class="overlay" id="ov" hidden>
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="mt">
    <header>
      <h3 id="mt">Butuh Bantuan?</h3>
      <button type="button" class="x" id="mx" aria-label="Tutup"><svg class="ic"><use href="#i-x"/></svg></button>
    </header>
    <p>Pilih jalur yang paling sesuai dengan kendalamu.
      Hubungi nomor administrator secara manual melalui WhatsApp sesuai jam layanan.
    </p>
    <div class="item">
      <svg class="ic"><use href="#i-key"/></svg>
      <div><b>Lupa kata sandi</b><span>Minta Owner atau Administrator Warung mengatur ulang kata sandi akunmu.</span></div>
    </div>
    <div class="item">
      <svg class="ic"><use href="#i-chat"/></svg>
      <div><b>Chat Administrator</b><span>WhatsApp +62-867-2233-4095</span></div>
    </div>
    <div class="item">
      <svg class="ic"><use href="#i-clock"/></svg>
      <div><b>Jam layanan</b><span>Setiap hari, 08.00–21.00 WIB</span></div>
    </div>
    <button type="button" class="btn" id="wa">
      Oke
    </button>
  </div>
</div>

<div class="toast" id="toast" role="status"></div>

<script>
(function(){
  var root = document.documentElement;
  var $ = function(s){ return document.querySelector(s); };

  function setTheme(t, save){
    var isDark = t === 'dark';
    root.classList.toggle('dark', isDark);
    var meta = document.getElementById('theme-color-meta');
    if(meta) meta.setAttribute('content', isDark ? '#0c4034' : '#0f6e57');
    root.style.backgroundColor = isDark ? '#0b0d0e' : '#f4f8f8';
    document.querySelectorAll('[data-set-theme]').forEach(function(b){
      b.setAttribute('aria-pressed', String(b.dataset.setTheme === t));
    });
    if(save){
      try{ localStorage.setItem('stokku_theme', t); }catch(e){}
    }
  }
  var saved = null;
  try{ saved = localStorage.getItem('stokku_theme'); }catch(e){}
  setTheme(saved === 'dark' ? 'dark' : 'light', false);
  document.querySelectorAll('[data-set-theme]').forEach(function(b){
    b.addEventListener('click', function(){ setTheme(b.dataset.setTheme, true); });
  });

  var pw = $('#pw'), eye = $('#eye');
  eye.addEventListener('click', function(){
    var show = pw.type === 'password';
    pw.type = show ? 'text' : 'password';
    eye.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    eye.firstChild.firstElementChild.setAttribute('href', show ? '#i-eyeoff' : '#i-eye');
  });

  var tt;
  function toast(m){
    var t = $('#toast');
    t.textContent = m;
    t.classList.add('on');
    clearTimeout(tt);
    tt = setTimeout(function(){ t.classList.remove('on'); }, 3200);
  }

  $('#f').addEventListener('submit', function(e){
    var em = $('#em'), err = $('#err'), btn = $('#go');
    err.textContent = '';
    if(!/^\S+@\S+\.\S+$/.test(em.value.trim())){
      err.textContent = 'Masukkan alamat email yang valid, misalnya owner@@stokku.com.';
      em.focus();
      e.preventDefault();
      return;
    }
    if(!pw.value){
      err.textContent = 'Kata sandi belum diisi.';
      pw.focus();
      e.preventDefault();
      return;
    }
    btn.classList.add('loading');
    btn.disabled = true;
  });
  window.addEventListener('pageshow', function(ev){
    if(ev.persisted){ var bt = $('#go'); bt.classList.remove('loading'); bt.disabled = false; }
  });

  var ov = $('#ov'), last = null;
  function openModal(){
    last = document.activeElement;
    ov.hidden = false;
    $('#mx').focus();
  }
  function closeModal(){
    ov.hidden = true;
    if(last) last.focus();
  }
  document.querySelectorAll('[data-help]').forEach(function(b){ b.addEventListener('click', openModal); });
  $('#mx').addEventListener('click', closeModal);
  ov.addEventListener('click', function(e){ if(e.target === ov) closeModal(); });
  $('#wa').addEventListener('click', function(e){
    e.preventDefault();
    closeModal();
  });
  document.addEventListener('keydown', function(e){
    if(ov.hidden) return;
    if(e.key === 'Escape') closeModal();
    if(e.key === 'Tab'){
      var f = ov.querySelectorAll('button,a[href]');
      var a = f[0], z = f[f.length - 1];
      if(e.shiftKey && document.activeElement === a){
        e.preventDefault();
        z.focus();
      } else if(!e.shiftKey && document.activeElement === z){
        e.preventDefault();
        a.focus();
      }
    }
  });
})();
</script>
</body>
</html>