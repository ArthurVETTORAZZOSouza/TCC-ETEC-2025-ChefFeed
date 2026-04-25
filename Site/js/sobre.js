document.addEventListener('DOMContentLoaded', function() {
    const swiper = new Swiper('.card-wrapper', {
        loop: true,
        spaceBetween: 30,
        autoplay: {
            delay: 3500, // Tempo entre os slides (3 segundos)
            pauseOnMouseEnter: true, // Pausa quando o mouse está sobre o carrossel
            disableOnInteraction: false, // Permite que o autoplay continue após interação
        },
        pagination: {
            el: '.swiper-pagination',
            clickable: true,
            dynamicBullets: true,
        },
        navigation: {
            nextEl: '.swiper-button-next',
            prevEl: '.swiper-button-prev',
        },
        breakpoints: {
            0: { slidesPerView: 1 },
            768: { slidesPerView: 2 },
            1024: { slidesPerView: 3 },
        },
        // Evento para reiniciar o autoplay após interação
        on: {
            init: function() {
                this.autoplay.start();
            },
            slideChangeTransitionEnd: function() {
                this.autoplay.start(); // Reinicia imediatamente após a transição
            },
        },
    });

    // Debug: Verifica se o Swiper foi inicializado
    console.log('Swiper configurado:', swiper);
});