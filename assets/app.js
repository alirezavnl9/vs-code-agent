document.addEventListener('DOMContentLoaded', function () {
    var filterButtons = document.querySelectorAll('.category-pills [data-filter]');
    var productCards = document.querySelectorAll('.product-card[data-category]');

    filterButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            var filter = button.dataset.filter;
            filterButtons.forEach(function (item) {
                item.classList.toggle('active', item === button);
            });
            productCards.forEach(function (card) {
                card.hidden = filter !== 'all' && card.dataset.category !== filter;
            });
        });
    });

    var fulfillmentOptions = document.querySelectorAll('input[name="fulfillment"]');
    var shippingLabel = document.getElementById('shipping-value');
    var totalLabel = document.getElementById('checkout-total');

    if (!shippingLabel || !totalLabel) return;

    var subtotal = Number(totalLabel.dataset.subtotal || 0);
    var deliveryFee = Number(totalLabel.dataset.deliveryFee || 0);
    var formatPrice = function (amount) {
        return new Intl.NumberFormat('fa-IR').format(amount) + ' تومان';
    };
    var updateSummary = function () {
        var delivery = document.querySelector('input[name="fulfillment"]:checked');
        var shipping = delivery && delivery.value === 'delivery' ? deliveryFee : 0;
        shippingLabel.textContent = shipping ? formatPrice(shipping) : 'رایگان';
        totalLabel.textContent = formatPrice(subtotal + shipping);
    };

    fulfillmentOptions.forEach(function (option) {
        option.addEventListener('change', updateSummary);
    });
    updateSummary();
});
