"""
Fraud Detection ML Service
Machine Learning API for detecting fraudulent bookings
"""
from flask import Flask, request, jsonify
import mysql.connector
import pandas as pd
import numpy as np
from sklearn.ensemble import RandomForestClassifier
from sklearn.model_selection import train_test_split
from sklearn.preprocessing import StandardScaler, LabelEncoder
from sklearn.metrics import classification_report, accuracy_score
import joblib
import os
from datetime import datetime, timedelta
import logging

app = Flask(__name__)

# Database configuration
DB_CONFIG = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'vehicle_rental_system'
}

# Setup logging
logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

class FraudDetectionModel:
    def __init__(self):
        self.model = None
        self.scaler = None
        self.label_encoders = {}
        self.model_path = 'fraud_model.pkl'
        self.scaler_path = 'scaler.pkl'
        self.encoders_path = 'label_encoders.pkl'

    def connect_db(self):
        return mysql.connector.connect(**DB_CONFIG)

    def create_training_data(self):
        """Create training dataset from booking history"""
        conn = self.connect_db()
        cursor = conn.cursor(dictionary=True)

        # Get booking data with user information
        query = """
        SELECT
            b.booking_id,
            b.user_id,
            b.vehicle_type,
            b.vehicle_id,
            b.start_date,
            b.end_date,
            b.total_price,
            b.status,
            DATEDIFF(b.end_date, b.start_date) as duration_days,
            u.full_name,
            u.email,
            u.phone,
            u.location,
            u.verification_status,
            u.created_at as user_created_at,
            COALESCE(user_booking_stats.total_bookings, 0) as user_total_bookings,
            COALESCE(user_booking_stats.avg_booking_amount, 0) as user_avg_amount,
            COALESCE(user_booking_stats.last_booking_days, 999) as days_since_last_booking
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.user_id
        LEFT JOIN (
            SELECT
                user_id,
                COUNT(*) as total_bookings,
                AVG(total_price) as avg_booking_amount,
                DATEDIFF(CURDATE(), MAX(start_date)) as last_booking_days
            FROM bookings
            WHERE user_id IS NOT NULL
            GROUP BY user_id
        ) user_booking_stats ON b.user_id = user_booking_stats.user_id
        WHERE b.start_date >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR)
        """

        cursor.execute(query)
        bookings = cursor.fetchall()

        # Convert to DataFrame
        df = pd.DataFrame(bookings)

        # Create fraud labels (simplified - in real scenario, this would be manual labeling)
        df['is_fraud'] = 0

        # Rule-based fraud labeling for training
        df.loc[df['total_price'] > df.groupby('vehicle_type')['total_price'].transform('mean') * 3, 'is_fraud'] = 1
        df.loc[df['duration_days'] > 30, 'is_fraud'] = 1
        df.loc[df['user_total_bookings'] > 10, 'is_fraud'] = 1
        df.loc[(df['verification_status'] == 'pending') & (df['total_price'] > 5000), 'is_fraud'] = 1
        df.loc[df['days_since_last_booking'] < 1, 'is_fraud'] = 1  # Same day multiple bookings

        cursor.close()
        conn.close()

        return df

    def preprocess_data(self, df):
        """Preprocess data for ML model"""
        # Handle missing values
        df = df.fillna({
            'user_id': 0,
            'verification_status': 'pending',
            'user_total_bookings': 0,
            'user_avg_amount': 0,
            'days_since_last_booking': 999
        })

        # Encode categorical variables
        categorical_cols = ['vehicle_type', 'status', 'verification_status', 'location']
        for col in categorical_cols:
            if col not in self.label_encoders:
                self.label_encoders[col] = LabelEncoder()
            df[col] = self.label_encoders[col].fit_transform(df[col].astype(str))

        # Feature engineering
        df['booking_hour'] = pd.to_datetime(df['start_date']).dt.hour
        df['is_weekend'] = pd.to_datetime(df['start_date']).dt.weekday >= 5
        df['price_per_day'] = df['total_price'] / df['duration_days'].clip(lower=1)
        df['is_guest'] = df['user_id'].isnull().astype(int)

        # Select features for model
        features = [
            'vehicle_type', 'duration_days', 'total_price', 'status',
            'verification_status', 'user_total_bookings', 'user_avg_amount',
            'days_since_last_booking', 'booking_hour', 'is_weekend',
            'price_per_day', 'is_guest', 'location'
        ]

        X = df[features]
        y = df['is_fraud']

        return X, y

    def train_model(self):
        """Train the fraud detection model"""
        logger.info("Creating training data...")
        df = self.create_training_data()

        if len(df) < 100:
            logger.warning("Insufficient data for training. Using rule-based system.")
            return False

        logger.info(f"Training with {len(df)} samples")

        X, y = self.preprocess_data(df)

        # Handle class imbalance
        if y.sum() == 0:
            logger.warning("No fraud cases found in training data. Adding synthetic fraud cases.")
            # Add some synthetic fraud cases for training
            fraud_indices = np.random.choice(len(X), size=max(10, len(X)//20), replace=False)
            y.iloc[fraud_indices] = 1

        # Split data
        X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.2, random_state=42, stratify=y)

        # Scale features
        self.scaler = StandardScaler()
        X_train_scaled = self.scaler.fit_transform(X_train)
        X_test_scaled = self.scaler.transform(X_test)

        # Train model
        self.model = RandomForestClassifier(
            n_estimators=100,
            max_depth=10,
            random_state=42,
            class_weight='balanced'
        )

        self.model.fit(X_train_scaled, y_train)

        # Evaluate model
        y_pred = self.model.predict(X_test_scaled)
        accuracy = accuracy_score(y_test, y_pred)
        logger.info(f"Model accuracy: {accuracy:.3f}")
        logger.info(f"Classification report:\n{classification_report(y_test, y_pred)}")

        # Save model and preprocessors
        joblib.dump(self.model, self.model_path)
        joblib.dump(self.scaler, self.scaler_path)
        joblib.dump(self.label_encoders, self.encoders_path)

        return True

    def load_model(self):
        """Load trained model"""
        try:
            self.model = joblib.load(self.model_path)
            self.scaler = joblib.load(self.scaler_path)
            self.label_encoders = joblib.load(self.encoders_path)
            return True
        except FileNotFoundError:
            return False

    def predict_fraud(self, booking_data):
        """Predict fraud probability for a booking"""
        if self.model is None:
            if not self.load_model():
                return self.rule_based_prediction(booking_data)

        # Preprocess input data
        df = pd.DataFrame([booking_data])

        # Handle missing values
        df = df.fillna({
            'user_id': 0,
            'verification_status': 'pending',
            'user_total_bookings': 0,
            'user_avg_amount': 0,
            'days_since_last_booking': 999
        })

        # Encode categorical variables
        for col, encoder in self.label_encoders.items():
            if col in df.columns:
                try:
                    df[col] = encoder.transform(df[col].astype(str))
                except ValueError:
                    # Handle unknown categories
                    df[col] = 0

        # Feature engineering
        df['booking_hour'] = pd.to_datetime(df['start_date']).dt.hour
        df['is_weekend'] = pd.to_datetime(df['start_date']).dt.weekday >= 5
        df['price_per_day'] = df['total_price'] / max(1, (pd.to_datetime(df['end_date']) - pd.to_datetime(df['start_date'])).days)
        df['is_guest'] = 1 if df['user_id'].iloc[0] == 0 else 0

        features = [
            'vehicle_type', 'duration_days', 'total_price', 'status',
            'verification_status', 'user_total_bookings', 'user_avg_amount',
            'days_since_last_booking', 'booking_hour', 'is_weekend',
            'price_per_day', 'is_guest', 'location'
        ]

        X = df[features]

        # Scale features
        X_scaled = self.scaler.transform(X)

        # Predict
        fraud_prob = self.model.predict_proba(X_scaled)[0][1]
        fraud_prediction = self.model.predict(X_scaled)[0]

        return {
            'is_fraud': bool(fraud_prediction),
            'fraud_probability': float(fraud_prob),
            'confidence': 'high' if fraud_prob > 0.8 else 'medium' if fraud_prob > 0.5 else 'low'
        }

    def rule_based_prediction(self, booking_data):
        """Fallback rule-based fraud detection"""
        score = 0
        reasons = []

        # High amount
        if booking_data.get('total_price', 0) > 10000:
            score += 30
            reasons.append("Unusually high booking amount")

        # Long duration
        duration = booking_data.get('duration_days', 0)
        if duration > 30:
            score += 25
            reasons.append("Very long booking period")

        # Guest booking
        if not booking_data.get('user_id'):
            score += 20
            reasons.append("Guest booking (no account)")

        # Unverified user
        if booking_data.get('verification_status') == 'pending':
            score += 15
            reasons.append("Unverified user account")

        fraud_prob = min(100, score) / 100

        return {
            'is_fraud': fraud_prob > 0.5,
            'fraud_probability': fraud_prob,
            'confidence': 'rule_based',
            'reasons': reasons
        }

# Initialize model
fraud_model = FraudDetectionModel()

@app.route('/health', methods=['GET'])
def health_check():
    """Health check endpoint"""
    return jsonify({'status': 'healthy', 'service': 'fraud_detection_ml'})

@app.route('/predict', methods=['POST'])
def predict_fraud():
    """Predict fraud for a booking"""
    try:
        data = request.get_json()

        if not data:
            return jsonify({'error': 'No data provided'}), 400

        # Get additional user/booking context from database
        conn = fraud_model.connect_db()
        cursor = conn.cursor(dictionary=True)

        booking_id = data.get('booking_id')
        if booking_id:
            # Get full booking details
            cursor.execute("""
                SELECT
                    b.*,
                    u.verification_status,
                    u.location,
                    COALESCE(user_stats.total_bookings, 0) as user_total_bookings,
                    COALESCE(user_stats.avg_amount, 0) as user_avg_amount,
                    COALESCE(user_stats.last_booking_days, 999) as days_since_last_booking
                FROM bookings b
                LEFT JOIN users u ON b.user_id = u.user_id
                LEFT JOIN (
                    SELECT
                        user_id,
                        COUNT(*) as total_bookings,
                        AVG(total_price) as avg_amount,
                        DATEDIFF(CURDATE(), MAX(start_date)) as last_booking_days
                    FROM bookings
                    WHERE user_id IS NOT NULL
                    GROUP BY user_id
                ) user_stats ON b.user_id = user_stats.user_id
                WHERE b.booking_id = %s
            """, (booking_id,))

            booking_details = cursor.fetchone()
            if booking_details:
                data.update(booking_details)

        cursor.close()
        conn.close()

        # Calculate duration
        if 'start_date' in data and 'end_date' in data:
            start = pd.to_datetime(data['start_date'])
            end = pd.to_datetime(data['end_date'])
            data['duration_days'] = (end - start).days

        # Make prediction
        result = fraud_model.predict_fraud(data)

        return jsonify(result)

    except Exception as e:
        logger.error(f"Prediction error: {str(e)}")
        return jsonify({'error': str(e)}), 500

@app.route('/train', methods=['POST'])
def train_model():
    """Train the ML model"""
    try:
        success = fraud_model.train_model()
        if success:
            return jsonify({'message': 'Model trained successfully'})
        else:
            return jsonify({'message': 'Training failed - insufficient data'}), 400
    except Exception as e:
        logger.error(f"Training error: {str(e)}")
        return jsonify({'error': str(e)}), 500

@app.route('/model_status', methods=['GET'])
def model_status():
    """Check if model is loaded and trained"""
    model_loaded = fraud_model.model is not None
    return jsonify({
        'model_loaded': model_loaded,
        'using_fallback': not model_loaded
    })

if __name__ == '__main__':
    # Try to load existing model
    fraud_model.load_model()
    app.run(host='0.0.0.0', port=5001, debug=True)