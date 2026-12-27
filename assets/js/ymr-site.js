(() => {
    const color = document.currentScript.dataset.accent;
    if (!/^#[0-9a-f]{6}$/i.test(color)) return;
    document.documentElement.style.setProperty('--ymr-site-accent', color);
})();

// Prefer monochrome glyphs without wrapping controls or changing their listeners.
(() => {
    const arrows = /[←↑→↓↔↕↖↗↘↙↩↪↰↱↲↳↵↶↷↺↻⇐⇑⇒⇓⇔➔➜➡⬅⬆⬇⬈⬉⬊⬋⤴⤵▶◀⏩⏪⏭⏮⏯⏸][\uFE0E\uFE0F]?/gu;
    const skip = 'script,style,noscript,textarea,input,select,option,pre,code,[contenteditable],svg,math';
    function update(node) {
        if (!node.parentElement || node.parentElement.closest(skip)) return;
        const value = node.data.replace(arrows, symbol => symbol[0] + '\uFE0E');
        if (value !== node.data) node.data = value;
    }
    function scan(node) {
        if (node.nodeType === 3) return update(node);
        if (node.nodeType !== 1 || node.matches(skip)) return;
        const walker = document.createTreeWalker(node, NodeFilter.SHOW_TEXT);
        while (walker.nextNode()) update(walker.currentNode);
    }
    function start() {
        scan(document.body);
        const observer = new MutationObserver(records => {
            for (const record of records) {
                if (record.type === 'characterData') update(record.target);
                else record.addedNodes.forEach(scan);
            }
        });
        observer.observe(document.body, {childList:true, subtree:true, characterData:true});
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once:true});
    else start();
})();
