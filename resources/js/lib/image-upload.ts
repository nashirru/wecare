/** Batas ukuran gambar unggahan, diselaraskan dengan validasi server (`max:5120`). */
export const MAX_IMAGE_BYTES = 5 * 1024 * 1024;

const ACCEPTED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

/**
 * Memeriksa berkas gambar sebelum dikirim ke server.
 * Mengembalikan pesan kesalahan berbahasa Indonesia, atau null bila valid.
 * Tujuannya mencegah request besar yang ditolak server (HTTP 413) dengan pesan
 * yang membingungkan.
 */
export function validateImageFile(file: File | null | undefined): string | null {
    if (!file) {
        return null;
    }

    if (!ACCEPTED_IMAGE_TYPES.includes(file.type)) {
        return 'Format gambar harus JPG, PNG, atau WebP.';
    }

    if (file.size > MAX_IMAGE_BYTES) {
        const sizeMb = (file.size / (1024 * 1024)).toFixed(1);

        return `Ukuran gambar ${sizeMb} MB melebihi batas 5 MB. Kompres atau perkecil gambar terlebih dahulu.`;
    }

    return null;
}
