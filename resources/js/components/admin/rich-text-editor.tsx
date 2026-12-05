import { EditorContent, useEditor } from '@tiptap/react';
import type { Editor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import { cn } from '@/lib/utils';

type Props = {
    value: string;
    onChange: (html: string) => void;
    invalid?: boolean;
    id?: string;
};

function ToolButton({
    label,
    active,
    onClick,
    children,
}: {
    label: string;
    active?: boolean;
    onClick: () => void;
    children: React.ReactNode;
}) {
    return (
        <button
            type="button"
            aria-label={label}
            aria-pressed={active}
            title={label}
            onClick={onClick}
            className={cn(
                'min-h-9 min-w-9 rounded border bg-card px-2.5 text-sm',
                active && 'border-primary bg-primary text-primary-foreground',
            )}
        >
            {children}
        </button>
    );
}

function Toolbar({ editor }: { editor: Editor }) {
    const setLink = () => {
        const previous = editor.getAttributes('link').href as
            | string
            | undefined;
        const url = window.prompt(
            'Link address (https://…). Leave empty to remove.',
            previous ?? 'https://',
        );

        if (url === null) {
            return;
        }

        if (url.trim() === '') {
            editor.chain().focus().extendMarkRange('link').unsetLink().run();

            return;
        }

        editor
            .chain()
            .focus()
            .extendMarkRange('link')
            .setLink({ href: url.trim() })
            .run();
    };

    return (
        <div
            className="mb-2 flex flex-wrap gap-1.5"
            role="toolbar"
            aria-label="Formatting"
        >
            <ToolButton
                label="Bold"
                active={editor.isActive('bold')}
                onClick={() => editor.chain().focus().toggleBold().run()}
            >
                <b>B</b>
            </ToolButton>
            <ToolButton
                label="Italic"
                active={editor.isActive('italic')}
                onClick={() => editor.chain().focus().toggleItalic().run()}
            >
                <i>I</i>
            </ToolButton>
            <ToolButton
                label="Heading"
                active={editor.isActive('heading', { level: 2 })}
                onClick={() =>
                    editor.chain().focus().toggleHeading({ level: 2 }).run()
                }
            >
                H2
            </ToolButton>
            <ToolButton
                label="Subheading"
                active={editor.isActive('heading', { level: 3 })}
                onClick={() =>
                    editor.chain().focus().toggleHeading({ level: 3 }).run()
                }
            >
                H3
            </ToolButton>
            <ToolButton
                label="Bulleted list"
                active={editor.isActive('bulletList')}
                onClick={() => editor.chain().focus().toggleBulletList().run()}
            >
                • List
            </ToolButton>
            <ToolButton
                label="Numbered list"
                active={editor.isActive('orderedList')}
                onClick={() => editor.chain().focus().toggleOrderedList().run()}
            >
                1. List
            </ToolButton>
            <ToolButton
                label="Quote"
                active={editor.isActive('blockquote')}
                onClick={() => editor.chain().focus().toggleBlockquote().run()}
            >
                “ ”
            </ToolButton>
            <ToolButton
                label="Link"
                active={editor.isActive('link')}
                onClick={setLink}
            >
                Link
            </ToolButton>
        </div>
    );
}

/**
 * Rich-text field for blog posts. Emits HTML; the server sanitizes it again
 * on save, so this editor's output is never trusted.
 */
export function RichTextEditor({ value, onChange, invalid, id }: Props) {
    const editor = useEditor({
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3] },
                code: false,
                codeBlock: false,
                strike: false,
                horizontalRule: false,
                link: { openOnClick: false, autolink: true },
            }),
        ],
        content: value,
        editorProps: {
            attributes: {
                id: id ?? 'post-body',
                role: 'textbox',
                'aria-multiline': 'true',
                'aria-label': 'Post body',
                class: 'rich-text min-h-60 px-3 py-2 outline-none',
            },
        },
        onUpdate: ({ editor }) =>
            onChange(editor.isEmpty ? '' : editor.getHTML()),
    });

    if (!editor) {
        return <div className="min-h-60 rounded-md border bg-card" />;
    }

    return (
        <div>
            <Toolbar editor={editor} />
            <div
                className={cn(
                    'rounded-md border bg-card focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50',
                    invalid && 'border-destructive',
                )}
            >
                <EditorContent editor={editor} />
            </div>
        </div>
    );
}
