<?php
namespace App\Controllers;

use App\Models\CartItemModel;
use App\Models\ProductModel;

class Cart extends BaseApiController
{
    public function index()
    {
        $uid = $this->currentUserId();
        if ($uid instanceof \CodeIgniter\HTTP\ResponseInterface) return $uid;
        $cart = new CartItemModel();
        $items = $cart->where('user_id', $uid)->findAll();
        return $this->respond(['items' => $items]);
    }

    public function add()
    {
        $uid = $this->currentUserId();
        if ($uid instanceof \CodeIgniter\HTTP\ResponseInterface) return $uid;
        $data = $this->getRequestData();
        $productId = (int)($data['product_id'] ?? 0);
        $qty = max(1, (int)($data['quantity'] ?? 1));

        $p = new ProductModel();
        $product = $p->find($productId);
        if (!$product) return $this->failNotFound('Product not found');
        if (($product['stock'] ?? 0) < $qty) return $this->fail('Insufficient stock', 422);

        $cart = new CartItemModel();
        $existing = $cart->where(['user_id' => $uid, 'product_id' => $productId])->first();
        if ($existing) {
            $newQty = $existing['quantity'] + $qty;
            $cart->update($existing['id'], ['quantity' => $newQty]);
        } else {
            $cart->insert(['user_id' => $uid, 'product_id' => $productId, 'quantity' => $qty]);
        }
        return $this->respondCreated(['message' => 'Added to cart']);
    }

    public function update($id = null)
    {
        $uid = $this->currentUserId();
        if ($uid instanceof \CodeIgniter\HTTP\ResponseInterface) return $uid;
        $data = $this->getRequestData();
        $qty = max(1, (int)($data['quantity'] ?? 1));
        $cart = new CartItemModel();
        $item = $cart->find((int)$id);
        if (!$item || $item['user_id'] != $uid) return $this->failNotFound('Cart item not found');

        $p = new ProductModel();
        $product = $p->find($item['product_id']);
        if (($product['stock'] ?? 0) < $qty) return $this->fail('Insufficient stock', 422);

        $cart->update((int)$id, ['quantity' => $qty]);
        return $this->respond(['message' => 'Quantity updated']);
    }

    public function remove($id)
    {
        $uid = $this->currentUserId();
        if ($uid instanceof \CodeIgniter\HTTP\ResponseInterface) return $uid;
        $cart = new CartItemModel();
        $item = $cart->find((int)$id);
        if (!$item || $item['user_id'] != $uid) return $this->failNotFound('Cart item not found');
        $cart->delete((int)$id);
        return $this->respondDeleted(['message' => 'Removed']);
    }

    public function clear()
    {
        $uid = $this->currentUserId();
        if ($uid instanceof \CodeIgniter\HTTP\ResponseInterface) return $uid;
        $cart = new CartItemModel();
        $cart->where('user_id', $uid)->delete();
        return $this->respondDeleted(['message' => 'Cleared']);
    }
}
