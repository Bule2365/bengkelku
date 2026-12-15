<x-layout title="Booking Servis">
    <h2 class="text-xl font-bold mb-4">Booking Servis</h2>

    <div class="card mb-4">
        <h3 class="font-bold mb-2">1. Pilih Layanan</h3>
        <div id="service-list" class="space-y-2">
            @foreach($services as $service)
            <label class="flex items-center gap-3 p-2 border rounded cursor-pointer hover:bg-blue-50 service-option" data-price="{{ $service->default_price }}" data-duration="{{ $service->default_duration_min }}">
                <input type="checkbox" name="service_ids[]" value="{{ $service->id }}" class="service-checkbox">
                <div class="flex-1">
                    <div class="font-semibold">{{ $service->code }} - {{ $service->name }}</div>
                    <div class="text-sm text-gray-600">{{ $service->default_duration_min }} menit</div>
                </div>
                <span class="font-mono">Rp {{ number_format($service->default_price, 0, ',', '.') }}</span>
            </label>
            @endforeach
        </div>
        <p id="service-total" class="mt-2 text-sm text-gray-600">Total: Rp 0</p>
    </div>

    <div class="card mb-4">
        <h3 class="font-bold mb-2">2. Tanggal dan Slot</h3>
        <div class="grid grid-2 gap-4">
            <div class="form-group">
                <label>Tanggal</label>
                <input type="date" id="booking-date" required>
            </div>
            <div class="form-group">
                <label>Slot</label>
                <select id="booking-slot" disabled>
                    <option value="">Pilih tanggal terlebih dahulu</option>
                </select>
            </div>
        </div>
        <div id="slot-message" class="mt-2 text-sm"></div>
    </div>

    <div class="card mb-4">
        <h3 class="font-bold mb-2">3. Data Anda</h3>
        <form id="booking-form" class="grid grid-2 gap-4">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="contact_name" required>
            </div>

            <div class="form-group">
                <label>Nomor Telepon</label>
                <input type="tel" name="contact_phone" placeholder="08123456789" required>
            </div>

            <div class="form-group">
                <label>Nomor Polisi (opsional)</label>
                <input type="text" name="contact_vehicle" placeholder="B1234XYZ">
            </div>

            <div class="form-group">
                <label>Keluhan (opsional)</label>
                <textarea name="complaint_note" rows="3"></textarea>
            </div>

            <!-- Honeypot field (should be empty) -->
            <div class="hidden">
                <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                <input type="text" name="confirm_email" tabindex="-1" autocomplete="off">
            </div>

            <!-- CAPTCHA token (diisi oleh frontend) -->
            <input type="hidden" name="captcha_token" id="captcha-token">

            <input type="hidden" name="idempotency_key" id="idempotency-key">

            <div class="form-group col-span-2">
                <div class="flex items-start gap-2">
                    <input type="checkbox" name="consent" id="consent" required>
                    <label for="consent" class="text-sm">Saya setuju data pribadi diproses untuk keperluan booking servis.</label>
                </div>
            </div>

            <div class="form-group col-span-2 flex items-end">
                <button type="submit" id="booking-submit" class="btn primary" disabled>Ajukan Booking</button>
                <p class="text-xs text-gray-500 mt-1">Nomor booking akan ditampilkan setelah berhasil.</p>
            </div>
        </form>
    </div>

    @if($whatsapp)
    <div class="card mt-4">
        <h3 class="font-bold mb-2">Butuh Bantuan?</h3>
        <p class="text-sm">Hubungi kami lewat WhatsApp:</p>
        <a href="https://wa.me/{{ $whatsapp }}" class="btn primary" target="_blank">Kirim WhatsApp</a>
    </div>
    @endif
</x-layout>

<script>
// Sederhana: hitung total dan siapkan form
const checkboxes = document.querySelectorAll('.service-checkbox');
const totalEl = document.getElementById('service-total');
let total = 0;

checkboxes.forEach(cb => {
    cb.addEventListener('change', () => {
        total = 0;
        const row = cb.closest('.service-option');
        const price = parseInt(row.dataset.price) || 0;
        if (cb.checked) total += price;
        totalEl.textContent = 'Total: Rp ' + total.toLocaleString('id-ID');
    });
});

const dateInput = document.getElementById('booking-date');
const slotSelect = document.getElementById('booking-slot');
const submitBtn = document.getElementById('booking-submit');
const slotMessage = document.getElementById('slot-message');

// Set tanggal minimum hari ini
const today = new Date().toISOString().split('T')[0];
dateInput.min = today;
dateInput.value = today;

let selectedSlot = null;

dateInput.addEventListener('change', async () => {
    const date = dateInput.value;
    slotSelect.disabled = false;
    slotSelect.innerHTML = '<option>Memuat slot...</option>';
    slotMessage.textContent = '';
    selectedSlot = null;
    submitBtn.disabled = true;

    try {
        const res = await fetch('/public/slots?date=' + date);
        const slots = await res.json();

        slotSelect.innerHTML = '<option value="">Pilih slot</option>';

        if (slots.length === 0) {
            slotSelect.innerHTML = '<option disabled>Tidak ada slot tersedia (hari libur)</option>';
            slotSelect.disabled = true;
            slotMessage.textContent = 'Tidak ada slot tersedia pada tanggal ini.';
            return;
        }

        slots.forEach(s => {
            const opt = document.createElement('option');
            opt.value = s.start;
            opt.textContent = new Date(s.start).toLocaleTimeString('id-ID', {hour: '2-digit', minute:'2-digit'}) + ' - ' + (s.available ? 'Tersedia' : 'Penuh');
            opt.disabled = !s.available;
            opt.dataset.available = s.available;
            slotSelect.appendChild(opt);
        });

        if (slots.some(s => s.available)) {
            slotMessage.textContent = 'Pilih slot yang tersedia.';
        } else {
            slotMessage.textContent = 'Semua slot penuh pada tanggal ini.';
        }
    } catch (e) {
        slotSelect.innerHTML = '<option disabled>Gagal memuat slot</option>';
        slotSelect.disabled = true;
    }
});

slotSelect.addEventListener('change', () => {
    const opt = slotSelect.options[slotSelect.selectedIndex];
    selectedSlot = opt.value ? { start: opt.value } : null;
    submitBtn.disabled = !selectedSlot || !opt.dataset.available;
});

// CAPTCHA (local verifier - token dummy untuk development)
document.getElementById('captcha-token').value = 'local-dev-token';

// Idempotency key (sederhana)
document.getElementById('idempotency-key').value = 'booking-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);

// Form submit via fetch
document.getElementById('booking-form').addEventListener('submit', async (e) => {
    e.preventDefault();

    const formData = new FormData(e.target);
    const data = {
        scheduled_start: selectedSlot.start,
        scheduled_end: new Date(new Date(selectedSlot.start).getTime() + 60 * 60 * 1000).toISOString(),
        contact_name: formData.get('contact_name'),
        contact_phone: formData.get('contact_phone'),
        contact_vehicle: formData.get('contact_vehicle') || null,
        complaint_note: formData.get('complaint_note') || null,
        service_ids: Array.from(document.querySelectorAll('.service-checkbox:checked')).map(cb => cb.value),
        captcha_token: formData.get('captcha_token'),
        idempotency_key: formData.get('idempotency_key'),
    };

    submitBtn.disabled = true;
    submitBtn.textContent = 'Memproses...';

    try {
        const res = await fetch('/public/bookings', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(data),
        });

        const result = await res.json();

        if (res.ok) {
            window.location.href = '/booking/' + result.booking_no;
        } else {
            alert(result.message || 'Gagal membuat booking.');
            submitBtn.disabled = false;
            submitBtn.textContent = 'Ajukan Booking';
        }
    } catch (err) {
        alert('Terjadi kesalahan jaringan.');
        submitBtn.disabled = false;
        submitBtn.textContent = 'Ajukan Booking';
    }
});
</script>