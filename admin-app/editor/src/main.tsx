import { createRoot } from 'react-dom/client';
import EditorApp from './EditorApp';

const rootElement = document.getElementById('editor-root');

if (rootElement) {
    const initialContent = rootElement.dataset.initialContent ?? '';
    const csrfToken = rootElement.dataset.csrfToken ?? '';
    const saveUrl = rootElement.dataset.saveUrl ?? '';

    createRoot(rootElement).render(
        <EditorApp initialContent={initialContent} csrfToken={csrfToken} saveUrl={saveUrl} />,
    );
}
