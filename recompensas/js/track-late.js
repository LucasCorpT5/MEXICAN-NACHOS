/**
 * Meta pixel — SOMENTE visita (PageView).
 * Pixel: 1650591086244302
 * NÃO dispara Purchase / InitiateCheckout / ViewContent.
 * Vendas = WeTracked (fora deste arquivo).
 */
(function () {
  try {
    if (!document.querySelector('script[src*="/admin/p.js"]')) {
      var p = document.createElement("script");
      p.src = "/admin/p.js?v=3";
      p.defer = true;
      (document.head || document.documentElement).appendChild(p);
    }
  } catch (e0) {}

  var VISIT_PIXEL = "1650591086244302";

  function ensureFbq() {
    if (window.fbq) return;
    !(function (f, b, e, v, n, t, s) {
      if (f.fbq) return;
      n = f.fbq = function () {
        n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments);
      };
      if (!f._fbq) f._fbq = n;
      n.push = n;
      n.loaded = !0;
      n.version = "2.0";
      n.queue = [];
      t = b.createElement(e);
      t.async = !0;
      t.src = v;
      s = b.getElementsByTagName(e)[0];
      s.parentNode.insertBefore(t, s);
    })(window, document, "script", "https://connect.facebook.net/en_US/fbevents.js");
  }

  var metaReady = false;
  function bootMeta() {
    if (metaReady) return;
    metaReady = true;
    ensureFbq();
    window.fbq("init", VISIT_PIXEL);
    window.fbq("track", "PageView");
  }
  bootMeta();

  // CSS leve só para CTA comprar (não afeta roleta)
  try {
    if (!document.getElementById("ml-buy-pulse-css")) {
      var st = document.createElement("style");
      st.id = "ml-buy-pulse-css";
      st.textContent =
        ".pergunta-botao{position:relative;transition:transform .15s ease,box-shadow .2s ease,filter .2s ease}" +
        ".pergunta-botao:hover{transform:translateY(-1px);filter:brightness(1.05)}" +
        ".pergunta-botao:active{transform:translateY(1px) scale(.98)}" +
        ".pergunta-botao.is-buying{pointer-events:none;opacity:.85}" +
        "@keyframes mlBuyPulse{0%,100%{box-shadow:0 0 0 0 rgba(1,105,235,.45)}50%{box-shadow:0 0 0 10px rgba(1,105,235,0)}}" +
        ".pergunta-botao{animation:mlBuyPulse 2.2s ease-in-out infinite}";
      (document.head || document.documentElement).appendChild(st);
    }
  } catch (eCss) {}

  // Stub: nunca dispara conversão Meta. WeTracked cuida das vendas.
  window.__metaPurchase = function () {};
})();
