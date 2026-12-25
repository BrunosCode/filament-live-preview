<?php

namespace BrunosCode\FilamentLivePreview\Drafts;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Keeps the drafts in the cache as plain arrays, each under the user who is
 * writing it: nobody else can read it, even knowing its id.
 */
final class DraftStore
{
    public function put(string $id, Draft $draft): void
    {
        $this->cache()->put($this->key($id), [
            'renderer' => $draft->renderer,
            'values' => $this->serialize($draft->values),
            'raw_values' => $this->serialize($draft->rawValues),
            'record' => $this->reference($draft->record),
            'owner' => $this->reference($draft->owner),
            'context' => $draft->context,
            'valid' => $draft->valid,
            'invalid' => $draft->invalid,
        ], now()->addMinutes((int) config('filament-live-preview.cache.ttl', 120)));
    }

    public function get(string $id): ?Draft
    {
        $stored = $this->cache()->get($this->key($id));

        return is_array($stored) ? new Draft(
            renderer: $stored['renderer'],
            values: $this->unserialize($stored['values']),
            rawValues: $this->unserialize($stored['raw_values']),
            record: $this->resolve($stored['record']),
            owner: $this->resolve($stored['owner']),
            context: $stored['context'],
            valid: $stored['valid'],
            invalid: $stored['invalid'] ?? [],
        ) : null;
    }

    private function cache(): Repository
    {
        return Cache::store(config('filament-live-preview.cache.store'));
    }

    private function key(string $id): string
    {
        $user = filament()->auth()->user();

        return 'filament-live-preview:'.hash('sha256', implode('|', [
            filament()->getCurrentOrDefaultPanel()?->getId(),
            $user === null ? 'guest' : $user::class.':'.$user->getAuthIdentifier(),
            $id,
        ]));
    }

    /**
     * @return array{class: class-string<Model>, key: mixed, connection: string|null}|null
     */
    private function reference(?Model $model): ?array
    {
        return $model?->exists
            ? ['class' => $model::class, 'key' => $model->getKey(), 'connection' => $model->getConnectionName()]
            : null;
    }

    /**
     * @param  array{class: class-string<Model>, key: mixed, connection: string|null}|null  $reference
     */
    private function resolve(?array $reference): ?Model
    {
        if ($reference === null) {
            return null;
        }

        return (new $reference['class'])
            ->setConnection($reference['connection'])
            ->newQueryWithoutScopes()
            ->find($reference['key']);
    }

    private function serialize(mixed $value): mixed
    {
        return match (true) {
            is_array($value) => array_map($this->serialize(...), $value),
            $value instanceof TemporaryUploadedFile => $value->serializeForLivewireResponse(),
            default => $value,
        };
    }

    private function unserialize(mixed $value): mixed
    {
        return match (true) {
            is_array($value) => array_map($this->unserialize(...), $value),
            is_string($value) && str_starts_with($value, 'livewire-file:') => TemporaryUploadedFile::unserializeFromLivewireRequest($value),
            default => $value,
        };
    }
}
