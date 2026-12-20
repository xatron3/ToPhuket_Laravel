@if($content->isFavoritable())
    <div class="mt-4">
        @auth
            <form method="POST" action="{{ route('favorites.toggle', $content->id) }}" class="inline-flex">
                @csrf
                <button type="submit" aria-pressed="{{ $isFavorited ? 'true' : 'false' }}" class="inline-flex items-center gap-2 rounded-full px-4 py-2 font-card text-sm font-medium transition {{ $isFavorited ? 'bg-sand text-brand-900 hover:bg-white' : 'border border-white/25 bg-white/10 text-white hover:bg-white/20' }}">
                    <i class="{{ $isFavorited ? 'fa-solid' : 'fa-regular' }} fa-heart text-[13px]" aria-hidden="true"></i>
                    {{ $isFavorited ? 'Saved to favorites' : 'Save to favorites' }}
                    @if(($favoritesCount ?? 0) > 0)
                        <span class="font-ui text-[11px] opacity-80">{{ $favoritesCount }}</span>
                    @endif
                </button>
            </form>
        @else
            <a href="{{ route('account.login') }}" class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-4 py-2 font-card text-sm font-medium text-white transition hover:bg-white/20">
                <i class="fa-regular fa-heart text-[13px]" aria-hidden="true"></i>
                Sign in to save
                @if(($favoritesCount ?? 0) > 0)
                    <span class="font-ui text-[11px] opacity-80">{{ $favoritesCount }}</span>
                @endif
            </a>
        @endauth
    </div>
@endif
