<?php

namespace App\Models;

use App\Support\PublicPath;
use Illuminate\Database\Eloquent\Model;

class LegalPage extends Model
{
    public const PRIVACY_POLICY = 'privacy-policy';

    protected $fillable = ['title', 'content', 'version', 'seo_title', 'seo_description'];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }

    public function path(): string
    {
        return PublicPath::legal($this->slug);
    }

    /** Version of the privacy policy a visitor consents to (1 if the row is missing). */
    public static function privacyPolicyVersion(): int
    {
        return (int) (static::query()->where('slug', self::PRIVACY_POLICY)->value('version') ?? 1);
    }
}
