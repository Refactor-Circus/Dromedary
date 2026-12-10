<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use RefactorCircus\Dromedary\Support\Concerns\HasPublicUuid;
use RefactorCircus\Dromedary\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * A free-text note about one table of a source.
 *
 * @property int $id
 * @property string $uuid
 * @property string $source
 * @property string $table_name
 * @property string $note
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class TableNoteModel extends Model
{
    use DispatchesModelEvents;
    use HasPublicUuid;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return Tables::name('table_notes');
    }
}
