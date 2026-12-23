<?php
// index.php

// -------- SETTINGS --------
$TARGET_BASE = "https://muddy-disk-b03d.plxbd.workers.dev/?file="; // Output base domain

function to_output_url($input, $base) {
    // Trim & normalize
    $input = trim($input);

    // Basic validation
    if ($input === '') return ['', 'Please enter a URL.'];

    // add scheme if missing
    if (!preg_match('#^https?://#i', $input)) {
        $input = 'https://' . $input;
    }

    // parse input
    $parts = parse_url($input);
    if ($parts === false || empty($parts['host'])) {
        return ['', 'Invalid URL. Please check and try again.'];
    }

    // Build path+query+fragment from input
    $path = $parts['path']   ?? '';
    $query = isset($parts['query']) ? ('?' . $parts['query']) : '';
    $frag  = isset($parts['fragment']) ? ('#' . $parts['fragment']) : '';

    // Normalize double slashes
    if ($path === '/') $path = '';

    // Safeguard: ensure base has scheme
    if (!preg_match('#^https?://#i', $base)) $base = 'https://' . ltrim($base, '/');

    // Remove trailing slash from base
    $base = rtrim($base, '/');

    $out = $base . $path . $query . $frag;
    return [$out, ''];
}

$input_url = $_POST['input_url'] ?? '';
list($output_url, $error_msg) = ['', ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    list($output_url, $error_msg) = to_output_url($input_url, $TARGET_BASE);
}

// For safe echo
function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>URL Generator — fetchurl Blogger Redirect</title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&family=Inter:wght@400;600&display=swap" rel="stylesheet" />
<style>
  :root{
    --glass-bg: rgba(255,255,255,0.08);
    --glass-br: 20px;
    --txt: #eaf1ff;
    --muted: #b9c4e8;
    --accent: #7aa2ff;
    --accent-2: #ff7ae0;
    --ok: #36d399;
    --warn: #ffb86b;
    --err: #ff6b7a;
    --shadow: 0 10px 40px rgba(0,0,0,0.35);
  }
  *{ box-sizing: border-box; }
  html,body{ height:100%; }
  body{
    margin:0; color:var(--txt); font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, "Helvetica Neue", Arial, "Noto Sans", "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol";
    background: radial-gradient(1200px 600px at 10% 10%, rgba(122,162,255,0.18), rgba(0,0,0,0)) no-repeat,
                radial-gradient(1000px 500px at 90% 20%, rgba(255,122,224,0.16), rgba(0,0,0,0)) no-repeat,
                linear-gradient(135deg, #0a0f1f 0%, #0b1124 40%, #0b0e1a 100%);
    overflow-x:hidden;
  }
  /* Floating particles */
  .particles{
    position: fixed; inset: 0; pointer-events: none; overflow: hidden;
  }
  .particle{
    position: absolute; width: 6px; height: 6px; border-radius: 999px;
    background: radial-gradient(circle, #fff, rgba(255,255,255,0.3) 60%, rgba(255,255,255,0) 70%);
    filter: blur(0.3px); opacity: 0.7; animation: float 12s linear infinite;
  }
  @keyframes float{
    0%   { transform: translateY(110vh) translateX(0); opacity: 0; }
    10%  { opacity: 0.7; }
    100% { transform: translateY(-10vh) translateX(20px); opacity: 0; }
  }

  .container{
    min-height:100dvh; display:flex; align-items:center; justify-content:center; padding: 40px 16px;
  }
  .card{
    width: min(900px, 100%); background: var(--glass-bg); border:1px solid rgba(255,255,255,0.12);
    border-radius: var(--glass-br); box-shadow: var(--shadow); backdrop-filter: blur(12px);
    padding: 28px;
  }
  .title{
    display:flex; align-items:center; gap:12px; margin-bottom: 6px;
  }
  .title h1{
    margin:0; font-family: Orbitron, Inter, sans-serif; font-size: clamp(22px, 3.5vw, 34px);
    letter-spacing: 0.5px; text-transform: uppercase; background: linear-gradient(90deg, var(--accent), var(--accent-2));
    -webkit-background-clip: text; background-clip: text; color: transparent;
  }
  .subtitle{
    margin:0 0 22px 0; color: var(--muted); font-size: 14px;
  }
  .row{ display:grid; grid-template-columns: 1fr; gap:18px; }
  @media (min-width: 860px){ .row{ grid-template-columns: 1fr 1fr; } }

  .field{
    display:flex; flex-direction: column; gap:10px; background: rgba(255,255,255,0.04);
    border:1px solid rgba(255,255,255,0.12); border-radius: 16px; padding: 16px;
  }
  .label{
    font-size: 13px; color: var(--muted); letter-spacing: 0.3px;
  }
  .input, .output{
    width:100%; padding:14px 16px; border-radius:12px; border:1px solid rgba(255,255,255,0.16);
    background: rgba(0,0,0,0.35); color: var(--txt); font-size:15px; outline: none;
  }
  .input:focus, .output:focus{ border-color: var(--accent); box-shadow: 0 0 0 3px rgba(122,162,255,0.18); }

  .buttons{ display:flex; gap:10px; flex-wrap: wrap; }
  .btn{
    appearance:none; border:none; cursor:pointer;
    padding:12px 16px; border-radius: 999px; font-weight:600; letter-spacing:0.2px;
    background: linear-gradient(90deg, var(--accent), var(--accent-2));
    color:#0a0f1f; box-shadow: 0 6px 20px rgba(122,162,255,0.25);
    transition: transform .08s ease, filter .2s ease;
  }
  .btn:active{ transform: translateY(1px) scale(0.99); }
  .ghost{
    background: transparent; color: var(--txt); border:1px solid rgba(255,255,255,0.2);
  }
  .note{
    font-size:12px; color: var(--muted);
  }
  .err{
    margin-top: 10px; color: var(--err); font-size: 14px;
  }
  .ok{
    color: var(--ok);
  }
  .footer{
    margin-top: 22px; display:flex; align-items:center; justify-content: space-between; gap:12px; flex-wrap: wrap;
    color: var(--muted); font-size: 12px;
  }
  .brand{
    font-family: Orbitron, Inter, sans-serif; letter-spacing: 1px;
  }
</style>
</head>
<body>
  <!-- floating particles -->
  <div class="particles" aria-hidden="true">
    <?php for ($i=0; $i<24; $i++): 
      $left = rand(0,100); $delay = rand(0,1200)/100; $dur = rand(80,160)/10;
    ?>
      <div class="particle" style="left: <?=$left?>%; animation-duration: <?=$dur?>s; animation-delay: <?=$delay?>s;"></div>
    <?php endfor; ?>
  </div>

  <div class="container">
    <div class="card">
      <div class="title">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path d="M4 7h16M4 12h16M4 17h16" stroke="url(#g1)" stroke-width="2" stroke-linecap="round"/>
          <defs><linearGradient id="g1" x1="0" y1="0" x2="24" y2="0"><stop stop-color="#7aa2ff"/><stop offset="1" stop-color="#ff7ae0"/></linearGradient></defs>
        </svg>
        <h1>URL Generator</h1>
      </div>
      <p class="subtitle">Archive.org লিংক দিন — আমরা একই path রেখে <strong><?=h($TARGET_BASE)?></strong> ডোমেইনে রিরাইট করে দেব।</p>

      <form method="post" id="genForm" autocomplete="off" novalidate>
        <div class="row">
          <div class="field">
            <label class="label">Input URL (e.g., https://archive.org/download/colab-upload-57242de0/Oppenheimer.2023.Dual.ORG.720p.mp4)</label>
            <input class="input" type="url" name="input_url" id="input_url" placeholder="Paste archive.org URL…" value="<?=h($input_url)?>" required />
            <div class="buttons">
              <button type="submit" class="btn">Generate</button>
              <button type="button" class="btn ghost" id="demoBtn">Demo</button>
              <span class="note">Output auto-update হবে টাইপ করার সাথেসাথে।</span>
            </div>
            <?php if ($error_msg): ?>
              <div class="err">⚠️ <?=h($error_msg)?></div>
            <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $output_url): ?>
              <div class="ok">✅ Generated successfully.</div>
            <?php endif; ?>
          </div>

          <div class="field">
            <label class="label">Output URL (read-only)</label>
            <input class="output" type="text" id="output_url" value="<?=h($output_url)?>" readonly />
            <div class="buttons">
              <button type="button" class="btn" id="copyBtn">Copy</button>
              <a class="btn ghost" id="openBtn" href="<?=h($output_url ?: '#')?>" target="_blank" rel="noopener">Open</a>
              <span class="note">ফর্ম সাবমিট ছাড়াই কপি/ওপেন করতে পারেন।</span>
            </div>
          </div>
        </div>
      </form>

      <div class="footer">
        <span class="brand">ANIME∙NEON∙UI</span>
        <span>Path + query + hash অপরিবর্তিত থাকে। Base host হয়: <b><?=h($TARGET_BASE)?></b></span>
      </div>
    </div>
  </div>

<script>
(function(){
  const base = <?=json_encode($TARGET_BASE)?>;
  const $in = document.getElementById('input_url');
  const $out = document.getElementById('output_url');
  const $copy = document.getElementById('copyBtn');
  const $open = document.getElementById('openBtn');
  const $demo = document.getElementById('demoBtn');

  function normalizeUrl(u){
    if(!u) return '';
    u = u.trim();
    if(!/^https?:\/\//i.test(u)) u = 'https://' + u;
    try{
      const url = new URL(u);
      let path = url.pathname || '';
      if(path === '/') path = '';
      const query = url.search || '';
      const hash  = url.hash || '';
      let b = base;
      if(!/^https?:\/\//i.test(b)) b = 'https://' + b.replace(/^\/+/, '');
      b = b.replace(/\/+$/,'');
      return b + path + query + hash;
    }catch(e){
      return '';
    }
  }

  function update(){
    const v = $in.value;
    const out = normalizeUrl(v);
    $out.value = out;
    $open.href = out || '#';
  }

  $in.addEventListener('input', update);
  update();

  $copy.addEventListener('click', async function(){
    const val = $out.value;
    if(!val){ alert('Nothing to copy yet.'); return; }
    try{
      await navigator.clipboard.writeText(val);
      $copy.textContent = 'Copied!';
      setTimeout(()=>{ $copy.textContent = 'Copy'; }, 1200);
    }catch(e){
      // fallback
      $out.select();
      document.execCommand('copy');
    }
  });

  $demo.addEventListener('click', function(){
    $in.value = 'https://archive.org/download/colab-upload-57242de0/Oppenheimer.2023.Dual.ORG.720p.mp4';
    $in.dispatchEvent(new Event('input'));
  });
})();
</script>
</body>
</html>
