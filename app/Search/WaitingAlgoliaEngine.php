<?php

namespace App\Search;

use Laravel\Scout\Engines\Algolia4Engine;
use Laravel\Scout\Jobs\RemoveableScoutCollection;

/**
 * Scout's Algolia engine, except clearing and deleting wait for Algolia to
 * finish before returning.
 *
 * Algolia processes writes asynchronously, but checks the record quota
 * against everything still queued. With a capped index (see SearchIndex),
 * records being removed must actually be gone before new ones are sent, or
 * the import fails with "Record quota exceeded".
 */
class WaitingAlgoliaEngine extends Algolia4Engine
{
    public function flush($model)
    {
        $index = $model->indexableAs();
        $response = $this->algolia->clearObjects($index);

        $this->algolia->waitForTask($index, $response['taskID']);
    }

    public function delete($models)
    {
        if ($models->isEmpty()) {
            return;
        }

        $keys = $models instanceof RemoveableScoutCollection
            ? $models->pluck($models->first()->getScoutKeyName())
            : $models->map->getScoutKey();

        $this->algolia->deleteObjects($models->first()->indexableAs(), $keys->values()->all(), waitForTasks: true);
    }
}
