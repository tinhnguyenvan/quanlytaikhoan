<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class CompanyController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        return response()->json(['id' => Company::create($this->validated($request))->id], 201);
    }

    public function update(Request $request, Company $company): Response
    {
        $company->update($this->validated($request, $company));

        return response()->noContent();
    }

    public function destroy(Company $company): Response
    {
        abort_if($company->items()->exists(), 422, 'Công ty còn tài khoản nên chưa xóa được.');
        $company->delete();

        return response()->noContent();
    }

    private function validated(Request $request, ?Company $company = null): array
    {
        return $request->validate(
            ['name' => ['required', 'string', 'max:120', Rule::unique('companies')->ignore($company)]],
            ['name.required' => 'Nhập tên công ty.', 'name.unique' => 'Đã có công ty tên này.'],
        );
    }
}
