(() => {
    'use strict';
    if (window.__opsCameraViewLoaded) return;
    window.__opsCameraViewLoaded = true;

    const currentScript = document.currentScript;
    const scriptUrl = currentScript && currentScript.src
        ? new URL('../front/clientconfig.php', currentScript.src).toString()
        : new URL('plugins/opscameraview/front/clientconfig.php', document.baseURI).toString();
    const escapeHtml = (value) => String(value).replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));

    function extractIdFromHref(href) {
        try {
            const url = new URL(href, window.location.origin);
            const id = parseInt(url.searchParams.get('id') || '0', 10);
            return Number.isFinite(id) && id > 0 ? id : 0;
        } catch (_) {
            return 0;
        }
    }

    function openPopup(id, name, liveBase) {
        if (document.getElementById('ops-camera-modal')) return;
        const overlay = document.createElement('div');
        overlay.id = 'ops-camera-modal';
        overlay.className = 'ops-camera-overlay';
        overlay.innerHTML = `
            <section class="ops-camera-dialog" role="dialog" aria-modal="true" aria-label="${escapeHtml(name)} canlı izleme">
                <header class="ops-camera-dialog-head">
                    <div><i class="ti ti-camera"></i> <strong>${escapeHtml(name)}</strong></div>
                    <div class="ops-camera-dialog-actions">
                        <a class="ops-camera-open-tab" href="${escapeHtml(liveBase)}?id=${id}" target="_blank" rel="noopener">Yeni sekmede büyük aç <i class="ti ti-external-link"></i></a>
                        <button type="button" class="ops-camera-close" aria-label="Kapat">×</button>
                    </div>
                </header>
                <iframe class="ops-camera-dialog-frame" src="${escapeHtml(liveBase)}?id=${id}&popup=1" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen title="${escapeHtml(name)} canlı görüntü"></iframe>
            </section>`;
        document.body.appendChild(overlay);
        const close = () => overlay.remove();
        overlay.querySelector('.ops-camera-close').addEventListener('click', close);
        overlay.addEventListener('click', event => { if (event.target === overlay) close(); });
        document.addEventListener('keydown', function esc(event) {
            if (event.key === 'Escape') { close(); document.removeEventListener('keydown', esc); }
        });
    }

    function addListButtons(config) {
        const ids = config.mapped || {};
        document.querySelectorAll('tr').forEach(row => {
            if (row.querySelector('.ops-camera-list-btn')) return;
            const links = [...row.querySelectorAll('a[href]')];
            let id = 0;
            let nameLink = null;
            for (const link of links) {
                const url = new URL(link.href, window.location.origin);
                const linkType = url.searchParams.get('itemtype');
                const candidate = extractIdFromHref(link.href);
                if (candidate > 0 && (!linkType || linkType === config.itemtype)) {
                    id = candidate;
                    nameLink = link;
                    break;
                }
            }
            if (!id || !ids[String(id)] || !nameLink) return;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'ops-camera-list-btn';
            btn.title = 'Canlı izle';
            btn.setAttribute('aria-label', `${ids[String(id)].name || 'Kamera'} canlı izle`);
            btn.innerHTML = '<i class="ti ti-player-play-filled"></i>';
            btn.addEventListener('click', event => {
                event.preventDefault();
                event.stopPropagation();
                openPopup(id, ids[String(id)].name || nameLink.textContent.trim() || 'Kamera', config.liveBase);
            });
            nameLink.insertAdjacentElement('afterend', btn);
        });
    }

    function addDetailButton(config) {
        const url = new URL(window.location.href);
        const id = parseInt(url.searchParams.get('id') || '0', 10);
        if (!id || !(config.mapped || {})[String(id)]) return;
        if (document.querySelector('.ops-camera-detail-btn')) return;
        const name = config.mapped[String(id)].name || 'Kamera';
        const button = document.createElement('a');
        button.className = 'btn btn-success ops-camera-detail-btn';
        button.href = `${config.liveBase}?id=${id}`;
        button.target = '_blank';
        button.rel = 'noopener';
        button.innerHTML = '<i class="ti ti-player-play-filled me-1"></i> Canlı İzle';
        button.classList.add('ops-camera-detail-floating');
        button.setAttribute('aria-label', `${name} canlı izle`);
        document.body.appendChild(button);
    }

    fetch(scriptUrl, {credentials: 'same-origin', headers: {'Accept': 'application/json'}})
        .then(response => response.ok ? response.json() : null)
        .then(config => {
            if (!config || !config.enabled) return;
            const url = new URL(window.location.href);
            const type = url.searchParams.get('itemtype') || document.body.getAttribute('data-itemtype') || '';
            if (type !== config.itemtype) return;
            const id = parseInt(url.searchParams.get('id') || '0', 10);
            const isFormPage = /\.form\.php$/i.test(url.pathname) || /asset\.form\.php$/i.test(url.pathname);
            if (id > 0 && isFormPage) {
                addDetailButton(config);
            } else {
                addListButtons(config);
                const observer = new MutationObserver(() => addListButtons(config));
                observer.observe(document.body, {childList: true, subtree: true});
                window.setTimeout(() => observer.disconnect(), 15000);
            }
        })
        .catch(() => {});
})();
