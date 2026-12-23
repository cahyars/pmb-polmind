{{--
    Posisi layar dijaga antar-muat halaman admin (dicatat di sessionStorage, per tab):
    - Aksi di halaman yang sama (form POST, filter/search GET, link reset/tab di konten): elemen yang
      diklik kembali di posisi layar semula. Pesan sukses/error tampil sebagai toast karena banner
      pesan ada di atas halaman.
    - Pagination & pilihan per halaman: lompat ke awal kartu tabel (judul tabel).
    - Link di konten ke halaman lain (mis. detail camaba): saat kembali lewat tombol Back browser atau
      link "Kembali", layar kembali ke link yang tadi diklik, termasuk filter & halaman daftar semula.
      Menu navbar dianggap kunjungan baru, jadi mulai dari atas.
    Pesan sekali tampil (token API, PIN baru) tetap dibaca di atas.
--}}
<script>
    (() => {
        const PENDING_KEY = 'pmb.admin.scroll-after-action';
        const RETURN_KEY = 'pmb.admin.scroll-return';
        const PENDING_TTL = 60 * 1000;
        const RETURN_TTL = 3 * 60 * 60 * 1000;

        // Alamat tanpa hash dengan urutan query baku, agar ?a=1&b=2 sama dengan ?b=2&a=1.
        const normalize = (href) => {
            const url = new URL(href, location.href);
            url.searchParams.sort();

            return url.pathname + url.search;
        };
        const currentUrl = () => normalize(location.href);
        const read = (key) => {
            try {
                return JSON.parse(sessionStorage.getItem(key));
            } catch (error) {
                return null;
            }
        };
        const write = (key, value) => {
            try {
                sessionStorage.setItem(key, JSON.stringify(value));
            } catch (error) {}
        };
        const readReturns = () => {
            const returns = read(RETURN_KEY) || {};

            Object.keys(returns).forEach((path) => {
                if (! returns[path] || Date.now() - returns[path].at > RETURN_TTL) {
                    delete returns[path];
                }
            });

            return returns;
        };

        const visible = (element) => element.getClientRects().length > 0;
        const formMethod = (form) => (form.getAttribute('method') || 'get').toLowerCase();

        // Penanda elemen yang bisa ditemukan lagi setelah halaman dimuat ulang: form lewat action +
        // method, link lewat alamatnya; urutan di antara kembarannya yang terlihat (tabel desktop dan
        // kartu HP memuat link yang sama, hanya satu yang tampil).
        const matches = (anchor) => (anchor.kind === 'form'
            ? [...document.querySelectorAll('form')].filter((form) => (form.getAttribute('action') || '') === anchor.key && formMethod(form) === anchor.method)
            : [...document.querySelectorAll('a[href]')].filter((link) => normalize(link.href) === anchor.key)
        ).filter(visible);
        const describe = (element) => {
            const anchor = element.tagName === 'FORM'
                ? { kind: 'form', key: element.getAttribute('action') || '', method: formMethod(element) }
                : { kind: 'link', key: normalize(element.href) };

            anchor.index = matches(anchor).indexOf(element);

            return anchor;
        };
        const position = (element) => ({
            y: window.scrollY,
            anchor: describe(element),
            top: element.getBoundingClientRect().top,
        });

        // Kotak pagination: komponen pagination (data-pagination) atau nav bawaan $paginator->links().
        const paginationRoots = () => [...document.querySelectorAll('main [data-pagination], main nav[role="navigation"]')]
            .filter((element) => ! element.parentElement.closest('[data-pagination]') && visible(element));
        const paginationRoot = (element) => element.closest('[data-pagination]') || element.closest('main nav[role="navigation"]');
        // Kartu tabel = leluhur terdekat yang memuat judul (h1–h3) sebelum pagination.
        const tableCard = (root) => {
            for (let element = root?.parentElement; element && element.tagName !== 'MAIN' && element !== document.body; element = element.parentElement) {
                const heading = element.querySelector('h1, h2, h3');

                if (heading && heading.compareDocumentPosition(root) & Node.DOCUMENT_POSITION_FOLLOWING) {
                    return element;
                }
            }

            return null;
        };

        // Meninggalkan halaman lewat link konten ke halaman lain: catatan kembalinya disimpan. Cara
        // lain (aksi di halaman yang sama, menu, Back) membuang catatan lama halaman ini saat pagehide,
        // agar tombol Back tetap memakai posisi bawaan browser.
        let leavingForward = false;
        let leavingTimer = null;

        const savePending = (entry) => {
            leavingForward = false;
            write(PENDING_KEY, { ...entry, url: currentUrl(), path: location.pathname, at: Date.now() });
        };
        const saveReturn = (element, targetPath) => {
            const returns = readReturns();

            returns[location.pathname] = { ...position(element), url: currentUrl(), target: targetPath, at: Date.now() };
            write(RETURN_KEY, returns);

            // Link unduhan (Export Excel) tidak meninggalkan halaman.
            leavingForward = true;
            clearTimeout(leavingTimer);
            leavingTimer = setTimeout(() => leavingForward = false, 10000);
        };

        window.addEventListener('pagehide', () => {
            const returns = readReturns();

            if (! leavingForward && returns[location.pathname]?.url === currentUrl()) {
                delete returns[location.pathname];
                write(RETURN_KEY, returns);
            }
        });
        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                leavingForward = false;
            }
        });

        document.addEventListener('submit', (event) => {
            const form = event.target;

            if (form.target && form.target !== '_self') {
                return;
            }

            if (formMethod(form) !== 'get') {
                savePending({ mode: 'post', ...position(form) });

                return;
            }

            const action = new URL(form.getAttribute('action') || location.href, location.href);

            if (! form.closest('main') || action.hash) {
                return;
            }

            if (action.pathname === location.pathname) {
                savePending({ mode: 'anchor', ...position(form) });
            } else {
                saveReturn(form, action.pathname);
            }
        }, true);

        // Dropdown jumlah data di pagination (handler onchange-nya yang memuat ulang halaman).
        document.addEventListener('change', (event) => {
            const root = event.target.closest?.('main [data-pagination]');

            if (root && event.target.tagName === 'SELECT') {
                savePending({ mode: 'table', index: paginationRoots().indexOf(root) });
            }
        }, true);

        document.addEventListener('click', (event) => {
            const link = event.target.closest?.('a[href]');

            if (! link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            if ((link.target && link.target !== '_self') || link.hasAttribute('download') || ! link.closest('main')) {
                return;
            }

            const url = new URL(link.href, location.href);

            if (url.origin !== location.origin || ! ['http:', 'https:'].includes(url.protocol)) {
                return;
            }

            if (url.pathname === location.pathname) {
                // Link ber-#anchor sengaja melompat ke bagian tertentu; biarkan browser.
                if (url.hash) {
                    return;
                }

                const root = paginationRoot(link);

                if (root && url.searchParams.has('page')) {
                    savePending({ mode: 'table', index: paginationRoots().indexOf(root) });
                } else {
                    savePending({ mode: 'anchor', ...position(link) });
                }

                return;
            }

            // Kembali ke halaman asal, yaitu link naik level alamat (mis. "Kembali" di detail camaba
            // /admin/applicants/5 → /admin/applicants): pakai lagi filter & halaman daftar yang tadi
            // dibuka, lalu layar dikembalikan ke baris yang diklik.
            const returns = readReturns();
            const back = returns[url.pathname];
            const goingUp = location.pathname.startsWith(url.pathname.replace(/\/$/, '') + '/');

            if (goingUp && back && back.target === location.pathname) {
                back.armed = Date.now();
                write(RETURN_KEY, returns);

                if (! url.search && ! url.hash && back.url !== normalize(url.href)) {
                    event.preventDefault();
                    location.assign(back.url);
                }

                return;
            }

            saveReturn(link, url.pathname);
        });

        let pending = read(PENDING_KEY);

        try {
            sessionStorage.removeItem(PENDING_KEY);
        } catch (error) {}

        if (pending && (Date.now() - pending.at > PENDING_TTL || (pending.mode === 'post' ? pending.url !== currentUrl() : pending.path !== location.pathname))) {
            pending = null;
        }

        const navigationType = performance.getEntriesByType('navigation')[0]?.type;
        const back = readReturns()[location.pathname];
        const returning = back && back.url === currentUrl()
            && (navigationType === 'back_forward' || (navigationType === 'navigate' && back.armed && Date.now() - back.armed < PENDING_TTL));

        const plan = pending || (returning ? { mode: 'anchor', ...back } : null);

        const flash = @js([
            'keepTop' => session()->hasAny(['generated_token', 'login_reset', 'walk_in_account']),
            'success' => session('success'),
            'error' => $errors->first() ?: null,
        ]);

        if (! plan || flash.keepTop) {
            return;
        }

        const targetY = () => {
            if (plan.mode === 'table') {
                const roots = paginationRoots();
                const card = tableCard(roots[plan.index] || roots[0]);

                return card ? card.getBoundingClientRect().top + window.scrollY - 16 : 0;
            }

            // Elemen yang sama diletakkan di posisi layar semula; jika sudah hilang (mis. baris
            // terhapus), kembali ke posisi scroll semula.
            const element = plan.anchor ? matches(plan.anchor)[plan.anchor.index] : null;

            return element ? element.getBoundingClientRect().top + window.scrollY - plan.top : plan.y;
        };

        let userScrolled = false;

        ['wheel', 'touchstart', 'keydown', 'mousedown'].forEach((type) => window.addEventListener(type, () => userScrolled = true, { once: true, passive: true }));

        const scrollToPlan = () => {
            if (! userScrolled) {
                window.scrollTo({ top: Math.max(0, targetY()), behavior: 'instant' });
            }
        };

        const restore = () => {
            scrollToPlan();

            if ((flash.success || flash.error) && ! window.Swal.isVisible()) {
                window.Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: flash.error ? 'error' : 'success',
                    title: flash.error || flash.success,
                    showConfirmButton: false,
                    showCloseButton: true,
                    timer: flash.error ? 8000 : 4000,
                    timerProgressBar: true,
                });
            }
        };

        document.addEventListener('alpine:initialized', () => requestAnimationFrame(restore));

        // Gambar (foto camaba) yang selesai dimuat bisa menggeser tinggi halaman: posisikan ulang
        // sekali lagi setelah semuanya dimuat, selama admin belum menggulir sendiri.
        window.addEventListener('load', () => requestAnimationFrame(scrollToPlan), { once: true });
    })();
</script>
