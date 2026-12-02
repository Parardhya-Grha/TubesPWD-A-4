document.addEventListener("DOMContentLoaded", function () {

    const faqSearch = document.getElementById("faq-search");
    const faqClear = document.getElementById("faq-clear");
    const categoryButtons = document.querySelectorAll(".faq-category");
    const faqItems = document.querySelectorAll(".faq-item");
    const faqEmpty = document.getElementById("faq-empty");

    let activeCategory = "all";

    // FILTER FAQ
    function filterFAQ() {
        const keyword = faqSearch.value.toLowerCase().trim();
        let visibleCount = 0;

        faqItems.forEach(function (item) {
            const category = item.dataset.category;
            const question = item.querySelector(".faq-item__title").textContent.toLowerCase();
            const answer = item.querySelector(".faq-item__answer").textContent.toLowerCase();
            const categoryText = item.querySelector(".faq-item__category").textContent.toLowerCase();

            const matchesCategory =
                activeCategory === "all" || category === activeCategory;

            const matchesKeyword =
                keyword === "" ||
                question.includes(keyword) ||
                answer.includes(keyword) ||
                categoryText.includes(keyword);

            const isVisible = matchesCategory && matchesKeyword;

            item.hidden = !isVisible;

            if (isVisible) {
                visibleCount++;
            }
        });

        faqEmpty.hidden = visibleCount > 0;
        faqClear.classList.toggle("is-visible", keyword.length > 0);
    }

    // KATEGORI
    categoryButtons.forEach(function (button) {
        button.addEventListener("click", function () {
            activeCategory = button.dataset.category;

            categoryButtons.forEach(function (categoryButton) {
                const active = categoryButton === button;

                categoryButton.classList.toggle("is-active", active);
                categoryButton.setAttribute("aria-pressed", active ? "true" : "false");
            });

            filterFAQ();
        });
    });

    // PENCARIAN
    faqSearch.addEventListener("input", filterFAQ);

    // HAPUS PENCARIAN
    faqClear.addEventListener("click", function () {
        faqSearch.value = "";
        filterFAQ();
        faqSearch.focus();
    });

    // ACCORDION FAQ
    faqItems.forEach(function (item) {
        const questionButton = item.querySelector(".faq-item__question");
        const answer = item.querySelector(".faq-item__answer");

        questionButton.addEventListener("click", function () {
            const isOpen = questionButton.getAttribute("aria-expanded") === "true";

            // Tutup semua pertanyaan lainnya
            faqItems.forEach(function (otherItem) {
                const otherButton = otherItem.querySelector(".faq-item__question");
                const otherAnswer = otherItem.querySelector(".faq-item__answer");

                otherButton.setAttribute("aria-expanded", "false");
                otherItem.classList.remove("is-open");
                otherAnswer.hidden = true;
            });

            // Buka atau tutup pertanyaan yang diklik
            if (!isOpen) {
                questionButton.setAttribute("aria-expanded", "true");
                item.classList.add("is-open");
                answer.hidden = false;
            }
        });
    });

    // INISIALISASI
    filterFAQ();

});