</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const els = document.querySelectorAll('[data-countdown]');
            if (!els.length) return;

            function updateCountdowns() {
                const now = Date.now();

                els.forEach(function (el) {
                    const dateStr = el.getAttribute('data-countdown');
                    const target = new Date(dateStr).getTime();
                    if (isNaN(target)) {
                        el.textContent = '';
                        return;
                    }

                    const diff = target - now;

                    if (diff <= 0) {
                        el.textContent = 'Gestart of afgelopen';
                        return;
                    }

                    const totalSeconds = Math.floor(diff / 1000);
                    const hours   = Math.floor(totalSeconds / 3600);
                    const minutes = Math.floor((totalSeconds % 3600) / 60);
                    const seconds = totalSeconds % 60;

                    let label;
                    if (hours > 0) {
                        label = hours + 'u ' + minutes + 'm';
                    } else {
                        label = minutes + 'm ' + String(seconds).padStart(2, '0') + 's';
                    }

                    el.textContent = 'Start over: ' + label;
                });
            }

            updateCountdowns();
            setInterval(updateCountdowns, 1000);
        });
    </script>

    
</body>
</html>