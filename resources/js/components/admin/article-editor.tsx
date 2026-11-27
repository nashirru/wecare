import ImageExtension from '@tiptap/extension-image';
import LinkExtension from '@tiptap/extension-link';
import Placeholder from '@tiptap/extension-placeholder';
import Youtube from '@tiptap/extension-youtube';
import { EditorContent, useEditor, type Editor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import {
    Bold,
    Heading2,
    Image as ImageIcon,
    Italic,
    Link2,
    List,
    ListOrdered,
    Redo2,
    Underline as UnderlineIcon,
    Undo2,
    Video,
} from 'lucide-react';
import { useEffect } from 'react';
import { Button } from '@/components/ui/button';

type Props = {
    value: string;
    onChange: (html: string) => void;
    disabled?: boolean;
};

function ToolbarButton({
    label,
    icon: Icon,
    onClick,
    active,
    disabled,
}: {
    label: string;
    icon: typeof Bold;
    onClick: () => void;
    active?: boolean;
    disabled?: boolean;
}) {
    return (
        <Button
            type="button"
            variant={active ? 'secondary' : 'ghost'}
            size="icon"
            className="size-8"
            title={label}
            aria-label={label}
            disabled={disabled}
            onClick={onClick}
        >
            <Icon className="size-4" />
        </Button>
    );
}

function Toolbar({ editor }: { editor: Editor }) {
    const setLink = () => {
        const previous = editor.getAttributes('link').href as string | undefined;
        const href = window.prompt('Alamat tautan', previous ?? 'https://');

        if (href === null) {
            return;
        }

        if (href.trim() === '') {
            editor.chain().focus().extendMarkRange('link').unsetLink().run();
            return;
        }

        editor.chain().focus().extendMarkRange('link').setLink({ href }).run();
    };

    const addImage = () => {
        const src = window.prompt('Alamat gambar (https://...)');

        if (src !== null && src.trim() !== '') {
            editor.chain().focus().setImage({ src }).run();
        }
    };

    const addVideo = () => {
        const src = window.prompt('Alamat video YouTube');

        if (src !== null && src.trim() !== '') {
            editor.commands.setYoutubeVideo({ src });
        }
    };

    return (
        <div className="flex flex-wrap items-center gap-1 border-b bg-muted/40 p-2">
            <ToolbarButton
                label="Tebal"
                icon={Bold}
                active={editor.isActive('bold')}
                onClick={() => editor.chain().focus().toggleBold().run()}
            />
            <ToolbarButton
                label="Miring"
                icon={Italic}
                active={editor.isActive('italic')}
                onClick={() => editor.chain().focus().toggleItalic().run()}
            />
            <ToolbarButton
                label="Judul"
                icon={Heading2}
                active={editor.isActive('heading', { level: 2 })}
                onClick={() => editor.chain().focus().toggleHeading({ level: 2 }).run()}
            />
            <ToolbarButton
                label="Garis bawah"
                icon={UnderlineIcon}
                active={editor.isActive('underline')}
                onClick={() => editor.chain().focus().toggleUnderline().run()}
            />
            <span className="mx-1 h-5 w-px bg-border" />
            <ToolbarButton
                label="Daftar poin"
                icon={List}
                active={editor.isActive('bulletList')}
                onClick={() => editor.chain().focus().toggleBulletList().run()}
            />
            <ToolbarButton
                label="Daftar angka"
                icon={ListOrdered}
                active={editor.isActive('orderedList')}
                onClick={() => editor.chain().focus().toggleOrderedList().run()}
            />
            <span className="mx-1 h-5 w-px bg-border" />
            <ToolbarButton
                label="Tautan"
                icon={Link2}
                active={editor.isActive('link')}
                onClick={setLink}
            />
            <ToolbarButton label="Gambar" icon={ImageIcon} onClick={addImage} />
            <ToolbarButton label="Video YouTube" icon={Video} onClick={addVideo} />
            <span className="ml-auto flex items-center gap-1">
                <ToolbarButton
                    label="Urungkan"
                    icon={Undo2}
                    disabled={!editor.can().undo()}
                    onClick={() => editor.chain().focus().undo().run()}
                />
                <ToolbarButton
                    label="Ulangi"
                    icon={Redo2}
                    disabled={!editor.can().redo()}
                    onClick={() => editor.chain().focus().redo().run()}
                />
            </span>
        </div>
    );
}

export function ArticleEditor({ value, onChange, disabled = false }: Props) {
    const editor = useEditor({
        immediatelyRender: false,
        editable: !disabled,
        extensions: [
            StarterKit.configure({ heading: { levels: [2, 3, 4] } }),
            Placeholder.configure({ placeholder: 'Tulis isi artikel di sini…' }),
            LinkExtension.configure({ openOnClick: false, autolink: true }),
            ImageExtension,
            Youtube.configure({ controls: true, nocookie: true }),
        ],
        content: value,
        editorProps: {
            attributes: {
                class: 'admin-prose min-h-[360px] px-4 py-3 text-sm leading-7 outline-none',
            },
        },
        onUpdate: ({ editor: current }) => onChange(current.getHTML()),
    });

    useEffect(() => {
        if (editor && !editor.isDestroyed && editor.getHTML() !== value) {
            editor.commands.setContent(value, { emitUpdate: false });
        }
    }, [editor, value]);

    if (!editor) {
        return (
            <div className="min-h-[400px] animate-pulse rounded-md border bg-muted/30" />
        );
    }

    return (
        <div className="overflow-hidden rounded-md border bg-background focus-within:ring-2 focus-within:ring-ring">
            {!disabled && <Toolbar editor={editor} />}
            <EditorContent editor={editor} />
        </div>
    );
}
