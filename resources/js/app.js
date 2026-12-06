import './bootstrap';
import './board';

// Chart.js sudhu Reports page e load hoy, onno page e dhukbe na
if (document.getElementById('reports-data')) {
    import('./reports');
}

document.addEventListener('DOMContentLoaded', () => {
    // ---- Dark mode toggle ----
    const themeBtn = document.getElementById('theme-toggle');

    if (themeBtn) {
        themeBtn.addEventListener('click', async () => {
            const isDark = document.documentElement.classList.toggle('dark');
            const theme = isDark ? 'dark' : 'light';

            localStorage.setItem('theme', theme);

            try {
                await fetch(themeBtn.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ theme }),
                });
            } catch (error) {
                console.error('Could not save theme:', error);
            }
        });
    }

    // ---- Mobile sidebar toggle ----
    const sidebarBtn = document.getElementById('sidebar-toggle');
    const sidebar = document.getElementById('sidebar');

    if (sidebarBtn && sidebar) {
        sidebarBtn.addEventListener('click', () => {
            sidebar.classList.toggle('hidden');
        });
    }

    // ---- Double submit atkano ----
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            // Confirm e Cancel dile (submit bondho) kichu korbo na
            if (event.defaultPrevented) {
                return;
            }

            setTimeout(() => {
                form.querySelectorAll('button[type="submit"]').forEach((button) => {
                    button.disabled = true;
                    button.classList.add('opacity-60', 'cursor-not-allowed');
                });
            }, 0);
        });
    });

    // Browser er Back button e fire ashle button gulo abar chalu
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            document.querySelectorAll('button[type="submit"]').forEach((button) => {
                button.disabled = false;
                button.classList.remove('opacity-60', 'cursor-not-allowed');
            });
        }
    });
});