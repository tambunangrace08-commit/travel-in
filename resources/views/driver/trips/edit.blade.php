<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Edit Perjalanan</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            @include('driver.trips._form', [
                'action' => route('driver.trips.update', $trip),
                'editing' => true,
            ])
        </div>
    </div>
</x-app-layout>
