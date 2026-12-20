// Витрина: корзина и мобильное меню

document.addEventListener('DOMContentLoaded', function () {
    var meta = document.querySelector('meta[name="csrf"]');
    var csrf = meta ? meta.content : '';

    // Добавление в корзину (ajax + CSRF)
    window.addToCart = function (id) {
        fetch('/korzina/add', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + encodeURIComponent(id) + '&csrf=' + encodeURIComponent(csrf)
        })
            .then(function (r) { return r.json(); })
            .then(function (data) { updateCartBadge(data.count); })
            .catch(function () { alert('Не получилось добавить в корзину'); });
    };

    function updateCartBadge(count) {
        var btn = document.querySelector('.btn-cart');
        if (!btn) { return; }
        var el = btn.querySelector('.count');
        count = parseInt(count, 10);
        if (count > 0) {
            if (el) {
                el.textContent = count;
            } else {
                el = document.createElement('span');
                el.className = 'count';
                el.textContent = count;
                btn.appendChild(el);
            }
        } else if (el) {
            el.remove();
        }
    }

    // Галерея товара: миниатюра переключает главное фото
    var galleryMain = document.getElementById('galleryMain');
    var thumbs = document.querySelectorAll('.product-gallery__thumb');
    if (galleryMain && thumbs.length) {
        thumbs.forEach(function (thumb) {
            thumb.addEventListener('click', function () {
                galleryMain.src = thumb.dataset.full;
                thumbs.forEach(function (t) { t.classList.remove('is-active'); });
                thumb.classList.add('is-active');
            });
        });
    }

    // Тень под шапкой после скролла
    var headerEl = document.querySelector('.site-header');
    if (headerEl) {
        var onScroll = function () {
            headerEl.classList.toggle('is-scrolled', window.scrollY > 8);
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    // Мобильное меню (бургер)
    var burger = document.getElementById('burger');
    var header = document.querySelector('.site-header');
    if (burger && header) {
        burger.addEventListener('click', function () {
            var open = header.classList.toggle('nav-open');
            burger.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }
});