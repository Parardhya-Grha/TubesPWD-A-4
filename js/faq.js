document.addEventListener('DOMContentLoaded', function () {

    // ========================================
    // ELEMENTS
    // ========================================

    const searchInput = document.getElementById('faq-search');
    const clearButton = document.getElementById('faq-search-clear');
    const resetButton = document.getElementById('faq-reset-search');

    const categoryContainer = document.getElementById('faq-categories');
    const faqList = document.getElementById('faq-list');
    const emptyMessage = document.getElementById('faq-empty');

    if (!searchInput || !categoryContainer || !faqList) {
        return;
    }

    const categoryButtons = categoryContainer.querySelectorAll(
        '.faq-category'
    );

    const faqItems = Array.from(
        faqList.querySelectorAll('.faq-item')
    );

    // ========================================
    // INITIAL STATE
    // ========================================

    let activeCategory = 'semua';

    // ========================================
    // NORMALIZE SEARCH TEXT
    // ========================================

    function normalizeText(text) {
        return text
            .toLowerCase()
            .trim()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    // ========================================
    // CLOSE ACCORDION
    // ========================================

    function closeAccordion(item) {

        const question = item.querySelector(
            '.faq-item__question'
        );

        const answer = item.querySelector(
            '.faq-item__answer'
        );

        item.classList.remove('faq-item--open');

        question.setAttribute('aria-expanded', 'false');

        answer.hidden = true;
    }

    // ========================================
    // OPEN / CLOSE ACCORDION
    // ========================================

    function toggleAccordion(item) {

        const question = item.querySelector(
            '.faq-item__question'
        );

        const answer = item.querySelector(
            '.faq-item__answer'
        );

        const isOpen = item.classList.contains(
            'faq-item--open'
        );

        if (isOpen) {

            closeAccordion(item);

        } else {

            item.classList.add('faq-item--open');

            question.setAttribute('aria-expanded', 'true');

            answer.hidden = false;

        }
    }

    // Add click event to every question.
    faqItems.forEach(function (item) {

        const question = item.querySelector(
            '.faq-item__question'
        );

        question.addEventListener('click', function () {

            toggleAccordion(item);

        });

    });

    // ========================================
    // FILTER FAQ
    // ========================================

    function filterFAQ() {

        const searchKeyword = normalizeText(
            searchInput.value
        );

        let visibleCount = 0;

        faqItems.forEach(function (item) {

            const itemCategory = item.dataset.faqCategory || '';

            const itemSearch = normalizeText(
                item.dataset.faqSearch || ''
            );

            // Check selected category.
            const matchesCategory =
                activeCategory === 'semua' ||
                itemCategory === activeCategory;

            // Check search keyword.
            const matchesSearch =
                searchKeyword === '' ||
                itemSearch.includes(searchKeyword);

            // Show only matching questions.
            const isVisible =
                matchesCategory && matchesSearch;

            item.hidden = !isVisible;

            if (isVisible) {

                visibleCount++;

            } else {

                closeAccordion(item);

            }

        });

        // Show empty message if no result.
        const noResult = visibleCount === 0;

        emptyMessage.hidden = !noResult;

        faqList.hidden = noResult;

        // Update clear search button.
        clearButton.hidden = searchInput.value.length === 0;

    }

    // ========================================
    // CATEGORY BUTTONS
    // ========================================

    categoryButtons.forEach(function (button) {

        button.addEventListener('click', function () {

            // Get selected category.
            activeCategory = button.dataset.faqCategory;

            // Update active category appearance.
            categoryButtons.forEach(function (category) {

                const isActive =
                    category === button;

                category.classList.toggle(
                    'faq-category--active',
                    isActive
                );

                category.setAttribute(
                    'aria-pressed',
                    isActive ? 'true' : 'false'
                );

            });

            // Apply category and search filters.
            filterFAQ();

        });

    });

    // ========================================
    // SEARCH INPUT
    // ========================================

    searchInput.addEventListener('input', function () {

        filterFAQ();

    });

    // ========================================
    // CLEAR SEARCH
    // ========================================

    function resetSearch() {

        searchInput.value = '';

        activeCategory = 'semua';

        // Reset category buttons.
        categoryButtons.forEach(function (button) {

            const isAll =
                button.dataset.faqCategory === 'semua';

            button.classList.toggle(
                'faq-category--active',
                isAll
            );

            button.setAttribute(
                'aria-pressed',
                isAll ? 'true' : 'false'
            );

        });

        // Show all questions again.
        filterFAQ();

        searchInput.focus();

    }

    clearButton.addEventListener('click', function () {

        searchInput.value = '';

        filterFAQ();

        searchInput.focus();

    });

    if (resetButton) {

        resetButton.addEventListener('click', function () {

            resetSearch();

        });

    }

    // ========================================
    // INITIALIZE FAQ
    // ========================================

    filterFAQ();

});