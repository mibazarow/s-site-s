// Витрина: корзина и ёлка

document.addEventListener('DOMContentLoaded', function () {
    var meta = document.querySelector('meta[name="csrf"]');
    var csrf = meta ? meta.content : '';

    window.addToCart = function (id) {
        fetch('/korzina/add', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + encodeURIComponent(id) + '&csrf=' + encodeURIComponent(csrf)
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                var link = document.querySelector('.cart-link');
                if (link && typeof data.count === 'number') {
                    link.innerHTML = '&#128722; Корзина' + (data.count ? ' (' + data.count + ')' : '');
                }
                // зажигаем игрушку на ёлке, если она на странице
                var spots = document.querySelectorAll('.tree-svg circle[fill="#37474f"]');
                if (spots.length) {
                    var palette = ['#c62828', '#f9a825', '#1565c0', '#ffffff', '#2e7d32', '#ff8f00'];
                    var spot = spots[0];
                    spot.setAttribute('fill', palette[Math.floor(Math.random() * palette.length)]);
                    spot.setAttribute('stroke', '#ffd54f');
                }
            })
            .catch(function () { alert('Не получилось добавить в корзину'); });
    };
});