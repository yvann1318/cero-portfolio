import { createRoot } from 'react-dom/client';
import GalleryDnd, { type ImageData, type StyleData } from './GalleryDnd';

const rootElement = document.getElementById('gallery-dnd-root');

if (rootElement) {
    const images: ImageData[] = JSON.parse(rootElement.dataset.images ?? '[]');
    const styles: StyleData[] = JSON.parse(rootElement.dataset.styles ?? '[]');
    const categories: Record<string, string> = JSON.parse(rootElement.dataset.categories ?? '{}');
    const csrfToken = rootElement.dataset.csrfToken ?? '';
    const reorderUrl = rootElement.dataset.reorderUrl ?? '';
    const deleteUrl = rootElement.dataset.deleteUrl ?? '';
    const restoreUrl = rootElement.dataset.restoreUrl ?? '';
    const categoryUrl = rootElement.dataset.categoryUrl ?? '';

    createRoot(rootElement).render(
        <GalleryDnd
            images={images}
            styles={styles}
            categories={categories}
            csrfToken={csrfToken}
            reorderUrl={reorderUrl}
            deleteUrl={deleteUrl}
            restoreUrl={restoreUrl}
            categoryUrl={categoryUrl}
        />,
    );
}
