<div class="relative" x-data="notificationBell" data-endpoint="{{ route('notifications.summary') }}" data-mark-read-base="{{ url('/notifikasi') }}">
    <button
        type="button"
        @click="open = !open"
        @keydown.escape.window="open = false"
        class="relative inline-flex items-center justify-center rounded-md p-2 text-gray-600 hover:bg-gray-100 hover:text-gray-900"
        aria-label="Notifikasi"
        :aria-expanded="open.toString()"
    >
        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 0 0-4-5.7V5a2 2 0 1 0-4 0v.3A6 6 0 0 0 6 11v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0v1a3 3 0 1 1-6 0v-1m6 0H9" />
        </svg>
        <span
            x-cloak
            x-show="unreadCount > 0"
            x-text="unreadCount > 9 ? '9+' : unreadCount"
            class="absolute -right-0.5 -top-0.5 min-w-5 rounded-full bg-red-600 px-1 text-center text-xs font-bold leading-5 text-white"
        ></span>
    </button>

    <div
        x-cloak
        x-show="open"
        @click.outside="open = false"
        x-transition
        class="absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg"
    >
        <div class="border-b border-gray-100 px-4 py-3 font-semibold text-gray-900">Notifikasi</div>
        <div class="max-h-96 overflow-y-auto">
            <template x-for="notification in notifications" :key="notification.id">
                <div class="border-b border-gray-100 px-4 py-3" :class="{ 'bg-sky-50': !notification.read }">
                    <a :href="'/notifikasi/' + encodeURIComponent(notification.id) + '/buka'" class="block hover:text-[#0F4C81]">
                        <p class="text-sm font-semibold text-gray-900" x-text="notification.title"></p>
                        <p class="mt-1 text-sm text-gray-600" x-text="notification.message"></p>
                        <p class="mt-1 text-xs text-gray-400" x-text="notification.time"></p>
                    </a>
                    <button
                        x-cloak
                        x-show="!notification.read"
                        type="button"
                        @click="markRead(notification)"
                        class="mt-2 text-xs font-semibold text-[#0F4C81] hover:underline"
                    >
                        Tandai sudah dibaca
                    </button>
                </div>
            </template>
            <p x-show="notifications.length === 0" class="px-4 py-5 text-sm text-gray-500">Belum ada notifikasi.</p>
        </div>
        <p x-cloak x-show="error" x-text="error" role="status" class="border-t border-amber-100 bg-amber-50 px-4 py-2 text-xs text-amber-800"></p>
        <a href="{{ route('notifications.index') }}" class="block border-t border-gray-100 px-4 py-3 text-center text-sm font-medium text-indigo-700 hover:bg-gray-50">
            Lihat semua
        </a>
    </div>

    <div
        x-cloak
        x-show="toast"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="translate-x-4 opacity-0"
        x-transition:enter-end="translate-x-0 opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="translate-x-4 opacity-0"
        class="fixed right-4 top-20 z-[90] w-80 max-w-[calc(100vw-2rem)] rounded-2xl border border-sky-100 bg-white p-4 shadow-xl"
        role="status"
        aria-live="polite"
    >
        <div class="flex items-start gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-sky-100 text-[#0F4C81]" aria-hidden="true">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 0 0-4-5.7V5a2 2 0 1 0-4 0v.3A6 6 0 0 0 6 11v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0v1a3 3 0 1 1-6 0v-1m6 0H9" />
                </svg>
            </span>
            <a x-bind:href="toast?.url" class="min-w-0 flex-1">
                <p x-text="toast?.title" class="font-semibold text-[#0F4C81]"></p>
                <p x-text="toast?.message" class="mt-1 text-sm text-slate-600"></p>
            </a>
            <button type="button" @click="toast = null" class="text-slate-400 hover:text-slate-700" aria-label="Tutup notifikasi">×</button>
        </div>
    </div>
</div>
