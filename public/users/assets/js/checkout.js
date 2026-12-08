document.addEventListener('DOMContentLoaded', function () {
  // Payment method selection
  const paymentOptions = document.querySelectorAll('.payment-option');
  paymentOptions.forEach(function(option) {
    option.addEventListener('click', function () {
      paymentOptions.forEach(function(opt) {
        opt.classList.remove('active', 'border-red-500', 'bg-red-50');
        opt.classList.add('border-gray-200');
      });
      this.classList.add('active', 'border-red-500', 'bg-red-50');
      this.classList.remove('border-gray-200');
      const radio = this.querySelector('input[type="radio"]');
      if (radio) radio.checked = true;
    });
  });

  // Init first payment option as active
  if (paymentOptions.length > 0) {
    paymentOptions[0].classList.add('active', 'border-red-500', 'bg-red-50');
  }
});
