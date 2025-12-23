<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class IssueMediaResource extends JsonResource
{
    /**
     * Секогаш враќа апсолутен URL до public/storage.
     * Толерира различни имиња на колони (mime_type/mime, size).
     */
    public function toArray(Request $request): array
    {
        // Нормализирај патека (без водечки '/')
        $relative = ltrim((string) $this->file_path, '/');

        // Користи public диск (config/filesystems.php -> 'public')
        $url = Storage::disk('public')->url($relative);

        return [
            'id'        => $this->id,
            'issue_id'  => $this->issue_id,
            'user_id'   => $this->user_id,
            'mime_type' => $this->mime_type ?? $this->mime ?? null,
            'size'      => $this->size ?? null,
            'url'       => $url,               // ← апсолутен линк
            'created_at'=> $this->created_at,
        ];
    }
}
