document.addEventListener('DOMContentLoaded', function () {
  // token phải được define trong blade trước khi load script này
  const csrfToken = typeof token !== 'undefined' ? token : (document.querySelector('meta[name="csrf-token"]')?.content || '');

  function formatCurrency(amount) {
    return amount.toLocaleString('vi-VN') + '₫';
  }

  function calculateCartTotal() {
    let subtotal = 0;
    const quantityInputs = document.querySelectorAll('#cart-items-container input[type="text"][data-price]');
    quantityInputs.forEach(function(input) {
      const price = parseInt(input.dataset.price) || 0;
      const quantity = parseInt(input.value) || 0;
      subtotal += price * quantity;
    });

    const subtotalEl = document.getElementById('subtotal');
    const totalEl = document.getElementById('total-amount');
    if (subtotalEl) subtotalEl.textContent = formatCurrency(subtotal);
    if (totalEl) totalEl.textContent = formatCurrency(subtotal);

    // Show/hide empty cart message
    const container = document.getElementById('cart-items-container');
    const emptyMsg = document.getElementById('empty-cart-message');
    if (!container || !emptyMsg) return;

    // Count actual cart item cards (not the empty message div itself)
    const itemCards = container.querySelectorAll('.cart-item-card');
    if (itemCards.length === 0) {
      emptyMsg.classList.remove('hidden');
    } else {
      emptyMsg.classList.add('hidden');
    }
  }

  window.updateQuantity = function (button, change) {
    const input = button.parentNode.querySelector('input[type="text"]');
    if (!input) return;
    let quantity = parseInt(input.value) || 1;
    quantity += change;
    if (quantity < 1) quantity = 1;
    input.value = quantity;
    calculateCartTotal();
  };

  window.removeItem = function (button) {
    const itemCard = button.closest('.cart-item-card');
    const key = button.getAttribute('data-key');
    if (!itemCard || !key) return;

    $.ajax({
      url: '/cart/delete',
      type: 'POST',
      data: { cart_key: key, _token: csrfToken },
      success: function (response) {
        if (response.success) {
          itemCard.remove();
          calculateCartTotal();
        } else {
          alert(response.message || 'Không thể xóa sản phẩm');
        }
      },
      error: function () {
        alert('Có lỗi xảy ra, vui lòng thử lại');
      }
    });
  };

  calculateCartTotal();
});
