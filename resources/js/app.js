import './bootstrap';

import Alpine from 'alpinejs';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

window.L = L;
window.Alpine = Alpine;

let lastNominatimRequestAt = 0;
let nominatimQueue = Promise.resolve();
let routingMachinePromise;
const fetchNominatim = (url) => {
    const request = nominatimQueue.then(async () => {
        const delay = Math.max(0, 1000 - (Date.now() - lastNominatimRequestAt));
        if (delay > 0) {
            await new Promise((resolve) => window.setTimeout(resolve, delay));
        }
        lastNominatimRequestAt = Date.now();
        return fetch(url);
    });
    nominatimQueue = request.then(() => undefined, () => undefined);
    return request;
};

const loadLeafletRoutingMachine = () => {
    if (L.Routing) {
        return Promise.resolve();
    }

    if (!routingMachinePromise) {
        routingMachinePromise = new Promise((resolve, reject) => {
            if (!document.getElementById('leaflet-routing-machine-css')) {
                const stylesheet = document.createElement('link');
                stylesheet.id = 'leaflet-routing-machine-css';
                stylesheet.rel = 'stylesheet';
                stylesheet.href = 'https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.css';
                document.head.appendChild(stylesheet);
            }

            const script = document.createElement('script');
            script.src = 'https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.js';
            script.async = true;
            script.onload = () => L.Routing
                ? resolve()
                : reject(new Error('Leaflet Routing Machine tidak tersedia.'));
            script.onerror = () => reject(new Error('Leaflet Routing Machine gagal dimuat.'));
            document.head.appendChild(script);
        });
    }

    return routingMachinePromise;
};

Alpine.data('notificationBell', () => ({
    endpoint: '',
    markReadBase: '',
    open: false,
    unreadCount: 0,
    notifications: [],
    intervalId: null,
    loading: false,
    hasLoaded: false,
    error: '',
    toast: null,
    toastTimeoutId: null,

    init() {
        this.endpoint = this.$el.dataset.endpoint;
        this.markReadBase = this.$el.dataset.markReadBase;
        this.refresh();
        this.syncPolling();
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                this.refresh();
            }
            this.syncPolling();
        });
    },

    destroy() {
        window.clearInterval(this.intervalId);
        window.clearTimeout(this.toastTimeoutId);
    },

    syncPolling() {
        if (document.visibilityState === 'visible' && this.intervalId === null) {
            this.intervalId = window.setInterval(() => this.refresh(), 15000);
        } else if (document.visibilityState !== 'visible' && this.intervalId !== null) {
            window.clearInterval(this.intervalId);
            this.intervalId = null;
        }
    },

    async refresh() {
        if (this.loading || document.visibilityState !== 'visible') {
            return;
        }

        this.loading = true;
        try {
            const response = await fetch(this.endpoint, {
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken(),
                },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                throw new Error('Notifikasi gagal dimuat.');
            }

            const data = await response.json();
            const notifications = Array.isArray(data.notifications) ? data.notifications : [];
            if (this.hasLoaded) {
                const knownIds = new Set(this.notifications.map((notification) => notification.id));
                const newest = notifications.find((notification) => !knownIds.has(notification.id) && !notification.read);
                if (newest) {
                    this.showToast(newest);
                }
            }
            this.unreadCount = Number(data.unread_count) || 0;
            this.notifications = notifications;
            this.hasLoaded = true;
            this.error = '';
        } catch (error) {
            this.error = error instanceof Error ? error.message : 'Notifikasi gagal dimuat.';
        } finally {
            this.loading = false;
        }
    },

    csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    },

    showToast(notification) {
        this.toast = notification;
        window.clearTimeout(this.toastTimeoutId);
        this.toastTimeoutId = window.setTimeout(() => {
            this.toast = null;
        }, 5000);
    },

    async markRead(notification) {
        if (notification.read || notification.marking) {
            return;
        }

        notification.marking = true;
        try {
            const response = await fetch(`${this.markReadBase}/${encodeURIComponent(notification.id)}/dibaca`, {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken(),
                },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                throw new Error('Notifikasi belum dapat ditandai dibaca.');
            }

            notification.read = true;
            this.unreadCount = Math.max(0, this.unreadCount - 1);
            this.error = '';
        } catch (error) {
            this.error = error instanceof Error ? error.message : 'Notifikasi belum dapat ditandai dibaca.';
        } finally {
            notification.marking = false;
        }
    },
}));

Alpine.data('bookingJourneyTracker', () => ({
    statusUrl: '',
    status: 'menunggu_driver',
    statusLabel: 'Mencari driver',
    badgeColor: '#64748B',
    times: {},
    driver: {},
    origin: '',
    destination: '',
    pickup: '',
    totalPrice: 0,
    hasReview: false,
    completionOpen: false,
    reviewSubmitting: false,
    pollError: '',
    bookingStatus: 'pending',
    intervalId: null,
    requestPending: false,
    start() {
        const data = this.$el.dataset;
        this.statusUrl = data.statusUrl;
        this.status = data.initialStatus;
        this.bookingStatus = data.initialBookingStatus;
        this.statusLabel = this.labelFor(this.status);
        this.badgeColor = this.colorFor(this.status);
        this.times = {
            menunggu_driver: data.waitingTime,
            driver_menuju_lokasi: data.enrouteTime,
            sudah_dijemput: data.pickedUpTime,
            sudah_diantar: data.deliveredTime,
        };
        this.driver = {
            name: data.driverName,
            initials: data.driverInitials,
            photoUrl: data.driverPhoto,
            licensePlate: data.licensePlate,
        };
        this.origin = data.origin;
        this.destination = data.destination;
        this.pickup = data.pickup;
        this.totalPrice = Number(data.totalPrice) || 0;
        this.hasReview = data.initialReview === '1';
        this.completionOpen = data.autoOpen === '1' && this.status === 'sudah_diantar' && !this.hasReview;

        if (this.status !== 'sudah_diantar' && ['pending', 'accepted'].includes(this.bookingStatus)) {
            this.refresh();
            this.intervalId = window.setInterval(() => {
                if (document.visibilityState === 'visible') {
                    this.refresh();
                }
            }, 5000);
        }
    },

    get formattedTotalPrice() {
        return new Intl.NumberFormat('id-ID').format(this.totalPrice);
    },

    positionFor(status) {
        return ['menunggu_driver', 'driver_menuju_lokasi', 'sudah_dijemput', 'sudah_diantar'].indexOf(status);
    },

    stepStyle(step) {
        const stepPosition = this.positionFor(step);
        const currentPosition = this.positionFor(this.status);
        if (stepPosition < currentPosition) {
            return 'background-color:#0F4C81;color:white;border-color:#0F4C81';
        }
        if (stepPosition === currentPosition) {
            return 'background-color:#29ABE2;color:white;border-color:#29ABE2';
        }
        return 'background-color:white;color:#94A3B8;border-color:#CBD5E1';
    },

    timeFor(status) {
        return this.times[status] || '';
    },

    timeLabelFor(status) {
        return this.timeFor(status)
            || (this.positionFor(status) <= this.positionFor(this.status) ? 'Waktu tidak tersedia' : 'Menunggu');
    },

    labelFor(status) {
        return {
            menunggu_driver: 'Mencari driver',
            driver_menuju_lokasi: 'Driver menuju lokasi',
            sudah_dijemput: 'Sudah dijemput',
            sudah_diantar: 'Sampai tujuan',
        }[status] || 'Status perjalanan';
    },

    colorFor(status) {
        return {
            menunggu_driver: '#64748B',
            driver_menuju_lokasi: '#29ABE2',
            sudah_dijemput: '#0F4C81',
            sudah_diantar: '#6AB04C',
        }[status] || '#64748B';
    },

    async refresh() {
        if (this.requestPending) {
            return;
        }

        this.requestPending = true;
        try {
            const response = await fetch(this.statusUrl, {
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                throw new Error(response.status === 403 || response.status === 404
                    ? 'Status pesanan tidak dapat diakses.'
                    : 'Status perjalanan belum dapat diperbarui.');
            }

            const data = await response.json();
            if (this.positionFor(data.status) < this.positionFor(this.status)) {
                return;
            }

            const changed = this.status !== data.status;
            this.bookingStatus = data.booking_status;
            this.status = data.status;
            this.statusLabel = data.label;
            this.badgeColor = data.badge_color;
            this.times = data.times;
            this.driver = {
                name: data.driver.name,
                initials: data.driver.initials,
                photoUrl: data.driver.photo_url || '',
                licensePlate: data.driver.license_plate || '',
            };
            this.origin = data.origin;
            this.destination = data.destination;
            this.pickup = data.pickup_address || 'Lokasi jemput belum tersedia';
            this.totalPrice = Number(data.total_price) || 0;
            this.hasReview = data.has_review === true;
            this.pollError = '';

            if (['rejected', 'cancelled'].includes(this.bookingStatus)) {
                window.clearInterval(this.intervalId);
                this.intervalId = null;
                this.pollError = 'Pesanan ini sudah tidak aktif.';
            }

            if (this.status === 'sudah_diantar') {
                window.clearInterval(this.intervalId);
                this.intervalId = null;
                if (changed && !this.hasReview) {
                    this.completionOpen = true;
                }
            }
        } catch (error) {
            this.pollError = error instanceof Error ? error.message : 'Status perjalanan belum dapat diperbarui.';
            if (this.pollError === 'Status pesanan tidak dapat diakses.') {
                window.clearInterval(this.intervalId);
                this.intervalId = null;
            }
        } finally {
            this.requestPending = false;
        }
    },

    destroy() {
        window.clearInterval(this.intervalId);
    },
}));

Alpine.data('passengerSearchLocation', (config) => ({
    latitude: config.latitude ?? '',
    longitude: config.longitude ?? '',
    message: '',

    useCurrentLocation() {
        if (!navigator.geolocation) {
            this.message = 'Peramban tidak mendukung GPS. Anda tetap dapat mencari perjalanan tanpa lokasi.';

            return;
        }

        this.message = 'Mengambil lokasi Anda...';
        navigator.geolocation.getCurrentPosition(
            (position) => {
                this.latitude = position.coords.latitude.toFixed(7);
                this.longitude = position.coords.longitude.toFixed(7);
                const sort = this.$root.querySelector('[name="urut"]');
                if (sort) {
                    sort.value = 'terdekat';
                }
                this.message = 'Lokasi digunakan untuk mengurutkan perjalanan dari yang terdekat.';
            },
            (error) => {
                this.message = error.code === error.PERMISSION_DENIED
                    ? 'Izin lokasi ditolak. Anda tetap dapat mencari perjalanan tanpa lokasi.'
                    : error.code === error.TIMEOUT
                        ? 'Waktu mengambil lokasi habis. Anda tetap dapat memilih kota asal.'
                        : 'Lokasi tidak dapat diambil. Anda tetap dapat memilih kota asal.';
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 },
        );
    },

    clearLocation() {
        this.latitude = '';
        this.longitude = '';
        this.message = 'Lokasi dihapus. Hasil tetap dapat dicari berdasarkan kota asal.';
    },
}));

Alpine.data('driverLocationMap', (config) => {
    let map;
    let marker;
    let searchTimer;
    let locationRequestTimer;
    let locationRequestId = 0;
    let searchRequestId = 0;
    let reverseRequestId = 0;

    return {
        latitude: config.latitude ?? '',
        longitude: config.longitude ?? '',
        address: config.address ?? '',
        query: '',
        results: [],
        message: '',
        locating: false,
        selected: config.latitude !== null
            && config.longitude !== null
            && config.latitude !== ''
            && config.longitude !== ''
            && Number.isFinite(Number(config.latitude))
            && Number.isFinite(Number(config.longitude)),

        init() {
            this.$nextTick(() => {
                const start = this.selected
                    ? [Number(this.latitude), Number(this.longitude)]
                    : [Number(config.centerLatitude), Number(config.centerLongitude)];
                map = L.map(this.$refs.map).setView(start, 14);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap',
                    maxZoom: 19,
                }).addTo(map);
                if (this.selected) {
                    marker = L.marker(start, { draggable: !config.disabled }).addTo(map);
                }
                if (!config.disabled) {
                    marker?.on('dragend', () => this.updatePoint(marker.getLatLng()));
                    map.on('click', (event) => this.updatePoint(event.latlng));
                }
                map.invalidateSize();
                if (!this.selected) {
                    this.message = 'Klik peta atau geser marker untuk memilih lokasi penjemputan.';
                }
            });
        },

        updatePoint(point) {
            if (config.disabled) {
                return;
            }

            this.latitude = point.lat.toFixed(7);
            this.longitude = point.lng.toFixed(7);
            this.selected = true;
            this.address = '';
            if (marker) {
                marker.setLatLng(point);
            } else {
                marker = L.marker(point, { draggable: !config.disabled }).addTo(map);
                marker.on('dragend', () => this.updatePoint(marker.getLatLng()));
            }
            this.reverseGeocode(point);
        },

        useSavedLocation() {
            if (config.savedLatitude === null || config.savedLongitude === null) {
                return;
            }

            const point = L.latLng(Number(config.savedLatitude), Number(config.savedLongitude));
            map.setView(point, 16);
            this.latitude = point.lat.toFixed(7);
            this.longitude = point.lng.toFixed(7);
            this.address = config.savedAddress ?? '';
            this.selected = true;
            if (marker) {
                marker.setLatLng(point);
            } else {
                marker = L.marker(point, { draggable: !config.disabled }).addTo(map);
                marker.on('dragend', () => this.updatePoint(marker.getLatLng()));
            }
            this.message = this.address ? '' : 'Mencari alamat lokasi...';
            if (!this.address) {
                this.reverseGeocode(point);
            }
        },

        async reverseGeocode(point) {
            const requestId = ++reverseRequestId;
            this.message = 'Mencari alamat lokasi...';
            try {
                const params = new URLSearchParams({
                    format: 'jsonv2',
                    lat: point.lat,
                    lon: point.lng,
                    'accept-language': 'id',
                });
                const response = await fetchNominatim(`https://nominatim.openstreetmap.org/reverse?${params}`);
                if (!response.ok) {
                    throw new Error('Layanan alamat tidak tersedia.');
                }
                const result = await response.json();
                if (requestId !== reverseRequestId) {
                    return;
                }
                this.address = (result.display_name ?? '').slice(0, 255);
                this.message = this.address
                    ? ''
                    : 'Alamat tidak ditemukan. Koordinat tetap tersimpan; Anda dapat memilih titik lain.';
            } catch {
                if (requestId === reverseRequestId) {
                    this.message = 'Alamat otomatis gagal dimuat. Koordinat tetap tersimpan.';
                }
            }
        },

        searchAddress() {
            window.clearTimeout(searchTimer);
            if (this.query.trim().length < 3) {
                searchRequestId += 1;
                this.results = [];

                return;
            }

            const requestId = ++searchRequestId;
            searchTimer = window.setTimeout(async () => {
                try {
                    const params = new URLSearchParams({
                        format: 'jsonv2',
                        q: this.query.trim(),
                        countrycodes: 'id',
                        limit: '5',
                        'accept-language': 'id',
                    });
                    const response = await fetchNominatim(`https://nominatim.openstreetmap.org/search?${params}`);
                    if (!response.ok) {
                        throw new Error('Layanan pencarian tidak tersedia.');
                    }
                    const results = await response.json();
                    if (requestId !== searchRequestId) {
                        return;
                    }
                    this.results = results;
                    this.message = this.results.length
                        ? ''
                        : 'Tempat tidak ditemukan. Anda tetap dapat memilih titik pada peta.';
                } catch {
                    if (requestId === searchRequestId) {
                        this.results = [];
                        this.message = 'Pencarian alamat gagal. Anda tetap dapat memilih titik pada peta.';
                    }
                }
            }, 500);
        },

        chooseResult(result) {
            const point = L.latLng(Number(result.lat), Number(result.lon));
            map.setView(point, 16);
            this.query = result.display_name;
            this.results = [];
            this.updatePoint(point);
        },

        useCurrentLocation() {
            if (!window.isSecureContext) {
                this.message = 'Lokasi hanya dapat diakses melalui HTTPS atau localhost. Pilih lokasi secara manual pada peta.';

                return;
            }

            if (!navigator.geolocation) {
                this.message = 'Peramban tidak mendukung GPS. Pilih lokasi secara manual pada peta.';

                return;
            }

            window.clearTimeout(locationRequestTimer);
            const requestId = ++locationRequestId;
            this.locating = true;
            this.message = 'Mengambil lokasi Anda. Pastikan izin lokasi browser aktif...';
            locationRequestTimer = window.setTimeout(() => {
                if (requestId !== locationRequestId) {
                    return;
                }

                locationRequestId += 1;
                this.locating = false;
                this.message = 'Lokasi belum berhasil diambil. Periksa izin lokasi dan GPS perangkat, atau pilih titik secara manual pada peta.';
            }, 25000);

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    if (requestId !== locationRequestId) {
                        return;
                    }

                    window.clearTimeout(locationRequestTimer);
                    this.locating = false;
                    if (!map) {
                        this.message = 'Peta belum siap. Tunggu sebentar lalu coba lagi.';

                        return;
                    }

                    const point = L.latLng(position.coords.latitude, position.coords.longitude);
                    map.setView(point, 16);
                    this.updatePoint(point);
                },
                (error) => {
                    if (requestId !== locationRequestId) {
                        return;
                    }

                    window.clearTimeout(locationRequestTimer);
                    this.locating = false;
                    this.message = error.code === error.PERMISSION_DENIED
                        ? 'Izin lokasi ditolak. Izinkan akses lokasi untuk situs ini di pengaturan browser, lalu coba lagi.'
                        : error.code === error.TIMEOUT
                            ? 'Waktu mengambil lokasi habis. Periksa GPS perangkat, lalu coba lagi atau pilih lokasi manual.'
                            : 'Lokasi GPS tidak tersedia. Aktifkan layanan lokasi perangkat atau pilih lokasi manual.';
                },
                { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 },
            );
        },

        destroy() {
            window.clearTimeout(searchTimer);
            window.clearTimeout(locationRequestTimer);
            locationRequestId += 1;
            map?.remove();
        },
    };
});

Alpine.data('pickupMap', (config) => {
    let map;
    let marker;
    let searchTimer;
    let searchRequestId = 0;
    let reverseRequestId = 0;

    return {
        latitude: config.latitude ?? '',
        longitude: config.longitude ?? '',
        address: config.address ?? '',
        query: '',
        results: [],
        message: '',
        selected: config.latitude !== null
            && config.longitude !== null
            && config.latitude !== ''
            && config.longitude !== ''
            && Number.isFinite(Number(config.latitude))
            && Number.isFinite(Number(config.longitude)),
        addressEdited: false,

        init() {
            this.$nextTick(() => {
                map = L.map(this.$refs.map).setView(
                    [Number(config.originLatitude), Number(config.originLongitude)],
                    13,
                );
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap',
                    maxZoom: 19,
                }).addTo(map);
                marker = L.marker(
                    this.selected
                        ? [Number(this.latitude), Number(this.longitude)]
                        : [Number(config.originLatitude), Number(config.originLongitude)],
                    { draggable: true },
                ).addTo(map);
                marker.on('dragend', () => this.updatePoint(marker.getLatLng()));
                map.on('click', (event) => this.updatePoint(event.latlng));
                map.invalidateSize();
                if (this.selected) {
                    map.setView([Number(this.latitude), Number(this.longitude)]);
                    window.dispatchEvent(new CustomEvent('pickup-selected'));
                }
            });
        },

        updatePoint(point) {
            this.latitude = point.lat.toFixed(7);
            this.longitude = point.lng.toFixed(7);
            this.selected = true;
            this.addressEdited = false;
            marker.setLatLng(point);
            window.dispatchEvent(new CustomEvent('pickup-selected'));
            this.reverseGeocode(point);
        },

        async reverseGeocode(point) {
            const requestId = ++reverseRequestId;
            this.message = 'Mencari alamat titik jemput...';
            try {
                const params = new URLSearchParams({
                    format: 'jsonv2',
                    lat: point.lat,
                    lon: point.lng,
                    'accept-language': 'id',
                });
                const response = await fetchNominatim(`https://nominatim.openstreetmap.org/reverse?${params}`);
                if (!response.ok) {
                    throw new Error('Layanan alamat tidak tersedia.');
                }
                const result = await response.json();
                if (requestId !== reverseRequestId || this.addressEdited) {
                    return;
                }
                if (result.display_name) {
                    this.address = result.display_name.slice(0, 255);
                    this.message = '';
                } else {
                    this.message = 'Alamat tidak ditemukan. Silakan isi alamat secara manual.';
                }
            } catch {
                if (requestId === reverseRequestId) {
                    this.message = 'Alamat otomatis gagal dimuat. Silakan isi alamat secara manual.';
                }
            }
        },

        searchAddress() {
            window.clearTimeout(searchTimer);
            if (this.query.trim().length < 3) {
                searchRequestId += 1;
                this.results = [];
                return;
            }
            const requestId = ++searchRequestId;
            searchTimer = window.setTimeout(async () => {
                try {
                    const params = new URLSearchParams({
                        format: 'jsonv2',
                        q: this.query.trim(),
                        countrycodes: 'id',
                        limit: '5',
                        'accept-language': 'id',
                    });
                    const response = await fetchNominatim(`https://nominatim.openstreetmap.org/search?${params}`);
                    if (!response.ok) {
                        throw new Error('Layanan pencarian tidak tersedia.');
                    }
                    const results = await response.json();
                    if (requestId !== searchRequestId) {
                        return;
                    }
                    this.results = results;
                    this.message = this.results.length ? '' : 'Tempat tidak ditemukan. Geser peta untuk memilih titik.';
                } catch {
                    if (requestId === searchRequestId) {
                        this.results = [];
                        this.message = 'Pencarian alamat gagal. Anda tetap dapat memilih titik pada peta.';
                    }
                }
            }, 500);
        },

        chooseResult(result) {
            const point = L.latLng(Number(result.lat), Number(result.lon));
            map.setView(point, 16);
            this.updatePoint(point);
            this.query = result.display_name;
            this.results = [];
        },

        useCurrentLocation() {
            if (!navigator.geolocation) {
                this.message = 'Peramban ini tidak mendukung fitur lokasi. Pilih titik secara manual pada peta.';
                return;
            }
            this.message = 'Mengambil lokasi saat ini...';
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const point = L.latLng(position.coords.latitude, position.coords.longitude);
                    map.setView(point, 16);
                    this.updatePoint(point);
                },
                (error) => {
                    this.message = error.code === error.PERMISSION_DENIED
                        ? 'Izin lokasi ditolak. Pilih titik secara manual pada peta.'
                        : error.code === error.TIMEOUT
                            ? 'Waktu mengambil lokasi habis. Pilih titik secara manual pada peta.'
                            : 'Lokasi tidak dapat diambil. Pilih titik secara manual pada peta.';
                },
                { enableHighAccuracy: true, timeout: 10000 },
            );
        },
    };
});

Alpine.data('pickupMapPreview', (config) => ({
    init() {
        const map = L.map(this.$refs.map, {
            zoomControl: false,
            dragging: false,
            scrollWheelZoom: false,
            doubleClickZoom: false,
            boxZoom: false,
            keyboard: false,
        }).setView([Number(config.latitude), Number(config.longitude)], 14);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap',
            maxZoom: 19,
        }).addTo(map);
        L.marker([Number(config.latitude), Number(config.longitude)]).addTo(map);
        map.invalidateSize();
    },
}));

Alpine.data('bookingRouteNavigation', (config) => {
    let map;
    let routeControl;
    let routeTimeout;

    return {
        distanceLabel: '',
        etaLabel: '',
        routeMessage: '',

        init() {
            this.$nextTick(() => this.initialize());
        },

        async initialize() {
            const pickup = L.latLng(config.pickupLatitude, config.pickupLongitude);
            const origin = L.latLng(config.originLatitude, config.originLongitude);

            try {
                map = L.map(this.$refs.map).fitBounds(
                    L.latLngBounds([origin, pickup]),
                    { padding: [24, 24], maxZoom: 14 },
                );
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap',
                    maxZoom: 19,
                }).addTo(map);
                L.marker(pickup, { title: 'Titik jemput' })
                    .bindTooltip('Titik jemput')
                    .addTo(map);
                const markerLabel = config.driverLocationMissing
                    ? 'Titik awal driver di kota asal'
                    : 'Lokasi penjemputan driver';
                L.marker(origin, { title: markerLabel })
                    .bindTooltip(markerLabel)
                    .addTo(map);

                map.invalidateSize();
            } catch {
                this.routeMessage = 'Peta tidak dapat ditampilkan. Muat ulang halaman atau periksa koneksi internet.';

                return;
            }

            try {
                await loadLeafletRoutingMachine();
                routeControl = L.Routing.control({
                    waypoints: [],
                    router: L.Routing.osrmv1({ serviceUrl: config.routingUrl }),
                    show: false,
                    addWaypoints: false,
                    draggableWaypoints: false,
                    routeWhileDragging: false,
                    fitSelectedRoutes: true,
                    createMarker: () => null,
                    lineOptions: {
                        styles: [{ color: '#4f46e5', opacity: 0.85, weight: 6 }],
                    },
                }).addTo(map);

                routeControl.on('routesfound', (event) => {
                    window.clearTimeout(routeTimeout);
                    const summary = event.routes[0]?.summary;

                    if (!summary) {
                        this.routeMessage = 'Rute tidak ditemukan. Periksa kembali koneksi internet.';
                    } else {
                        this.distanceLabel = `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(summary.totalDistance / 1000)} km`;
                        this.etaLabel = this.formatEta(summary.totalTime);
                        this.routeMessage = '';
                    }

                });
                routeControl.on('routingerror', () => {
                    window.clearTimeout(routeTimeout);
                    this.routeMessage = 'Rute gagal dihitung. Layanan routing mungkin sedang tidak tersedia.';
                });

                this.requestRoute(origin);
            } catch {
                this.routeMessage = 'Layanan rute gagal dimuat. Periksa koneksi internet atau konfigurasi routing.';
            }
        },

        requestRoute(position) {
            if (!routeControl) {
                return;
            }

            this.routeMessage = 'Menghitung rute...';
            routeControl.setWaypoints([
                L.latLng(position.lat, position.lng),
                L.latLng(config.pickupLatitude, config.pickupLongitude),
            ]);

            window.clearTimeout(routeTimeout);
            routeTimeout = window.setTimeout(() => {
                this.routeMessage = 'Layanan routing tidak merespons. Coba lagi beberapa saat.';
            }, 30000);
        },

        formatEta(seconds) {
            const minutes = Math.max(1, Math.round(seconds / 60));
            const hours = Math.floor(minutes / 60);
            const remainingMinutes = minutes % 60;

            if (hours === 0) {
                return `sekitar ${minutes} menit`;
            }

            return remainingMinutes === 0
                ? `sekitar ${hours} jam`
                : `sekitar ${hours} jam ${remainingMinutes} menit`;
        },

        destroy() {
            window.clearTimeout(routeTimeout);
            map?.remove();
        },
    };
});

Alpine.data('driverBookingLocationMap', (config) => {
    let map;

    return {
        mapMessage: '',

        init() {
            this.$nextTick(() => this.initialize());
        },

        initialize() {
            try {
                const pickup = L.latLng(config.pickupLatitude, config.pickupLongitude);
                const locations = [pickup];

                map = L.map(this.$refs.map).setView(pickup, 13);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap',
                    maxZoom: 19,
                }).addTo(map);
                L.marker(pickup, { title: 'Titik jemput' })
                    .bindTooltip('Titik jemput')
                    .addTo(map);

                if (
                    config.driverLatitude !== null
                    && config.driverLongitude !== null
                    && Number.isFinite(Number(config.driverLatitude))
                    && Number.isFinite(Number(config.driverLongitude))
                ) {
                    const driver = L.latLng(
                        Number(config.driverLatitude),
                        Number(config.driverLongitude),
                    );
                    locations.push(driver);
                    L.marker(driver, { title: 'Lokasi Anda' })
                        .bindTooltip('Lokasi Anda')
                        .addTo(map);
                    map.fitBounds(L.latLngBounds(locations), { padding: [20, 20], maxZoom: 15 });
                }

                map.invalidateSize();
            } catch {
                this.mapMessage = 'Peta tidak dapat dimuat. Alamat dan tautan Google Maps tetap tersedia.';
            }
        },

        destroy() {
            map?.remove();
        },
    };
});

Alpine.start();
