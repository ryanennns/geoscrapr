<?php

namespace Tests\Support;

use Laravel\Scout\Builder;
use Laravel\Scout\Contracts\UpdatesIndexSettings;
use Laravel\Scout\Engines\CollectionEngine;

/**
 * Stand-in for the Algolia engine in tests. Keeps an in-memory "index" of
 * the records it was sent, records every call, and searches like Scout's
 * CollectionEngine but only returns models that are actually in the index.
 */
class RecordingSearchEngine extends CollectionEngine implements UpdatesIndexSettings
{
    /** @var array<int, array<int, array>> one entry per update() call: the records sent */
    public array $updates = [];

    /** @var array<int, array<int, string>> one entry per delete() call: the objectIDs removed */
    public array $deletes = [];

    public int $flushes = 0;

    /** @var array<int, string> order of index-changing calls ("update"/"delete"/"flush") */
    public array $ops = [];

    /** Largest number of records the index ever held (quota check). */
    public int $peak = 0;

    /** @var array<string, array> index name => settings */
    public array $settings = [];

    /** @var array<string, array> objectID => record currently in the index */
    public array $index = [];

    public function update($models)
    {
        if ($models->isEmpty()) {
            return;
        }

        $records = $models
            ->map(fn ($model) => ['objectID' => $model->getScoutKey(), ...$model->toSearchableArray()])
            ->all();

        $this->updates[] = $records;
        $this->ops[] = 'update';
        foreach ($records as $record) {
            $this->index[$record['objectID']] = $record;
        }
        $this->peak = max($this->peak, count($this->index));
    }

    public function delete($models)
    {
        $ids = $models->map->getScoutKey()->values()->all();
        $this->deletes[] = $ids;
        $this->ops[] = 'delete';

        foreach ($ids as $id) {
            unset($this->index[$id]);
        }
    }

    public function flush($model)
    {
        $this->flushes++;
        $this->ops[] = 'flush';
        $this->index = [];
    }

    public function search(Builder $builder)
    {
        $results = parent::search($builder);
        $results['results'] = array_values(array_filter(
            $results['results'],
            fn ($model) => isset($this->index[$model->getScoutKey()]),
        ));
        $results['total'] = count($results['results']);

        return $results;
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

    public function resetLog(): void
    {
        $this->updates = $this->deletes = $this->settings = $this->ops = [];
        $this->flushes = 0;
        $this->peak = count($this->index);
    }
}
