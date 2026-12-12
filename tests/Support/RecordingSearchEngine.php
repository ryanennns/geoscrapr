<?php

namespace Tests\Support;

use Laravel\Scout\Builder;
use Laravel\Scout\Contracts\UpdatesIndexSettings;
use Laravel\Scout\Engines\CollectionEngine;

/**
 * Stand-in for the Algolia engine in tests: searches the database like
 * Scout's CollectionEngine, and records what would have been sent.
 */
class RecordingSearchEngine extends CollectionEngine implements UpdatesIndexSettings
{
    /** @var array<int, array<int, array>> one entry per update() call: the records sent */
    public array $updates = [];

    /** @var array<string, array> index name => settings */
    public array $settings = [];

    public function update($models)
    {
        if ($models->isEmpty()) {
            return;
        }

        $this->updates[] = $models
            ->map(fn ($model) => ['objectID' => $model->getScoutKey(), ...$model->toSearchableArray()])
            ->all();
    }

    public function updateIndexSettings(string $name, array $settings = [])
    {
        $this->settings[$name] = $settings;
    }

    public function configureSoftDeleteFilter(array $settings = [])
    {
        return $settings;
    }

    /** @return array<int, array> every record sent, flattened */
    public function sentRecords(): array
    {
        return array_merge([], ...$this->updates);
    }

    public function search(Builder $builder)
    {
        return parent::search($builder);
    }
}
