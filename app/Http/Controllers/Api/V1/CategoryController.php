<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group('Categories')]
class CategoryController extends Controller
{
    /**
     * Daftar kategori aset.
     *
     * Mengembalikan daftar kategori aset yang dipaginasi sebanyak 15 data per halaman.
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->latest()
            ->paginate(15);

        return CategoryResource::collection($categories);
    }

    /**
     * Detail kategori aset.
     *
     * Mengembalikan detail satu kategori aset berdasarkan ID.
     */
    public function show(Category $category): CategoryResource
    {
        return new CategoryResource($category);
    }

    /**
     * Tambah kategori aset.
     *
     * Membuat kategori aset baru dengan nama yang unik.
     *
     * @status 201
     */
    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return (new CategoryResource($category))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Perbarui kategori aset.
     *
     * PUT mengganti seluruh data kategori sehingga name dan description wajib dikirim,
     * sedangkan PATCH hanya mengubah field yang dikirim saja.
     */
    public function update(UpdateCategoryRequest $request, Category $category): CategoryResource
    {
        $category->update($request->validated());

        return new CategoryResource($category->refresh());
    }

    /**
     * Hapus kategori aset.
     *
     * Menghapus kategori aset menggunakan soft delete.
     */
    public function destroy(Category $category): Response
    {
        $category->delete();

        return response()->noContent();
    }
}
