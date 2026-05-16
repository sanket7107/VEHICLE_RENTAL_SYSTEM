<?php
/**
 * Fraud Detection ML Service Integration
 * Connects to Python ML service for advanced fraud detection
 */
class FraudDetectionService {
    private $ml_service_urls;
    private $ml_service_url;
    private $timeout = 10; // seconds

    public function __construct() {
        // Prefer IPv4 localhost first, then localhost fallback.
        $this->ml_service_urls = [
            "http://127.0.0.1:5001",
            "http://localhost:5001"
        ];
        $this->ml_service_url = $this->ml_service_urls[0];
    }

    /**
     * Check if ML service is available
     */
    public function isServiceAvailable() {
        foreach ($this->ml_service_urls as $url) {
            $response = $this->makeRequest($url . '/health', 'GET');
            if ($response && isset($response['status']) && $response['status'] === 'healthy') {
                $this->ml_service_url = $url;
                return true;
            }
        }
        return false;
    }

    /**
     * Get model status
     */
    public function getModelStatus() {
        $url = $this->ml_service_url . "/model_status";
        return $this->makeRequest($url, 'GET');
    }

    /**
     * Predict fraud for a booking
     */
    public function predictFraud($booking_data) {
        $url = $this->ml_service_url . "/predict";

        // Ensure required fields are present
        $required_fields = ['booking_id', 'vehicle_type', 'start_date', 'end_date', 'total_price'];
        foreach ($required_fields as $field) {
            if (!isset($booking_data[$field])) {
                return [
                    'error' => "Missing required field: $field",
                    'is_fraud' => false,
                    'fraud_probability' => 0.0,
                    'confidence' => 'unknown'
                ];
            }
        }

        // Calculate duration if not provided
        if (!isset($booking_data['duration_days'])) {
            $start = strtotime($booking_data['start_date']);
            $end = strtotime($booking_data['end_date']);
            $booking_data['duration_days'] = max(1, ceil(($end - $start) / (60 * 60 * 24)));
        }

        $response = $this->makeRequest($url, 'POST', $booking_data);

        if ($response && !isset($response['error'])) {
            return $response;
        }

        // Fallback to rule-based detection if ML service fails
        return $this->ruleBasedDetection($booking_data);
    }

    /**
     * Train the ML model
     */
    public function trainModel() {
        $url = $this->ml_service_url . "/train";
        return $this->makeRequest($url, 'POST');
    }

    /**
     * Rule-based fraud detection fallback
     */
    private function ruleBasedDetection($booking_data) {
        $score = 0;
        $reasons = [];

        // High amount detection
        $amount = $booking_data['total_price'] ?? 0;
        if ($amount > 10000) {
            $score += 30;
            $reasons[] = "Unusually high booking amount (₹" . number_format($amount, 2) . ")";
        }

        // Long duration detection
        $duration = $booking_data['duration_days'] ?? 0;
        if ($duration > 30) {
            $score += 25;
            $reasons[] = "Very long booking period ($duration days)";
        }

        // Guest booking detection
        if (empty($booking_data['user_id'])) {
            $score += 20;
            $reasons[] = "Guest booking (no account verification)";
        }

        // Unverified user detection
        if (($booking_data['verification_status'] ?? 'pending') === 'pending') {
            $score += 15;
            $reasons[] = "Unverified user account";
        }

        // Multiple recent bookings (would need additional query in real implementation)
        // This is simplified for the fallback

        $fraud_probability = min(100, $score) / 100;
        $is_fraud = $fraud_probability > 0.5;

        return [
            'is_fraud' => $is_fraud,
            'fraud_probability' => $fraud_probability,
            'confidence' => 'rule_based_fallback',
            'reasons' => $reasons,
            'risk_score' => $score
        ];
    }

    /**
     * Make HTTP request to ML service
     */
    private function makeRequest($url, $method = 'GET', $data = null) {
        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json'
        ]);
        if (defined('CURLOPT_IPRESOLVE')) {
            curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        }

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($data) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
        }

        // Force IPv4 resolution for localhost/127.0.0.1 on Windows
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $this->timeout);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        if ($error) {
            error_log("Fraud Detection Service Error: $error");
            return null;
        }

        if ($http_code >= 200 && $http_code < 300) {
            return json_decode($response, true);
        }

        error_log("Fraud Detection Service HTTP Error: $http_code, Response: $response");
        return null;
    }

    /**
     * Get fraud analysis for all recent bookings
     */
    public function analyzeRecentBookings($days = 30) {
        global $conn;

        $query = "SELECT
            b.booking_id,
            b.user_id,
            b.vehicle_type,
            b.vehicle_id,
            b.start_date,
            b.end_date,
            b.total_price,
            b.status,
            u.full_name,
            u.email,
            u.verification_status,
            u.location
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.user_id
        WHERE b.start_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
        ORDER BY b.start_date DESC";

        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $days);
        $stmt->execute();
        $result = $stmt->get_result();

        $analyses = [];
        while ($booking = $result->fetch_assoc()) {
            $analysis = $this->predictFraud($booking);
            $analyses[] = array_merge($booking, $analysis);
        }

        return $analyses;
    }
}
?>