// Витрина: корзина, галерея товара, шапка и мобильное меню.
// Анимации короткие, только transform/opacity/цвет; prefers-reduced-motion учитывается в CSS.

document.addEventListener('DOMContentLoaded', function () {
    var meta = document.querySelector('meta[name="csrf"]');
    var csrf = meta ? meta.content : '';
    var live = document.getElementById('cart-live');

    function announce(text) {
        if (live) {
            live.textContent = text;
        }
    }

    function updateCartBadge(count) {
        var btn = document.querySelector('.btn-cart');
        if (!btn) { return; }
        var el = btn.querySelector('.count');
        count = parseInt(count, 10) || 0;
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
        btn.setAttribute('aria-label', count > 0 ? 'Корзина, товаров: ' + count : 'Корзина');
        btn.classList.add('is-bumped');
        window.setTimeout(function () { btn.classList.remove('is-bumped'); }, 350);
    }

    function addToCart(id, button) {
        var btn = button || null;
        var label = btn ? btn.querySelector('.btn-add__label') : null;
        var original = label ? label.textContent : '';
        if (btn) {
            btn.disabled = true;
            btn.classList.add('is-loading');
            if (label) { label.textContent = 'Добавляем…'; }
        }

        fetch('/korzina/add', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + encodeURIComponent(id) + '&csrf=' + encodeURIComponent(csrf)
        })
            .then(function (r) {
                if (!r.ok) { throw new Error('bad status'); }
                return r.json();
            })
            .then(function (data) {
                updateCartBadge(data.count);
                announce('Товар добавлен в корзину. Товаров в корзине: ' + (parseInt(data.count, 10) || 0) + '.');
                if (btn && label) {
                    label.textContent = 'Добавлено';
                    btn.classList.add('is-added');
                    window.setTimeout(function () {
                        label.textContent = original;
                        btn.classList.remove('is-added');
                        btn.disabled = false;
                        btn.classList.remove('is-loading');
                    }, 1200);
                }
            })
            .catch(function () {
                announce('Не удалось добавить товар в корзину.');
                if (btn) {
                    btn.disabled = false;
                    btn.classList.remove('is-loading');
                    if (label) { label.textContent = original; }
                }
                window.alert('Не получилось добавить в корзину. Попробуйте ещё раз.');
            });
    }

    // Обработчики кнопок «В корзину» (карточка товара, страница товара)
    var addButtons = document.querySelectorAll('[data-add-to-cart]');
    addButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            addToCart(btn.dataset.addToCart, btn);
        });
    });
    window.addToCart = function (id, btn) { addToCart(id, btn); };

    // Галерея товара: миниатюра переключает главное фото
    var galleryMain = document.getElementById('galleryMain');
    var thumbs = document.querySelectorAll('.product-gallery__thumb');
    if (galleryMain && thumbs.length) {
        thumbs.forEach(function (thumb) {
            thumb.addEventListener('click', function () {
                galleryMain.src = thumb.dataset.full;
                thumbs.forEach(function (t) {
                    t.classList.remove('is-active');
                    t.setAttribute('aria-pressed', 'false');
                });
                thumb.classList.add('is-active');
                thumb.setAttribute('aria-pressed', 'true');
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
        var closeMenu = function () {
            header.classList.remove('nav-open');
            burger.setAttribute('aria-expanded', 'false');
            burger.setAttribute('aria-label', 'Открыть меню');
        };
        burger.addEventListener('click', function () {
            var open = header.classList.toggle('nav-open');
            burger.setAttribute('aria-expanded', open ? 'true' : 'false');
            burger.setAttribute('aria-label', open ? 'Закрыть меню' : 'Открыть меню');
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && header.classList.contains('nav-open')) {
                closeMenu();
                burger.focus();
            }
        });
        document.addEventListener('click', function (e) {
            if (header.classList.contains('nav-open') && !header.contains(e.target)) {
                closeMenu();
            }
        });
        header.querySelectorAll('.nav-row a').forEach(function (link) {
            link.addEventListener('click', closeMenu);
        });
    }
});
