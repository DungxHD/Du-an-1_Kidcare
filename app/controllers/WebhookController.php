<?php
/**
 * WebhookController - Tiếp nhận Webhook đối soát giao dịch ngân hàng từ SePay để
 * tự động đánh dấu hóa đơn viện phí "Đã thanh toán" ngay khi phụ huynh/bệnh nhi quét
 * mã VietQR và chuyển khoản đúng số tiền, không cần thu ngân xác nhận thủ công.
 */
class WebhookController
{
    public function sepay()
    {
        header('Content-Type: application/json; charset=utf-8');

        $settings = ClinicService::getSettings();
        $expectedToken = trim((string)($settings['sepay_webhook_token'] ?? ''));

        $authHeader = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';
        $sentToken = trim(preg_replace('/^Apikey\s+/i', '', (string)$authHeader));

        if ($expectedToken === '' || !hash_equals($expectedToken, $sentToken)) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Token xác thực Webhook không hợp lệ hoặc chưa được cấu hình.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $payload = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($payload)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Payload Webhook không hợp lệ.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $result = $this->reconcile($payload, $settings);
        $this->log($payload, $result);

        // Luôn trả 200 khi đã xử lý hợp lệ để SePay không lặp lại gửi webhook này.
        echo json_encode(['success' => true] + $result, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function reconcile(array $payload, array $settings): array
    {
        $transferType = strtolower(trim((string)($payload['transferType'] ?? 'in')));
        $amount = (float)($payload['transferAmount'] ?? 0);
        $accountNo = preg_replace('/\D+/', '', (string)($payload['accountNumber'] ?? ''));
        $expectedAcc = preg_replace('/\D+/', '', (string)($settings['vietqr_account'] ?? ''));

        if ($transferType !== 'in') {
            return ['matched' => false, 'reason' => 'not_incoming'];
        }
        if ($amount <= 0) {
            return ['matched' => false, 'reason' => 'invalid_amount'];
        }
        if ($expectedAcc !== '' && $accountNo !== '' && $accountNo !== $expectedAcc) {
            return ['matched' => false, 'reason' => 'account_mismatch'];
        }

        $rawContent = trim(implode(' ', array_filter([
            (string)($payload['content'] ?? ''),
            (string)($payload['description'] ?? ''),
            (string)($payload['code'] ?? ''),
        ])));
        $normContent = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $rawContent));
        if ($normContent === '') {
            return ['matched' => false, 'reason' => 'empty_content'];
        }

        $matches = [];
        foreach (InvoiceModel::all(['status' => 'pending']) as $inv) {
            $normId = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$inv['id']));
            if ($normId !== '' && strpos($normContent, $normId) !== false) {
                $matches[] = $inv;
            }
        }

        if (count($matches) === 0) {
            return ['matched' => false, 'reason' => 'no_invoice_code_found'];
        }
        if (count($matches) > 1) {
            return ['matched' => false, 'reason' => 'ambiguous_content', 'candidates' => array_column($matches, 'id')];
        }

        $inv = $matches[0];
        if (abs($amount - (float)$inv['total']) > 1.0) {
            return ['matched' => false, 'reason' => 'amount_mismatch', 'invoice_id' => $inv['id'], 'expected' => $inv['total'], 'received' => $amount];
        }

        $pay = InvoiceModel::pay($inv['id'], 'vietqr');
        if (!empty($pay['error'])) {
            return ['matched' => false, 'reason' => 'pay_failed', 'invoice_id' => $inv['id'], 'error' => $pay['error']];
        }

        return ['matched' => true, 'invoice_id' => $inv['id']];
    }

    private function log(array $payload, array $result): void
    {
        error_log('[SePay Webhook] ' . json_encode(['payload' => $payload, 'result' => $result], JSON_UNESCAPED_UNICODE));
    }
}
