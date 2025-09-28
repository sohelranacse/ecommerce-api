<?php
namespace App\Controllers;

use App\Models\OrderModel;
use App\Models\OrderItemModel;
use App\Models\CartItemModel;
use App\Models\ProductModel;

class Orders extends BaseApiController
{
    public function create()
    {
        $uid = $this->currentUserId();
        if ($uid instanceof \CodeIgniter\HTTP\ResponseInterface) return $uid;

        $cart = new CartItemModel();
        $items = $cart->where('user_id', $uid)->findAll();
        if (!$items) return $this->fail('Cart empty', 400);

        $p = new ProductModel();
        $total = 0.0;
        foreach ($items as $item) {
            $product = $p->find($item['product_id']);
            if (!$product) return $this->fail('Product missing: ' . $item['product_id'], 422);
            if ($product['stock'] < $item['quantity']) return $this->fail('Insufficient stock for product ' . $product['name'], 422);
            $total += ((float)$product['price']) * $item['quantity'];
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $o = new OrderModel();
        $o->insert(['user_id' => $uid, 'status' => 'pending', 'total_amount' => $total]);
        $orderId = $o->getInsertID();

        $oi = new OrderItemModel();
        foreach ($items as $item) {
            $product = $p->find($item['product_id']);
            $oi->insert([
                'order_id' => $orderId,
                'product_id' => $item['product_id'],
                'price' => $product['price'],
                'quantity' => $item['quantity'],
            ]);
            // reduce stock
            $p->update($item['product_id'], ['stock' => $product['stock'] - $item['quantity']]);
        }

        // clear cart
        $cart->where('user_id', $uid)->delete();

        $db->transComplete();
        if ($db->transStatus() === false) return $this->failServerError('Order creation failed');

        return $this->respondCreated(['order_id' => $orderId, 'total' => $total, 'status' => 'pending']);
    }

    public function index()
    {
        $uid = $this->currentUserId();
        if ($uid instanceof \CodeIgniter\HTTP\ResponseInterface) return $uid;
        $o = new OrderModel();
        return $this->respond($o->where('user_id', $uid)->orderBy('id', 'DESC')->findAll());
    }

    public function show($id = null)
    {
        $uid = $this->currentUserId();
        if ($uid instanceof \CodeIgniter\HTTP\ResponseInterface) return $uid;
        $o = new OrderModel();
        $order = $o->find((int)$id);
        if (!$order || $order['user_id'] != $uid) return $this->failNotFound('Order not found');
        $oi = new OrderItemModel();
        $items = $oi->where('order_id', $order['id'])->findAll();
        return $this->respond(['order' => $order, 'items' => $items]);
    }

    public function updateStatus($id)
    {
        $admin = $this->requireAdmin();
        if ($admin instanceof \CodeIgniter\HTTP\ResponseInterface) return $admin;
        $data = $this->getRequestData();
        $status = $data['status'] ?? '';
        $allowed = ['pending','confirmed','shipped','delivered','cancelled'];
        if (!in_array($status, $allowed, true)) return $this->failValidationErrors(['status' => 'Invalid']);
        $o = new OrderModel();
        if (!$o->find((int)$id)) return $this->failNotFound('Order not found');
        $o->update((int)$id, ['status' => $status]);
        return $this->respond(['message' => 'Status updated']);
    }
}
