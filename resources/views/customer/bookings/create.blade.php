@extends('layouts.customer')

@section('title', 'Booking wedding')
@section('content')
    <section class="page-heading"><div class="container"><span class="eyebrow">Mulai merencanakan</span><h1>Booking wedding</h1><p>Lengkapi empat langkah sederhana. Tanggal baru dikunci setelah formulir dikonfirmasi.</p></div></section>
    <section class="section"><div class="container" style="max-width: 760px">
        <div class="content-card">
            <div class="stepper" aria-label="Langkah booking">
                <div class="stepper-item active" data-step-indicator><span>1</span><span>Paket & tanggal</span></div>
                <div class="stepper-item" data-step-indicator><span>2</span><span>Data pasangan</span></div>
                <div class="stepper-item" data-step-indicator><span>3</span><span>Detail acara</span></div>
                <div class="stepper-item" data-step-indicator><span>4</span><span>Konfirmasi</span></div>
            </div>
            <form method="POST" action="{{ route('bookings.store') }}" data-booking-form>
                @csrf
                <section class="step-panel" data-booking-step>
                    <h2 style="font-size: 1.75rem">Pilih paket dan tanggal.</h2>
                    <div class="form-control"><label for="package_id">Paket wedding</label>
                        <select id="package_id" name="package_id" required data-package-select>
                            <option value="">Pilih paket</option>
                            @foreach ($packages as $package)
                                <option value="{{ $package->id }}" data-price="{{ $package->price }}" data-capacity="{{ $package->guest_capacity }}" @selected(old('package_id', $packages->firstWhere('slug', $selectedPackage)?->id) == $package->id)>{{ $package->name }} — Rp {{ number_format($package->price, 0, ',', '.') }} (maks. {{ number_format($package->guest_capacity) }} tamu)</option>
                            @endforeach
                        </select>
                        @error('package_id')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                    <input type="hidden" name="event_date" value="{{ old('event_date') }}" data-event-date>
                    <div class="calendar" data-calendar data-selected-date="{{ old('event_date') }}">
                        <div class="calendar-head"><h3 data-calendar-title>Memuat kalender...</h3><div class="calendar-nav"><button type="button" aria-label="Bulan sebelumnya" data-month-prev>‹</button><button type="button" aria-label="Bulan berikutnya" data-month-next>›</button></div></div>
                        <div class="calendar-grid" data-calendar-grid></div>
                        <div class="calendar-legend"><span><i class="legend-dot"></i>Tersedia</span><span><i class="legend-dot full"></i>Sudah penuh</span></div>
                        <p class="selection-note" data-selected-label>Pilih tanggal acara</p>
                    </div>
                    @error('event_date')<span class="form-error">{{ $message }}</span>@enderror
                </section>
                <section class="step-panel" data-booking-step hidden>
                    <h2 style="font-size: 1.75rem">Ceritakan tentang kalian.</h2>
                    <div class="form-control"><label for="customer_name">Nama calon pengantin</label><input id="customer_name" name="customer_name" value="{{ old('customer_name', $user->name) }}" autocomplete="name" required>@error('customer_name')<span class="form-error">{{ $message }}</span>@enderror</div>
                    <div class="grid grid-2" style="gap: 0 14px">
                        <div class="form-control"><label for="customer_phone">Nomor HP / WhatsApp</label><input id="customer_phone" name="customer_phone" type="tel" value="{{ old('customer_phone', $user->phone) }}" autocomplete="tel" required>@error('customer_phone')<span class="form-error">{{ $message }}</span>@enderror</div>
                        <div class="form-control"><label for="customer_email">Email</label><input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email', $user->email) }}" autocomplete="email" required>@error('customer_email')<span class="form-error">{{ $message }}</span>@enderror</div>
                    </div>
                    <div class="form-control"><label for="customer_address">Alamat domisili</label><textarea id="customer_address" name="customer_address" autocomplete="street-address" required>{{ old('customer_address', $user->address) }}</textarea>@error('customer_address')<span class="form-error">{{ $message }}</span>@enderror</div>
                </section>
                <section class="step-panel" data-booking-step hidden>
                    <h2 style="font-size: 1.75rem">Detail hari istimewa.</h2>
                    <div class="form-control"><label for="guest_count">Perkiraan jumlah tamu</label><input id="guest_count" name="guest_count" type="number" min="1" max="5000" value="{{ old('guest_count', 100) }}" required data-guest-count>@error('guest_count')<span class="form-error">{{ $message }}</span>@enderror</div>
                    <div class="form-control"><label for="venue_address">Alamat / nama venue acara</label><textarea id="venue_address" name="venue_address" placeholder="Contoh: Gedung Serbaguna, Jakarta" required>{{ old('venue_address') }}</textarea>@error('venue_address')<span class="form-error">{{ $message }}</span>@enderror</div>
                    <div class="form-control"><label for="theme">Tema atau warna pilihan (opsional)</label><input id="theme" name="theme" value="{{ old('theme') }}" placeholder="Contoh: sage green, garden party">@error('theme')<span class="form-error">{{ $message }}</span>@enderror</div>
                    <div class="form-control"><label for="additional_notes">Catatan tambahan (opsional)</label><textarea id="additional_notes" name="additional_notes" placeholder="Kebutuhan khusus atau hal yang ingin kami ketahui">{{ old('additional_notes') }}</textarea>@error('additional_notes')<span class="form-error">{{ $message }}</span>@enderror</div>
                    <fieldset style="margin: 0; padding: 0; border: 0">
                        <legend class="small" style="margin-bottom: 8px; font-weight: 500">Tambahan layanan (opsional)</legend>
                        @foreach ($addons as $addon)
                            <label class="check-row" style="margin: 10px 0">
                                <input type="checkbox" name="addons[]" value="{{ $addon->id }}" data-addon-price="{{ $addon->price }}" @checked(collect(old('addons', []))->contains($addon->id))>
                                <span><strong>{{ $addon->name }}</strong><br><span class="text-muted">Rp {{ number_format($addon->price, 0, ',', '.') }} · {{ $addon->description }}</span></span>
                            </label>
                        @endforeach
                    </fieldset>
                </section>
                <section class="step-panel" data-booking-step hidden>
                    <h2 style="font-size: 1.75rem">Periksa detail booking.</h2>
                    <div class="booking-summary">
                        <div class="summary-row"><span>Paket</span><strong data-summary-package>—</strong></div>
                        <div class="summary-row"><span>Tanggal acara</span><strong data-summary-date>—</strong></div>
                        <div class="summary-row"><span>Jumlah tamu</span><strong data-summary-guests>—</strong></div>
                        <div class="summary-row"><span>Lokasi</span><strong data-summary-venue>—</strong></div>
                        <div class="summary-row"><span>Harga paket</span><strong data-summary-price>—</strong></div>
                        <div class="summary-row"><span>Biaya tambahan</span><strong data-summary-addons>Rp 0</strong></div>
                        <div class="summary-row"><span>Total harga</span><strong data-summary-total>—</strong></div>
                        <div class="summary-row total"><span>DP simulasi (30%)</span><strong data-summary-deposit>—</strong></div>
                    </div>
                    <p class="small text-muted" style="margin-top: 12px">Setelah konfirmasi, tanggal ditahan selama 24 jam. Bukti transfer DP perlu diunggah sebelum tenggat.</p>
                    <label class="check-row" style="margin-top: 16px"><input type="checkbox" name="terms" value="1" required><span>Saya menyetujui <a href="{{ route('cancellation-policy') }}" style="text-decoration: underline">kebijakan pembatalan</a> dan memahami aturan pembayaran.</span></label>
                </section>
                <div class="step-actions">
                    <button class="button button-quiet" type="button" data-step-back hidden>Kembali</button>
                    <button class="button" type="button" data-step-next>Lanjutkan <span aria-hidden="true">→</span></button>
                    <button class="button" type="submit" data-step-submit hidden>Konfirmasi booking</button>
                </div>
            </form>
        </div>
    </div></section>
@endsection
