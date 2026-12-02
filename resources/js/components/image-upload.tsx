import { ImagePlus, X } from 'lucide-react';
import { useId, useRef, useState, type DragEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { validateImageFile } from '@/lib/image-upload';

type Props = {
    value?: File | string | null;
    onChange: (file: File | null) => void;
    error?: string;
};

export function ImageUpload({ value, onChange, error }: Props) {
    const id = useId();
    const input = useRef<HTMLInputElement>(null);
    const [dragging, setDragging] = useState(false);
    const [selectionError, setSelectionError] = useState<string | null>(null);
    const preview = value instanceof File
        ? URL.createObjectURL(value)
        : value
          ? value.startsWith('/') || value.startsWith('http')
              ? value
              : `/storage/${value}`
          : null;

    const select = (file?: File) => {
        if (!file) {
            return;
        }

        const problem = validateImageFile(file);

        if (problem) {
            setSelectionError(problem);
            onChange(null);
            return;
        }

        setSelectionError(null);
        onChange(file);
    };

    const drop = (event: DragEvent<HTMLDivElement>) => {
        event.preventDefault();
        setDragging(false);
        select(event.dataTransfer.files[0]);
    };

    return (
        <div className="space-y-2">
            <div
                role="button"
                tabIndex={0}
                onClick={() => input.current?.click()}
                onKeyDown={(event) => event.key === 'Enter' && input.current?.click()}
                onDragOver={(event) => { event.preventDefault(); setDragging(true); }}
                onDragLeave={() => setDragging(false)}
                onDrop={drop}
                className={`flex min-h-32 cursor-pointer items-center justify-center gap-4 rounded-lg border border-dashed p-4 transition-colors ${dragging ? 'border-primary bg-primary/5' : 'border-border hover:border-primary/60'}`}
            >
                {preview ? (
                    <img src={preview} alt="Pratinjau avatar" className="size-20 rounded-full object-cover" />
                ) : (
                    <ImagePlus className="size-8 text-muted-foreground" />
                )}
                <div className="text-sm">
                    <p className="font-medium">Seret gambar ke sini</p>
                    <p className="text-muted-foreground">atau klik untuk memilih JPG, PNG, WebP (maks. 5 MB)</p>
                </div>
                <Input
                    ref={input}
                    id={id}
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    className="hidden"
                    onChange={(event) => {
                        select(event.target.files?.[0]);
                        // Reset agar berkas yang sama bisa dipilih ulang.
                        event.target.value = '';
                    }}
                />
            </div>
            {value && (
                <Button type="button" variant="ghost" size="sm" onClick={() => onChange(null)}>
                    <X /> Hapus gambar
                </Button>
            )}
            {error && <p className="text-xs text-destructive">{error}</p>}
            {!error && selectionError && (
                <p className="text-xs text-destructive" role="alert">
                    {selectionError}
                </p>
            )}
        </div>
    );
}
