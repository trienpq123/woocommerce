document.addEventListener('DOMContentLoaded', function () {
  const sortMenuButton = document.getElementById('sort-menu-button');
  const sortDropdown = document.getElementById('sort-dropdown');

  if (sortMenuButton && sortDropdown) {
    sortMenuButton.addEventListener('click', function () {
      sortDropdown.classList.toggle('hidden');
    });

    window.addEventListener('click', function (event) {
      if (!sortMenuButton.contains(event.target) && !sortDropdown.contains(event.target)) {
        sortDropdown.classList.add('hidden');
      }
    });

    document.querySelectorAll('#sort-dropdown a').forEach(function(item) {
      item.addEventListener('click', function (e) {
        e.preventDefault();
        sortMenuButton.textContent = this.textContent;
        sortDropdown.classList.add('hidden');
      });
    });
  }

  // Filter checkboxes
  document.querySelectorAll('.filter-option-checkbox').forEach(function(checkbox) {
    checkbox.addEventListener('change', function () {
      this.closest('label')?.classList.toggle('font-semibold', this.checked);
      this.closest('label')?.classList.toggle('text-red-600', this.checked);
    });
  });

  const filterRadios = document.querySelectorAll('.filter-option-radio');
  filterRadios.forEach(function(radio) {
    radio.addEventListener('change', function () {
      filterRadios.forEach(function(r) {
        r.closest('label')?.classList.remove('font-semibold', 'text-red-600');
      });
      if (this.checked) {
        this.closest('label')?.classList.add('font-semibold', 'text-red-600');
      }
    });
  });
});
