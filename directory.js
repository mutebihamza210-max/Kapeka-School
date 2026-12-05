(() => {
    const signInUrl = 'portal.html';

    const showMessage = (container, text, kind = 'empty') => {
        const message = document.createElement('p');
        message.className = `directory-${kind}`;
        message.textContent = text;
        container.replaceChildren(message);
    };

    const showSignInPrompt = (container) => {
        const wrapper = document.createElement('div');
        wrapper.className = 'directory-login-prompt';
        const message = document.createElement('p');
        message.textContent = 'Please sign in to the student portal before searching.';
        const link = document.createElement('a');
        link.href = signInUrl;
        link.textContent = 'Go to student login';
        wrapper.append(message, link);
        container.replaceChildren(wrapper);
    };

    const createResult = (type, item) => {
        const article = document.createElement('article');
        article.className = 'directory-result';

        const name = document.createElement('h3');
        name.textContent = item.name || 'Unnamed record';
        article.append(name);

        const detail = document.createElement('p');
        if (type === 'staff') {
            detail.textContent = item.subject ? `Teaches ${item.subject}` : 'Teaching subject not listed';
        } else {
            detail.textContent = item.class_name ? `Class: ${item.class_name}` : 'Class not listed';
        }
        article.append(detail);

        if (type === 'staff') {
            const contacts = document.createElement('div');
            contacts.className = 'directory-result-contacts';

            if (typeof item.phone === 'string' && /^[0-9+(). -]{7,30}$/.test(item.phone)) {
                const phoneLink = document.createElement('a');
                phoneLink.href = `tel:${item.phone.replace(/[^0-9+]/g, '')}`;
                phoneLink.textContent = item.phone;
                contacts.append(phoneLink);
            }
            if (typeof item.email === 'string' && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(item.email)) {
                const emailLink = document.createElement('a');
                emailLink.href = `mailto:${item.email}`;
                emailLink.textContent = item.email;
                contacts.append(emailLink);
            }

            if (contacts.childElementCount) article.append(contacts);
        }

        return article;
    };

    document.querySelectorAll('.directory-search-form').forEach((form) => {
        const type = form.dataset.type;
        const queryField = form.querySelector('input[name="query"]');
        const button = form.querySelector('button[type="submit"]');
        const results = document.getElementById(type === 'staff' ? 'staffResults' : 'studentResults');
        if (!queryField || !button || !results) return;

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const query = queryField.value.trim();
            if (query.length < 2) {
                showMessage(results, 'Enter at least two characters to search.');
                queryField.focus();
                return;
            }

            button.disabled = true;
            form.setAttribute('aria-busy', 'true');
            results.setAttribute('aria-busy', 'true');
            showMessage(results, 'Searching the school directory...', 'loading');

            try {
                const response = await fetch('api/directory.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ type, query })
                });
                const data = await response.json();

                if (response.status === 401) {
                    showSignInPrompt(results);
                    return;
                }
                if (!response.ok || !data.success) {
                    showMessage(results, data.message || 'The directory could not be searched. Please try again.', 'error');
                    return;
                }
                if (!Array.isArray(data.results) || data.results.length === 0) {
                    showMessage(results, 'No matching records found. Check the spelling or try a subject or class.', 'empty');
                    return;
                }

                const fragment = document.createDocumentFragment();
                data.results.forEach((item) => fragment.append(createResult(type, item)));
                results.replaceChildren(fragment);
            } catch {
                showMessage(results, 'The directory could not connect. Make sure the school website and database are running.', 'error');
            } finally {
                button.disabled = false;
                form.removeAttribute('aria-busy');
                results.setAttribute('aria-busy', 'false');
            }
        });
    });
})();
