@extends('admin.layouts.app')

@section('title', 'Dashboard - Rich Gallery')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap justify-between items-center gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Ringkasan hari ini</h2>
            <p class="text-sm text-gray-500">Halo, Nurhaliza. Mari siapkan cerita indah hari ini.</p>
        </div>
        <div id="device-current-date" class="bg-white border border-gray-200 px-4 py-2 rounded-xl text-xs font-semibold text-gray-700 shadow-sm">
            Memuat tanggal...
        </div>
    </div>

    <!-- 4 Kartu Statistik -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            <p class="text-xs text-gray-500 mb-2">Total Pesanan</p>
            <p id="orders-this-month" class="text-2xl font-bold text-gray-900">0</p>
            <p id="orders-month-label" class="text-[11px] text-gray-400 mt-1">Bulan ini</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            <p class="text-xs text-gray-500 mb-2">Slot Hari Ini</p>
            <p id="quota-summary" class="text-2xl font-bold text-gray-900">0 / 12</p>
            <p id="quota-remaining" class="text-[11px] text-gray-400 mt-1">Memuat kuota...</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            <p class="text-xs text-gray-500 mb-2">Menunggu Konfirmasi</p>
            <p id="pending-payment-total" class="text-2xl font-bold text-gray-900">0</p>
            <p class="text-[11px] text-gray-400 mt-1">Bukti perlu diperiksa</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            <p class="text-xs text-gray-500 mb-2">Total Pendapatan</p>
            <p id="monthly-revenue" class="text-2xl font-bold text-gray-900">Rp 0</p>
            <p id="revenue-month-label" class="text-[11px] text-gray-400 mt-1">Pembayaran terverifikasi bulan ini</p>
        </div>
    </div>

    <!-- Kalender Kuota & Fokus Operasional -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h3 class="font-bold text-gray-900">Kalender & kuota pesanan</h3>
                    <p class="text-xs text-gray-500">Cek kapasitas sebelum menerima pesanan baru.</p>
                </div>
                <span id="quota-limit-label" class="text-xs bg-gray-100 px-3 py-1 rounded-full font-medium text-gray-600">• Maks. 12 pesanan / hari</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
                <!-- Grid Kalender -->
                <div>
                    <p id="calendar-month" class="font-bold text-sm mb-3">Memuat kalender...</p>
                    <div class="grid grid-cols-7 gap-1.5 text-center text-xs">
                        <span class="text-gray-400 font-medium">Sen</span><span class="text-gray-400 font-medium">Sel</span><span class="text-gray-400 font-medium">Rab</span><span class="text-gray-400 font-medium">Kam</span><span class="text-gray-400 font-medium">Jum</span><span class="text-gray-400 font-medium">Sab</span><span class="text-gray-400 font-medium">Min</span>
                        <div id="calendar-days" class="col-span-7 grid grid-cols-7 gap-1.5 text-center text-xs"></div>
                    </div>
                    <p id="calendar-note" class="text-[11px] text-gray-500 mt-3"></p>
                </div>

                <!-- Detail Slot -->
                <div class="space-y-3">
                    <p class="text-[10px] uppercase tracking-wider text-gray-400 font-bold">Tanggal Dipilih</p>
                    <h4 id="selected-date" class="font-bold text-gray-900">Memuat tanggal...</h4>
                    <p id="selected-quota-summary" class="text-xs text-gray-500">Memuat kuota...</p>
                    <div class="w-full bg-gray-100 h-2 rounded-full overflow-hidden">
                        <div id="quota-progress" class="bg-brand-500 h-full" style="width: 0%"></div>
                    </div>

                    <div id="selected-day-schedule" class="space-y-2 pt-2"></div>

                    <button id="edit-quota-button" type="button" class="w-full py-2.5 bg-brand-50 text-brand-600 font-semibold text-xs rounded-xl hover:bg-brand-100 transition">
                        Atur kuota harian
                    </button>
                    <p id="quota-feedback" role="status" class="hidden text-xs text-emerald-700"></p>
                </div>
            </div>
        </div>

        <!-- Fokus Operasional -->
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm space-y-5">
            <h3 class="font-bold text-gray-900">Fokus operasional</h3>
            <div class="bg-brand-50 p-4 rounded-xl border border-brand-100">
                <p class="text-xs font-bold text-brand-700"><span id="pending-payment-label">0 bukti menunggu</span></p>
                <p class="text-[11px] text-brand-600 mt-0.5">Verifikasi sebelum buket mulai dirangkai.</p>
            </div>
            <div id="pending-payment-list" class="space-y-2 text-xs"></div>
            <a href="{{ url('/admin/pembayaran') }}" class="block text-center w-full py-2.5 bg-brand-100 hover:bg-brand-200 text-brand-700 font-semibold text-xs rounded-xl transition">
                → Periksa pembayaran
            </a>

            <div class="pt-2 border-t border-gray-100">
                <p id="schedule-heading" class="text-xs font-bold text-gray-700 mb-3">Jadwal pesanan</p>
                <div id="operations-schedule" class="space-y-3 text-xs"></div>
            </div>
        </div>
    </div>
</div>

<dialog id="quota-dialog" class="w-full max-w-sm rounded-2xl border border-gray-200 p-0 shadow-2xl backdrop:bg-black/40">
    <form id="quota-form" class="space-y-5 p-6">
        <div>
            <h3 class="text-lg font-bold text-gray-900">Atur kuota harian</h3>
            <p id="quota-dialog-date" class="mt-1 text-sm text-gray-500"></p>
        </div>
        <div>
            <label for="quota-input" class="mb-1 block text-sm font-semibold text-gray-700">Maksimal pesanan</label>
            <input id="quota-input" name="max_kuota" type="number" min="0" max="1000" step="1" required
                   class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
            <p id="quota-dialog-used" class="mt-1 text-xs text-gray-500"></p>
        </div>
        <p id="quota-error" role="alert" class="hidden rounded-lg bg-red-50 p-3 text-sm text-red-700"></p>
        <div class="flex justify-end gap-2">
            <button id="quota-cancel" type="button" class="rounded-xl border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">Batal</button>
            <button id="quota-submit" type="submit" class="rounded-xl bg-brand-500 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-600">Simpan</button>
        </div>
    </form>
</dialog>

<script>
    (() => {
        const dataUrl = @json(route('admin.dashboard.data'));
        const quotaUrl = @json(route('admin.dashboard.quota.update'));
        const todayLabel = document.getElementById('device-current-date');
        const calendarMonth = document.getElementById('calendar-month');
        const calendarDays = document.getElementById('calendar-days');
        const selectedSchedule = document.getElementById('selected-day-schedule');
        const paymentList = document.getElementById('pending-payment-list');
        const operationsSchedule = document.getElementById('operations-schedule');
        const quotaDialog = document.getElementById('quota-dialog');
        const quotaForm = document.getElementById('quota-form');
        const quotaInput = document.getElementById('quota-input');
        const quotaError = document.getElementById('quota-error');
        const quotaSubmit = document.getElementById('quota-submit');
        let today = getLocalDateKey(new Date());
        let selectedDate = today;
        let selectedQuotaUsed = 0;
        let selectedQuotaLimit = 12;
        let requestNumber = 0;

        function getLocalDateKey(date) {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        }

        function parseLocalDate(dateKey) {
            const [year, month, day] = dateKey.split('-').map(Number);
            return new Date(year, month - 1, day);
        }

        function formatDate(dateKey, options = { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) {
            return new Intl.DateTimeFormat('id-ID', options).format(parseLocalDate(dateKey));
        }

        function setText(id, value) {
            document.getElementById(id).textContent = value;
        }

        function renderCalendar(data) {
            const date = parseLocalDate(today);
            const year = date.getFullYear();
            const month = date.getMonth();
            const daysInMonth = new Date(year, month + 1, 0).getDate();
            const leadingDays = (new Date(year, month, 1).getDay() + 6) % 7;
            const ordersByDate = data.calendar.orders || {};
            const quotasByDate = data.calendar.quotas || {};

            calendarMonth.textContent = new Intl.DateTimeFormat('id-ID', {
                month: 'long',
                year: 'numeric'
            }).format(date);
            calendarDays.replaceChildren();

            for (let index = 0; index < leadingDays; index++) {
                calendarDays.appendChild(document.createElement('span'));
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const dateKey = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                const orderCount = Number(ordersByDate[dateKey] || 0);
                const limit = Number(quotasByDate[dateKey] ?? data.quota.default_limit);
                const isFull = limit === 0 || orderCount >= limit;
                const isSelected = dateKey === selectedDate;
                const button = document.createElement('button');
                button.type = 'button';
                button.dataset.date = dateKey;
                button.setAttribute('aria-label', `${formatDate(dateKey)}: ${orderCount} pesanan dari ${limit} kuota`);
                button.className = 'rounded-lg p-1.5 font-medium transition hover:ring-2 hover:ring-brand-300 ';
                button.className += isSelected
                    ? 'bg-brand-500 text-white shadow'
                    : isFull
                        ? 'bg-red-50 text-red-600'
                        : orderCount > 0
                            ? 'bg-emerald-50 text-emerald-700'
                            : 'bg-gray-50 text-gray-500';

                const dayLabel = document.createElement('span');
                dayLabel.className = 'block';
                dayLabel.textContent = day;
                const countLabel = document.createElement('span');
                countLabel.className = 'block text-[9px]';
                countLabel.textContent = limit === 0 ? 'Tutup' : orderCount > 0 ? `${orderCount}/${limit}` : '–';
                button.append(dayLabel, countLabel);
                calendarDays.appendChild(button);
            }

            document.getElementById('calendar-note').textContent =
                'Pilih tanggal untuk melihat jadwal pesanan dan kuotanya.';
        }

        function renderSchedule(schedule) {
            selectedSchedule.replaceChildren();
            operationsSchedule.replaceChildren();

            if (schedule.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'text-xs text-gray-400';
                empty.textContent = 'Belum ada pesanan terjadwal pada tanggal ini.';
                selectedSchedule.appendChild(empty);
                operationsSchedule.appendChild(empty.cloneNode(true));
                return;
            }

            schedule.forEach((item) => {
                const row = document.createElement('div');
                row.className = 'rounded-xl bg-gray-50 p-3';
                const heading = document.createElement('p');
                heading.className = 'font-bold text-gray-800';
                heading.textContent = `${item.time} · ${item.order}`;
                const details = document.createElement('p');
                details.className = 'mt-1 text-[11px] text-gray-500';
                details.textContent = `${item.customer} · ${item.type} · ${item.status}`;
                const location = document.createElement('p');
                location.className = 'mt-0.5 text-[11px] text-gray-400';
                location.textContent = item.location || '';
                row.append(heading, details, location);
                selectedSchedule.appendChild(row);
                operationsSchedule.appendChild(row.cloneNode(true));
            });
        }

        function renderPayments(payments) {
            paymentList.replaceChildren();
            if (payments.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'text-[11px] text-gray-400';
                empty.textContent = 'Tidak ada pembayaran yang menunggu verifikasi.';
                paymentList.appendChild(empty);
                return;
            }

            payments.forEach((payment) => {
                const item = document.createElement('a');
                item.href = '{{ url('/admin/pembayaran') }}';
                item.className = 'block rounded-xl bg-gray-50 p-3 hover:bg-pink-50';
                const title = document.createElement('p');
                title.className = 'font-semibold text-gray-800';
                title.textContent = `${payment.order} · ${payment.customer}`;
                const amount = document.createElement('p');
                amount.className = 'mt-1 text-[11px] text-gray-500';
                amount.textContent = `Rp ${Number(payment.amount).toLocaleString('id-ID')}`;
                item.append(title, amount);
                paymentList.appendChild(item);
            });
        }

        function renderDashboard(data) {
            const monthLabel = new Intl.DateTimeFormat('id-ID', {
                month: 'long',
                year: 'numeric'
            }).format(parseLocalDate(today));
            const quotaUsed = Number(data.quota.used);
            const quotaLimit = Number(data.quota.limit);
            const remaining = Math.max(0, quotaLimit - quotaUsed);
            const progress = quotaLimit > 0 ? Math.min(100, (quotaUsed / quotaLimit) * 100) : 0;
            selectedQuotaUsed = quotaUsed;
            selectedQuotaLimit = quotaLimit;

            setText('orders-this-month', Number(data.stats.orders_this_month).toLocaleString('id-ID'));
            setText('orders-month-label', `Bulan ${monthLabel}`);
            setText('quota-summary', `${quotaUsed} / ${quotaLimit}`);
            setText('quota-remaining', `${remaining} kuota masih tersedia`);
            setText('pending-payment-total', Number(data.stats.pending_payments).toLocaleString('id-ID'));
            setText('pending-payment-label', `${data.stats.pending_payments} bukti menunggu`);
            setText('monthly-revenue', `Rp ${Number(data.stats.monthly_revenue).toLocaleString('id-ID')}`);
            setText('revenue-month-label', `Pembayaran terverifikasi ${monthLabel}`);
            setText('quota-limit-label', `• Maks. ${quotaLimit} pesanan / hari`);
            setText('selected-date', formatDate(selectedDate));
            setText('selected-quota-summary', `${quotaUsed} dari ${quotaLimit} kuota terpakai • ${remaining} tersedia`);
            setText('schedule-heading', selectedDate === today
                ? 'Jadwal pesanan hari ini'
                : `Jadwal ${formatDate(selectedDate, { day: 'numeric', month: 'long' })}`);
            document.getElementById('quota-progress').style.width = `${progress}%`;

            renderCalendar(data);
            renderSchedule(data.schedule || []);
            renderPayments(data.pending_payments || []);
        }

        async function loadDashboard(dateKey) {
            const currentRequest = ++requestNumber;
            try {
                const response = await fetch(`${dataUrl}?date=${encodeURIComponent(dateKey)}`, {
                    headers: { Accept: 'application/json' }
                });
                if (!response.ok) {
                    throw new Error(`Data dashboard gagal dimuat (${response.status}).`);
                }

                const data = await response.json();
                if (currentRequest !== requestNumber) return;
                renderDashboard(data);
            } catch (error) {
                if (currentRequest === requestNumber) {
                    setText('selected-day-schedule', error.message || 'Data dashboard gagal dimuat.');
                    setText('operations-schedule', error.message || 'Data dashboard gagal dimuat.');
                }
            }
        }

        function updateDeviceDate() {
            const newToday = getLocalDateKey(new Date());
            todayLabel.textContent = formatDate(newToday);
            if (newToday !== today) {
                today = newToday;
                selectedDate = newToday;
            }
            loadDashboard(selectedDate);
        }

        todayLabel.textContent = formatDate(today);
        setText('schedule-heading', 'Jadwal pesanan hari ini');
        loadDashboard(selectedDate);
        calendarDays.addEventListener('click', (event) => {
            const button = event.target.closest('button[data-date]');
            if (!button) return;
            selectedDate = button.dataset.date;
            loadDashboard(selectedDate);
        });

        document.getElementById('edit-quota-button').addEventListener('click', () => {
            document.getElementById('quota-dialog-date').textContent = formatDate(selectedDate);
            document.getElementById('quota-dialog-used').textContent =
                `${selectedQuotaUsed} pesanan sudah terjadwal pada tanggal ini.`;
            quotaInput.value = selectedQuotaLimit;
            quotaError.textContent = '';
            quotaError.classList.add('hidden');
            quotaDialog.showModal();
            quotaInput.focus();
        });

        document.getElementById('quota-cancel').addEventListener('click', () => quotaDialog.close());

        quotaForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            quotaSubmit.disabled = true;
            quotaSubmit.textContent = 'Menyimpan...';
            quotaError.textContent = '';
            quotaError.classList.add('hidden');

            try {
                const response = await fetch(quotaUrl, {
                    method: 'PUT',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        date: selectedDate,
                        max_kuota: Number(quotaInput.value)
                    })
                });
                const result = await response.json();

                if (!response.ok) {
                    const validationMessage = result.errors
                        ? Object.values(result.errors).flat()[0]
                        : null;
                    throw new Error(validationMessage || result.message || `Gagal menyimpan kuota (${response.status}).`);
                }

                quotaDialog.close();
                await loadDashboard(selectedDate);
                const feedback = document.getElementById('quota-feedback');
                feedback.textContent = result.message;
                feedback.classList.remove('hidden');
                window.setTimeout(() => feedback.classList.add('hidden'), 4000);
            } catch (error) {
                quotaError.textContent = error.message || 'Gagal menyimpan kuota. Coba lagi.';
                quotaError.classList.remove('hidden');
            } finally {
                quotaSubmit.disabled = false;
                quotaSubmit.textContent = 'Simpan';
            }
        });

        window.setInterval(updateDeviceDate, 60000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) updateDeviceDate();
        });
    })();
</script>
@endsection