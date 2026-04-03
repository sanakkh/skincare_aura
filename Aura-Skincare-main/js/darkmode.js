/* ══════════════════════════════════════════
   darkmode.js — أضيفي هذا الملف في js/darkmode.js
   ثم أضيفي في كل صفحة HTML قبل </body>:
   <script src="js/darkmode.js"></script>
══════════════════════════════════════════ */

(function () {
    // تطبيق الوضع المحفوظ فوراً عند التحميل
    if (localStorage.getItem('theme') === 'dark') {
        document.documentElement.classList.add('dark');
    }

    function createToggleButton() {
        // أنشئي الزر
        const btn = document.createElement('button');
        btn.className = 'dark-toggle';
        btn.setAttribute('aria-label', 'تبديل الوضع الليلي');
        btn.title = 'تبديل الوضع الليلي / النهاري';

        const thumb = document.createElement('span');
        thumb.className = 'dark-toggle-thumb';
        thumb.textContent = document.documentElement.classList.contains('dark') ? '🌙' : '☀️';

        btn.appendChild(thumb);

        btn.addEventListener('click', function () {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            thumb.textContent = isDark ? '🌙' : '☀️';
        });

        return btn;
    }

    // أضيفي الزر داخل nav-icons عند تحميل الصفحة
    document.addEventListener('DOMContentLoaded', function () {
        const navIcons = document.querySelector('.nav-icons');
        if (navIcons) {
            const toggleBtn = createToggleButton();
            // أضيفيه كأول عنصر في nav-icons
            navIcons.insertBefore(toggleBtn, navIcons.firstChild);
        }
    });
})();
