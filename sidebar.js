document.addEventListener("DOMContentLoaded", function () {
  const sidebar = document.getElementById("sidebar");
  const mainContent = document.getElementById("mainContent");
  const sidebarOverlay = document.getElementById("sidebarOverlay");
  const body = document.body;
  const header = document.querySelector("header");

  // Query all possible toggle buttons
  const toggleButtons = document.querySelectorAll(
    "#sidebarToggle, #sidebarToggleOuter, #mobileMenuToggle"
  );

  if (!sidebar || !mainContent || !sidebarOverlay) {
    console.error("Sidebar component not found. Ensure sidebar.php is included.");
    return;
  }

  // --- Tooltip Functionality ---
  function initializeTooltips() {
    const navItems = sidebar.querySelectorAll(".nav-item");
    navItems.forEach((item) => {
      const textSpan = item.querySelector(".sidebar-text");
      if (textSpan && textSpan.textContent.trim() !== "") {
        // Check if a tooltip already exists
        if (item.querySelector(".sidebar-tooltip")) {
          return;
        }
        const tooltip = document.createElement("span");
        tooltip.className = "sidebar-tooltip";
        tooltip.textContent = textSpan.textContent.trim();
        item.appendChild(tooltip);
      }
    });
  }

  // --- Sidebar State Management ---
  function setSidebarState(isCollapsed) {
    sidebar.classList.toggle("collapsed", isCollapsed);
    mainContent.style.marginLeft = isCollapsed ? "5rem" : "16rem";
    if (header) {
      header.style.marginLeft = isCollapsed ? "5rem" : "16rem";
    }
    body.classList.toggle("sidebar-closed", isCollapsed);
    body.classList.toggle("sidebar-open", !isCollapsed);
  }

  function setMobileSidebarState(isOpen) {
    sidebar.classList.toggle("mobile-open", isOpen);
    sidebarOverlay.classList.toggle("active", isOpen);
    body.classList.toggle("sidebar-open", isOpen);
  }

  function toggleSidebar() {
    const isMobile = window.innerWidth <= 767;
    if (isMobile) {
      const isOpen = sidebar.classList.contains("mobile-open");
      setMobileSidebarState(!isOpen);
    } else {
      const isCollapsed = sidebar.classList.contains("collapsed");
      setSidebarState(!isCollapsed);
    }
  }

  // --- Event Listeners ---
  toggleButtons.forEach((button) => {
    if (button) {
      button.addEventListener("click", (e) => {
        e.stopPropagation();
        toggleSidebar();
      });
    }
  });

  sidebarOverlay.addEventListener("click", () => {
    if (window.innerWidth <= 767) {
      setMobileSidebarState(false);
    }
  });

  document.addEventListener("click", (e) => {
    const isMobile = window.innerWidth <= 767;
    if (
      isMobile &&
      sidebar.classList.contains("mobile-open") &&
      !sidebar.contains(e.target)
    ) {
      // Check if the click was outside the sidebar and not on a toggle button
      let isToggleButton = false;
      toggleButtons.forEach((btn) => {
        if (btn && btn.contains(e.target)) {
          isToggleButton = true;
        }
      });
      if (!isToggleButton) {
        setMobileSidebarState(false);
      }
    }
  });

  window.addEventListener("resize", () => {
    const isMobile = window.innerWidth <= 767;
    if (isMobile) {
      // Reset desktop styles
      sidebar.classList.remove("collapsed");
      mainContent.style.marginLeft = "";
      if (header) header.style.marginLeft = "";
      setMobileSidebarState(false); // Ensure mobile sidebar is closed on resize
    } else {
      // Reset mobile styles and set default desktop state
      setMobileSidebarState(false);
      setSidebarState(true); // Default to collapsed on desktop
    }
  });

  // --- Initial Setup ---
  initializeTooltips();
  // Set initial state on load
  if (window.innerWidth > 767) {
    setSidebarState(true); // Start collapsed on desktop
  }
});