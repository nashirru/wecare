<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Mengubah model Eloquent menjadi array biasa supaya aman disimpan di cache.
 *
 * Laravel menyetel cache.serializable_classes = false sebagai perlindungan
 * gadget chain, sehingga objek PHP yang dibaca dari store file/database/redis
 * menjadi __PHP_Incomplete_Class. Karena itu cache hanya menyimpan atribut dan
 * relasi (termasuk relasi bersarang) dalam bentuk array, lalu model dihidupkan
 * kembali tanpa query tambahan.
 *
 * Hydration mengembalikan Model dengan kelas asli yang tercatat di payload dan
 * divalidasi terhadap argumen $fallbackClass, jadi isi cache yang rusak tidak
 * bisa memunculkan objek di luar model aplikasi.
 */
final class EloquentPayload
{
    /**
     * @param  iterable<mixed>  $models
     * @return array<string, mixed>
     */
    public static function collection(iterable $models): array
    {
        $items = [];
        $class = null;

        foreach ($models as $model) {
            if (! $model instanceof Model) {
                continue;
            }

            $class ??= $model::class;
            $items[] = self::model($model);
        }

        return ['class' => $class, 'items' => $items];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  class-string<Model>  $fallbackClass
     * @return EloquentCollection<int, Model>
     */
    public static function toCollection(array $payload, string $fallbackClass): EloquentCollection
    {
        /** @var array<int, mixed> $items */
        $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];

        $models = [];

        foreach ($items as $item) {
            if (is_array($item)) {
                $models[] = self::toModel($item, $fallbackClass);
            }
        }

        return new EloquentCollection($models);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function nullableModel(?Model $model): ?array
    {
        return $model === null ? null : self::model($model);
    }

    /**
     * @param  array<string, mixed>|null  $payload
     * @param  class-string<Model>  $fallbackClass
     */
    public static function toNullableModel(?array $payload, string $fallbackClass): ?Model
    {
        return $payload === null ? null : self::toModel($payload, $fallbackClass);
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<string, mixed>
     */
    public static function paginatorPayload(array $items, int $total, int $perPage, int $currentPage): array
    {
        return [
            'items' => self::collection($items),
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $currentPage,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  class-string<Model>  $fallbackClass
     * @return LengthAwarePaginator<int, Model>
     */
    public static function toPaginator(array $payload, string $fallbackClass): LengthAwarePaginator
    {
        /** @var array<string, mixed> $items */
        $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];

        return (new LengthAwarePaginator(
            self::toCollection($items, $fallbackClass),
            (int) ($payload['total'] ?? 0),
            (int) ($payload['per_page'] ?? 15),
            (int) ($payload['current_page'] ?? 1),
            ['path' => request()->url()],
        ))->withQueryString();
    }

    /**
     * @return array<string, mixed>
     */
    public static function model(Model $model): array
    {
        $relations = [];

        foreach ($model->getRelations() as $name => $relation) {
            $relations[$name] = self::relation($relation);
        }

        return [
            'class' => $model::class,
            'attributes' => $model->getAttributes(),
            'relations' => $relations,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  class-string<Model>  $fallbackClass
     */
    public static function toModel(array $payload, string $fallbackClass): Model
    {
        $class = $payload['class'] ?? null;
        $target = is_string($class) && is_subclass_of($class, Model::class) ? $class : $fallbackClass;

        /** @var array<string, mixed> $attributes */
        $attributes = is_array($payload['attributes'] ?? null) ? $payload['attributes'] : [];

        $model = new $target;
        $model->setRawAttributes($attributes, true);

        /** @var array<string, mixed> $relations */
        $relations = is_array($payload['relations'] ?? null) ? $payload['relations'] : [];

        foreach ($relations as $name => $relation) {
            if (! is_array($relation)) {
                continue;
            }

            $value = $relation['value'] ?? null;

            if (! is_array($value)) {
                continue;
            }

            if (($relation['type'] ?? null) === 'model') {
                $model->setRelation($name, self::toModel($value, Model::class));
            }

            if (($relation['type'] ?? null) === 'collection') {
                $model->setRelation($name, self::toCollection($value, Model::class));
            }
        }

        return $model;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function relation(mixed $relation): ?array
    {
        if ($relation instanceof Model) {
            return ['type' => 'model', 'value' => self::model($relation)];
        }

        if ($relation instanceof Collection) {
            return ['type' => 'collection', 'value' => self::collection($relation)];
        }

        return null;
    }
}
