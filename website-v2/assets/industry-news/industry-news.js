document.querySelectorAll('[data-mn-photo]').forEach(photo => {
    const showFallback = () => {
        photo.hidden = true;
        const legend = photo.closest('figure').querySelector('figcaption');
        if (legend) legend.hidden = false;
    };
    photo.addEventListener('error', showFallback, { once: true });
    if (photo.complete && photo.naturalWidth === 0) showFallback();
});
