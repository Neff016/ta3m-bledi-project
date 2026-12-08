<?php // Critical CSS of the seed-growing loader: inlined so it shows before any stylesheet has loaded ?>
<style>
  #taam-loader{position:fixed;inset:0;z-index:3000;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1rem;background:#f3f7f4;transition:opacity .45s ease,visibility .45s}
  html[data-theme="dark"] #taam-loader{background:#0f1713}
  #taam-loader.is-done{opacity:0;visibility:hidden;pointer-events:none}
  html.no-js #taam-loader{display:none}
</style>
<noscript><style>#taam-loader{display:none!important}</style></noscript>
