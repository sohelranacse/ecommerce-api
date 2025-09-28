<?php
namespace App\Controllers;

use App\Models\PaymentModel;
use App\Models\OrderModel;

class Payments extends BaseApiController
{
    public function create()
    {
        $uid = $this->currentUserId();
        if ($uid instanceof \CodeIgniter\HTTP\ResponseInterface) return $uid;
        $data = $this->getRequestData();
        $orderId = (int)($data['order_id'] ?? 0);
        $provider = (string)($data['provider'] ?? 'manual');
        $o = new OrderModel();
        $order = $o->find($orderId);
        if (!$order || $order['user_id'] != $uid) return $this->failNotFound('Order not found');
        $p = new PaymentModel();
        $p->insert(['order_id' => $orderId, 'provider' => $provider, 'amount' => $order['total_amount'], 'status' => 'pending']);
        return $this->respondCreated(['payment_id' => $p->getInsertID(), 'status' => 'pending']);
    }

    public function verify()
    {
        $uid = $this->currentUserId();
        if ($uid instanceof \CodeIgniter\HTTP\ResponseInterface) return $uid;
        $data = $this->getRequestData();
        $paymentId = (int)($data['payment_id'] ?? 0);
        $status = (string)($data['status'] ?? 'success');
        $p = new PaymentModel();
        $payment = $p->find($paymentId);
        if (!$payment) return $this->failNotFound('Payment not found');
        $o = new OrderModel();
        $order = $o->find($payment['order_id']);
        if (!$order || $order['user_id'] != $uid) return $this->failNotFound('Order not found');
        $new = $status === 'success' ? 'paid' : 'failed';
        $p->update($paymentId, ['status' => $new]);
        if ($new === 'paid') $o->update($order['id'], ['status' => 'confirmed']);
        return $this->respond(['message' => 'Payment ' . $new]);
    }

    public function history()
    {
        $uid = $this->currentUserId();
        if ($uid instanceof \CodeIgniter\HTTP\ResponseInterface) return $uid;
        $o = new OrderModel();
        $orders = $o->where('user_id', $uid)->findAll();
        $ids = array_column($orders, 'id');
        if (!$ids) return $this->respond([]);
        $p = new PaymentModel();
        $rows = $p->whereIn('order_id', $ids)->findAll();
        return $this->respond($rows);
    }
}
