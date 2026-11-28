<!doctype html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>Scan KTP Otomatis (Backend Vision AI)</title>
    <style>
        body {
            font-family: system-ui, sans-serif;
            max-width: 640px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .field {
            margin-bottom: 12px;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 4px;
        }

        input,
        textarea {
            width: 100%;
            padding: 8px;
            box-sizing: border-box;
        }

        #status {
            margin: 12px 0;
            font-weight: 600;
            color: #2563eb;
        }

        .preview-wrap {
            margin-bottom: 12px;
        }

        #previewImg {
            max-width: 100%;
            max-height: 240px;
            display: none;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
        }
    </style>
</head>

<body>
    <h2>Scan KTP Otomatis (Backend Vision AI)</h2>

    <div class="field">
        <label for="ocrFile">Pilih / Foto KTP</label>
        <input type="file" id="ocrFile" accept="image/*" capture="environment" />
    </div>

    <div class="preview-wrap">
        <img id="previewImg" alt="Pratinjau gambar KTP" />
    </div>

    <div id="status">Pilih atau foto KTP untuk mengisi data otomatis...</div>

    <div class="field">
        <label for="nik">NIK (16 digit)</label>
        <input type="text" id="nik" name="nik" maxlength="16" inputmode="numeric" />
    </div>

    <div class="field">
        <label for="nama">Nama</label>
        <input type="text" id="nama" name="nama" />
    </div>

    <div class="field">
        <label for="rtRw">RT / RW</label>
        <input type="text" id="rtRw" name="rt_rw" placeholder="001/002" />
    </div>

    <div class="field">
        <label for="alamat">Alamat</label>
        <input type="text" id="alamat" name="alamat" />
    </div>

    <div class="field">
        <label for="rawText">Detail Hasil Ekstraksi (JSON)</label>
        <textarea id="rawText" rows="8" readonly></textarea>
    </div>

    <script>
        const fileInput = document.getElementById("ocrFile");
        const statusEl = document.getElementById("status");
        const rawTextEl = document.getElementById("rawText");
        const previewImg = document.getElementById("previewImg");

        const nikInput = document.getElementById("nik");
        const namaInput = document.getElementById("nama");
        const rtRwInput = document.getElementById("rtRw");
        const alamatInput = document.getElementById("alamat");

        async function prepareUploadBlob(file, maxWidth = 1600, quality = 0.85) {
            if (!file.type.startsWith("image/")) {
                return file;
            }

            try {
                const bitmap = await createImageBitmap(file);
                const scale = bitmap.width > maxWidth ? maxWidth / bitmap.width : 1;
                const width = Math.round(bitmap.width * scale);
                const height = Math.round(bitmap.height * scale);

                const canvas = document.createElement("canvas");
                canvas.width = width;
                canvas.height = height;

                const ctx = canvas.getContext("2d");
                ctx.drawImage(bitmap, 0, 0, width, height);

                if (typeof bitmap.close === "function") {
                    bitmap.close();
                }

                return await new Promise((resolve) => {
                    canvas.toBlob(
                        (blob) => resolve(blob || file),
                        "image/jpeg",
                        quality
                    );
                });
            } catch (_) {
                return file;
            }
        }

        fileInput.addEventListener("change", async (e) => {
            const file = e.target.files?.[0];
            if (!file) return;

            statusEl.textContent = "Menyiapkan gambar KTP...";
            rawTextEl.value = "";
            nikInput.value = "";
            namaInput.value = "";
            rtRwInput.value = "";
            alamatInput.value = "";

            const localPreviewUrl = URL.createObjectURL(file);
            previewImg.src = localPreviewUrl;
            previewImg.style.display = "block";

            try {
                const uploadBlob = await prepareUploadBlob(file, 1600, 0.85);
                const formData = new FormData();
                formData.append("ktp", uploadBlob, file.name || "ktp.jpg");

                const csrfToken = document
                    .querySelector('meta[name="csrf-token"]')
                    ?.getAttribute("content") || "";

                statusEl.textContent = "Membaca KTP di server...";

                const response = await fetch("/ktp/extract", {
                    method: "POST",
                    body: formData,
                    headers: {
                        Accept: "application/json",
                        "X-CSRF-TOKEN": csrfToken,
                    },
                });

                const rawBody = await response.text();
                let payload = null;
                try {
                    payload = rawBody ? JSON.parse(rawBody) : {};
                } catch (_) {
                    throw new Error(`Respons server tidak valid (HTTP ${response.status})`);
                }

                if (!response.ok || !payload.data) {
                    throw new Error(payload.message || `Gagal membaca KTP (HTTP ${response.status})`);
                }

                const data = payload.data;
                rawTextEl.value = JSON.stringify(data, null, 2);

                if (data.nik) nikInput.value = String(data.nik).replace(/\D/g, "").slice(0, 16);
                if (data.nama) namaInput.value = String(data.nama).trim();
                if (data.rt_rw) rtRwInput.value = String(data.rt_rw).trim();

                // Combine alamat + kelurahan/kecamatan if returned separately and alamat is short
                const addressParts = [
                    data.alamat ? String(data.alamat).trim() : "",
                    data.kelurahan ? `Kel/Desa ${String(data.kelurahan).trim()}` : "",
                    data.kecamatan ? `Kec. ${String(data.kecamatan).trim()}` : "",
                ].filter(Boolean);

                if (data.alamat) {
                    alamatInput.value = addressParts.length > 1 ? addressParts.join(", ") : String(data.alamat)
                        .trim();
                }

                statusEl.textContent = "Selesai! Silakan periksa kembali data sebelum melanjutkan.";
            } catch (err) {
                console.error("[KTP Vision Extract Error]", err);
                statusEl.textContent = err?.message || "Gagal membaca KTP otomatis. Silakan isi manual.";
            } finally {
                URL.revokeObjectURL(localPreviewUrl);
            }
        });
    </script>
</body>

</html>
