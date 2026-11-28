<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class KtpExtractionController extends Controller
{
    public function extract(Request $request): JsonResponse
    {
        $request->validate([
            'ktp' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $apiKey = config('services.gemini.key') ?: env('GEMINI_API_KEY');
        $model = config('services.gemini.model') ?: env('GEMINI_VISION_MODEL', 'gemini-2.5-flash');

        if (! $apiKey) {
            return response()->json([
                'message' => 'Vision API key is not configured on the server.',
            ], 500);
        }

        $file = $request->file('ktp');
        $base64Image = base64_encode(file_get_contents($file->getRealPath()));
        $mimeType = $file->getMimeType() ?: 'image/jpeg';

        $prompt = <<<'PROMPT'
Extract data from this Indonesian e-KTP image and return ONLY JSON matching the schema.
Rules:
- nik: 16 digits only as a string, or null if unreadable/unclear.
- nama: full name in uppercase without trailing dashes or noise, or null if unclear.
- rt_rw: format as "000/000" (3 digits slash 3 digits), or null if unclear.
- alamat: street/dusun/kampung address line without RT/RW if separate, or null if unclear.
- kelurahan: Kelurahan or Desa name, or null if unclear.
- kecamatan: Kecamatan name, or null if unclear.
Never guess digits or characters when glare or blur makes them illegible; return null instead.
PROMPT;

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                        [
                            'inline_data' => [
                                'mime_type' => $mimeType,
                                'data' => $base64Image,
                            ],
                        ],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'nik' => ['type' => 'STRING', 'nullable' => true],
                        'nama' => ['type' => 'STRING', 'nullable' => true],
                        'rt_rw' => ['type' => 'STRING', 'nullable' => true],
                        'alamat' => ['type' => 'STRING', 'nullable' => true],
                        'kelurahan' => ['type' => 'STRING', 'nullable' => true],
                        'kecamatan' => ['type' => 'STRING', 'nullable' => true],
                    ],
                    'required' => ['nik', 'nama', 'rt_rw', 'alamat', 'kelurahan', 'kecamatan'],
                ],
            ],
        ];

        try {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

            $response = Http::timeout(25)
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post($url, $payload);

            if ($response->failed()) {
                Log::warning('KTP vision extraction failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return response()->json([
                    'message' => 'Gagal memproses gambar KTP di server.',
                ], 502);
            }

            $rawJsonText = data_get($response->json(), 'candidates.0.content.parts.0.text');
            $extracted = json_decode((string) $rawJsonText, true);

            if (! is_array($extracted)) {
                return response()->json([
                    'message' => 'Format respons ekstraksi KTP tidak valid.',
                ], 502);
            }

            // Sanitize NIK to strictly 16 digits if present
            $nik = preg_replace('/\D/', '', (string) ($extracted['nik'] ?? ''));
            $nik = strlen($nik) === 16 ? $nik : null;

            return response()->json([
                'data' => [
                    'nik' => $nik,
                    'nama' => isset($extracted['nama']) ? trim((string) $extracted['nama']) : null,
                    'rt_rw' => isset($extracted['rt_rw']) ? trim((string) $extracted['rt_rw']) : null,
                    'alamat' => isset($extracted['alamat']) ? trim((string) $extracted['alamat']) : null,
                    'kelurahan' => isset($extracted['kelurahan']) ? trim((string) $extracted['kelurahan']) : null,
                    'kecamatan' => isset($extracted['kecamatan']) ? trim((string) $extracted['kecamatan']) : null,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('KTP vision extraction exception', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Terjadi gangguan saat membaca KTP.',
            ], 500);
        }
    }
}