<?php

declare(strict_types=1);

namespace App\Services\Crud\Traits;

use App\Contracts\Crud\CrudHookInterface;
use App\Contracts\Crud\ConditionalCrudHookInterface;
use App\Enums\Crud\CrudPhase;
use Illuminate\Database\Eloquent\Model;
use App\Exceptions\Crud\HookException;

trait ResolvesHooks
{
    /**
     * Execute hooks declared in the service.
     *
     * @param string $key e.g. 'store.before'
     * @param Model|null $model
     * @param array $data
     * @return void
     */
    protected function runHooks(string $key, ?Model $model, array &$data): void
    {
        if (!method_exists($this, 'hooks')) {
            return;
        }

        $map = $this->hooks() ?: [];

        if (!isset($map[$key]) || !is_array($map[$key])) {
            return;
        }

        foreach ($map[$key] as $hookClass) {
            if (!class_exists($hookClass)) {
                continue;
            }

            $hook = new $hookClass();

            if (!$hook instanceof CrudHookInterface) {
                continue;
            }

            // If conditional, check
            if ($hook instanceof ConditionalCrudHookInterface) {
                try {
                    if (!$hook->shouldRun($model, $data, $this->phaseFromKey($key))) {
                        continue;
                    }
                } catch (\Throwable $e) {
                    throw new HookException('Hook shouldRun failed: ' . $e->getMessage());
                }
            }

            try {
                $hook->handle($model, $data, $this->phaseFromKey($key));
            } catch (\Throwable $e) {
                throw new HookException('Hook handle failed: ' . $e->getMessage());
            }
        }
    }

    protected function phaseFromKey(string $key): CrudPhase
    {
        if (str_ends_with($key, '.before')) {
            return CrudPhase::BEFORE;
        }

        return CrudPhase::AFTER;
    }
}
