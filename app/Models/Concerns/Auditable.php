<?php

namespace App\Models\Concerns;

use App\Support\SystemLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Ghi nhật ký audit mỗi khi bản ghi được tạo, sửa hoặc xóa: ai làm, bản ghi nào, giá trị trước/sau.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn (Model $model) => $model->writeAudit('created', [
            'attributes' => SystemLog::sanitize($model->auditable($model->getAttributes())),
        ]));

        static::updated(function (Model $model): void {
            $changes = $model->auditable($model->getChanges());
            if ($changes === []) {
                return;
            }

            $model->writeAudit('updated', [
                'old' => SystemLog::sanitize(array_intersect_key($model->getRawOriginal(), $changes)),
                'new' => SystemLog::sanitize($changes),
            ]);
        });

        static::deleted(fn (Model $model) => $model->writeAudit('deleted', [
            'attributes' => SystemLog::sanitize($model->auditable($model->getAttributes())),
        ]));
    }

    /**
     * Bỏ cột thời gian tự cập nhật; cột trong $hidden được SystemLog ẩn giá trị.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected function auditable(array $attributes): array
    {
        unset($attributes[$this->getCreatedAtColumn()], $attributes[$this->getUpdatedAtColumn()]);

        foreach ($this->getHidden() as $hidden) {
            if (array_key_exists($hidden, $attributes)) {
                $attributes[$hidden] = $attributes[$hidden] === null ? null : '[ẩn]';
            }
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function writeAudit(string $action, array $context): void
    {
        SystemLog::audit('data.'.$action, [
            'model' => class_basename($this),
            'table' => $this->getTable(),
            'id' => $this->getKey(),
        ] + $context);
    }
}
