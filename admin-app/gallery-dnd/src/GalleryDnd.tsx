import { useEffect, useRef, useState } from 'react';
import {
    DndContext,
    KeyboardSensor,
    MouseSensor,
    TouchSensor,
    closestCenter,
    useSensor,
    useSensors,
    type DragEndEvent,
} from '@dnd-kit/core';
import {
    SortableContext,
    arrayMove,
    rectSortingStrategy,
    sortableKeyboardCoordinates,
    useSortable,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';

export interface ImageData {
    id: number;
    filename: string;
    altText: string;
    styleSlug: string | null;
}

// Sous-catégorie (table styles) : sa catégorie est une clé de `categories` (tatouage, dessin).
export interface StyleData {
    id: number;
    category: string;
    name: string;
    slug: string;
}

interface GalleryDndProps {
    images: ImageData[];
    styles: StyleData[];
    categories: Record<string, string>;
    csrfToken: string;
    reorderUrl: string;
    deleteUrl: string;
    restoreUrl: string;
    categoryUrl: string;
}

interface Trashed {
    image: ImageData;
    index: number;
}

function thumbFilename(filename: string): string {
    return filename.replace(/\.webp$/, '-thumb.webp');
}

// Messages courts affichés par admin.js (même rendu que les confirmations du serveur).
function toast(message: string, type: 'success' | 'error' = 'success'): void {
    window.dispatchEvent(new CustomEvent('admin:toast', { detail: { message, type } }));
}

class SessionExpiredError extends Error {
    constructor() {
        super('Ta session a expiré : recharge la page et reconnecte-toi.');
    }
}

// Message à montrer : celui de la session expirée, sinon le message par défaut de l'action.
function errorMessage(error: unknown, fallback: string): string {
    return error instanceof SessionExpiredError ? error.message : fallback;
}

async function post(url: string, fields: Record<string, string>): Promise<void> {
    const response = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams(fields),
    });
    // Session expirée : l'admin répond 404, comme une page inexistante.
    if (response.status === 404) {
        throw new SessionExpiredError();
    }
    if (!response.ok) {
        throw new Error(`Réponse HTTP ${response.status} pour ${url}`);
    }
}

function Icon({ name }: { name: string }) {
    return (
        <svg className="admin-icon" aria-hidden="true" focusable="false">
            <use href={`/assets/images/admin-icons.svg#${name}`} />
        </svg>
    );
}

interface SortableImageProps {
    image: ImageData;
    position: number;
    total: number;
    styles: StyleData[];
    categories: Record<string, string>;
    onMove: (from: number, to: number) => void;
    onTrash: (image: ImageData, index: number) => void;
    onCategory: (image: ImageData, style: StyleData) => void;
}

function SortableImage({ image, position, total, styles, categories, onMove, onTrash, onCategory }: SortableImageProps) {
    const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable({ id: image.id });
    const index = position - 1;
    const current = styles.find((style) => style.slug === image.styleSlug);

    return (
        <li
            ref={setNodeRef}
            style={{ transform: CSS.Transform.toString(transform), transition, zIndex: isDragging ? 3 : undefined }}
            className={`dnd-item${isDragging ? ' is-dragging' : ''}`}
        >
            <button
                type="button"
                className="dnd-handle"
                aria-label={`Photo ${position} sur ${total}. Appuie longuement ou utilise Espace puis les flèches pour la déplacer.`}
                {...attributes}
                {...listeners}
            >
                <img src={`/uploads/${thumbFilename(image.filename)}`} alt="" />
                <span className="dnd-handle__position" aria-hidden="true">{position}</span>
            </button>
            <div className="dnd-controls">
                <button type="button" onClick={() => onMove(index, index - 1)} disabled={index === 0} aria-label={`Avancer la photo ${position}`}>
                    <Icon name="arrow-left" />
                </button>
                <button type="button" onClick={() => onMove(index, index + 1)} disabled={position === total} aria-label={`Reculer la photo ${position}`}>
                    <Icon name="arrow-right" />
                </button>
                <button type="button" className="dnd-controls__trash" onClick={() => onTrash(image, index)} aria-label={`Mettre la photo ${position} à la corbeille`}>
                    <Icon name="trash" />
                </button>
            </div>
            {/* Catégorie en intitulé, sous-catégorie dans la liste : un texte court, jamais coupé dans une carte étroite. */}
            <label className="dnd-category">
                <span className="dnd-category__group" aria-hidden="true">
                    {current ? categories[current.category] : 'Sans catégorie'}
                </span>
                <select
                aria-label={`Catégorie de la photo ${position}`}
                value={current?.id ?? ''}
                onChange={(event) => {
                    const style = styles.find((item) => item.id === Number(event.target.value));
                    if (style) {
                        onCategory(image, style);
                    }
                }}
            >
                <option value="" disabled>
                    Choisir…
                </option>
                {Object.entries(categories).map(([category, label]) => (
                    <optgroup key={category} label={label}>
                        {styles
                            .filter((style) => style.category === category)
                            .map((style) => (
                                <option key={style.id} value={style.id}>
                                    {style.name}
                                </option>
                            ))}
                    </optgroup>
                ))}
                </select>
            </label>
        </li>
    );
}

function GalleryDnd({ images: initialImages, styles, categories, csrfToken, reorderUrl, deleteUrl, restoreUrl, categoryUrl }: GalleryDndProps) {
    const [images, setImages] = useState(initialImages);
    const [trashed, setTrashed] = useState<Trashed | null>(null);
    const snackbarTimer = useRef(0);

    // Souris : 5 px avant de saisir ; doigt : appui long de 250 ms, pour ne pas bloquer le défilement de la page.
    const sensors = useSensors(
        useSensor(MouseSensor, { activationConstraint: { distance: 5 } }),
        useSensor(TouchSensor, { activationConstraint: { delay: 250, tolerance: 8 } }),
        useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }),
    );

    useEffect(() => () => window.clearTimeout(snackbarTimer.current), []);

    // Mise à jour immédiate à l'écran ; si l'enregistrement échoue, on revient à l'ordre précédent.
    const saveOrder = async (next: ImageData[], previous: ImageData[]) => {
        setImages(next);
        try {
            await post(reorderUrl, { csrf_token: csrfToken, order: next.map((image) => image.id).join(',') });
            toast('Ordre enregistré.');
        } catch (error) {
            console.error(error);
            setImages(previous);
            toast(errorMessage(error, "L'ordre n'a pas pu être enregistré. Vérifie ta connexion et réessaie."), 'error');
        }
    };

    const move = (from: number, to: number) => {
        if (to < 0 || to >= images.length) {
            return;
        }
        saveOrder(arrayMove(images, from, to), images);
    };

    const handleDragEnd = ({ active, over }: DragEndEvent) => {
        if (!over || active.id === over.id) {
            return;
        }
        move(
            images.findIndex((image) => image.id === active.id),
            images.findIndex((image) => image.id === over.id),
        );
    };

    const trash = async (image: ImageData, index: number) => {
        const previous = images;
        setImages(images.filter((item) => item.id !== image.id));
        try {
            await post(deleteUrl, { csrf_token: csrfToken, id: String(image.id) });
            setTrashed({ image, index });
            window.clearTimeout(snackbarTimer.current);
            snackbarTimer.current = window.setTimeout(() => setTrashed(null), 6000);
        } catch (error) {
            console.error(error);
            setImages(previous);
            toast(errorMessage(error, "La photo n'a pas pu être mise à la corbeille. Réessaie."), 'error');
        }
    };

    // Nouvelle catégorie affichée tout de suite ; si l'enregistrement échoue, la photo reprend la précédente.
    const changeCategory = async (image: ImageData, style: StyleData) => {
        const withStyle = (styleSlug: string | null) => (current: ImageData[]) =>
            current.map((item) => (item.id === image.id ? { ...item, styleSlug } : item));
        setImages(withStyle(style.slug));
        try {
            await post(categoryUrl, { csrf_token: csrfToken, id: String(image.id), style_id: String(style.id) });
            toast('Catégorie enregistrée.');
        } catch (error) {
            console.error(error);
            setImages(withStyle(image.styleSlug));
            toast(errorMessage(error, "La catégorie n'a pas pu être enregistrée. Réessaie."), 'error');
        }
    };

    // La restauration remet la photo à son ancienne place : sa position n'a pas changé en base.
    const undoTrash = async () => {
        if (!trashed) {
            return;
        }
        const { image, index } = trashed;
        setTrashed(null);
        try {
            await post(restoreUrl, { csrf_token: csrfToken, id: String(image.id) });
            setImages((current) => [...current.slice(0, index), image, ...current.slice(index)]);
            toast('Photo remise en ligne.');
        } catch (error) {
            console.error(error);
            toast(errorMessage(error, "La photo n'a pas pu être remise en ligne. Elle est dans la corbeille."), 'error');
        }
    };

    return (
        <>
            {images.length === 0 ? (
                <p className="admin-empty">Aucune photo en ligne. Ajoute-en avec le cadre ci-dessus.</p>
            ) : (
                <DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={handleDragEnd}>
                    <SortableContext items={images.map((image) => image.id)} strategy={rectSortingStrategy}>
                        <ul className="dnd-grid" role="list">
                            {images.map((image, index) => (
                                <SortableImage
                                    key={image.id}
                                    image={image}
                                    position={index + 1}
                                    total={images.length}
                                    styles={styles}
                                    categories={categories}
                                    onMove={move}
                                    onTrash={trash}
                                    onCategory={changeCategory}
                                />
                            ))}
                        </ul>
                    </SortableContext>
                </DndContext>
            )}

            {trashed && (
                <div className="admin-snackbar" role="status">
                    <span>Photo mise à la corbeille.</span>
                    <button type="button" className="btn btn--ghost" onClick={undoTrash}>
                        Annuler
                    </button>
                </div>
            )}
        </>
    );
}

export default GalleryDnd;
