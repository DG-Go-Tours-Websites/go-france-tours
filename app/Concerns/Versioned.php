<?php

namespace App\Concerns;

use App\Support\Versioning\History;
use Illuminate\Database\Eloquent\Model;

/**
 * Every admin save and delete of the model goes into Admin > History with before and after snapshots.
 * To record several writes as one entry, wrap them in History::track($item, ...). Related rows are listed by
 * versionRelations(); a child model (gallery photo, quiz option) returns its parent from versionRoot().
 */
trait Versioned
{
    public function save(array $options = [])
    {
        return History::track($this->versionRoot(), fn () => parent::save($options));
    }

    public function delete()
    {
        return History::track($this->versionRoot(), fn () => parent::delete());
    }

    public function versionRoot(): Model
    {
        return $this;
    }
}
