@extends('account.layout')

@section('account-title', 'My favorites')
@section('account-subtitle', 'Places you have saved for your Phuket trip.')

@section('account-content')
    @if($favorites->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <span class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-600"><i class="fa-regular fa-heart text-lg" aria-hidden="true"></i></span>
            <h2 class="mt-4 font-display text-xl font-bold text-brand-900">No favorites yet</h2>
            <p class="mx-auto mt-1.5 max-w-md text-[15px] text-slate-500">Tap the <span class="font-semibold text-brand-800">Save to favorites</span> button on any beach, restaurant, hotel, club or activity and it will appear here.</p>
            <div class="mt-5 flex flex-wrap justify-center gap-2">
                <a href="/restaurants-phuket/" class="inline-flex items-center justify-center rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Browse restaurants</a>
                <a href="/beaches/" class="inline-flex items-center justify-center rounded-full border border-brand-200 bg-white px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Browse beaches</a>
            </div>
        </div>
    @else
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($favorites as $favorite)
                <div class="flex h-full flex-col gap-3">
                    @include('partials.cards.card', ['item' => $favorite, 'showType' => true])
                    <form method="POST" action="{{ route('favorites.toggle', $favorite->id) }}" class="flex justify-center">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-4 py-2 font-ui text-xs font-semibold text-slate-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600">
                            <i class="fa-solid fa-heart-crack text-[11px]" aria-hidden="true"></i> Remove from favorites
                        </button>
                    </form>
                </div>
            @endforeach
        </div>

        @include('partials.pagination', ['paginator' => $favorites, 'label' => 'Favorites pagination'])
    @endif
@endsection
