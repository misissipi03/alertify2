/** Cascades [data-reveal] elements in as they scroll into view. */
function revealOnScroll() {
    const elements = document.querySelectorAll('[data-reveal]');
    if (!('IntersectionObserver' in window)) {
        elements.forEach((element) => element.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
        }
    }, { rootMargin: '0px 0px -8% 0px' });

    elements.forEach((element) => observer.observe(element));
}

/** Highlights the section currently on screen in an in-page menu. */
function trackSections() {
    const links = [...document.querySelectorAll('[data-section-nav] a')];
    if (!links.length || !('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            links.forEach((link) => {
                if (link.hash === `#${entry.target.id}`) link.setAttribute('aria-current', 'true');
                else link.removeAttribute('aria-current');
            });
        }
    }, { rootMargin: '-45% 0px -50% 0px' });

    links.map((link) => document.querySelector(link.hash)).filter(Boolean).forEach((section) => observer.observe(section));
}

export function startMotion() {
    revealOnScroll();
    trackSections();
}
