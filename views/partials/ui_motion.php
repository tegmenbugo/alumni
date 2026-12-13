<?php
/**
 * Arayüz Hareketleri (Hafta 13 - Arayüz Cilası)
 * - Kartlar ve satırlar sayfa kaydırıldıkça hafifçe yukarı süzülerek belirir
 * - Ana sayfa istatistikleri ekrana girince sıfırdan sayarak artar
 * - Butonlarda hafif hover yükselmesi, sayfa içi yumuşak kaydırma
 * Erişilebilirlik: "Hareketi azalt" (prefers-reduced-motion) açıksa hiçbir animasyon çalışmaz.
 * Dayanıklılık: Gizleme yalnızca JS yüklendiğinde (html.motion-ready) devreye girer; JS yoksa içerik normal görünür.
 * </body> etiketinden hemen önce dahil edilir.
 */
?>
<style>
    html { scroll-behavior: smooth; }
    .btn { transition: transform 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease; }
    .btn:not(:disabled):not(.btn-link):hover { transform: translateY(-1px); }
    .btn:not(:disabled):active { transform: translateY(0); }

    html.motion-ready .reveal { opacity: 0; transform: translateY(14px); }
    html.motion-ready .reveal.is-visible {
        opacity: 1;
        transform: none;
        transition: opacity 0.5s ease, transform 0.5s ease;
        transition-delay: var(--reveal-delay, 0ms);
    }

    @media (prefers-reduced-motion: reduce) {
        html { scroll-behavior: auto; }
        .btn, .btn:hover { transition: none; transform: none !important; }
        html.motion-ready .reveal { opacity: 1; transform: none; }
    }
</style>
<script>
(function () {
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion || !('IntersectionObserver' in window)) {
        return; // Animasyon yok, içerik olduğu gibi görünür
    }

    // 1) Süzülerek belirme
    var selectors = '.stat-card, .feature-card, .job-card, .users-table tbody tr, .dev-console, [data-reveal]';
    var items = Array.prototype.slice.call(document.querySelectorAll(selectors));
    if (items.length) {
        document.documentElement.classList.add('motion-ready');
        var groups = new Map();
        items.forEach(function (el) {
            // Aynı satırdaki kardeşleri sırayla (kademeli) göster
            var parent = el.parentElement && el.parentElement.parentElement;
            var index = groups.get(parent) || 0;
            groups.set(parent, index + 1);
            el.style.setProperty('--reveal-delay', Math.min(index, 5) * 60 + 'ms');
            el.classList.add('reveal');
        });
        var revealObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        items.forEach(function (el) { revealObserver.observe(el); });
    }

    // 2) İstatistik sayaçları: "7", "%100" gibi tek sayılı değerler sıfırdan artar ("2012–2027" gibi aralıklar olduğu gibi kalır)
    // Hafta 14: ana sayfa şeridi .stat-value kullanıyor (eski .stat-card .h2 seçicisi artık eşleşmiyordu)
    var counters = Array.prototype.slice.call(document.querySelectorAll('.stat-card .h2, .stat-value'));
    var countObserver = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) { return; }
            countObserver.unobserve(entry.target);
            var el = entry.target;
            var match = el.textContent.trim().match(/^(\D*?)(\d+)(\D*)$/);
            if (!match) { return; }
            var prefix = match[1], target = parseInt(match[2], 10), suffix = match[3];
            if (target <= 0) { return; }
            var duration = 900, start = null;
            function step(ts) {
                if (start === null) { start = ts; }
                var progress = Math.min((ts - start) / duration, 1);
                var eased = 1 - Math.pow(1 - progress, 3);
                el.textContent = prefix + Math.round(target * eased) + suffix;
                if (progress < 1) { requestAnimationFrame(step); }
            }
            el.textContent = prefix + '0' + suffix;
            requestAnimationFrame(step);
        });
    }, { threshold: 0.6 });
    counters.forEach(function (el) { countObserver.observe(el); });
})();
</script>
