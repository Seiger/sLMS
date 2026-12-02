<?php

namespace Seiger\sLMS\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Store one ordered trainer profile owned by a module, with no global user linkage.
 *
 * @since 0.2.0
 */
class ModuleTrainer extends Model
{
    protected $table = 's_lms_module_trainers';

    protected $fillable = ['name', 'role', 'description', 'image', 'position'];

    protected $casts = ['position' => 'integer'];

    /**
     * Resolve the module used to enforce course ownership in manager actions.
     *
     * @return BelongsTo<Module, $this>
     * @since 0.2.0
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }
}
