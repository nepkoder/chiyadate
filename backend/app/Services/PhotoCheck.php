<?php

namespace App\Services;

use App\Enums\PhotoProblem;

/** What the photo check service said about a picture. Saved as JSON with the photo. */
final readonly class PhotoCheck
{
    /**
     * @param  array<int, PhotoProblem>  $problems  most important first
     * @param  array<string, float|int>  $scores
     */
    public function __construct(public string $verdict, public array $problems = [], public array $scores = []) {}

    /** The service could not be asked, so a person has to look. */
    public static function missing(): self
    {
        return new self('unchecked');
    }

    /** @param array<string, mixed> $data */
    public static function from(array $data): self
    {
        return new self(
            $data['verdict'],
            array_values(array_filter(array_map(PhotoProblem::tryFrom(...), $data['reasons'] ?? []))),
            $data['scores'] ?? [],
        );
    }

    public function passed(): bool
    {
        return $this->verdict === 'ok';
    }

    public function refused(): bool
    {
        return $this->verdict === 'refuse';
    }

    public function advice(): string
    {
        return $this->problems ? $this->problems[0]->advice() : __('This photo cannot be used. Please choose another one.');
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['verdict' => $this->verdict, 'reasons' => array_column($this->problems, 'value'), 'scores' => $this->scores];
    }
}
