(() => {
    'use strict';
    if (window.__opsCameraViewLoaded) return;
    window.__opsCameraViewLoaded = true;

    const script = [...document.scripts].find(s => s.src && s.src.includes('/plugins/opscameraview/js/cameraview.js'));
    const configUrl = script
        ? new URL('../front/clientconfig.php', script.src).toString()
        : new URL('plugins/opscameraview/front/clientconfig.php', document.baseURI).toString();
    const escapeHtml = value => String(value).replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));

    function getId(url) {
        const n = Number.parseInt(url.searchParams.get('id') || '0', 10);
        return Number.isFinite(n) && n > 0 ? n : 0;
    }

    function isTargetAssetRoute(url, config) {
        const itemtype = url.searchParams.get('itemtype') || url.searchParams.get('asset_itemtype')
            || document.body.getAttribute('data-itemtype')
            || document.querySelector('input[name="itemtype"]')?.value || '';
        if (itemtype && itemtype !== config.itemtype) return false;

        // GLPI 12 Custom Assets use /front/asset/asset.php?class=SystemName
        // and /front/asset/asset.form.php?class=SystemName&id=123.
        const assetClass = url.searchParams.get('class');
        if (assetClass && config.assetClass && assetClass.toLowerCase() !== config.assetClass.toLowerCase()) return false;

        const isAssetPath = /(?:^|\/)asset\/asset(?:\.form)?\.php$/i.test(url.pathname)
            || /(?:^|\/)asset(?:\.form)?\.php$/i.test(url.pathname);
        return isAssetPath && (!config.assetClass || !assetClass || assetClass.toLowerCase() === config.assetClass.toLowerCase());
    }

    function extractId(href) {
        try { return getId(new URL(href, window.location.origin)); }
        catch (_) { return 0; }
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
        const onKey = event => { if (event.key === 'Escape') { close(); document.removeEventListener('keydown', onKey); } };
        document.addEventListener('keydown', onKey);
    }

    function addListButtons(config) {
        const mapped = config.mapped || {};
        document.querySelectorAll('tr').forEach(row => {
            if (row.querySelector('.ops-camera-list-btn')) return;
            for (const link of row.querySelectorAll('a[href]')) {
                let candidateUrl;
                try { candidateUrl = new URL(link.href, window.location.origin); } catch (_) { continue; }
                const id = extractId(link.href);
                if (!id || !mapped[String(id)] || !isTargetAssetRoute(candidateUrl, config)) continue;
                if (!/\.form\.php$/i.test(candidateUrl.pathname)) continue;

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'ops-camera-list-btn';
                btn.title = 'Canlı izle';
                btn.setAttribute('aria-label', `${mapped[String(id)].name || 'Kamera'} canlı izle`);
                btn.innerHTML = '<i class="ti ti-player-play-filled"></i>';
                btn.addEventListener('click', event => {
                    event.preventDefault();
                    event.stopPropagation();
                    openPopup(id, mapped[String(id)].name || link.textContent.trim() || 'Kamera', config.liveBase);
                });
                link.insertAdjacentElement('afterend', btn);
                break;
            }
        });
    }

    function addDetailButton(config, url) {
        const id = getId(url);
        if (!id || !((config.mapped || {})[String(id)])) return;
        if (document.querySelector('.ops-camera-detail-btn')) return;
        const name = config.mapped[String(id)].name || 'Kamera';
        const button = document.createElement('a');
        button.className = 'btn btn-success ops-camera-detail-btn ops-camera-detail-floating';
        button.href = `${config.liveBase}?id=${id}`;
        button.target = '_blank';
        button.rel = 'noopener';
        button.innerHTML = '<i class="ti ti-player-play-filled me-1"></i> Canlı İzle';
        button.setAttribute('aria-label', `${name} canlı izle`);
        const header = document.querySelector('.page-title, .page-title-bar, #page .header, .glpi-page-title');
        if (header) {
            header.appendChild(button);
            button.classList.remove('ops-camera-detail-floating');
            button.classList.add('ops-camera-detail-action');
        } else {
            document.body.appendChild(button);
        }
    }

    fetch(configUrl, {credentials: 'same-origin', headers: {'Accept': 'application/json'}, cache: 'no-store'})
        .then(response => {
            if (!response.ok) throw new Error(`clientconfig HTTP ${response.status}`);
            return response.json();
        })
        .then(config => {
            if (!config || !config.enabled) return;
            const url = new URL(window.location.href);
            if (!isTargetAssetRoute(url, config)) return;
            const isDetail = getId(url) > 0 && /\.form\.php$/i.test(url.pathname);
            if (isDetail) {
                addDetailButton(config, url);
            } else {
                addListButtons(config);
                const observer = new MutationObserver(() => addListButtons(config));
                observer.observe(document.body, {childList: true, subtree: true});
                window.setTimeout(() => observer.disconnect(), 20000);
            }
        })
        .catch(error => console.warn('[Ops Kamera] Arayüz başlatılamadı:', error));
})();
