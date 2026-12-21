<?php

namespace App\Models;

use Spatie\Tags\HasTags;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Product extends Model implements HasMedia
{
    use InteractsWithMedia, HasTags;

    public function registerMediaConversions(?Media $media = null): void
    {
        if (! extension_loaded('gd') && ! extension_loaded('imagick')) {
            return;
        }

        $this
            ->addMediaConversion('cover')
            ->fit(Fit::Contain, 300, 300)
            ->nonQueued();
    }

    public function getCoverImageUrl(): string
    {
        $media = $this->getFirstMedia('cover');

        if (! $media) {
            return '';
        }

        if ($media->hasGeneratedConversion('cover')) {
            try {
                return $media->getUrl('cover');
            } catch (\Throwable) {
                return $media->getUrl();
            }
        }

        return $media->getUrl();
    }
}
