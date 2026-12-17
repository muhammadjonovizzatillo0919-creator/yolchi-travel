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

// Umumiy elementlar
const bookingSection = document.getElementById('booking');
const destSelect = document.getElementById('destSelect');
const packageSelect = document.getElementById('packageSelect');
const serviceSelect = document.getElementById('serviceSelect');
const peopleCountInput = document.getElementById('peopleCount');
const totalPriceEl = document.getElementById('totalPrice');

function formatSom(number) {
    return number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + " so'm";
}

function goToBooking() {
    bookingSection.scrollIntoView({ behavior: 'smooth' });
}

// ============================================
// 2. XIZMATLAR BO'LIMI
// ============================================
const serviceCards = document.querySelectorAll('.service-card');

serviceCards.forEach(card => {
    const toggleBtn = card.querySelector('.toggle-service-btn');
    const selectBtn = card.querySelector('.select-service-btn');
    const serviceName = card.dataset.service;

    toggleBtn.addEventListener('click', () => {
        card.classList.toggle('open');
        toggleBtn.textContent = card.classList.contains('open') ? 'Yopish' : 'Batafsil';
    });

    selectBtn.addEventListener('click', () => {
        serviceSelect.value = serviceName;
        goToBooking();
    });
});

// ============================================
// 3. MANZILLAR: QIDIRUV, FILTR VA MODAL
// ============================================
const filterButtons = document.querySelectorAll('.filter-btn');
const searchInput = document.getElementById('destinationSearch');
const destinationCards = document.querySelectorAll('.destination-card');
const noDestinationsMsg = document.getElementById('noDestinationsMsg');

let currentFilter = 'all';

function filterDestinations() {
    const query = searchInput.value.trim().toLowerCase();
    let visibleCount = 0;

    destinationCards.forEach(card => {
        const category = card.dataset.category;
        const name = card.dataset.name.toLowerCase();
        const matchesFilter = currentFilter === 'all' || category === currentFilter;
        const matchesSearch = name.includes(query);

        if (matchesFilter && matchesSearch) {
            card.classList.remove('hidden');
            visibleCount++;
        } else {
            card.classList.add('hidden');
        }
    });

    noDestinationsMsg.classList.toggle('hidden', visibleCount > 0);
}

filterButtons.forEach(btn => {
    btn.addEventListener('click', () => {
        filterButtons.forEach(item => item.classList.remove('active'));
        btn.classList.add('active');
        currentFilter = btn.dataset.filter;
        filterDestinations();
    });
});

searchInput.addEventListener('input', filterDestinations);

// Modal oyna
const destModal = document.getElementById('destModal');
const modalTitle = document.getElementById('modalTitle');
const modalMeta = document.getElementById('modalMeta');
const modalDetails = document.getElementById('modalDetails');
const closeModalBtn = document.getElementById('closeModalBtn');
const modalSelectBtn = document.getElementById('modalSelectBtn');

let modalSelectedCity = '';

destinationCards.forEach(card => {
    const detailsBtn = card.querySelector('.details-btn');
    const chooseBtn = card.querySelector('.choose-dest-btn');
    const cityName = card.dataset.name;

    detailsBtn.addEventListener('click', () => {
        modalSelectedCity = cityName;
        modalTitle.textContent = cityName;
        modalMeta.textContent = card.dataset.days + ' • ' + card.dataset.price + ' dan';
        modalDetails.textContent = card.dataset.details;
        destModal.classList.remove('hidden');
    });

    chooseBtn.addEventListener('click', () => {
        destSelect.value = cityName;
        goToBooking();
    });
});

closeModalBtn.addEventListener('click', () => {
    destModal.classList.add('hidden');
});

destModal.addEventListener('click', event => {
    if (event.target === destModal) {
        destModal.classList.add('hidden');
    }
});

modalSelectBtn.addEventListener('click', () => {
    if (modalSelectedCity) {
        destSelect.value = modalSelectedCity;
    }
    destModal.classList.add('hidden');
    goToBooking();
});

// ============================================
// 4. SAYOHAT PAKETLARI VA NARX HISOBLASH
// ============================================
const packageCards = document.querySelectorAll('.package-card');

function updateTotalPrice() {
    const selectedOption = packageSelect.options[packageSelect.selectedIndex];
    const unitPrice = Number(selectedOption.dataset.price) || 0;
    const peopleCount = Math.max(1, Number(peopleCountInput.value) || 1);
    totalPriceEl.textContent = formatSom(unitPrice * peopleCount);
}

function highlightSelectedPackage(packageName) {
    packageCards.forEach(card => {
        card.classList.toggle('selected', card.dataset.package === packageName);
    });
}

packageCards.forEach(card => {
    const chooseBtn = card.querySelector('.choose-package-btn');
    const pkgName = card.dataset.package;

    chooseBtn.addEventListener('click', () => {
        packageSelect.value = pkgName;
        highlightSelectedPackage(pkgName);
        updateTotalPrice();
        goToBooking();
    });
});

packageSelect.addEventListener('change', () => {
    highlightSelectedPackage(packageSelect.value);
    updateTotalPrice();
});

peopleCountInput.addEventListener('input', updateTotalPrice);

highlightSelectedPackage(packageSelect.value);
updateTotalPrice();

// ============================================
// 5. MASLAHATLAR BO'LIMI
// ============================================
const adviceData = {
    prep: {
        title: "Sayohatga tayyorgarlik",
        text: "Sayohatdan oldin ob-havo ma'lumotini tekshiring, qulay poyabzal va mavsumga mos kiyim oling. Shaxsiy hujjatlar (pasport/ID-karta), quvvatlagich va kichik dorixona to'plamini unutmaslik tavsiya etiladi."
    },
    history: {
        title: "Tarixiy joylar haqida",
        text: "Samarqand, Buxoro va Xiva kabi qadimiy shaharlarga ertalabki soatlarda borish qulay — obidalar sokin bo'ladi va rasmga tushish uchun yorug'lik ajoyib bo'ladi. Gid xizmatidan foydalansangiz, tarixiy voqealarni yanada chuqurroq bilib olasiz."
    },
    safety: {
        title: "Sayohat xavfsizligi",
        text: "Tog'li hududlarga (Chorvoq, Zomin) chiqishda belgilangan yo'laklardan chetga chiqmang, suv zaxirasini oling va telefoningiz quvvati to'la ekanligiga ishonch hosil qiling. Qimmatbaho buyumlarni ehtiyot qiling."
    },
    tourism: {
        title: "O'zbekiston turizmi",
        text: "O'zbekistonda ichki turizm bahor (aprel-may) va kuz (sentabr-oktabr) oylarida eng qulay hisoblanadi. Tezyurar poyezdlar va ichki aviaqatnovlar orqali shaharlar orasida tez hamda qulay harakatlanish mumkin."
    }
};

const adviceButtons = document.querySelectorAll('.advice-btn');
const adviceTitle = document.getElementById('adviceTitle');
const adviceText = document.getElementById('adviceText');

adviceButtons.forEach(btn => {
    btn.addEventListener('click', () => {
        const topic = btn.dataset.topic;
        const info = adviceData[topic];

        if (info) {
            adviceButtons.forEach(item => item.classList.remove('active'));
            btn.classList.add('active');
            adviceTitle.textContent = info.title;
            adviceText.textContent = info.text;
        }
    });
});

// ============================================
// 6. SAYOHAT BAND QILISH FORMASI
// ============================================
const bookingForm = document.getElementById('bookingForm');
const bookingResult = document.getElementById('bookingResult');

bookingForm.addEventListener('submit', event => {
    event.preventDefault();

    const fullName = document.getElementById('fullName').value.trim();
    const phone = document.getElementById('phone').value.trim();
    const destination = destSelect.value;
    const selectedPkg = packageSelect.value;
    const service = serviceSelect.value;
    const people = Math.max(1, Number(peopleCountInput.value) || 1);
    const total = totalPriceEl.textContent;

    if (!fullName || !phone) {
        alert("Iltimos, ism-familiya va telefon raqamingizni kiriting.");
        return;
    }

    bookingResult.textContent = '';

    const heading = document.createElement('h3');
    heading.textContent = "Arizangiz muvaffaqiyatli qabul qilindi!";

    const summary = document.createElement('p');
    summary.textContent =
        fullName + " (" + phone + "), siz " + destination + " manziliga " +
        selectedPkg + " paketi (" + service + ", " + people + " kishi) uchun ariza qoldirdingiz. " +
        "Taxminiy narx: " + total + ". Operatorimiz tez orada bog'lanadi.";

    bookingResult.appendChild(heading);
    bookingResult.appendChild(summary);
    bookingResult.classList.remove('hidden');

    bookingForm.reset();
    peopleCountInput.value = 1;
    packageSelect.value = selectedPkg;
    highlightSelectedPackage(selectedPkg);
    updateTotalPrice();
});
