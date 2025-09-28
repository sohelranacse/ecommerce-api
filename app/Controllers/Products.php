<?php
namespace App\Controllers;

use App\Models\ProductModel;

class Products extends BaseApiController
{
    public function index()
    {
        $model = new ProductModel();
        $builder = $model->builder();

        $category = $this->request->getGet('category');
        $brand = $this->request->getGet('brand');
        $min = $this->request->getGet('min_price');
        $max = $this->request->getGet('max_price');
        $q = $this->request->getGet('q');

        if ($category) $builder->where('category_id', (int)$category);
        if ($brand) $builder->where('brand_id', (int)$brand);
        if ($min !== null) $builder->where('price >=', (float)$min);
        if ($max !== null) $builder->where('price <=', (float)$max);
        if ($q) $builder->like('name', $q);

        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = min(100, max(1, (int) ($this->request->getGet('per_page') ?? 10)));

        $total = $builder->countAllResults(false);
        $builder->limit($perPage, ($page - 1) * $perPage);
        $items = $builder->get()->getResultArray();

        return $this->respond([
            'data' => $items,
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => (int) ceil($total / $perPage),
            ],
        ]);
    }

    public function show($id = null)
    {
        $model = new ProductModel();
        $product = $model->find((int)$id);
        if (!$product) return $this->failNotFound('Product not found');
        return $this->respond($product);
    }

    public function create()
    {
        $admin = $this->requireAdmin();
        if ($admin instanceof \CodeIgniter\HTTP\ResponseInterface) return $admin;

        $data = $this->getRequestData();
        $rules = [
            'name' => 'required|min_length[2]',
            'price' => 'required|decimal',
            'stock' => 'permit_empty|is_natural'
        ];
        if (!$this->validate($rules)) return $this->failValidationErrors($this->validator->getErrors());
        $data['slug'] = $data['slug'] ?? url_title($data['name'], '-', true);

        $model = new ProductModel();
        $model->insert($data);
        return $this->respondCreated(['id' => $model->getInsertID()]);
    }

    public function update($id = null)
    {
        $admin = $this->requireAdmin();
        if ($admin instanceof \CodeIgniter\HTTP\ResponseInterface) return $admin;
        $data = $this->getRequestData();
        $model = new ProductModel();
        if (!$model->find((int)$id)) return $this->failNotFound('Product not found');
        $model->update((int)$id, $data);
        return $this->respond(['message' => 'Updated']);
    }

    public function delete($id = null)
    {
        $admin = $this->requireAdmin();
        if ($admin instanceof \CodeIgniter\HTTP\ResponseInterface) return $admin;
        $model = new ProductModel();
        if (!$model->find((int)$id)) return $this->failNotFound('Product not found');
        $model->delete((int)$id);
        return $this->respondDeleted(['message' => 'Deleted']);
    }
}
