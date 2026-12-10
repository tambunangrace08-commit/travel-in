@if ($isAdmin)
    <x-admin-layout>
        @include('notifications._list')
    </x-admin-layout>
@else
    <x-app-layout>
        <x-slot name="header">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Notifikasi</h2>
        </x-slot>
        @include('notifications._list')
    </x-app-layout>
@endif
