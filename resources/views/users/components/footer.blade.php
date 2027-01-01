@if (config('app.portfolio_demo') || config('app.portfolio_learning'))
  <footer class="brand-footer"><div class="brand-frame brand-footer__panel">
    <h2 class="brand-footer__title">Laravel Commerce Lab</h2>
    <p class="brand-footer__desc">Portfolio kỹ thuật cá nhân · Dữ liệu minh họa, không liên kết với nhà bán lẻ.</p>
    <a href="{{ route('blog') }}" class="brand-button-secondary">Góc kỹ thuật</a>
  </div></footer>
@else
<footer class="brand-footer">
  <div class="brand-frame">
    <div class="brand-footer__panel">
      <div class="grid gap-6 lg:grid-cols-[1.2fr,0.8fr] lg:items-end">
        <div>
          <div class="brand-footer__title">HoangHaMobile</div>
          <div class="brand-footer__heading">Khong chi ban hang, chung toi thiet ke trai nghiem cong nghe dang cap cho moi ngay cua ban.</div>
          <p class="brand-footer__desc">
            Storefront duoc xay dung theo huong hien dai, minh bach va tao cam hung mua sam: de tim, de so sanh, de chot don va de quay lai.
          </p>
        </div>
        <div class="page-hero__actions lg:justify-end lg:mt-0">
          <a href="{{ route('search') }}" class="brand-button">
            <i class="fas fa-compass"></i> Khám phá sản phẩm
          </a>
          <a href="{{ route('contact') }}" class="brand-button-secondary">
            <i class="fas fa-headset"></i> Gặp đội ngũ hỗ trợ
          </a>
        </div>
      </div>

      <div class="brand-footer__grid">
        <div>
          <h3 class="brand-footer__title">Lien he nhanh</h3>
          <div class="brand-footer__contact">
            <div class="brand-footer__contact-item"><i class="fas fa-location-dot mt-1"></i><span>123 Duong ABC, Quan XYZ, TP. Ho Chi Minh</span></div>
            <div class="brand-footer__contact-item"><i class="fas fa-phone-volume mt-1"></i><span>1900 1234 - Ho tro 8:00 den 22:00 moi ngay</span></div>
            <div class="brand-footer__contact-item"><i class="fas fa-envelope-open-text mt-1"></i><span>support@hoanghamobile.com</span></div>
          </div>
        </div>

        <div>
          <h3 class="brand-footer__title">Thong tin</h3>
          @if(!empty($footerMenu))
            <ul class="brand-footer__list">
              @foreach($footerMenu as $item)
                <li><a href="{{ $item['url'] ?? '#' }}">{{ $item['label'] }}</a></li>
              @endforeach
            </ul>
          @endif
        </div>

        <div>
          <h3 class="brand-footer__title">Ho tro khach hang</h3>
          @if(!empty($sidebarMenu))
            <ul class="brand-footer__list">
              @foreach($sidebarMenu as $item)
                <li><a href="{{ $item['url'] ?? '#' }}">{{ $item['label'] }}</a></li>
              @endforeach
            </ul>
          @endif
        </div>
      </div>

      <div class="brand-footer__bottom">
        <span>&copy; 2026 HoangHaMobile. All rights reserved.</span>
        <span>Fast delivery. Authentic products. Premium support.</span>
      </div>
    </div>
  </div>
</footer>

@endif
