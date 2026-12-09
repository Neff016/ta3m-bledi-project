<?php // Seed → sprout → plant loading animation (styles in assets/css/features.css, hidden by taam-app.js) ?>
<div id="taam-loader" role="status" aria-live="polite">
  <svg class="seed-grow" viewBox="0 0 120 120" width="120" height="120" aria-hidden="true">
    <ellipse class="sg-ground" cx="60" cy="104" rx="38" ry="6"/>
    <path class="sg-stem" d="M60 104 C60 84 60 72 60 52" fill="none" stroke-width="5" stroke-linecap="round"/>
    <path class="sg-leaf sg-leaf-l" d="M60 70 C44 70 32 60 30 46 C46 46 58 54 60 70Z"/>
    <path class="sg-leaf sg-leaf-r" d="M60 58 C76 58 88 48 90 34 C74 34 62 42 60 58Z"/>
    <path class="sg-leaf sg-leaf-top" d="M60 52 C52 42 52 30 60 20 C68 30 68 42 60 52Z"/>
    <ellipse class="sg-seed" cx="60" cy="100" rx="7" ry="5"/>
  </svg>
  <div class="sg-text" data-i18n="loader.text">Les graines poussent…</div>
</div>
<script>try{document.documentElement.classList.remove('no-js')}catch(e){}</script>
