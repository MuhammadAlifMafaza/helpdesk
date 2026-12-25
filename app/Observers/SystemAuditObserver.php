<?php

namespace App\Observers;

use App\Models\User;
use App\Services\SystemAuditRecorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SystemAuditObserver
{
    public function __construct(private SystemAuditRecorder $recorder) {}

    public function created(Model $model): void
    {
        $this->recordChange($model, 'created', [
            'new' => $model->getAttributes(),
        ]);
    }

    public function updated(Model $model): void
    {
        $changes = [];

        foreach ($model->getChanges() as $field => $newValue) {
            if (in_array($field, ['updated_at', 'created_at'], true)) {
                continue;
            }

            $changes[$field] = [
                'old' => $model->getRawOriginal($field),
                'new' => $newValue,
            ];
        }

        if ($changes !== []) {
            $this->recordChange($model, 'updated', ['changes' => $changes]);
        }
    }

    public function deleted(Model $model): void
    {
        $this->recordChange($model, 'deleted', [
            'soft_delete' => method_exists($model, 'trashed') && $model->trashed(),
        ]);
    }

    public function restored(Model $model): void
    {
        $this->recordChange($model, 'restored');
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function recordChange(Model $model, string $event, array $metadata = []): void
    {
        $modelName = class_basename($model);
        $identifier = $model->getKey() === null ? '' : ' #'.$model->getKey();

        $this->recorder->record(
            category: 'data',
            event: $event,
            summary: Str::headline($modelName).' '.$event.$identifier,
            subject: $model,
            metadata: $metadata,
            actor: auth()->user() instanceof User ? auth()->user() : null,
            captureRequestMetadata: false,
        );
    }
}
