/*
 * BRIX cookie consent.
 *
 * Shared by the main site and the /brix-scale/ pages. Two categories:
 *   - Essential: always on (sign-in session, chat security token, this choice itself).
 *   - Marketing: analytics and ad tags. Off until the visitor accepts.
 *
 * Load it in <head> with `async`. Optional attributes on the <script> tag:
 *   data-gtm="GTM-XXXX"   Google Tag Manager container, loaded only after marketing consent.
 *   data-theme="light"    Light badge (default is dark).
 *   data-privacy="/url"   Link shown in the badge text.
 *
 * Marketing code that is not GTM goes in <template data-consent="marketing">…</template>;
 * its contents (scripts included) are added to the page once marketing is accepted.
 *
 * Any element with [data-cookie-settings] reopens the preferences.
 * Google Consent Mode v2 signals are sent either way, so GTM tags see the choice.
 */
(function () {
  "use strict";

  var COOKIE = "brix_consent";
  var VERSION = "1";
  var MAX_AGE = 180 * 24 * 60 * 60; // ask again after six months
  var me = document.currentScript;
  var opts = {
    gtm: me && me.getAttribute("data-gtm"),
    theme: (me && me.getAttribute("data-theme")) || "dark",
    privacy: me && me.getAttribute("data-privacy"),
  };

  // ---- Consent Mode defaults (before any Google tag can load) ----------------
  window.dataLayer = window.dataLayer || [];
  function gtag() { window.dataLayer.push(arguments); }
  if (typeof window.gtag !== "function") window.gtag = gtag;

  function signals(marketing) {
    var v = marketing ? "granted" : "denied";
    return { ad_storage: v, ad_user_data: v, ad_personalization: v, analytics_storage: v };
  }
  gtag("consent", "default", signals(false));

  // ---- Stored choice -----------------------------------------------------------
  function read() {
    var m = document.cookie.match(new RegExp("(?:^|; )" + COOKIE + "=([^;]*)"));
    if (!m) return null;
    var parts = decodeURIComponent(m[1]).split(".");
    if (parts[0] !== "v" + VERSION) return null;
    return { marketing: parts[1] === "m1" };
  }

  function write(choice) {
    var value = "v" + VERSION + "." + (choice.marketing ? "m1" : "m0");
    var secure = location.protocol === "https:" ? "; Secure" : "";
    document.cookie = COOKIE + "=" + value + "; Max-Age=" + MAX_AGE + "; Path=/; SameSite=Lax" + secure;
  }

  // Cookies set by Google/Meta tags; removed when marketing is turned off.
  function clearMarketingCookies() {
    var names = document.cookie.split("; ").map(function (c) { return c.split("=")[0]; });
    var host = location.hostname;
    var domains = ["", host, "." + host, "." + host.split(".").slice(-2).join(".")];
    names.forEach(function (name) {
      if (!/^(_ga|_gid|_gat|_gcl|_fbp|_fbc|_uet|_clck|_clsk|_hj)/.test(name)) return;
      domains.forEach(function (d) {
        document.cookie = name + "=; Max-Age=0; Path=/" + (d ? "; Domain=" + d : "");
      });
    });
  }

  // ---- Marketing loaders ----------------------------------------------------------
  var loaded = false;

  function loadMarketing() {
    if (loaded) return;
    loaded = true;
    if (opts.gtm) {
      window.dataLayer.push({ "gtm.start": new Date().getTime(), event: "gtm.js" });
      var s = document.createElement("script");
      s.async = true;
      s.src = "https://www.googletagmanager.com/gtm.js?id=" + encodeURIComponent(opts.gtm);
      document.head.appendChild(s);
    }
    whenReady(function () {
      document.querySelectorAll('template[data-consent="marketing"]').forEach(function (tpl) {
        var frag = tpl.content.cloneNode(true);
        // Scripts cloned from a <template> never run; recreate them so they do.
        frag.querySelectorAll("script").forEach(function (old) {
          var s = document.createElement("script");
          for (var i = 0; i < old.attributes.length; i++) s.setAttribute(old.attributes[i].name, old.attributes[i].value);
          s.text = old.text;
          old.replaceWith(s);
        });
        tpl.replaceWith(frag);
      });
    });
  }

  function apply(choice, isNew) {
    gtag("consent", "update", signals(choice.marketing));
    if (isNew) window.dataLayer.push({ event: "brix_consent_update", marketing_consent: choice.marketing });
    if (choice.marketing) {
      loadMarketing();
    } else if (loaded) {
      // Tags already running can't be unloaded: clear their cookies and reload without them.
      clearMarketingCookies();
      location.reload();
    } else {
      clearMarketingCookies();
    }
  }

  function save(choice) {
    write(choice);
    apply(choice, true);
    closeAll();
  }

  // ---- UI ------------------------------------------------------------------------
  var CSS = [
    ".bcc{--bcc-bg:#2b2c30;--bcc-fg:#fafafa;--bcc-muted:rgba(250,250,250,.68);--bcc-line:rgba(255,255,255,.12);--bcc-btn:#fff;--bcc-btn-fg:#16120f;--bcc-ghost:rgba(255,255,255,.08);--bcc-on:#22c55e;--bcc-off:rgba(255,255,255,.22);",
    "font:14px/1.5 Inter,'Plus Jakarta Sans',system-ui,-apple-system,'Segoe UI',sans-serif;color:var(--bcc-fg);-webkit-font-smoothing:antialiased}",
    ".bcc--light{--bcc-bg:#fff;--bcc-fg:#16120f;--bcc-muted:#6b645e;--bcc-line:#ece6df;--bcc-btn:#ff5a1f;--bcc-btn-fg:#fff;--bcc-ghost:#f1ece6;--bcc-on:#ff5a1f;--bcc-off:#d9d2ca}",
    ".bcc *{box-sizing:border-box}",
    ".bcc-badge{position:fixed;left:16px;bottom:16px;z-index:2147483000;width:min(360px,calc(100vw - 32px));padding:16px;border-radius:16px;background:var(--bcc-bg);border:1px solid var(--bcc-line);box-shadow:0 24px 48px -16px rgba(0,0,0,.45);animation:bcc-in .35s cubic-bezier(.16,1,.3,1)}",
    ".bcc-badge p{margin:0 0 12px;color:var(--bcc-muted)}",
    ".bcc-badge strong{display:block;margin-bottom:4px;color:var(--bcc-fg);font-weight:600}",
    ".bcc a{color:inherit;text-decoration:underline;text-underline-offset:2px}",
    ".bcc-row{display:flex;gap:8px;flex-wrap:wrap}",
    ".bcc-btn{flex:1 1 auto;appearance:none;border:0;border-radius:10px;padding:10px 14px;font:inherit;font-weight:600;cursor:pointer;transition:opacity .15s,background .15s}",
    ".bcc-btn:hover{opacity:.88}",
    ".bcc-btn:focus-visible,.bcc-switch input:focus-visible+span{outline:2px solid var(--bcc-on);outline-offset:2px}",
    ".bcc-primary{background:var(--bcc-btn);color:var(--bcc-btn-fg)}",
    ".bcc-ghost{background:var(--bcc-ghost);color:var(--bcc-fg)}",
    ".bcc-overlay{position:fixed;inset:0;z-index:2147483001;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(0,0,0,.5);animation:bcc-fade .2s ease}",
    ".bcc-dialog{width:min(480px,100%);max-height:calc(100vh - 32px);overflow:auto;padding:24px;border-radius:20px;background:var(--bcc-bg);border:1px solid var(--bcc-line);box-shadow:0 30px 60px -20px rgba(0,0,0,.5);animation:bcc-in .3s cubic-bezier(.16,1,.3,1)}",
    ".bcc-dialog h2{margin:0 0 6px;font-size:18px;line-height:1.3;color:var(--bcc-fg)}",
    ".bcc-dialog>p{margin:0 0 16px;color:var(--bcc-muted)}",
    ".bcc-cat{display:flex;gap:16px;align-items:flex-start;justify-content:space-between;padding:14px 0;border-top:1px solid var(--bcc-line)}",
    ".bcc-cat:last-of-type{border-bottom:1px solid var(--bcc-line);margin-bottom:18px}",
    ".bcc-cat h3{margin:0 0 2px;font-size:15px;color:var(--bcc-fg)}",
    ".bcc-cat p{margin:0;color:var(--bcc-muted);font-size:13px}",
    ".bcc-always{flex:none;font-size:12px;font-weight:600;color:var(--bcc-on);padding-top:2px}",
    ".bcc-switch{position:relative;flex:none;width:44px;height:24px;margin-top:2px}",
    ".bcc-switch input{position:absolute;inset:0;opacity:0;margin:0;cursor:pointer}",
    ".bcc-switch span{position:absolute;inset:0;border-radius:99px;background:var(--bcc-off);transition:background .2s;pointer-events:none}",
    ".bcc-switch span::after{content:'';position:absolute;left:3px;top:3px;width:18px;height:18px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.3);transition:transform .2s cubic-bezier(.16,1,.3,1)}",
    ".bcc-switch input:checked+span{background:var(--bcc-on)}",
    ".bcc-switch input:checked+span::after{transform:translateX(20px)}",
    "@keyframes bcc-in{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:none}}",
    "@keyframes bcc-fade{from{opacity:0}to{opacity:1}}",
    "@media (max-width:480px){",
      ".bcc{font-size:13px}",
      ".bcc-badge{left:10px;right:10px;bottom:10px;width:auto;max-width:none;padding:14px;border-radius:14px}",
      ".bcc-badge p{margin-bottom:10px}",
      ".bcc-btn{flex:1 1 130px;padding:9px 10px;white-space:nowrap}",
      ".bcc-overlay{align-items:flex-end;padding:10px}",
      ".bcc-dialog{padding:20px 18px;border-radius:18px;max-height:calc(100vh - 20px);max-height:calc(100dvh - 20px)}",
      ".bcc-cat{gap:12px}",
    "}",
    ".bcc-badge,.bcc-dialog{overflow-wrap:anywhere}",
    "@media (prefers-reduced-motion:reduce){.bcc-badge,.bcc-overlay,.bcc-dialog{animation:none}.bcc-switch span,.bcc-switch span::after{transition:none}}",
  ].join("");

  var badge = null;
  var overlay = null;
  var lastFocus = null;

  function whenReady(fn) {
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", fn);
    else fn();
  }

  function el(html) {
    var wrap = document.createElement("div");
    wrap.className = "bcc" + (opts.theme === "light" ? " bcc--light" : "");
    wrap.innerHTML = html;
    return wrap;
  }

  function injectCss() {
    if (document.getElementById("bcc-css")) return;
    var style = document.createElement("style");
    style.id = "bcc-css";
    style.textContent = CSS;
    document.head.appendChild(style);
  }

  function showBadge() {
    if (badge) return;
    injectCss();
    var privacy = opts.privacy ? ' <a href="' + opts.privacy + '">Privacy policy</a>' : "";
    badge = el(
      '<div class="bcc-badge" role="region" aria-label="Cookie consent">' +
        "<p><strong>We use cookies</strong>Essential cookies keep this site working. " +
        "With your OK we also use marketing cookies to measure our ads." + privacy + "</p>" +
        '<div class="bcc-row">' +
          '<button type="button" class="bcc-btn bcc-ghost" data-bcc="manage">Manage preferences</button>' +
          '<button type="button" class="bcc-btn bcc-primary" data-bcc="accept">Accept all cookies</button>' +
        "</div>" +
      "</div>"
    );
    badge.addEventListener("click", function (e) {
      var action = e.target.closest("[data-bcc]");
      if (!action) return;
      if (action.dataset.bcc === "accept") save({ marketing: true });
      else openPreferences();
    });
    document.body.appendChild(badge);
  }

  function openPreferences() {
    if (overlay) return;
    injectCss();
    lastFocus = document.activeElement;
    var current = read();
    // Marketing starts switched on; a visitor who saved "off" before sees it off.
    var checked = !current || current.marketing ? " checked" : "";
    overlay = el(
      '<div class="bcc-overlay">' +
        '<div class="bcc-dialog" role="dialog" aria-modal="true" aria-labelledby="bcc-title">' +
          '<h2 id="bcc-title">Cookie preferences</h2>' +
          "<p>Choose which cookies we can use. You can change this any time from the cookie settings link.</p>" +
          '<div class="bcc-cat">' +
            "<div><h3>Essential</h3><p>Needed for the site to work: security, sign-in and remembering this choice. Always on.</p></div>" +
            '<span class="bcc-always">Always on</span>' +
          "</div>" +
          '<div class="bcc-cat">' +
            '<div><h3 id="bcc-mkt">Marketing</h3><p>Help us measure visits and ad performance (Google, Meta and similar). Switch off to opt out.</p></div>' +
            '<label class="bcc-switch"><input type="checkbox" id="bcc-marketing" aria-labelledby="bcc-mkt"' + checked + "><span></span></label>" +
          "</div>" +
          '<div class="bcc-row">' +
            '<button type="button" class="bcc-btn bcc-ghost" data-bcc="save">Save preferences</button>' +
            '<button type="button" class="bcc-btn bcc-primary" data-bcc="accept">Accept all cookies</button>' +
          "</div>" +
        "</div>" +
      "</div>"
    );
    overlay.addEventListener("click", function (e) {
      if (e.target.classList.contains("bcc-overlay")) return closePreferences();
      var action = e.target.closest("[data-bcc]");
      if (!action) return;
      if (action.dataset.bcc === "accept") save({ marketing: true });
      else save({ marketing: overlay.querySelector("#bcc-marketing").checked });
    });
    overlay.addEventListener("keydown", trapKeys);
    document.body.appendChild(overlay);
    overlay.querySelector("#bcc-marketing").focus();
  }

  function trapKeys(e) {
    if (e.key === "Escape") return closePreferences();
    if (e.key !== "Tab") return;
    var items = overlay.querySelectorAll("input,button");
    var first = items[0];
    var last = items[items.length - 1];
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
  }

  function closePreferences() {
    if (!overlay) return;
    overlay.remove();
    overlay = null;
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }

  function closeAll() {
    closePreferences();
    if (badge) { badge.remove(); badge = null; }
  }

  // ---- Start ---------------------------------------------------------------------
  var stored = read();
  if (stored) apply(stored, false);

  whenReady(function () {
    if (!stored) showBadge();
    document.addEventListener("click", function (e) {
      if (!e.target.closest("[data-cookie-settings]")) return;
      e.preventDefault();
      openPreferences();
    });
  });

  window.BrixConsent = {
    open: function () { whenReady(openPreferences); },
    get: read,
  };
})();
