// ============================================
// 1. MENYU VA TUGMALAR UCHUN SILLIQ O'TISH
// ============================================
const anchorLinks = document.querySelectorAll('a[href^="#"]');
const navLinks = document.querySelectorAll('nav a');

anchorLinks.forEach(link => {
    link.addEventListener('click', function (event) {
        const targetId = this.getAttribute('href');
        const target = document.querySelector(targetId);

        if (target) {
            event.preventDefault();
            target.scrollIntoView({ behavior: 'smooth' });

            if (this.closest('nav')) {
                navLinks.forEach(item => item.classList.remove('active'));
                this.classList.add('active');
            }
        }
    });
});

// Umumiy forma elementlari
const bookingSection = document.getElementById('booking');
const destSelect = document.getElementById('destSelect');
const packageSelect = document.getElementById('packageSelect');
const serviceSelect = document.getElementById('serviceSelect');
const travelDateInput = document.getElementById('travelDate');
const peopleCountInput = document.getElementById('peopleCount');
const totalPriceEl = document.getElementById('totalPrice');

function formatSom(number) {
    return number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + " so'm";
}

function goToBooking() {
    if (bookingSection) {
        bookingSection.scrollIntoView({ behavior: 'smooth' });
    }
}

// ============================================
// 2. XIZMATLAR BO'LIMI
// ============================================
const serviceCards = document.querySelectorAll('.service-card');

serviceCards.forEach(card => {
    const toggleBtn = card.querySelector('.toggle-service-btn');
    const selectBtn = card.querySelector('.select-service-btn');
    const serviceId = card.dataset.serviceId;

    toggleBtn.addEventListener('click', () => {
        card.classList.toggle('open');
        toggleBtn.textContent = card.classList.contains('open') ? 'Yopish' : 'Batafsil';
    });

    selectBtn.addEventListener('click', () => {
        if (serviceSelect && serviceId) {
            serviceSelect.value = serviceId;
            updateTotalPrice();
        }
        goToBooking();
    });
});

// ============================================
// 3. MANZILLAR: PHP/MYSQL ORQALI QIDIRUV, FILTR VA MODAL
// ============================================
const filterButtons = document.querySelectorAll('.filter-btn');
const searchInput = document.getElementById('destinationSearch');
const destinationsGrid = document.getElementById('destinationsGrid');
const noDestinationsMsg = document.getElementById('noDestinationsMsg');

let currentFilter = 'all';
let searchTimer = null;

function createDestinationCard(dest) {
    const article = document.createElement('article');
    article.className = 'destination-card';
    article.dataset.id = dest.id;
    article.dataset.category = dest.category;
    article.dataset.name = dest.name;
    article.dataset.days = dest.days;
    article.dataset.price = dest.price_formatted;
    article.dataset.seats = dest.max_seats;
    article.dataset.details = dest.full_desc;

    const h3 = document.createElement('h3');
    h3.textContent = dest.name;

    const p = document.createElement('p');
    p.textContent = dest.short_desc;

    const meta = document.createElement('span');
    meta.className = 'dest-meta';
    meta.textContent = dest.days + ' • ' + dest.price_formatted + ' dan • ' + dest.max_seats + " o'rin";

    const figure = document.createElement('figure');
    const img = document.createElement('img');
    img.src = dest.image_path;
    img.alt = dest.name + ' shahri';
    figure.appendChild(img);

    const actions = document.createElement('div');
    actions.className = 'card-actions';

    const detailsBtn = document.createElement('button');
    detailsBtn.type = 'button';
    detailsBtn.className = 'btn-small details-btn';
    detailsBtn.textContent = 'Batafsil';

    const chooseBtn = document.createElement('button');
    chooseBtn.type = 'button';
    chooseBtn.className = 'btn-small btn-gold choose-dest-btn';
    chooseBtn.textContent = 'Tanlash';

    actions.appendChild(detailsBtn);
    actions.appendChild(chooseBtn);

    article.appendChild(h3);
    article.appendChild(p);
    article.appendChild(meta);
    article.appendChild(figure);
    article.appendChild(actions);

    return article;
}

async function fetchDestinations() {
    if (!destinationsGrid) return;

    const query = searchInput ? searchInput.value.trim() : '';
    const params = new URLSearchParams({
        category: currentFilter,
        q: query
    });

    try {
        const response = await fetch('api/destinations.php?' + params.toString());
        const data = await response.json();

        if (!data.ok) return;

        destinationsGrid.textContent = '';
        data.destinations.forEach(dest => {
            destinationsGrid.appendChild(createDestinationCard(dest));
        });

        if (noDestinationsMsg) {
            noDestinationsMsg.classList.toggle('hidden', data.destinations.length > 0);
        }
    } catch (err) {
        console.error("Manzillarni yuklashda xatolik:", err);
    }
}

filterButtons.forEach(btn => {
    btn.addEventListener('click', () => {
        filterButtons.forEach(item => item.classList.remove('active'));
        btn.classList.add('active');
        currentFilter = btn.dataset.filter;
        fetchDestinations();
    });
});

if (searchInput) {
    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(fetchDestinations, 200);
    });
}

// Modal oyna va manzil kartalaridagi tugmalar (event delegation)
const destModal = document.getElementById('destModal');
const modalTitle = document.getElementById('modalTitle');
const modalMeta = document.getElementById('modalMeta');
const modalDetails = document.getElementById('modalDetails');
const closeModalBtn = document.getElementById('closeModalBtn');
const modalSelectBtn = document.getElementById('modalSelectBtn');

let modalSelectedDestId = '';

if (destinationsGrid) {
    destinationsGrid.addEventListener('click', event => {
        const card = event.target.closest('.destination-card');
        if (!card) return;

        if (event.target.classList.contains('details-btn')) {
            modalSelectedDestId = card.dataset.id;
            modalTitle.textContent = card.dataset.name;
            modalMeta.textContent = card.dataset.days + ' • ' + card.dataset.price + " dan • " + card.dataset.seats + " o'rin";
            modalDetails.textContent = card.dataset.details;
            destModal.classList.remove('hidden');
        }

        if (event.target.classList.contains('choose-dest-btn')) {
            if (destSelect && card.dataset.id) {
                destSelect.value = card.dataset.id;
            }
            goToBooking();
        }
    });
}

if (closeModalBtn) {
    closeModalBtn.addEventListener('click', () => {
        destModal.classList.add('hidden');
    });
}

if (destModal) {
    destModal.addEventListener('click', event => {
        if (event.target === destModal) {
            destModal.classList.add('hidden');
        }
    });
}

if (modalSelectBtn) {
    modalSelectBtn.addEventListener('click', () => {
        if (destSelect && modalSelectedDestId) {
            destSelect.value = modalSelectedDestId;
        }
        destModal.classList.add('hidden');
        goToBooking();
    });
}

// ============================================
// 4. SAYOHAT PAKETLARI, XIZMAT VA NARX HISOBLASH
// ============================================
const packageCards = document.querySelectorAll('.package-card');

function updateTotalPrice() {
    if (!packageSelect || !packageSelect.options.length || !peopleCountInput || !totalPriceEl) return;
    const selectedPkg = packageSelect.options[packageSelect.selectedIndex];
    const pkgPrice = Number(selectedPkg.dataset.price) || 0;

    let servicePrice = 0;
    if (serviceSelect && serviceSelect.options.length) {
        const selectedSrv = serviceSelect.options[serviceSelect.selectedIndex];
        servicePrice = Number(selectedSrv.dataset.price) || 0;
    }

    const peopleCount = Math.max(1, parseInt(peopleCountInput.value, 10) || 1);
    totalPriceEl.textContent = formatSom((pkgPrice + servicePrice) * peopleCount);
}

function highlightSelectedPackage(packageId) {
    packageCards.forEach(card => {
        card.classList.toggle('selected', card.dataset.packageId === String(packageId));
    });
}

packageCards.forEach(card => {
    const chooseBtn = card.querySelector('.choose-package-btn');
    const pkgId = card.dataset.packageId;

    chooseBtn.addEventListener('click', () => {
        if (packageSelect && pkgId) {
            packageSelect.value = pkgId;
            highlightSelectedPackage(pkgId);
            updateTotalPrice();
        }
        goToBooking();
    });
});

if (packageSelect) {
    packageSelect.addEventListener('change', () => {
        highlightSelectedPackage(packageSelect.value);
        updateTotalPrice();
    });
    highlightSelectedPackage(packageSelect.value);
}

if (serviceSelect) {
    serviceSelect.addEventListener('change', updateTotalPrice);
}

if (peopleCountInput) {
    peopleCountInput.addEventListener('input', updateTotalPrice);
}

updateTotalPrice();

// ============================================
// 5. MASLAHATLAR BO'LIMI
// ============================================
const adviceButtons = document.querySelectorAll('.advice-btn');
const adviceTitle = document.getElementById('adviceTitle');
const adviceText = document.getElementById('adviceText');

adviceButtons.forEach(btn => {
    btn.addEventListener('click', () => {
        adviceButtons.forEach(item => item.classList.remove('active'));
        btn.classList.add('active');

        if (adviceTitle) adviceTitle.textContent = btn.dataset.title || '';
        if (adviceText) adviceText.textContent = btn.dataset.content || '';
    });
});

// ============================================
// 6. SAYOHAT BAND QILISH FORMASI (SOF PHP API)
// ============================================
const bookingForm = document.getElementById('bookingForm');
const bookingResult = document.getElementById('bookingResult');

if (bookingForm && bookingResult) {
    bookingForm.addEventListener('submit', async event => {
        event.preventDefault();

        const rawPeople = peopleCountInput.value.trim();
        const payload = {
            full_name: document.getElementById('fullName').value.trim(),
            phone: document.getElementById('phone').value.trim(),
            destination_id: Number(destSelect.value),
            package_id: Number(packageSelect.value),
            service_id: Number(serviceSelect.value),
            travel_date: travelDateInput ? travelDateInput.value : '',
            people_count: Number(rawPeople),
            notes: document.getElementById('notes').value.trim()
        };

        try {
            const response = await fetch('api/booking.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });

            const data = await response.json();
            bookingResult.textContent = '';

            if (!data.ok) {
                bookingResult.classList.add('booking-error');
                const h3 = document.createElement('h3');
                h3.textContent = 'Xatolik';
                const p = document.createElement('p');
                p.textContent = data.error || "Ma'lumotlarni tekshirib qayta urinib ko'ring.";
                bookingResult.appendChild(h3);
                bookingResult.appendChild(p);
                bookingResult.classList.remove('hidden');
                return;
            }

            const b = data.booking;
            bookingResult.classList.remove('booking-error');

            const heading = document.createElement('h3');
            heading.textContent = "Buyurtma #" + b.id + " muvaffaqiyatli saqlandi!";

            const summary = document.createElement('p');
            summary.textContent =
                b.full_name + " (" + b.phone + "), siz " + b.destination + " manziliga " +
                b.travel_date + " sanasi uchun " + b.package + " paketi (" + b.service + ", " +
                b.people_count + " kishi) buyurtma berdingiz. Jami narx: " + b.total_price_formatted +
                ". Qolgan bo'sh joylar: " + b.remaining_seats + " ta.";

            bookingResult.appendChild(heading);
            bookingResult.appendChild(summary);
            bookingResult.classList.remove('hidden');

            const currentPkgId = packageSelect.value;
            const currentSrvId = serviceSelect.value;
            const currentDate = travelDateInput ? travelDateInput.value : '';
            bookingForm.reset();
            peopleCountInput.value = 1;
            packageSelect.value = currentPkgId;
            serviceSelect.value = currentSrvId;
            if (travelDateInput && currentDate) travelDateInput.value = currentDate;
            highlightSelectedPackage(currentPkgId);
            updateTotalPrice();
        } catch (err) {
            bookingResult.classList.add('booking-error');
            bookingResult.textContent = "Server bilan bog'lanishda xatolik yuz berdi.";
            bookingResult.classList.remove('hidden');
        }
    });
}
