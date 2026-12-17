<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Accordion extends Model
{
    protected $fillable = [
        'title',
        'description',
        'video_url',
        'video_type',
        'order',
        'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function getEmbedUrlAttribute(): ?string
    {
        if (!$this->video_url || $this->video_type === 'none') {
            return null;
        }

        switch ($this->video_type) {
            case 'youtube':
                preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $this->video_url, $matches);
                $videoId = $matches[1] ?? null;

                return $videoId
                    ? 'https://www.youtube.com/embed/' . $videoId
                    : null;

            case 'vimeo':
                preg_match('/vimeo\.com\/(\d+)/', $this->video_url, $matches);
                $videoId = $matches[1] ?? null;

                return $videoId
                    ? 'https://player.vimeo.com/video/' . $videoId
                    : null;

            case 'facebook':
                $encodedUrl = rawurlencode($this->video_url);

                return 'https://www.facebook.com/plugins/video.php?href=' . $encodedUrl . '&show_text=false';
        }

        return null;
    }
}
