<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Beri Rating</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-2xl space-y-6 px-4 sm:px-6 lg:px-8">
            <x-auth-session-status :status="session('status')" />
            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-800">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h1 class="text-lg font-semibold">{{ $booking->trip->originCity->name }} → {{ $booking->trip->destinationCity->name }}</h1>
                <p class="mt-1 text-sm text-slate-600">Driver {{ $booking->trip->driver->first_name }}</p>
                <form method="POST" action="{{ route('bookings.reviews.store', $booking) }}" class="mt-6 space-y-5">
                    @csrf
                    <fieldset>
                        <legend class="text-sm font-medium text-slate-700">Rating (wajib)</legend>
                        <div class="mt-2 flex flex-wrap gap-4">
                            @foreach (range(1, 5) as $rating)
                                <label class="inline-flex cursor-pointer items-center gap-1 rounded-md border border-slate-200 px-3 py-2 hover:bg-amber-50">
                                    <input type="radio" name="rating" value="{{ $rating }}" required @checked((int) old('rating') === $rating) class="text-amber-500 focus:ring-amber-500">
                                    <span>{{ $rating }} ★</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <div>
                        <label for="comment" class="block text-sm font-medium text-slate-700">Ulasan (opsional, maksimal 500 karakter)</label>
                        <textarea id="comment" name="comment" rows="4" maxlength="500" class="mt-2 w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('comment') }}</textarea>
                    </div>
                    <button class="rounded-md bg-indigo-600 px-4 py-2 font-semibold text-white hover:bg-indigo-500">Kirim ulasan</button>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>
