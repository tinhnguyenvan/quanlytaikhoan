<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class ItemController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        return response()->json(['id' => $this->save($request, new Item)->id], 201);
    }

    public function update(Request $request, Item $item): Response
    {
        $this->save($request, $item);

        return response()->noContent();
    }

    public function destroy(Item $item): Response
    {
        $item->delete();

        return response()->noContent();
    }

    private function save(Request $request, Item $item): Item
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'type' => ['required', Rule::in(array_keys(config('vault.types')))],
            'tag' => ['nullable', Rule::in(array_keys(config('vault.tags')))],
            'name' => ['required', 'string', 'max:200'],
            'fields' => ['present', 'array'],
            'fields.*' => ['nullable', 'string', 'max:20000'],
            'fields.exp' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'company_id.*' => 'Chọn công ty cho tài khoản này.',
            'name.required' => 'Nhập tên gợi nhớ.',
            'fields.exp.date_format' => 'Ngày hết hạn chưa đúng.',
        ]);

        $item->fill([
            'company_id' => $data['company_id'],
            'type' => $data['type'],
            'tag' => $data['tag'] ?? null,
            'name' => $data['name'],
        ])->fillFields($data['fields'])->save();

        return $item;
    }
}
