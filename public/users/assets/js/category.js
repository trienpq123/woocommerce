document.addEventListener('DOMContentLoaded', function () {
  // Dropdown functionality for sorting
  const sortMenuButton = document.getElementById('sort-menu-button');
  const sortDropdown = document.getElementById('sort-dropdown');

  sortMenuButton.addEventListener('click', function () {
    sortDropdown.classList.toggle('hidden');
  });

  // Close dropdown when clicking outside
  window.addEventListener('click', function (event) {
    if (!sortMenuButton.contains(event.target) && !sortDropdown.contains(event.target)) {
      sortDropdown.classList.add('hidden');
    }
  });

  // Handle sort item clicks (for visual active state, no actual sorting logic here)
  const sortItems = document.querySelectorAll('#sort-dropdown a');
  sortItems.forEach(item => {
    item.addEventListener('click', function (e) {
      e.preventDefault(); // Prevent default link behavior
      sortMenuButton.textContent = this.textContent; // Update button text
      sortMenuButton.appendChild(
        document.createRange().createContextualFragment(
          '<svg class="-mr-1 ml-2 h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>'
        )
      );
      sortDropdown.classList.add('hidden'); // Hide dropdown
    });
  });

  // Handle filter option clicks (for visual active state, no actual filtering logic here)
  const filterCheckboxes = document.querySelectorAll('.filter-option-checkbox');
  filterCheckboxes.forEach(checkbox => {
    checkbox.addEventListener('change', function () {
      // This example just shows visual feedback. Actual filtering would involve re-rendering products.
      if (this.checked) {
        this.closest('label').classList.add('font-semibold', 'text-red-600');
      } else {
        this.closest('label').classList.remove('font-semibold', 'text-red-600');
      }
    });
  });

  const filterRadios = document.querySelectorAll('.filter-option-radio');
  filterRadios.forEach(radio => {
    radio.addEventListener('change', function () {
      filterRadios.forEach(r => r.closest('label').classList.remove('font-semibold', 'text-red-600'));
      if (this.checked) {
        this.closest('label').classList.add('font-semibold', 'text-red-600');
      }
    });
  });

  // Handle pagination clicks (for visual active state)
  const paginationLinks = document.querySelectorAll('.pagination-link');
  paginationLinks.forEach(link => {
    link.addEventListener('click', function (e) {
      e.preventDefault();
      paginationLinks.forEach(l => l.classList.remove('active', 'bg-red-500', 'text-white'));
      paginationLinks.forEach(l => l.classList.add('text-gray-700', 'border-gray-300', 'hover:bg-gray-100'));
      this.classList.add('active', 'bg-red-500', 'text-white');
      this.classList.remove('text-gray-700', 'border-gray-300', 'hover:bg-gray-100');
    });
  });
});