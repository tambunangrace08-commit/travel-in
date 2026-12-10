<div class="page-background" aria-hidden="true">
    <span class="page-background__orb page-background__orb--blue"></span>
    <span class="page-background__orb page-background__orb--navy"></span>
    <div class="page-background__wave">
        <svg viewBox="0 0 1440 260" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <g class="page-background__wave-path">
                <path d="M0 148C180 92 295 102 470 151s288 58 466-1 312-72 504-13" fill="none" stroke="#29ABE2" stroke-width="2" />
                <path d="M0 184c174-47 305-34 474 12s303 41 465-9 315-59 501-8" fill="none" stroke="#0F4C81" stroke-width="1.5" opacity=".55" />
            </g>
            <g class="page-background__wave-path page-background__wave-path--slow">
                <path d="M0 215c171-38 311-24 485 13s292 28 456-12 312-42 499-5" fill="none" stroke="#29ABE2" stroke-width="1.5" opacity=".5" />
            </g>
        </svg>
    </div>
</div>

<script>
    (() => {
        const revealContent = () => {
            const targets = document.querySelectorAll(
                '[data-reveal], .app-main section, .app-main article, .app-main .rounded-xl, .app-main .rounded-2xl'
            );

            if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                targets.forEach((target) => target.classList.add('is-visible'));
                return;
            }

            document.documentElement.classList.add('has-scroll-reveal');

            const observer = new IntersectionObserver((entries, currentObserver) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        currentObserver.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -24px 0px' });

            targets.forEach((target) => {
                target.classList.add('scroll-reveal');
                observer.observe(target);
            });
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', revealContent, { once: true });
        } else {
            revealContent();
        }
    })();
</script>
