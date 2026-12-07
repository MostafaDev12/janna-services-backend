{{--
    Janna's default paginator view (registered in AppServiceProvider), Bootstrap 5 markup.

    - One control set for every screen size (no separate mobile/desktop copies).
    - Public pages: centered, labels in the current language, arrows follow RTL/LTR.
    - Admin pages (routes named admin.*): English and LTR like the rest of the dashboard,
      laid out under the table: result summary at the start, page buttons at the end.
    - Narrow space (CSS container query on the available width, so it also works inside
      the admin content area next to the sidebar): previous/next show the arrow only (the
      label stays for screen readers) and pages more than one step from the current page
      collapse into "…", so the control stays on one line instead of overflowing.
    - Styles: resources/views/pagination/styles.blade.php (included by both layouts).
--}}
@if ($paginator->hasPages())
    @php
        $isAdmin = request()->routeIs('admin.*');
        $locale = $isAdmin ? 'en' : app()->getLocale();
        $isRtl = ! $isAdmin && $locale === 'ar';
        $t = fn (string $key, array $replace = []) => __('pagination.'.$key, $replace, $locale);

        $chevronLeft = 'M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0z';
        $chevronRight = 'M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708z';
        // "Previous" points back along the reading direction: left in LTR, right in RTL.
        $prevPath = $isRtl ? $chevronRight : $chevronLeft;
        $nextPath = $isRtl ? $chevronLeft : $chevronRight;

        // Flatten Laravel's elements into page / ellipsis items. "far" pages (more than one
        // step from the current page, except the first and the last) are hidden when space is
        // narrow; a narrow-only "…" marks where such a run starts, and Laravel's own "…" is
        // hidden when narrow if it would sit next to that one.
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $items = [];
        $narrowGap = false; // the last item visible in narrow mode is an ellipsis
        foreach ($elements as $element) {
            if (is_string($element)) {
                $items[] = ['type' => 'dots', 'class' => $narrowGap ? ' janna-pagination__far' : ''];
                $narrowGap = true;
                continue;
            }
            foreach ($element as $page => $url) {
                $far = $page !== 1 && $page !== $last && abs($page - $current) > 1;
                if ($far && ! $narrowGap) {
                    $items[] = ['type' => 'dots', 'class' => ' janna-pagination__narrow'];
                }
                $items[] = ['type' => 'page', 'page' => $page, 'url' => $url, 'class' => $far ? ' janna-pagination__far' : ''];
                $narrowGap = $far;
            }
        }
        $icon = fn (string $path) => '<svg class="janna-pagination__icon" width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" focusable="false"><path fill-rule="evenodd" d="'.$path.'"/></svg>';
    @endphp

    <nav class="janna-pagination {{ $isAdmin ? 'janna-pagination--admin' : 'janna-pagination--public' }}"
         aria-label="{{ $t('navigation') }}">
        <p class="janna-pagination__summary">
            {!! $t('showing', [
                'first' => '<span class="fw-semibold">'.$paginator->firstItem().'</span>',
                'last'  => '<span class="fw-semibold">'.$paginator->lastItem().'</span>',
                'total' => '<span class="fw-semibold">'.$paginator->total().'</span>',
            ]) !!}
        </p>

        <ul class="pagination">
            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <li class="page-item disabled" aria-disabled="true">
                    <span class="page-link page-link--step">{!! $icon($prevPath) !!}<span class="janna-pagination__label">{{ $t('previous_label') }}</span></span>
                </li>
            @else
                <li class="page-item">
                    <a class="page-link page-link--step" href="{{ $paginator->previousPageUrl() }}" rel="prev">{!! $icon($prevPath) !!}<span class="janna-pagination__label">{{ $t('previous_label') }}</span></a>
                </li>
            @endif

            {{-- Pages --}}
            @foreach ($items as $item)
                @if ($item['type'] === 'dots')
                    <li class="page-item disabled{{ $item['class'] }}" aria-hidden="true"><span class="page-link page-link--gap">…</span></li>
                @elseif ($item['page'] === $current)
                    <li class="page-item active{{ $item['class'] }}" aria-current="page">
                        <span class="page-link"><span class="visually-hidden">{{ $t('page', ['page' => '']) }}</span>{{ $item['page'] }}</span>
                    </li>
                @else
                    <li class="page-item{{ $item['class'] }}">
                        <a class="page-link" href="{{ $item['url'] }}" aria-label="{{ $t('go_to_page', ['page' => $item['page']]) }}">{{ $item['page'] }}</a>
                    </li>
                @endif
            @endforeach

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <li class="page-item">
                    <a class="page-link page-link--step" href="{{ $paginator->nextPageUrl() }}" rel="next"><span class="janna-pagination__label">{{ $t('next_label') }}</span>{!! $icon($nextPath) !!}</a>
                </li>
            @else
                <li class="page-item disabled" aria-disabled="true">
                    <span class="page-link page-link--step"><span class="janna-pagination__label">{{ $t('next_label') }}</span>{!! $icon($nextPath) !!}</span>
                </li>
            @endif
        </ul>
    </nav>
@endif
