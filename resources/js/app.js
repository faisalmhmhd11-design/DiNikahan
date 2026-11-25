const menuToggle = document.querySelector('[data-menu-toggle]');
const mobileMenu = document.querySelector('[data-mobile-menu]');

const revealCards = [...document.querySelectorAll(
    '.package-card, .feature-tile, .quote-card, .gallery-item, .booking-card, .booking-list-card',
)];

if ('IntersectionObserver' in window) {
    revealCards.forEach((card, index) => {
        card.classList.add('js-card-reveal');
        card.style.transitionDelay = `${Math.min(index % 4, 3) * 70}ms`;
    });

    const cardObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;

            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
        });
    }, {
        rootMargin: '0px 0px -8% 0px',
        threshold: 0.08,
    });

    revealCards.forEach((card) => cardObserver.observe(card));
} else {
    revealCards.forEach((card) => card.classList.add('is-visible'));
}

menuToggle?.addEventListener('click', () => {
    const expanded = menuToggle.getAttribute('aria-expanded') === 'true';
    menuToggle.setAttribute('aria-expanded', String(!expanded));
    mobileMenu?.classList.toggle('is-open', !expanded);
});

document.querySelectorAll('[data-booking-form]').forEach((form) => {
    const panels = [...form.querySelectorAll('[data-booking-step]')];
    const indicators = [...document.querySelectorAll('[data-step-indicator]')];
    const nextButton = form.querySelector('[data-step-next]');
    const backButton = form.querySelector('[data-step-back]');
    const submitButton = form.querySelector('[data-step-submit]');
    const packageSelect = form.querySelector('[data-package-select]');
    const eventDateInput = form.querySelector('[data-event-date]');
    const guestCountInput = form.querySelector('[data-guest-count]');
    let activeStep = 0;

    const updateSummary = () => {
        const selected = packageSelect?.selectedOptions[0];
        const price = Number(selected?.dataset.price || 0);
        const selectedAddons = [...form.querySelectorAll('input[name="addons[]"]:checked')];
        const addonsCost = selectedAddons
            .reduce((total, addon) => total + Number(addon.dataset.addonPrice || 0), 0);
        const total = price + addonsCost;
        const eventDate = eventDateInput?.value;
        const guestCount = guestCountInput?.value;

        form.querySelector('[data-summary-package]').textContent = selected?.value ? selected.textContent.split(' — ')[0] : '—';
        form.querySelector('[data-summary-date]').textContent = eventDate
            ? new Date(`${eventDate}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
            : '—';
        form.querySelector('[data-summary-guests]').textContent = guestCount ? `${guestCount} orang` : '—';
        form.querySelector('[data-summary-venue]').textContent = form.elements.venue_address.value || '—';
        const currency = (amount) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(amount);
        form.querySelector('[data-summary-addons-list]').textContent = selectedAddons.length
            ? selectedAddons.map((addon) => addon.closest('.addon-option').querySelector('strong').textContent).join(', ')
            : 'Tanpa layanan tambahan';
        form.querySelector('[data-summary-addons]').textContent = currency(addonsCost);
        form.querySelector('[data-summary-price]').textContent = currency(price);
        form.querySelector('[data-summary-total]').textContent = currency(total);
        form.querySelector('[data-summary-deposit]').textContent = currency(Math.ceil(total * 0.3));
    };

    const showStep = (step) => {
        activeStep = step;
        panels.forEach((panel, index) => {
            panel.hidden = index !== step;
        });
        indicators.forEach((indicator, index) => {
            indicator.classList.toggle('active', index === step);
            indicator.classList.toggle('done', index < step);
        });
        backButton.hidden = step === 0;
        nextButton.hidden = step === panels.length - 1;
        submitButton.hidden = step !== panels.length - 1;
        if (step === panels.length - 1) updateSummary();
    };

    const validateStep = () => {
        const panel = panels[activeStep];
        const invalid = [...panel.querySelectorAll('input[required], select[required], textarea[required]')]
            .find((field) => !field.checkValidity());

        if (invalid) {
            invalid.reportValidity();
            return false;
        }

        if (activeStep === 0 && !eventDateInput.value) {
            form.querySelector('[data-selected-label]').textContent = 'Pilih tanggal yang masih tersedia sebelum melanjutkan.';
            return false;
        }

        if (activeStep === 3) {
            const selectedCapacity = Number(packageSelect.selectedOptions[0]?.dataset.capacity || 0);
            if (Number(guestCountInput.value) > selectedCapacity) {
                guestCountInput.setCustomValidity(`Kapasitas paket maksimal ${selectedCapacity} tamu.`);
                guestCountInput.reportValidity();
                guestCountInput.setCustomValidity('');
                return false;
            }
        }

        return true;
    };

    nextButton.addEventListener('click', () => {
        if (validateStep()) showStep(Math.min(activeStep + 1, panels.length - 1));
    });
    backButton.addEventListener('click', () => showStep(Math.max(activeStep - 1, 0)));
    packageSelect.addEventListener('change', () => {
        const capacity = packageSelect.selectedOptions[0]?.dataset.capacity;
        guestCountInput.max = capacity || '5000';
        if (Number(guestCountInput.value) > Number(capacity)) guestCountInput.value = capacity;
    });

    showStep(0);

    const calendar = form.querySelector('[data-calendar]');
    if (!calendar) return;

    const title = calendar.querySelector('[data-calendar-title]');
    const grid = calendar.querySelector('[data-calendar-grid]');
    const selectedLabel = calendar.querySelector('[data-selected-label]');
    const previousButton = calendar.querySelector('[data-month-prev]');
    const nextMonthButton = calendar.querySelector('[data-month-next]');
    const weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    let viewedMonth = new Date(today.getFullYear(), today.getMonth(), 1);
    const initialSelection = calendar.dataset.selectedDate;

    if (initialSelection) {
        const parsed = new Date(`${initialSelection}T00:00:00`);
        if (!Number.isNaN(parsed.getTime())) viewedMonth = new Date(parsed.getFullYear(), parsed.getMonth(), 1);
    }

    const renderCalendar = async () => {
        const year = viewedMonth.getFullYear();
        const monthNumber = viewedMonth.getMonth();
        const monthKey = `${year}-${String(monthNumber + 1).padStart(2, '0')}`;
        title.textContent = viewedMonth.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
        grid.replaceChildren();
        weekdays.forEach((day) => {
            const label = document.createElement('span');
            label.className = 'calendar-weekday';
            label.textContent = day;
            grid.append(label);
        });
        grid.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(`/availability?month=${encodeURIComponent(monthKey)}`, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error('Kalender tidak tersedia');
            const { unavailable_dates: unavailableDates } = await response.json();
            const offset = (new Date(year, monthNumber, 1).getDay() + 6) % 7;
            const daysInMonth = new Date(year, monthNumber + 1, 0).getDate();
            const unavailable = new Set(unavailableDates);

            for (let blank = 0; blank < offset; blank += 1) {
                const spacer = document.createElement('span');
                spacer.setAttribute('aria-hidden', 'true');
                grid.append(spacer);
            }

            for (let day = 1; day <= daysInMonth; day += 1) {
                const date = `${monthKey}-${String(day).padStart(2, '0')}`;
                const dateObject = new Date(year, monthNumber, day);
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'calendar-day';
                button.textContent = String(day);
                button.setAttribute('aria-label', dateObject.toLocaleDateString('id-ID', { dateStyle: 'full' }));
                const blocked = unavailable.has(date) || dateObject < today;
                button.disabled = blocked;

                if (initialSelection === date || eventDateInput.value === date) button.classList.add('selected');
                if (blocked) button.setAttribute('aria-disabled', 'true');

                button.addEventListener('click', () => {
                    eventDateInput.value = date;
                    calendar.querySelectorAll('.calendar-day.selected').forEach((item) => item.classList.remove('selected'));
                    button.classList.add('selected');
                    selectedLabel.textContent = `Tanggal dipilih: ${dateObject.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })}`;
                });
                grid.append(button);
            }

            if (eventDateInput.value) {
                selectedLabel.textContent = `Tanggal dipilih: ${new Date(`${eventDateInput.value}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })}`;
            }
        } catch {
            const message = document.createElement('p');
            message.className = 'form-error';
            message.textContent = 'Kalender gagal dimuat. Periksa koneksi lalu coba lagi.';
            grid.append(message);
        } finally {
            grid.setAttribute('aria-busy', 'false');
        }

        previousButton.disabled = year === today.getFullYear() && monthNumber === today.getMonth();
        nextMonthButton.disabled = year === today.getFullYear() + 1 && monthNumber === today.getMonth();
    };

    previousButton.addEventListener('click', () => {
        viewedMonth = new Date(viewedMonth.getFullYear(), viewedMonth.getMonth() - 1, 1);
        renderCalendar();
    });
    nextMonthButton.addEventListener('click', () => {
        viewedMonth = new Date(viewedMonth.getFullYear(), viewedMonth.getMonth() + 1, 1);
        renderCalendar();
    });
    renderCalendar();
});

document.querySelectorAll('[data-countdown]').forEach((element) => {
    const deadline = new Date(element.dataset.countdown).getTime();

    const updateCountdown = () => {
        const remaining = deadline - Date.now();
        if (!Number.isFinite(deadline) || remaining <= 0) {
            element.textContent = 'Waktu pembayaran telah habis';
            document.querySelectorAll('button[type="submit"]').forEach((button) => {
                if (button.closest('form')?.action.includes('/payment')) button.disabled = true;
            });
            return false;
        }

        const hours = Math.floor(remaining / 3_600_000);
        const minutes = Math.floor((remaining % 3_600_000) / 60_000);
        const seconds = Math.floor((remaining % 60_000) / 1_000);
        element.textContent = [hours, minutes, seconds].map((value) => String(value).padStart(2, '0')).join(':');
        return true;
    };

    if (updateCountdown()) {
        const interval = window.setInterval(() => {
            if (!updateCountdown()) window.clearInterval(interval);
        }, 1_000);
    }
});

document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('button[type="submit"]:not([hidden])');
        if (!button || !form.checkValidity()) return;

        button.disabled = true;
        button.classList.add('loading');
        button.dataset.originalText = button.textContent.trim();
        button.textContent = 'Memproses...';
    });
});
