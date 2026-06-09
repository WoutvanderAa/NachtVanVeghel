// Nacht van Veghel – drijvende sterren animatie
document.addEventListener('DOMContentLoaded', startStars);

function startStars() {
    const container = document.querySelector('.snow-container');
    if (!container) return;

    const total = 50;
    const glyphs = ['·', '•', '✦', '✧', '★', '✸'];

    for (let i = 0; i < total; i++) {
        const span = document.createElement('span');

        const layer = Math.random();
        if (layer < 0.4) {
            span.className = 'star star-bg';
        } else if (layer < 0.75) {
            span.className = 'star star-mid';
        } else {
            span.className = 'star star-fg';
        }

        span.textContent = glyphs[Math.floor(Math.random() * glyphs.length)];
        span.style.left = Math.random() * 100 + '%';

        const size = 0.5 + Math.random() * 1.0;
        span.style.fontSize = size + 'rem';

        const drift = (Math.random() * 40 - 20) + 'px';
        span.style.setProperty('--star-drift', drift);

        span.style.animationDelay = -(Math.random() * 25) + 's';

        container.appendChild(span);
    }
}
