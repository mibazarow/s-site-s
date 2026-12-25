<?php
/**
 * Настоящая модалка карточки клиента: HTML-фрагмент грузится fetch'ем в modal-body,
 * без iframe и без layout админки. Формы внутри карточки отправляются AJAX'ом,
 * после успешной мутации фрагмент перезагружается с сохранением вкладки.
 */
?>
<div class="modal fade" id="customerModal" tabindex="-1" aria-labelledby="customerModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable admin-modal-dialog">
        <div class="modal-content">
            <div class="modal-header admin-modal-header">
                <div class="admin-modal-heading">
                    <h2 class="modal-title" id="customerModalTitle">Карточка клиента</h2>
                    <div class="admin-modal-subtitle" id="customerModalSubtitle"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
            </div>
            <div class="modal-body admin-customer-modal-body p-0" id="customerModalBody"></div>
            <div class="modal-footer admin-modal-footer">
                <a class="btn btn-sm btn-outline-secondary" id="customerModalFullLink" href="/admin/customers">Открыть отдельной страницей</a>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Закрыть</button>
            </div>
        </div>
    </div>
</div>
<script nonce="<?= e(CSP_NONCE) ?>">
document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('customerModal');
    var bodyEl = document.getElementById('customerModalBody');
    var titleEl = document.getElementById('customerModalTitle');
    var subtitleEl = document.getElementById('customerModalSubtitle');
    var fullLink = document.getElementById('customerModalFullLink');
    if (!modalEl || !bodyEl || !window.bootstrap) { return; }

    var modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
    var currentUrl = '';
    var activeTab = '#tab-orders';
    var requestSeq = 0;
    var controller = null;

    function setLoading() {
        titleEl.textContent = 'Карточка клиента';
        subtitleEl.textContent = 'Загрузка…';
        bodyEl.setAttribute('aria-busy', 'true');
        bodyEl.innerHTML = '<div class="admin-modal-state" role="status"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Загружаем карточку клиента…</div>';
    }

    function showError(message, url) {
        bodyEl.removeAttribute('aria-busy');
        var state = document.createElement('div');
        state.className = 'admin-modal-state admin-modal-state--error';
        state.setAttribute('role', 'alert');
        state.appendChild(document.createTextNode(message + ' '));
        if (url) {
            var link = document.createElement('a');
            link.href = url;
            link.textContent = 'Открыть страницу';
            state.appendChild(link);
        }
        bodyEl.replaceChildren(state);
    }

    function load(url, options) {
        options = options || {};
        var seq = ++requestSeq;
        var tab = options.keepTab ? (activeTab || '#tab-orders') : '#tab-orders';
        var scroll = options.keepScroll ? bodyEl.scrollTop : 0;
        if (controller) { controller.abort(); }
        controller = new AbortController();
        var signal = controller.signal;
        if (options.silent) {
            bodyEl.setAttribute('aria-busy', 'true');
        } else {
            setLoading();
        }
        fetch(url + (url.indexOf('?') === -1 ? '?' : '&') + 'fragment=1', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            signal: signal
        }).then(function (r) {
            if (!r.ok) { throw new Error('HTTP ' + r.status); }
            return r.text();
        }).then(function (html) {
            if (seq !== requestSeq) { return; }
            bodyEl.removeAttribute('aria-busy');
            bodyEl.innerHTML = html;
            var card = bodyEl.querySelector('.customer-card');
            if (card) {
                titleEl.textContent = card.getAttribute('data-customer-title') || 'Карточка клиента';
                subtitleEl.textContent = card.getAttribute('data-customer-subtitle') || '';
            }
            var tabBtn = bodyEl.querySelector('#custTabs [data-bs-target="' + tab + '"]') || bodyEl.querySelector('#custTabs .nav-link');
            if (tabBtn && window.bootstrap.Tab) {
                window.bootstrap.Tab.getOrCreateInstance(tabBtn).show();
                activeTab = tabBtn.getAttribute('data-bs-target') || '#tab-orders';
            }
            bodyEl.scrollTop = scroll;
        }).catch(function (err) {
            if (err && err.name === 'AbortError') { return; }
            if (seq !== requestSeq) { return; }
            showError('Не удалось загрузить карточку клиента.', url);
        });
    }

    function openCustomer(url) {
        currentUrl = url;
        activeTab = '#tab-orders';
        fullLink.href = url;
        modal.show();
        load(url);
    }

    modalEl.addEventListener('hidden.bs.modal', function () {
        requestSeq++;
        if (controller) { controller.abort(); controller = null; }
    });

    document.addEventListener('click', function (e) {
        var link = e.target.closest ? e.target.closest('[data-customer-open]') : null;
        if (!link) { return; }
        e.preventDefault();
        var url = link.href;
        var orderModal = document.getElementById('orderModal');
        if (orderModal && orderModal.classList.contains('show')) {
            orderModal.addEventListener('hidden.bs.modal', function () { openCustomer(url); }, { once: true });
            window.bootstrap.Modal.getOrCreateInstance(orderModal).hide();
        } else {
            openCustomer(url);
        }
    });

    // Формы карточки (теги, заметки, адреса, задачи) сохраняются без перезагрузки страницы.
    modalEl.addEventListener('submit', function (e) {
        var form = e.target;
        if (e.defaultPrevented || !form || !bodyEl.contains(form) || form.method.toLowerCase() !== 'post') { return; }
        e.preventDefault();
        if (form.dataset.busy === '1') { return; }
        form.dataset.busy = '1';
        var button = form.querySelector('button[type="submit"]');
        if (button) { button.disabled = true; button.setAttribute('aria-busy', 'true'); }
        var active = bodyEl.querySelector('#custTabs .nav-link.active');
        activeTab = active ? active.getAttribute('data-bs-target') : '#tab-orders';

        fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        }).then(function (r) {
            if (!r.ok) { throw new Error('HTTP ' + r.status); }
            load(currentUrl, { keepTab: true, keepScroll: true, silent: true });
        }).catch(function () {
            form.dataset.busy = '';
            if (button) { button.disabled = false; button.removeAttribute('aria-busy'); }
            var old = modalEl.querySelector('.crm-modal-error');
            if (old) { old.remove(); }
            var alert = document.createElement('div');
            alert.className = 'alert alert-danger py-2 px-3 small crm-modal-error';
            alert.setAttribute('role', 'alert');
            alert.textContent = 'Не удалось сохранить изменения. Попробуйте ещё раз.';
            form.parentNode.insertBefore(alert, form);
        });
    });

    // Редактирование адреса работает и в полной странице, и в модалке (делегирование).
    function resetAddressForm() {
        var form = document.getElementById('addr-form');
        if (!form) { return; }
        ['addr-id', 'addr-recipient', 'addr-phone', 'addr-city', 'addr-street', 'addr-postal'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) { el.value = id === 'addr-id' ? '0' : ''; }
        });
        var def = document.getElementById('addr-default');
        if (def) { def.checked = false; }
        var title = document.getElementById('addr-form-title');
        if (title) { title.textContent = 'Новый адрес'; }
        var reset = document.getElementById('addr-reset');
        if (reset) { reset.classList.add('d-none'); }
    }

    document.addEventListener('click', function (e) {
        var edit = e.target.closest ? e.target.closest('.addr-edit') : null;
        if (edit) {
            var form = document.getElementById('addr-form');
            if (!form) { return; }
            var values = {
                'addr-id': edit.getAttribute('data-id') || '0',
                'addr-recipient': edit.getAttribute('data-recipient') || '',
                'addr-phone': edit.getAttribute('data-phone') || '',
                'addr-city': edit.getAttribute('data-city') || '',
                'addr-street': edit.getAttribute('data-street') || '',
                'addr-postal': edit.getAttribute('data-postal') || ''
            };
            Object.keys(values).forEach(function (id) {
                var el = document.getElementById(id);
                if (el) { el.value = values[id]; }
            });
            var def = document.getElementById('addr-default');
            if (def) { def.checked = edit.getAttribute('data-default') === '1'; }
            var title = document.getElementById('addr-form-title');
            if (title) { title.textContent = 'Редактирование адреса'; }
            var reset = document.getElementById('addr-reset');
            if (reset) { reset.classList.remove('d-none'); }
            if (bodyEl.contains(form)) {
                bodyEl.scrollTo({ top: 0, behavior: 'smooth' });
            } else {
                form.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            var first = document.getElementById('addr-recipient');
            if (first) { first.focus({ preventScroll: true }); }
            return;
        }
        if (e.target.closest && e.target.closest('#addr-reset')) {
            resetAddressForm();
        }
    });
});
</script>
