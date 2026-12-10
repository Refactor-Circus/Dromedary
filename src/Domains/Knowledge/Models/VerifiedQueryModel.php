<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use RefactorCircus\Dromedary\Support\Concerns\HasPublicUuid;
use RefactorCircus\Dromedary\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * A question and the query known to answer it correctly.
 *
 * @property int $id
 * @property string $uuid
 * @property string $source
 * @property string $question
 * @property string $query
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class VerifiedQueryModel extends Model
{
    use DispatchesModelEvents;
    use HasPublicUuid;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return Tables::name('verified_queries');
    }
}
