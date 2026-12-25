<?php

namespace BrunosCode\FilamentLivePreview;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * What the form holds right now, valid or not, and not saved.
 */
final readonly class PreviewState
{
    /**
     * @param  array<string, mixed>  $values  As they would be saved.
     * @param  array<string, mixed>  $rawValues  As the fields hold them, including the fields that are not saved with the record.
     * @param  Model|null  $record  The saved record; null while creating.
     * @param  Model|null  $owner  The parent record, in a relation manager.
     * @param  array<string, mixed>  $context  Given with LivePreview::context().
     * @param  bool  $valid  Whether the form would pass the validation of a real save.
     * @param  list<string>  $invalid  The paths of the fields that would not pass it, relative to the form.
     */
    public function __construct(
        public array $values,
        public array $rawValues,
        public ?Model $record,
        public ?Model $owner,
        public array $context,
        public bool $valid,
        public string $locale,
        public array $invalid = [],
    ) {}

    public function get(string $path, mixed $default = null): mixed
    {
        return Arr::get($this->values, $path, $default);
    }

    /**
     * Whether the field at a path, or any field below it, would not pass the
     * validation of a real save.
     */
    public function isInvalid(string $path): bool
    {
        foreach ($this->invalid as $invalid) {
            if ($invalid === $path || str_starts_with($invalid, "{$path}.")) {
                return true;
            }
        }

        return false;
    }

    /**
     * The files just uploaded in a field and not saved yet.
     *
     * @return list<TemporaryUploadedFile>
     */
    public function uploads(string $path): array
    {
        return array_values(array_filter(
            Arr::wrap(Arr::get($this->rawValues, $path)),
            fn (mixed $file): bool => $file instanceof TemporaryUploadedFile,
        ));
    }

    /**
     * The URL of the first file just uploaded in a field, if the browser can show it.
     */
    public function uploadUrl(string $path): ?string
    {
        $file = $this->uploads($path)[0] ?? null;

        return $file !== null && $file->exists() && $file->isPreviewable() ? $file->temporaryUrl() : null;
    }
}
