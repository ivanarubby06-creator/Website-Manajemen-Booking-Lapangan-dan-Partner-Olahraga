/* GOR Sewa Lapangan: perilaku antarmuka kecil. Tanpa framework. */
(() => {
    const pad = (n) => String(n).padStart(2, '0');
    const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

    // 1. Menu mobile
    const toggle = document.querySelector('[data-nav-toggle]');
    const nav = document.getElementById('site-nav');
    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            const open = nav.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', String(open));
        });
    }

    // 2. Bayangan header saat halaman digulir
    const header = document.querySelector('.site-header');
    if (header) {
        const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    // 3. Hitung mundur batas bayar (data-deadline berisi waktu ISO 8601)
    document.querySelectorAll('[data-deadline]').forEach((el) => {
        const end = new Date(el.dataset.deadline).getTime();
        const out = el.querySelector('[data-countdown]') || el;
        const tick = () => {
            const left = Math.floor((end - Date.now()) / 1000);
            if (left <= 0) {
                out.textContent = '00:00';
                el.dataset.expired = 'true';
                clearInterval(timer);
                // Muat ulang agar status pesanan dan tombol bayar ikut berubah
                setTimeout(() => window.location.reload(), 1200);
                return;
            }
            const h = Math.floor(left / 3600);
            const m = Math.floor((left % 3600) / 60);
            const s = left % 60;
            out.textContent = (h > 0 ? h + ':' : '') + pad(m) + ':' + pad(s);
        };
        const timer = setInterval(tick, 1000);
        tick();
    });

    // 4. Salin nomor rekening / e-wallet
    document.querySelectorAll('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const text = btn.dataset.copy;
            const original = btn.textContent;
            try {
                await navigator.clipboard.writeText(text);
                btn.textContent = 'Tersalin';
            } catch (e) {
                btn.textContent = 'Gagal menyalin';
            }
            setTimeout(() => (btn.textContent = original), 1600);
        });
    });

    // 5. Halaman lapangan: ringkasan jam dan total harga ikut berubah
    const form = document.getElementById('bookingForm');
    if (form) {
        const price = Number(form.dataset.price || 0);
        const durSel = form.querySelector('select[name="duration"]');
        const timeOut = document.querySelector('[data-summary-time]');
        const totalOut = document.querySelector('[data-summary-total]');

        const update = () => {
            const dur = durSel ? Number(durSel.value) : 1;
            const checked = form.querySelector('input[name="start_hour"]:checked');
            if (timeOut) {
                timeOut.textContent = checked
                    ? `${pad(Number(checked.value))}:00 - ${pad(Number(checked.value) + dur)}:00`
                    : 'Pilih jam mulai';
            }
            if (totalOut) totalOut.textContent = rupiah(price * dur);
        };

        form.addEventListener('change', update);
        update();
    }

    // 6. Kolom sparing muncul jika opsi "Cari lawan sparing" dicentang
    const findOpp = document.getElementById('findOpp');
    if (findOpp) {
        findOpp.addEventListener('change', (e) => {
            document.getElementById('oppFields')?.classList.toggle('hidden', !e.target.checked);
        });
    }

    // 7. Halaman pembayaran: tampilkan nama berkas bukti yang dipilih
    document.querySelectorAll("[data-file-input]").forEach((input) => {
        input.addEventListener("change", () => {
            const out = input.closest("label")?.querySelector("[data-file-name]");
            if (out) out.textContent = input.files[0] ? input.files[0].name : "Belum ada berkas dipilih";
        });
    });

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 8. Hero: angka papan skor naik dari 0 ke jumlah sebenarnya, sekali saat halaman dibuka.
    //    Dimulai setelah garis lapangan digambar dan papan skor muncul (lihat .board-in di CSS).
    const counter = document.querySelector('[data-count-to]');
    if (counter && !reducedMotion) {
        const target = Number(counter.dataset.countTo) || 0;
        if (target > 0) {
            const delay = 1300;      // ms: garis lapangan (1 dtk) lalu papan skor mulai muncul
            const duration = 1100;
            counter.textContent = '0';
            setTimeout(() => {
                const t0 = performance.now();
                const step = (now) => {
                    const p = Math.min((now - t0) / duration, 1);
                    const eased = 1 - Math.pow(1 - p, 3);
                    counter.textContent = String(Math.round(target * eased));
                    if (p < 1) requestAnimationFrame(step);
                };
                requestAnimationFrame(step);
            }, delay);
        }
    }

    // 9. Section yang muncul sekali saat digulir (fade dan geser 12px).
    //    Section yang sudah terlihat saat halaman dibuka tidak disembunyikan.
    const reveals = document.querySelectorAll('.reveal');
    if (reveals.length && 'IntersectionObserver' in window && !reducedMotion) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.remove('reveal-pending');
                io.unobserve(entry.target);
            });
        }, { threshold: 0.12 });

        reveals.forEach((el) => {
            if (el.getBoundingClientRect().top < window.innerHeight) return;
            el.classList.add('reveal-pending');
            io.observe(el);
        });
    }
})();
