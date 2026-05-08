document.addEventListener('DOMContentLoaded', function () {
    const navbar = document.getElementById('navbar');
    const backToTop = document.getElementById('backToTop');
    const layanan = document.getElementById('layanan');
    const toast = document.getElementById('toastCustom');

    function handleNavbar() {
        if (!navbar || !backToTop) {
            return;
        }

        if (window.scrollY > 40) {
            navbar.classList.add('scrolled');
            backToTop.classList.add('show');
        } else {
            navbar.classList.remove('scrolled');
            backToTop.classList.remove('show');
        }
    }

    document.querySelectorAll('a[href^="#"]').forEach(link => {
        link.addEventListener('click', function (event) {
            const href = this.getAttribute('href');

            if (href.length > 1) {
                const target = document.querySelector(href);

                if (target) {
                    event.preventDefault();

                    window.scrollTo({
                        top: target.offsetTop - 82,
                        behavior: 'smooth'
                    });

                    const service = this.getAttribute('data-service');

                    if (service && layanan) {
                        layanan.value = service;
                        updateServiceUI();
                    }

                    const navbarCollapse = document.querySelector('.navbar-collapse');
                    if (navbarCollapse && navbarCollapse.classList.contains('show')) {
                        const collapse = new bootstrap.Collapse(navbarCollapse);
                        collapse.hide();
                    }
                }
            }
        });
    });

    if (backToTop) {
        backToTop.addEventListener('click', function () {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }

    window.addEventListener('scroll', handleNavbar);

    handleNavbar();

    if (toast) {
        window.requestAnimationFrame(function () {
            toast.classList.add('show');
        });

        try {
            const currentUrl = new URL(window.location.href);

            if (currentUrl.searchParams.get('testimonial') === 'success') {
                currentUrl.searchParams.delete('testimonial');
                const cleanedSearch = currentUrl.searchParams.toString();
                const cleanedUrl = currentUrl.pathname + (cleanedSearch ? '?' + cleanedSearch : '') + currentUrl.hash;
                window.history.replaceState({}, '', cleanedUrl);
            }
        } catch (error) {
            // Ignore URL cleanup issues and keep the current page state.
        }

        window.setTimeout(function () {
            toast.classList.remove('show');
        }, 3600);
    }
});
