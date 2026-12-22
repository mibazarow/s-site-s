<div class="modal fade" id="customerModal" tabindex="-1" aria-labelledby="customerModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="customerModalTitle">Карточка клиента</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
            </div>
            <div class="modal-body p-0">
                <iframe id="customerModalFrame" class="w-100 border-0" style="height:75vh" title="Карточка клиента"></iframe>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.addEventListener('click', function (e) {
        var link = e.target.closest ? e.target.closest('[data-customer-open]') : null;
        if (!link || !window.bootstrap) { return; }
        e.preventDefault();

        var modal = document.getElementById('customerModal');
        var frame = document.getElementById('customerModalFrame');
        var orderModal = document.getElementById('orderModal');
        frame.src = link.href;

        if (orderModal && orderModal.classList.contains('show')) {
            orderModal.addEventListener('hidden.bs.modal', function () {
                window.bootstrap.Modal.getOrCreateInstance(modal).show();
            }, { once: true });
            window.bootstrap.Modal.getOrCreateInstance(orderModal).hide();
        } else {
            window.bootstrap.Modal.getOrCreateInstance(modal).show();
        }
    });
});
</script>
