// Document.addEventListener("DOMContentLoaded", () => {
//   const toggleBtn = document.querySelector(".toggle-drawer-left");
//   const closeBtn = document.querySelector(".chapter-close-icon");
//   const chaptersMenu = document.querySelector(".chapters-menu");
//   const lessonIndex = document.querySelector(".lesson-index");
//   const overlay = document.querySelector(".drawer-overlay");

//   const BREAKPOINT = 960;

//   // Toggle Drawer Open / Close
//   function toggleDrawer() {
//     const isDesktop = window.innerWidth > BREAKPOINT;

//     if (isDesktop) {
//       toggleBtn?.classList.toggle("open-drawer");
//     } else {
//       chaptersMenu?.classList.toggle("open-drawer");
//       overlay?.classList.toggle("active");
//     }

//     // Applies to both screen sizes
//     lessonIndex?.classList.toggle("open-drawer");
//   }

//   // Handler specifically for clicking on chaptersMenu on mobile
//   function handleChaptersMenuClick(e) {
//     const isDesktop = window.innerWidth > BREAKPOINT;

//     // Only execute on mobile screens
//     if (!isDesktop) {
//       // Prevents event bubbling if close button or inner links are inside chaptersMenu
//       if (e.target.closest(".chapter-close-icon")) {
//         return;
//       }

//       toggleDrawer();
//     }
//   }

//   // Close All Drawers
//   function closeDrawer() {
//     toggleBtn?.classList.remove("open-drawer");
//     chaptersMenu?.classList.remove("open-drawer");
//     lessonIndex?.classList.remove("open-drawer");
//     overlay?.classList.remove("active");
//   }

//   // Event Listeners
//   toggleBtn?.addEventListener("click", toggleDrawer);
//   chaptersMenu?.addEventListener("click", handleChaptersMenuClick);
//   closeBtn?.addEventListener("click", closeDrawer);
//   overlay?.addEventListener("click", closeDrawer);

//   // Clean up state when resizing across the breakpoint
//   window.addEventListener("resize", () => {
//     closeDrawer();
//   });
// });

document.addEventListener("DOMContentLoaded", () => {
  const toggleBtn = document.querySelector(".toggle-drawer-left");
  const closeBtn = document.querySelector(".chapter-close-icon");
  const chaptersMenu = document.querySelector(".chapters-menu");
  const lessonIndex = document.querySelector(".lesson-index");
  const overlay = document.querySelector(".drawer-overlay");

  const BREAKPOINT = 992;

  // Toggle Drawer Open / Close
  function toggleDrawer() {
    const isDesktop = window.innerWidth > BREAKPOINT;

    if (isDesktop) {
      toggleBtn?.classList.toggle("open-drawer");
    } else {
      chaptersMenu?.classList.toggle("open-drawer");
      overlay?.classList.toggle("active");
    }

    // Applies to both screen sizes
    lessonIndex?.classList.toggle("open-drawer");
  }

  // Handler specifically for clicking on chaptersMenu on mobile
  function handleChaptersMenuClick(e) {
    const isDesktop = window.innerWidth > BREAKPOINT;

    // Only execute on mobile screens
    if (!isDesktop) {
      // Prevents event bubbling if close button or inner links are inside chaptersMenu
      if (e.target.closest(".chapter-close-icon")) {
        return;
      }

      toggleDrawer();
    }
  }

  // Close All Drawers
  function closeDrawer() {
    toggleBtn?.classList.remove("open-drawer");
    chaptersMenu?.classList.remove("open-drawer");
    lessonIndex?.classList.remove("open-drawer");
    overlay?.classList.remove("active");
  }

  // Check on load: if screen width is 960px or less, close all drawers
  if (window.innerWidth <= BREAKPOINT) {
    closeDrawer();
  }

  // Event Listeners
  toggleBtn?.addEventListener("click", toggleDrawer);
  chaptersMenu?.addEventListener("click", handleChaptersMenuClick);
  closeBtn?.addEventListener("click", closeDrawer);
  overlay?.addEventListener("click", closeDrawer);

  // Clean up state when resizing across the breakpoint
  // window.addEventListener("resize", () => {
  //   closeDrawer();
  // });

  // Responsive resize handler
  window.addEventListener("resize", () => {
    if (window.innerWidth <= BREAKPOINT) {
      closeDrawer();
    } else {
      overlay?.classList.remove("active");
    }
  });
});

//  Accordion
document.addEventListener("click", (e) => {
  // Check if clicked element is (or is inside) .courseindex-section-name
  const title = e.target.closest(
    ".courseindex-section-title .courseindex-section-name",
  );
  if (!title) {
    return;
  }

  // Find the header section wrapper
  const titleWrapper = title.closest(".courseindex-section-title");
  if (!titleWrapper) {
    return;
  }

  const parent = titleWrapper.parentElement;
  const content = parent.querySelector(
    ".course-index-section-content-children",
  );

  titleWrapper.classList.toggle("closed");

  if (content) {
    // Toggle the closed class on click
    content.classList.toggle("is-closed");
  }
});

// Custom quiz  wrap

document.addEventListener("DOMContentLoaded", () => {
  const main = document.querySelector('[role="main"]');
  if (!main) {
    return;
  }

  // Select the 3 elements
  const targets = main.querySelectorAll(
    ".custom-check-quiz-result, .tertiary-navigation, .box.quizinfo",
  );
  if (!targets.length) {
    return;
  }

  // Create wrapper
  const wrapper = document.createElement("div");
  wrapper.className = "custom-quiz-wrapper";

  // Insert wrapper before the first target, then move all targets inside it
  targets[0].before(wrapper);
  targets.forEach((el) => wrapper.appendChild(el));
});

//  For my learning page tabs section

// document.addEventListener("DOMContentLoaded", () => {
//   const headersNav = document.querySelector(".stats-header");
//   const contents = [...document.querySelectorAll(".status-content > div")];

//   if (!headersNav) {
//     return;
//   }

//   headersNav.addEventListener("click", (e) => {
//     const clickedHeader = e.target.closest(".stat-header");
//     if (!clickedHeader) {
//       return;
//     }

//     const headers = [...headersNav.children];
//     const index = headers.indexOf(clickedHeader);

//     headers.forEach((h) => h.classList.toggle("active", h === clickedHeader));
//     contents.forEach((c, i) => c.classList.toggle("active", i === index));
//   });
// });

document.addEventListener("DOMContentLoaded", () => {
  const dashboardBlocks = document.querySelectorAll(
    ".block-stablez-my_learning_dashboard",
  );

  dashboardBlocks.forEach((dashboard) => {
    const tabHeaders = dashboard.querySelectorAll(".stats-header .stat-header");
    const tabContents = dashboard.querySelectorAll(".status-content > div");

    tabHeaders.forEach((header) => {
      header.addEventListener("click", (event) => {
        const targetTab = event.currentTarget.dataset.tab;

        tabHeaders.forEach((tab) => tab.classList.remove("active"));

        tabContents.forEach((content) => content.classList.remove("active"));

        event.currentTarget.classList.add("active");

        const targetContent = dashboard.querySelector(`#tab-${targetTab}`);
        if (targetContent) {
          targetContent.classList.add("active");
        }
      });
    });
  });
});

//  For  Course details tabs section

document.addEventListener("DOMContentLoaded", () => {
  const tabs = document.querySelectorAll(".course-detail-tab-item");
  const mainArea = document.querySelector(".stablez-course-main-area");
  const rightSide = document.querySelector(".stablez-course-right-side");

  if (!tabs.length || !mainArea || !rightSide) {
    return;
  }

  tabs.forEach((tab, index) => {
    tab.addEventListener("click", () => {
      tabs.forEach((t) => t.classList.remove("active"));

      tab.classList.add("active");

      const isFirstTab = index === 0;
      mainArea.classList.toggle("active", isFirstTab);
      rightSide.classList.toggle("active", !isFirstTab);
    });
  });
});
