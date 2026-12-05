<footer class="site-footer">
    <div class="site-footer__inner">
        <div>
            <p><strong>{{ $siteName }}</strong></p>
            @if ($slogan)
                <p class="site-footer__tagline">{{ $slogan }}</p>
            @endif
        </div>
        <div>
            <h2 class="site-footer__title">Navigasi</h2>
            <ul>
                @foreach ($links as $link)
                    <li><a href="{{ url($link['url']) }}">{{ $link['title'] }}</a></li>
                @endforeach
            </ul>
        </div>
        @foreach (['Kontak' => $contacts, 'Sosial Media' => $socials] as $title => $rows)
            @if ($rows)
                <div>
                    <h2 class="site-footer__title">{{ $title }}</h2>
                    <ul class="site-footer__contact">
                        @foreach ($rows as $contact)
                            <li>
                                <a href="{{ $contact['url'] }}" @if (str_starts_with($contact['url'], 'http')) rel="noopener" target="_blank" @endif>
                                    <span class="site-footer__icon"><x-icon :name="$contact['icon']" :size="16" :solid="true" /></span>
                                    <span class="sr-only">{{ $contact['label'] }}: </span>
                                    <span>{{ $contact['text'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach
    </div>
    @if ($disclaimer)
        <p class="site-footer__disclaimer">{{ $disclaimer }}</p>
    @endif
    <p class="site-footer__bottom">Copyright &copy; {{ now()->year }} {{ $owner }}. Hak cipta dilindungi.</p>
</footer>
