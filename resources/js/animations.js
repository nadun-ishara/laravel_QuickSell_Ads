// Play .reveal-group animations when their cards are scrolled into view
function revealOnScroll() {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion || !('IntersectionObserver' in window)) return;

    const waiting = new Map();

    const observer = new IntersectionObserver((entries) => {
        entries.filter((entry) => entry.isIntersecting).forEach(({ target }) => {
            waiting.get(target)?.play();
            observer.unobserve(target);
        });
    });

    document.querySelectorAll('.reveal-group > *').forEach((element) => {
        // Already on screen: leave its CSS animation alone
        if (element.getBoundingClientRect().top < window.innerHeight) return;

        // Restart the animation and hold it on its first (invisible) frame
        element.style.animation = 'none';
        element.getAnimations();
        element.style.animation = '';

        const animation = element.getAnimations().find((item) => item.animationName === 'fade-up');
        if (!animation) return;

        animation.pause();
        waiting.set(element, animation);
        observer.observe(element);
    });
}

// <button data-loading-text="Posting..."> shows a spinner while its form is
// submitting, and is disabled so the form can't be sent twice
function showLoadingOnSubmit() {
    const loading = new Map();

    document.addEventListener('submit', (event) => {
        const button = event.target.querySelector('button[data-loading-text]');
        if (event.defaultPrevented || !button) return;

        loading.set(button, button.innerHTML);

        const spinner = document.createElement('span');
        spinner.className =
            'inline-block w-4 h-4 mr-2 align-[-2px] rounded-full border-2 border-current border-t-transparent animate-spin';
        button.replaceChildren(spinner, button.dataset.loadingText);
        button.disabled = true;
    });

    // Restore the button when the browser's Back button returns to this page
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;

        loading.forEach((html, button) => {
            button.innerHTML = html;
            button.disabled = false;
        });
        loading.clear();
    });
}

revealOnScroll();
showLoadingOnSubmit();
