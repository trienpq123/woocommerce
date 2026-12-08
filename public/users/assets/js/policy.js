document.addEventListener('DOMContentLoaded', function () {
  const policyTabs = document.querySelectorAll('.policy-tab-button');
  const policyContentSections = document.querySelectorAll('.policy-content-section');

  // Function to show a specific policy content section
  function showPolicyContent(policyId) {
    policyContentSections.forEach(section => {
      if (section.id === policyId) {
        section.classList.remove('hidden');
        section.classList.add('fadeIn'); // Trigger animation
      } else {
        section.classList.add('hidden');
        section.classList.remove('fadeIn');
      }
    });
  }

  // Handle tab clicks
  policyTabs.forEach(tab => {
    tab.addEventListener('click', function () {
      // Remove active class from all tabs
      policyTabs.forEach(t => t.classList.remove('active'));

      // Add active class to the clicked tab
      this.classList.add('active');

      // Show the corresponding policy content
      const targetPolicyId = this.dataset.policy;
      showPolicyContent(targetPolicyId);
    });
  });

  // Initially show the first policy content (Privacy Policy)
  showPolicyContent('privacy');
});