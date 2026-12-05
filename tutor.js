(() => {
    const form = document.getElementById('tutorForm');
    const input = document.getElementById('tutorQuestion');
    const messages = document.getElementById('tutorMessages');
    const sendButton = form?.querySelector('button[type="submit"]');
    if (!form || !input || !messages || !sendButton) return;

    const scrollToLatest = () => {
        messages.scrollTop = messages.scrollHeight;
    };

    const addMessage = (kind, text, sources = [], mode = '') => {
        const article = document.createElement('article');
        article.className = `tutor-message tutor-message--${kind}`;

        if (kind === 'assistant') {
            const label = document.createElement('span');
            label.className = 'tutor-message__label';
            label.textContent = mode === 'ai' ? 'AI tutor - school knowledge' : 'School knowledge base';
            article.append(label);
        }

        const paragraph = document.createElement('p');
        paragraph.textContent = text;
        article.append(paragraph);

        if (kind === 'assistant' && Array.isArray(sources) && sources.length) {
            const sourceList = document.createElement('div');
            sourceList.className = 'tutor-sources';
            sourceList.setAttribute('aria-label', 'Sources');

            sources.forEach((source) => {
                if (!source || typeof source.label !== 'string' || typeof source.url !== 'string') return;
                if (!/^[a-z0-9_-]+\.html(?:#[a-z0-9_-]+)?$/i.test(source.url)) return;
                const link = document.createElement('a');
                link.href = source.url;
                link.textContent = source.label;
                sourceList.append(link);
            });

            if (sourceList.childElementCount) article.append(sourceList);
        }

        messages.append(article);
        scrollToLatest();
        return article;
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const question = input.value.trim();
        if (!question) return;

        addMessage('user', question);
        input.value = '';
        input.disabled = true;
        sendButton.disabled = true;
        form.setAttribute('aria-busy', 'true');

        const pending = addMessage('assistant', 'Checking the school information');
        pending.classList.add('tutor-message--pending');

        try {
            if (window.location.protocol === 'file:') {
                throw new Error('This tutor needs a PHP web server. In XAMPP, start Apache and MySQL, then open http://localhost/EMPS/tutor.html. VS Code Live Server and file:// pages cannot run api/tutor.php.');
            }

            const response = await fetch('api/tutor.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ question })
            });
            const contentType = (response.headers.get('content-type') || '').toLowerCase();
            let data;
            if (contentType.includes('application/json')) {
                try {
                    data = await response.json();
                } catch {
                    throw new Error('The tutor server did not return valid JSON. Make sure PHP is enabled for api/tutor.php.');
                }
            } else {
                const body = await response.text();
                if (/<\?(?:php|=)/i.test(body) || contentType.includes('text/html')) {
                    throw new Error('PHP is not running for the tutor API. Start Apache with PHP, then open the site through http://localhost/EMPS/tutor.html.');
                }
                throw new Error('The tutor server returned an unexpected response. Check that Apache and PHP are running.');
            }
            pending.remove();

            if (!response.ok || !data.success) {
                throw new Error(data.message || 'The tutor could not answer just now. Please try again.');
            }

            addMessage('assistant', data.answer, data.sources, data.mode);
        } catch (error) {
            pending.remove();
            addMessage('assistant', error.message || 'The tutor could not connect. Please try again or contact the school.');
        } finally {
            input.disabled = false;
            sendButton.disabled = false;
            form.removeAttribute('aria-busy');
            input.focus();
        }
    });

    document.querySelectorAll('[data-tutor-question]').forEach((button) => {
        button.addEventListener('click', () => {
            input.value = button.dataset.tutorQuestion || '';
            form.requestSubmit();
        });
    });
})();
