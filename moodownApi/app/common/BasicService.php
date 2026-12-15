<?php

namespace app\common;

/**
 * Service 基类：负责数据库读写，并自动注入 common 下同名 Model。
 *
 * 约定：
 * app\admin\service\UserService -> app\common\model\User
 * app\api\service\ResourceService -> app\common\model\Resource
 *
 * 也可在子类中直接指定：protected string $modelClass = User::class;
 *
 * where 约定：
 * - ['status' => 1]
 * - ['id' => [1, 2, 3]]
 * - [['title', 'like', '%demo%']]
 * - [['id', 'in', [1, 2]]]
 * - [['price', 'between', [1, 100]]]
 * - ['with' => ['user' => ['status' => 1]]]
 */
class BasicService
{
    protected mixed $model = null;

    /** @var class-string|null */
    protected ?string $modelClass = null;

    public function __construct()
    {
        $modelClass = $this->modelClass;
        if (!$modelClass && preg_match('/\\\\service\\\\(\w+)Service$/', static::class, $matches)) {
            $modelClass = 'app\\common\\model\\' . $matches[1];
        }

        if ($modelClass && class_exists($modelClass)) {
            $this->model = new $modelClass();
        }
    }

    /**
     * @param array $options ['orderByRaw' => '`id` desc', 'groupBy' => 'status', 'paginate' => ['is_page' => true, 'per_page' => 10, 'page' => 1, 'limit' => 0]]
     */
    public function getIndex(array $where = [], array $with = [], array $columns = ['*'], array $options = []): array
    {
        $paginate = $options['paginate'] ?? [];
        unset($options['paginate']);

        if (empty($options['orderByRaw'])) {
            $options['orderByRaw'] = '`id` desc';
        }

        $query = $this->buildWhere($where)->with($with);

        if (!empty($options['orderByRaw'])) {
            $query->orderByRaw($options['orderByRaw']);
        }
        if (!empty($options['groupBy'])) {
            $query->groupBy($options['groupBy']);
        }

        $isPage = !empty($paginate['is_page']) || !empty($paginate['ispage']) || !empty($paginate['isPage']);
        if ($isPage) {
            $perPage = (int)($paginate['per_page'] ?? $paginate['perpage'] ?? 10);
            $page = (int)($paginate['page'] ?? 1);
            return $query->paginate($perPage, $columns, 'page', $page)->toArray();
        }

        $limit = (int)($paginate['limit'] ?? 0);
        if ($limit > 0) {
            $query->limit($limit);
        }

        return $query->get($columns)->toArray();
    }

    public function getOneByWhere(array $where = [], array $with = [], array $columns = ['*'], array $options = []): array
    {
        $query = $this->buildWhere($where)->with($with);

        if (!empty($options['orderByRaw'])) {
            $query->orderByRaw($options['orderByRaw']);
        }
        if (!empty($options['groupBy'])) {
            $query->groupBy($options['groupBy']);
        }

        $data = $query->first($columns);
        return $data ? $data->toArray() : [];
    }

    public function create(array $data): array
    {
        $result = $this->model->newQuery()->create($data);
        return $result->toArray();
    }

    public function updateByWhere(array $where, array $data, array $options = []): int
    {
        $query = $this->buildWhere($where);
        if (!empty($options['orderByRaw'])) {
            $query->orderByRaw($options['orderByRaw']);
        }
        if (!empty($options['paginate']['limit'])) {
            $query->limit((int)$options['paginate']['limit']);
        }

        $modelClass = $this->model::class;
        $count = 0;
        foreach ($query->get(['id']) as $record) {
            $model = $modelClass::query()->find($record->id);
            if (!$model) {
                continue;
            }
            $model->fill($data);
            $model->save();
            $count++;
        }

        return $count;
    }

    public function destroyByWhere(array $where, array $options = []): int
    {
        $query = $this->buildWhere($where);
        if (!empty($options['orderByRaw'])) {
            $query->orderByRaw($options['orderByRaw']);
        }
        if (!empty($options['paginate']['limit'])) {
            $query->limit((int)$options['paginate']['limit']);
        }

        $modelClass = $this->model::class;
        $count = 0;
        foreach ($query->get(['id']) as $record) {
            $model = $modelClass::query()->find($record->id);
            if (!$model) {
                continue;
            }
            $model->delete();
            $count++;
        }

        return $count;
    }

    public function buildWhere(array $where)
    {
        $query = $this->model->newQuery();
        $withWhere = $where['with'] ?? [];
        unset($where['with']);

        $this->applyWhereConditions($query, $where);

        foreach ($withWhere as $relation => $relationWhere) {
            if (!is_array($relationWhere)) {
                continue;
            }
            $query->whereHas($relation, function ($relationQuery) use ($relationWhere) {
                $this->applyWhereConditions($relationQuery, $relationWhere);
            });
        }

        return $query;
    }

    protected function applyWhereConditions($query, array $where): void
    {
        foreach ($where as $key => $value) {
            if (!is_array($value)) {
                if ($value === '' || $value === null) {
                    continue;
                }
                $query->where($key, $value);
                continue;
            }

            if (is_numeric($key)) {
                if (count($value) < 3) {
                    continue;
                }
                $field = $value[0];
                $operator = mb_strtoupper((string)$value[1]);
                $condition = $value[2];
                $boolean = $value[3] ?? 'and';

                if (in_array($operator, ['=', '!=', '<>', '<', '<=', '>', '>=', 'LIKE', 'NOT LIKE'], true)) {
                    $query->where($field, $operator, $condition, $boolean);
                } elseif ($operator === 'IN') {
                    $query->whereIn($field, (array)$condition, $boolean);
                } elseif ($operator === 'NOT IN') {
                    $query->whereNotIn($field, (array)$condition, $boolean);
                } elseif ($operator === 'BETWEEN') {
                    $query->whereBetween($field, (array)$condition, $boolean);
                } elseif ($operator === 'RAW') {
                    $query->whereRaw($field, (array)$condition, $boolean);
                }
                continue;
            }

            if ($value === []) {
                continue;
            }
            $query->whereIn($key, $value);
        }
    }
}
