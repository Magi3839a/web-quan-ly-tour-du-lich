document.addEventListener('DOMContentLoaded', function () {
    // Chuyen anh trong thu vien tour
    const mainImg = document.getElementById('mainGalleryImg');
    const thumbs = document.querySelectorAll('.gallery-thumb');
    if (mainImg && thumbs.length > 0) {
        thumbs.forEach(function (thumb) {
            thumb.addEventListener('click', function () {
                mainImg.src = this.dataset.src;
                thumbs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
            });
        });
    }

    // Tinh tam tinh gia dat tour
    const guestInput = document.getElementById('bookingGuestCount');
    const unitPriceEl = document.getElementById('bookingUnitPrice');
    const subtotalEl = document.getElementById('bookingSubtotal');
    const vatEl = document.getElementById('bookingVat');
    const totalEl = document.getElementById('bookingTotal');

    if (guestInput && unitPriceEl && subtotalEl && vatEl && totalEl) {
        const unitPrice = parseFloat(unitPriceEl.dataset.price || '0');
        const maxSeats = parseInt(guestInput.getAttribute('max') || '100', 10);

        const formatVnd = (n) => Math.round(n).toLocaleString('vi-VN') + ' đ';

        const recalculate = () => {
            let qty = parseInt(guestInput.value || '1', 10);
            if (isNaN(qty) || qty < 1) qty = 1;
            if (maxSeats > 0 && qty > maxSeats) qty = maxSeats;
            guestInput.value = qty;

            const subtotal = qty * unitPrice;
            const vat = subtotal * 0.1;
            const total = subtotal + vat;

            subtotalEl.textContent = formatVnd(subtotal);
            vatEl.textContent = formatVnd(vat);
            totalEl.textContent = formatVnd(total);
        };

        guestInput.addEventListener('input', recalculate);

        const btnMinus = document.getElementById('btnGuestMinus');
        const btnPlus = document.getElementById('btnGuestPlus');
        if (btnMinus) {
            btnMinus.addEventListener('click', () => {
                guestInput.value = Math.max(1, parseInt(guestInput.value || '1', 10) - 1);
                recalculate();
            });
        }
        if (btnPlus) {
            btnPlus.addEventListener('click', () => {
                const next = parseInt(guestInput.value || '1', 10) + 1;
                guestInput.value = maxSeats > 0 ? Math.min(maxSeats, next) : next;
                recalculate();
            });
        }
        recalculate();
    }
});
