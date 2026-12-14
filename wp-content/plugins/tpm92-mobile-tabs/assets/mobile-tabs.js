(() => {
  const mobile = window.matchMedia('(max-width: 767px)');
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  function initialize() {
    document.querySelectorAll('.tpm92-tour .tpm92-tabs[data-section-nav] > ul.tp-container').forEach((list) => {
      let previousTab;

      function revealActiveTab() {
        const activeTab = list.querySelector('a[aria-current="true"]');
        if (activeTab === previousTab) return;
        previousTab = activeTab;
        if (!activeTab || list.scrollWidth <= list.clientWidth) return;

        const listRect = list.getBoundingClientRect();
        const tabRect = activeTab.getBoundingClientRect();
        const listCenter = listRect.left + list.clientLeft + list.clientWidth / 2;
        const tabCenter = tabRect.left + tabRect.width / 2;
        const distance = tabCenter - listCenter;
        if (Math.abs(distance) < 1) return;

        list.scrollBy({
          left: distance,
          behavior: reducedMotion.matches ? 'instant' : 'smooth',
        });
      }

      const observer = new MutationObserver(revealActiveTab);

      function updateViewport() {
        observer.disconnect();
        previousTab = undefined;
        if (!mobile.matches) return;

        observer.observe(list, {
          subtree: true,
          attributes: true,
          attributeFilter: ['aria-current'],
        });
        revealActiveTab();
      }

      mobile.addEventListener('change', updateViewport);
      updateViewport();
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initialize, { once: true });
  } else {
    initialize();
  }
})();
