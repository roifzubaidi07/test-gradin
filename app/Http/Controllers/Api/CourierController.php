<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCourierRequest;
use App\Http\Requests\UpdateCourierRequest;
use App\Models\Courier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Courier::query();

        $this->applySearch($query, $request);
        $this->applyLevelFilter($query, $request);
        $this->applySorting($query, $request);

        $perPage = min((int) $request->input('per_page', 15), 100) ?: 15;

        return response()->json($query->paginate($perPage));
    }

    public function store(StoreCourierRequest $request): JsonResponse
    {
        $courier = Courier::query()->create($request->validated());

        return response()->json($courier, 201);
    }

    public function show(Courier $courier): JsonResponse
    {
        return response()->json($courier);
    }

    public function update(UpdateCourierRequest $request, Courier $courier): JsonResponse
    {
        $courier->update($request->validated());

        return response()->json($courier->fresh());
    }

    public function destroy(Courier $courier): JsonResponse
    {
        $courier->delete();

        return response()->json(null, 204);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Courier>  $query
     */
    private function applySearch($query, Request $request): void
    {
        if ($request->filled('search')) {
            $query->search($request->string('search')->toString());
        }
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Courier>  $query
     */
    private function applyLevelFilter($query, Request $request): void
    {
        if (! $request->filled('level')) {
            return;
        }

        $levels = collect(explode(',', $request->string('level')->toString()))
            ->map(fn (string $level) => (int) trim($level))
            ->filter(fn (int $level) => $level >= 1 && $level <= 5)
            ->unique()
            ->values()
            ->all();

        $query->levels($levels);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Courier>  $query
     */
    private function applySorting($query, Request $request): void
    {
        $sortMap = [
            'name' => 'name',
            'registered_at' => 'created_at',
        ];

        $sort = $request->string('sort', 'name')->toString();
        $column = $sortMap[$sort] ?? 'name';

        $direction = strtolower($request->string('direction', 'asc')->toString());
        if (! in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'asc';
        }

        $query->orderBy($column, $direction);
    }
}
