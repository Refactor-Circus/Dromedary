<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use RefactorCircus\Dromedary\Support\Concerns\HasPublicUuid;
use RefactorCircus\Dromedary\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * What the business means by a term, and optionally the query that implements it.
 *
 * @property int $id
 * @property string $uuid
 * @property string $source
 * @property string $term
 * @property string $slug
 * @property string $meaning
 * @property string|null $query
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class DefinitionModel extends Model
{
    use DispatchesModelEvents;
    use HasPublicUuid;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return Tables::name('definitions');
    }
}
