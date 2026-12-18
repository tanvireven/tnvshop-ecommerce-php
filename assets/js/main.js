// ==========================================================
// TNVShop - Frontend Helper Scripts & Live AJAX Search
// ==========================================================

document.addEventListener('DOMContentLoaded', function () {
    // 1. Auto-close non-error Bootstrap alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert-success, .alert-info');
    alerts.forEach(function (alertEl) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
            bsAlert.close();
        }, 5000);
    });

    // 2. Confirmation prompt for destructive buttons/forms
    const confirmForms = document.querySelectorAll('form[data-confirm]');
    confirmForms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const message = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // 3. Live Instant Search Suggestions (AJAX Dropdown)
    const searchInput = document.getElementById('liveSearchInput');
    const dropdown = document.getElementById('liveSearchDropdown');

    if (searchInput && dropdown) {
        const endpoint = searchInput.getAttribute('data-endpoint');
        const resultsUrl = searchInput.getAttribute('data-results-url');

        let debounceTimer = null;
        let abortController = null;
        let activeIndex = -1;

        function hideDropdown() {
            dropdown.classList.add('d-none');
            dropdown.innerHTML = '';
            activeIndex = -1;
        }

        function updateActiveItem(items) {
            items.forEach(function (item, idx) {
                item.classList.toggle('active', idx === activeIndex);
            });
        }

        function renderSuggestions(query, results) {
            dropdown.innerHTML = '';
            activeIndex = -1;

            if (!results || results.length === 0) {
                const emptyDiv = document.createElement('div');
                emptyDiv.className = 'live-search-empty';
                emptyDiv.textContent = 'No products found for "' + query + '"';
                dropdown.appendChild(emptyDiv);
                dropdown.classList.remove('d-none');
                return;
            }

            results.forEach(function (product) {
                const link = document.createElement('a');
                link.href = product.url;
                link.className = 'live-search-item';
                link.setAttribute('role', 'option');

                const img = document.createElement('img');
                img.src = product.image_url;
                img.alt = product.name;
                img.className = 'live-search-thumb';

                const meta = document.createElement('div');
                meta.className = 'live-search-meta';

                const title = document.createElement('div');
                title.className = 'live-search-title';
                title.textContent = product.name;

                const sub = document.createElement('div');
                sub.className = 'live-search-sub';
                sub.textContent = product.category_name + (product.stock > 0 ? ' • In Stock' : ' • Out of Stock');

                meta.appendChild(title);
                meta.appendChild(sub);

                const price = document.createElement('div');
                price.className = 'live-search-price';
                price.textContent = product.price_formatted;

                link.appendChild(img);
                link.appendChild(meta);
                link.appendChild(price);
                dropdown.appendChild(link);
            });

            // Footer link to full search results page
            const footerLink = document.createElement('a');
            footerLink.href = resultsUrl + '?q=' + encodeURIComponent(query);
            footerLink.className = 'live-search-footer';
            footerLink.textContent = 'View all results for "' + query + '" →';
            dropdown.appendChild(footerLink);

            dropdown.classList.remove('d-none');
        }

        async function fetchSuggestions(query) {
            if (abortController) {
                abortController.abort();
            }
            abortController = new AbortController();

            try {
                const response = await fetch(endpoint + '?q=' + encodeURIComponent(query), {
                    signal: abortController.signal,
                    headers: { 'Accept': 'application/json' }
                });

                if (!response.ok) {
                    hideDropdown();
                    return;
                }

                const data = await response.json();
                renderSuggestions(data.query || query, data.results || []);
            } catch (err) {
                if (err.name !== 'AbortError') {
                    hideDropdown();
                }
            }
        }

        // Trigger debounced fetch while typing
        searchInput.addEventListener('input', function () {
            const query = searchInput.value.trim();
            clearTimeout(debounceTimer);

            if (query.length < 1) {
                hideDropdown();
                return;
            }

            debounceTimer = setTimeout(function () {
                fetchSuggestions(query);
            }, 250);
        });

        // Re-open suggestions when focusing input with existing text
        searchInput.addEventListener('focus', function () {
            const query = searchInput.value.trim();
            if (query.length >= 1 && dropdown.classList.contains('d-none')) {
                fetchSuggestions(query);
            }
        });

        // Keyboard navigation (ArrowDown, ArrowUp, Enter, Escape)
        searchInput.addEventListener('keydown', function (event) {
            if (dropdown.classList.contains('d-none')) {
                return;
            }

            const items = dropdown.querySelectorAll('.live-search-item');
            if (items.length === 0) {
                if (event.key === 'Escape') {
                    hideDropdown();
                }
                return;
            }

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                activeIndex = (activeIndex + 1) % items.length;
                updateActiveItem(items);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                activeIndex = (activeIndex - 1 + items.length) % items.length;
                updateActiveItem(items);
            } else if (event.key === 'Enter' && activeIndex >= 0) {
                event.preventDefault();
                window.location.href = items[activeIndex].href;
            } else if (event.key === 'Escape') {
                hideDropdown();
            }
        });

        // Close dropdown when clicking anywhere outside the search form
        document.addEventListener('click', function (event) {
            if (!searchInput.closest('.live-search-wrapper').contains(event.target)) {
                hideDropdown();
            }
        });
    }
});