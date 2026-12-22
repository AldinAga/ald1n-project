{{-- Instagram slides of one product; rendered only for users who may edit it. $igSlides: ['reason' => ?string, 'urls' => list<string>]. --}}
<details class="a1-card a1-cat-ig" data-ig-slides>
    <summary class="a1-h2">Instagram slajdovi</summary>
    @if($igSlides['reason'] !== null)
        <p class="a1-muted" data-ig-slides-reason>{{ $igSlides['reason'] }}</p>
    @else
        <div class="a1-cat-manage">
            <button class="a1-btn a1-btn--sm" type="button" data-ig-slides-copy>Kopiraj linkove</button>
            <span class="a1-cat-copy-status" data-ig-slides-status aria-live="polite"></span>
        </div>
        <ul class="a1-cat-ig__grid">
            @foreach($igSlides['urls'] as $url)
                <li>
                    {{-- loading="lazy" inside a closed <details>: the slide is not requested (or drawn) until it is opened. --}}
                    <img src="{{ $url }}" width="216" height="270" loading="lazy" decoding="async" alt="Instagram slajd {{ $loop->iteration }} od {{ $loop->count }}">
                    <a class="a1-btn a1-btn--sm" href="{{ $url }}" download="{{ $product->sku }}-{{ $loop->iteration }}.jpg" data-ig-slide-link aria-label="Preuzmi slajd {{ $loop->iteration }}">Preuzmi {{ $loop->iteration }}</a>
                </li>
            @endforeach
        </ul>
        <script nonce="{{ request()->attributes->get('_csp_nonce') }}">
        (() => {
            const root = document.querySelector('[data-ig-slides]');
            const status = root?.querySelector('[data-ig-slides-status]');
            root?.querySelector('[data-ig-slides-copy]')?.addEventListener('click', async () => {
                // .href is the absolute address, which is what gets pasted elsewhere.
                const links = Array.from(root.querySelectorAll('[data-ig-slide-link]'), (link) => link.href).join('\n');
                try {
                    await navigator.clipboard.writeText(links);
                    status.textContent = 'Linkovi su kopirani.';
                } catch {
                    status.textContent = 'Kopiranje linkova nije uspelo.';
                }
            });
        })();
        </script>
    @endif
</details>
