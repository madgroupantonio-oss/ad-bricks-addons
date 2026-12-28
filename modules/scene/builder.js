/**
 * Pulsante "Anteprima" delle scene nell'editor di Bricks.
 * Nell'editor gli attributi dei livelli non ci sono: le impostazioni si leggono dallo stato di Bricks.
 */
(function () {
  'use strict';
  let engine;
  const load = () => engine || (engine = new Promise((done, fail) => {
    document.documentElement.setAttribute('data-ad-scene-editor', '');
    const s = document.createElement('script');
    s.src = window.AD_SCENE_ENGINE;
    s.onload = done;
    s.onerror = fail;
    document.head.append(s);
  }));

  function elements() {
    for (const win of [window, window.parent]) {
      try {
        for (const node of win.document.querySelectorAll('.brx-body')) {
          const state = node.__vue_app__ && node.__vue_app__.config.globalProperties.$_state;
          if (state) return [].concat(state.content || [], state.header || [], state.footer || [], state.elements || []);
        }
      } catch (e) { /* finestra non leggibile */ }
    }
    return null;
  }

  function config(list, el, prefix) {
    const id = el.dataset.id || (/brxe-([a-z]{6})\b/.exec(el.id + ' ' + el.className) || [])[1];
    const item = list.find((e) => e && e.id === id);
    const out = {};
    for (const [key, value] of Object.entries((item && item.settings) || {})) {
      if (key.startsWith(prefix) && !key.includes(':')) out[key.charAt(prefix.length).toLowerCase() + key.slice(prefix.length + 1)] = value;
    }
    return out;
  }

  document.addEventListener('click', async (e) => {
    const button = e.target.closest && e.target.closest('.ad-scene-play');
    if (!button || button.disabled) return;
    e.preventDefault();
    e.stopPropagation();
    const text = button.textContent;
    const list = elements();
    button.disabled = true;
    try {
      if (!list) throw new Error('stato di Bricks non trovato');
      await load();
      const root = button.closest('.ad-scene');
      const scene = new window.adScene.Scene(root, { manual: true, once: true, force: true, config: config(list, root, 'adSc'), layers: (el) => config(list, el, 'adLy') });
      const end = () => { scene.destroy(); root.classList.remove('is-ready'); button.disabled = false; };
      scene.onEnd = () => setTimeout(end, 1500);
      scene.play(0);
    } catch (err) {
      button.textContent = 'Apri la pagina per vederla';
      setTimeout(() => { button.textContent = text; button.disabled = false; }, 3000);
    }
  }, true);
})();
