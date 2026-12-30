<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\URL;

trait HasVideo
{
    public const VIDEO_LINK_MINUTES = 180;

    /** Name of the signed route that streams this model's uploaded video. */
    abstract protected function videoRouteName(): string;

    /**
     * An uploaded file takes priority over an external link.
     *
     * @return array{type: string, url: string, expires_at: ?string}|null
     */
    public function videoPayload(): ?array
    {
        if (filled($this->video_path)) {
            $expiresAt = now()->addMinutes(self::VIDEO_LINK_MINUTES);

            return [
                'type' => 'file',
                'url' => URL::temporarySignedRoute($this->videoRouteName(), $expiresAt, [$this->getKey()]),
                'expires_at' => $expiresAt->toIso8601String(),
            ];
        }

        if (filled($this->video_url)) {
            return ['type' => 'external', 'url' => $this->video_url, 'expires_at' => null];
        }

        return null;
    }
}
