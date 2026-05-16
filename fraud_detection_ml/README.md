# Fraud Detection ML Service

Advanced machine learning-powered fraud detection system for the Car Rental System.

## Features

- **Machine Learning Model**: Random Forest classifier trained on booking patterns
- **Real-time Analysis**: Analyze bookings for fraud in real-time
- **Risk Scoring**: Calculate fraud probability with confidence levels
- **Fallback System**: Rule-based detection when ML service is unavailable
- **Model Training**: Automated training on historical booking data
- **REST API**: HTTP API for integration with PHP application

## Setup Instructions

### 1. Install Dependencies

```bash
cd fraud_detection_ml
pip install -r requirements.txt
```

### 2. Train the Model

```bash
python train_model.py
```

This will:
- Extract features from booking history
- Train a Random Forest model
- Save the model and preprocessing objects

### 3. Start the Service

```bash
python app.py
```

The service will start on `http://127.0.0.1:5001`

### 3.1 Windows One-Click Startup

If you are on Windows, you can use the included helper from the project root:

```bat
start_ml_service.bat
```

This will:
- create and activate a Python virtual environment if needed
- install required dependencies
- launch the ML service in a new command window

### 4. Verify Service

Visit `http://127.0.0.1:5001/health` to check if the service is running.

## API Endpoints

### GET /health
Check service health status.

**Response:**
```json
{
  "status": "healthy",
  "service": "fraud_detection_ml"
}
```

### POST /predict
Predict fraud for a booking.

**Request Body:**
```json
{
  "booking_id": 123,
  "user_id": 456,
  "vehicle_type": "car",
  "start_date": "2024-01-15",
  "end_date": "2024-01-20",
  "total_price": 2500.00,
  "status": "Pending",
  "verification_status": "verified",
  "location": "Mumbai"
}
```

**Response:**
```json
{
  "is_fraud": false,
  "fraud_probability": 0.15,
  "confidence": "high",
  "reasons": []
}
```

### POST /train
Retrain the ML model with latest data.

**Response:**
```json
{
  "message": "Model trained successfully"
}
```

### GET /model_status
Check if model is loaded.

**Response:**
```json
{
  "model_loaded": true,
  "using_fallback": false
}
```

## Features Used for Fraud Detection

- **User Behavior**: Booking frequency, total bookings, average amounts
- **Booking Patterns**: Duration, timing, amounts, vehicle types
- **Temporal Features**: Hour of booking, weekend bookings
- **User Profile**: Verification status, account age
- **Geographic**: Location-based patterns
- **Amount Analysis**: Price per day, unusual amounts

## Model Performance

The Random Forest model is trained to:
- Handle imbalanced data (fraud cases are rare)
- Provide probability scores for risk assessment
- Use feature importance for explainability

## Integration with PHP

The service integrates with the admin panel through the `FraudDetectionService` class in `includes/fraud_detection_service.php`.

## Troubleshooting

### Service Not Starting
- Check if port 5001 is available
- Ensure all dependencies are installed
- Verify database connection

### Model Not Training
- Ensure sufficient booking data exists
- Check database permissions
- Review error logs

### Poor Predictions
- Retrain model with more recent data
- Check feature engineering
- Consider adding more fraud labels to training data

## Security Notes

- The service runs on localhost only
- No authentication required (internal service)
- Input validation handled by PHP layer
- Model files should be protected from unauthorized access