$(document).ready(function () {
  $('.filter-btn').click(function () {
    const category = $(this).data('category');

    $(this).siblings().removeClass('bg-gray-900 text-white');
    $(this).addClass('bg-gray-900 text-white');
    $('.blog-item').each(function () {
      if (category === 'all' || $(this).data('category') === category) {
        $(this).show();
      } else {
        $(this).hide();
      }
    });

    // check case no have article
    const visibleArticles = $('.blog-item:visible').length;
    const $noArticle = $('.no-article');
    const $viewMoreBtn = $('a.block');

    if (visibleArticles === 0) {
      $noArticle.show();
      $viewMoreBtn.hide();
    } else {
      $noArticle.hide();
      $viewMoreBtn.show();
      $viewMoreBtn.attr('href', '/blog/' + category)
    }
  });

  $('[data-banner-slider]').each(function () {
    const $slider = $(this);
    const $slides = $slider.find('[data-banner-slide]');
    const $dots = $slider.find('[data-banner-dot]');
    const $prevButton = $slider.find('[data-banner-prev]');
    const $nextButton = $slider.find('[data-banner-next]');

    if ($slides.length <= 1) {
      return;
    }

    let activeIndex = 0;
    let autoplayTimer = null;

    const renderSlide = (nextIndex) => {
      activeIndex = (nextIndex + $slides.length) % $slides.length;

      $slides.each(function (index) {
        const isActive = index === activeIndex;
        $(this)
          .toggleClass('is-active', isActive)
          .attr('aria-hidden', isActive ? 'false' : 'true')
          .attr('tabindex', isActive ? '0' : '-1');
      });

      $dots.each(function (index) {
        const isActive = index === activeIndex;
        $(this)
          .toggleClass('is-active', isActive)
          .attr('aria-selected', isActive ? 'true' : 'false');
      });
    };

    const startAutoplay = () => {
      window.clearInterval(autoplayTimer);
      autoplayTimer = window.setInterval(() => {
        renderSlide(activeIndex + 1);
      }, 5000);
    };

    const stopAutoplay = () => {
      window.clearInterval(autoplayTimer);
    };

    $prevButton.on('click', function () {
      renderSlide(activeIndex - 1);
      startAutoplay();
    });

    $nextButton.on('click', function () {
      renderSlide(activeIndex + 1);
      startAutoplay();
    });

    $dots.on('click', function () {
      const dotIndex = Number($(this).data('banner-dot'));
      renderSlide(dotIndex);
      startAutoplay();
    });

    $slider.on('mouseenter focusin', stopAutoplay);
    $slider.on('mouseleave focusout', startAutoplay);

    renderSlide(0);
    startAutoplay();
  });
});
