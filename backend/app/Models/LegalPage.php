<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** The terms and the privacy policy: public web pages that the app opens too. */
class LegalPage extends Model
{
    public const TITLES = [
        'terms' => ['en' => 'Terms and conditions', 'ne' => 'नियम र सर्त'],
        'privacy' => ['en' => 'Privacy policy', 'ne' => 'गोपनीयता नीति'],
    ];

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'body_en', 'body_ne'];

    /** The saved text, or the first version that ships with the project. */
    public static function current(string $key): self
    {
        $file = fn (string $language) => resource_path("legal/{$key}.{$language}.md");

        return self::query()->find($key) ?? tap(
            new self(['key' => $key, 'body_en' => file_get_contents($file('en')), 'body_ne' => file_get_contents($file('ne'))]),
            fn (self $page) => $page->updated_at = Carbon::createFromTimestamp(filemtime($file('en'))),
        );
    }

    public function html(string $language): string
    {
        return Str::markdown($language === 'ne' ? $this->body_ne : $this->body_en, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }
}
