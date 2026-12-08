import { useEditor, useEditorState, EditorContent } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import Link from '@tiptap/extension-link';
import { useCallback, useEffect, useRef, useState, type FormEvent } from 'react';

interface EditorAppProps {
    initialContent: string;
    csrfToken: string;
    saveUrl: string;
}

type Status = 'clean' | 'dirty' | 'saving' | 'error';

const STATUS_TEXT: Record<Status, string> = {
    clean: 'Tout est enregistré',
    dirty: 'Modifications non enregistrées',
    saving: 'Enregistrement…',
    error: "Échec de l'enregistrement : vérifie ta connexion",
};

// Seuls les liens web, courriel et téléphone sont acceptés (HTMLPurifier filtre aussi côté serveur).
function normalizeUrl(raw: string): string | null {
    const value = raw.trim();
    if (value === '') {
        return null;
    }
    if (/^(https?:\/\/|mailto:|tel:)/i.test(value)) {
        return value;
    }
    if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
        return `mailto:${value}`;
    }
    if (/^[\w-]+(\.[\w-]+)+(\/\S*)?$/.test(value)) {
        return `https://${value}`;
    }
    return null;
}

function toast(message: string, type: 'success' | 'error' = 'success'): void {
    window.dispatchEvent(new CustomEvent('admin:toast', { detail: { message, type } }));
}

function EditorApp({ initialContent, csrfToken, saveUrl }: EditorAppProps) {
    const [status, setStatus] = useState<Status>('clean');
    const [linkValue, setLinkValue] = useState('');
    const [linkError, setLinkError] = useState('');
    const linkDialog = useRef<HTMLDialogElement>(null);
    const savedHtml = useRef(initialContent);

    const editor = useEditor({
        extensions: [
            StarterKit.configure({
                bulletList: false,
                orderedList: false,
                listItem: false,
                blockquote: false,
                codeBlock: false,
                horizontalRule: false,
                strike: false,
                code: false,
                heading: { levels: [2, 3] },
            }),
            Link.configure({ openOnClick: false }),
        ],
        content: initialContent,
        onUpdate: ({ editor: current }) => {
            setStatus(current.getHTML() === savedHtml.current ? 'clean' : 'dirty');
        },
    });

    const activeState = useEditorState({
        editor,
        selector: (ctx) => {
            if (!ctx.editor) {
                return null;
            }
            return {
                isH2: ctx.editor.isActive('heading', { level: 2 }),
                isH3: ctx.editor.isActive('heading', { level: 3 }),
                isBold: ctx.editor.isActive('bold'),
                isItalic: ctx.editor.isActive('italic'),
                isLink: ctx.editor.isActive('link'),
            };
        },
    });

    const save = useCallback(async () => {
        if (!editor) {
            return;
        }
        const html = editor.getHTML();
        setStatus('saving');
        try {
            const response = await fetch(saveUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ csrf_token: csrfToken, content: html }),
            });
            // Session expirée : l'admin répond 404, comme une page inexistante.
            if (response.status === 404) {
                throw new Error('session');
            }
            if (!response.ok) {
                throw new Error(`Réponse HTTP ${response.status}`);
            }
            savedHtml.current = html;
            setStatus(editor.getHTML() === html ? 'clean' : 'dirty');
            toast('Présentation enregistrée. Elle est déjà visible sur le site.');
        } catch (error) {
            console.error(error);
            setStatus('error');
            toast(
                error instanceof Error && error.message === 'session'
                    ? 'Ta session a expiré : copie ton texte, recharge la page et reconnecte-toi.'
                    : "La présentation n'a pas pu être enregistrée. Vérifie ta connexion et réessaie.",
                'error',
            );
        }
    }, [editor, csrfToken, saveUrl]);

    // Ctrl+S / Cmd+S enregistre ; quitter la page avec des modifications en cours demande confirmation.
    useEffect(() => {
        const onKeyDown = (event: KeyboardEvent) => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
                event.preventDefault();
                save();
            }
        };
        const onBeforeUnload = (event: BeforeUnloadEvent) => {
            if (status === 'dirty' || status === 'error') {
                event.preventDefault();
            }
        };
        window.addEventListener('keydown', onKeyDown);
        window.addEventListener('beforeunload', onBeforeUnload);
        return () => {
            window.removeEventListener('keydown', onKeyDown);
            window.removeEventListener('beforeunload', onBeforeUnload);
        };
    }, [save, status]);

    if (!editor || !activeState) {
        return null;
    }

    const openLinkDialog = () => {
        setLinkValue(editor.getAttributes('link').href ?? '');
        setLinkError('');
        linkDialog.current?.showModal();
    };

    const applyLink = (event: FormEvent) => {
        event.preventDefault();
        const url = normalizeUrl(linkValue);
        if (url === null) {
            setLinkError('Adresse invalide. Exemples : instagram.com/_cero_ttt, nom@exemple.com');
            return;
        }
        editor.chain().focus().extendMarkRange('link').setLink({ href: url }).run();
        linkDialog.current?.close();
    };

    const removeLink = () => {
        editor.chain().focus().extendMarkRange('link').unsetLink().run();
        linkDialog.current?.close();
    };

    const tool = (label: string, active: boolean, onClick: () => void, ariaLabel?: string) => (
        <button type="button" onClick={onClick} className={active ? 'is-active' : ''} aria-pressed={active} aria-label={ariaLabel}>
            {label}
        </button>
    );

    return (
        <div className="editor">
            <div className="editor-toolbar" role="toolbar" aria-label="Mise en forme">
                {tool('Titre', activeState.isH2, () => editor.chain().focus().toggleHeading({ level: 2 }).run())}
                {tool('Sous-titre', activeState.isH3, () => editor.chain().focus().toggleHeading({ level: 3 }).run())}
                <span className="editor-toolbar__separator" aria-hidden="true" />
                {tool('G', activeState.isBold, () => editor.chain().focus().toggleBold().run(), 'Gras')}
                {tool('I', activeState.isItalic, () => editor.chain().focus().toggleItalic().run(), 'Italique')}
                <span className="editor-toolbar__separator" aria-hidden="true" />
                {tool('Lien', activeState.isLink, openLinkDialog)}
            </div>

            <EditorContent editor={editor} className="editor-content" aria-label="Texte de présentation" />

            <div className="editor-savebar">
                <span className={`editor-savebar__status editor-savebar__status--${status}`} role="status">
                    {STATUS_TEXT[status]}
                </span>
                <button type="button" onClick={save} disabled={status === 'saving' || status === 'clean'} className="btn btn--primary">
                    Enregistrer
                </button>
            </div>

            <dialog ref={linkDialog} className="admin-dialog link-dialog" aria-labelledby="link-dialog-title">
                <form onSubmit={applyLink}>
                    <p id="link-dialog-title" className="admin-dialog__title">
                        Lien sur le texte sélectionné
                    </p>
                    <div className="admin-field">
                        <label htmlFor="link-url">Adresse</label>
                        <input
                            id="link-url"
                            className="admin-input"
                            type="text"
                            inputMode="url"
                            autoCapitalize="none"
                            value={linkValue}
                            onChange={(event) => setLinkValue(event.target.value)}
                            aria-describedby={linkError ? 'link-error' : undefined}
                            aria-invalid={linkError !== ''}
                        />
                        {linkError && <p id="link-error" className="admin-alert">{linkError}</p>}
                    </div>
                    <div className="admin-dialog__actions">
                        {activeState.isLink ? (
                            <button type="button" className="btn btn--danger" onClick={removeLink}>Retirer le lien</button>
                        ) : (
                            <button type="button" className="btn btn--ghost" onClick={() => linkDialog.current?.close()}>Annuler</button>
                        )}
                        <button type="submit" className="btn btn--primary">Appliquer</button>
                    </div>
                </form>
            </dialog>
        </div>
    );
}

export default EditorApp;
