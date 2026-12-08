$(function () {
    const $menuWidget = $("[data-menu-widget]");

    if (!$menuWidget.length) {
        return;
    }

    const $mobileToggle = $menuWidget.find("[data-menu-mobile-toggle]");
    const $mobilePanel = $menuWidget.find("[data-menu-mobile]");
    const desktopBreakpoint = 992;

    const closeDesktopPanels = () => {
        $menuWidget.find(".menu-widget__item.is-open").removeClass("is-open");
    };

    const closeMobilePanels = () => {
        $mobilePanel.find(".menu-widget__mobile-panel.is-open").removeClass("is-open");
    };

    const syncMenuState = () => {
        if (window.innerWidth >= desktopBreakpoint) {
            $mobilePanel.removeClass("is-visible");
            $mobileToggle.attr("aria-expanded", "false");
            closeMobilePanels();
        } else {
            closeDesktopPanels();
        }
    };

    $menuWidget.on("mouseenter focusin", ".menu-widget__item.has-children", function () {
        if (window.innerWidth < desktopBreakpoint) {
            return;
        }

        const $currentItem = $(this);
        $currentItem
            .addClass("is-open")
            .siblings(".menu-widget__item")
            .removeClass("is-open");
    });

    $menuWidget.on("mouseleave", ".menu-widget__item.has-children", function () {
        if (window.innerWidth < desktopBreakpoint) {
            return;
        }

        $(this).removeClass("is-open");
    });

    $(document).on("click", function (event) {
        if (!$(event.target).closest("[data-menu-widget]").length) {
            closeDesktopPanels();
        }
    });

    $mobileToggle.on("click", function () {
        const willOpen = !$mobilePanel.hasClass("is-visible");
        $mobilePanel.toggleClass("is-visible", willOpen);
        $(this).attr("aria-expanded", willOpen ? "true" : "false");
    });

    $menuWidget.on("click", "[data-menu-mobile-trigger]", function () {
        const $panel = $(this).closest(".menu-widget__mobile-panel");
        const willOpen = !$panel.hasClass("is-open");

        $panel.toggleClass("is-open", willOpen);
        $panel.children(".menu-widget__mobile-trigger").attr("aria-expanded", willOpen ? "true" : "false");
    });

    $(window).on("resize", syncMenuState);
    syncMenuState();
});
