import Quill from 'quill';
import 'quill/dist/quill.snow.css';

window.Quill = Quill;

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-quill-editor]').forEach((container) => {
        const inputId = container.getAttribute('data-input-id');
        const hiddenInput = inputId ? document.getElementById(inputId) : null;
        if (!hiddenInput) {
            return;
        }

        const quill = new Quill(container, {
            theme: 'snow',
            placeholder: container.getAttribute('data-placeholder') || 'Write the problem description, constraints, and sample input/output code blocks...',
            modules: {
                toolbar: [
                    [{ header: [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    ['code', 'code-block', 'blockquote'],
                    [{ list: 'ordered' }, { list: 'bullet' }],
                    ['link', 'clean'],
                ],
            },
        });

        const initialHtml = hiddenInput.value || '';
        if (initialHtml.trim() !== '') {
            quill.clipboard.dangerouslyPasteHTML(initialHtml);
        }

        const syncToInput = () => {
            const text = quill.getText().trim();
            hiddenInput.value = text === '' ? '' : quill.getSemanticHTML();
        };

        quill.on('text-change', syncToInput);

        const form = hiddenInput.closest('form');
        if (form) {
            form.addEventListener('submit', syncToInput);
        }
    });
});
