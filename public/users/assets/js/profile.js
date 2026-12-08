document.addEventListener('DOMContentLoaded', function () {
  const sidebarItems = document.querySelectorAll('.sidebar-menu-item');
  const contentSections = document.querySelectorAll('section > div[id]'); // Selects direct children div with an ID

  // Function to show a specific section
  function showSection(sectionId) {
    contentSections.forEach(section => {
      if (section.id === sectionId) {
        section.classList.remove('hidden');
      } else {
        section.classList.add('hidden');
      }
    });
  }

  // Handle sidebar menu item clicks
  sidebarItems.forEach(item => {
    item.addEventListener('click', function (e) {
      e.preventDefault(); // Prevent default link behavior

      // Remove active class from all sidebar items
      sidebarItems.forEach(i => i.classList.remove('active'));

      // Add active class to the clicked item
      this.classList.add('active');

      // Show the corresponding content section
      const targetSectionId = this.dataset.section;
      showSection(targetSectionId);
    });
  });

  // Initially show the 'profile-info' section
  showSection('profile-info');
});