
document.addEventListener('DOMContentLoaded', function () {

    const menuButton = document.getElementById('mobile-menu-button');
    const mobileMenu = document.getElementById('mobile-menu');

    if (menuButton && mobileMenu) {

        menuButton.addEventListener('click', function () {

            const isHidden = mobileMenu.classList.toggle('hidden');

            menuButton.setAttribute('aria-expanded', String(!isHidden));

            menuButton.innerHTML = isHidden
                ? '<i class="fas fa-bars"></i>'
                : '<i class="fas fa-times"></i>';

        });

    }

});
