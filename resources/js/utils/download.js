// Simpan respons blob (axios responseType: 'blob') sebagai file unduhan.
export function saveBlobResponse(response, fallbackName) {
    const disposition = response.headers['content-disposition'] ?? '';
    const match = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(disposition);
    const name = match ? decodeURIComponent(match[1]) : fallbackName;

    const url = URL.createObjectURL(response.data);
    const link = document.createElement('a');

    link.href = url;
    link.download = name;
    document.body.appendChild(link);
    link.click();
    link.remove();

    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

// Ambil pesan error dari respons yang berupa blob (JSON dibungkus Blob).
export async function blobErrorMessage(error, fallback) {
    const data = error.response?.data;

    if (data instanceof Blob) {
        try {
            const json = JSON.parse(await data.text());
            return json.message ?? fallback;
        } catch {
            return fallback;
        }
    }

    return data?.message ?? fallback;
}
