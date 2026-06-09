// Laat de sneeuw automatisch starten
document.addEventListener('DOMContentLoaded', LetItSnow);

function LetItSnow() {
    // Pak de bestaande snow-container in de navbar
    const snowContainer = document.querySelector('.snow-container');
    if (!snowContainer) return; // veiligheid

    const totalFlakes = 60;

    for (let i = 0; i < totalFlakes; i++) {
        const span = document.createElement('span');

        // Kies laag voor diepte-effect
        const layer = Math.random();
        if (layer < 0.33) {
            span.className = 'snowflake snow-bg';   // achtergrond
        } else if (layer < 0.66) {
            span.className = 'snowflake snow-mid';  // midden
        } else {
            span.className = 'snowflake snow-fg';   // voorgrond
        }

        const glyphs = ['❆', '❄', '✼', '✻'];
        span.textContent = glyphs[Math.floor(Math.random() * glyphs.length)];

        // horizontale positie binnen de navbar
        span.style.left = Math.random() * 100 + '%';

        // grootte (kleiner = verder weg, groter = dichterbij)
        const size = 0.6 + Math.random() * 1.2; // 0.6–1.8rem
        span.style.fontSize = size + 'rem';

        // willekeurige horizontale drift
        const drift = (Math.random() * 80 - 40) + 'px';
        span.style.setProperty('--snow-drift', drift);

        snowContainer.appendChild(span);
    }
}
