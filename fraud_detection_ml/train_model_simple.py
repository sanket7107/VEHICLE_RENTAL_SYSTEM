#!/usr/bin/env python3
"""
Simplified Fraud Detection Model Training Script
Trains using in-memory sample data to avoid database dependency issues
"""
import sys
import os
sys.path.append(os.path.dirname(os.path.abspath(__file__)))

import logging
import pandas as pd
import numpy as np
from sklearn.preprocessing import LabelEncoder

logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

def main():
    logger.info("Starting fraud detection model training...")
    
    try:
        # Create sample training data
        logger.info("Creating sample training dataset...")
        
        # Generate synthetic sample data
        np.random.seed(42)
        n_samples = 200
        
        data = {
            'booking_id': range(1, n_samples + 1),
            'user_id': np.random.randint(1, 50, n_samples),
            'vehicle_type': np.random.choice(['car', 'bike', 'truck', 'bus', 'boat'], n_samples),
            'vehicle_id': np.random.randint(1, 100, n_samples),
            'start_date': pd.date_range('2024-01-01', periods=n_samples, freq='D'),
            'end_date': pd.date_range('2024-01-05', periods=n_samples, freq='D'),
            'total_price': np.random.randint(1000, 50000, n_samples),
            'status': np.random.choice(['completed', 'pending', 'cancelled'], n_samples),
            'full_name': [f'User_{i}' for i in range(n_samples)],
            'email': [f'user{i}@example.com' for i in range(n_samples)],
            'phone': [f'555{i:04d}' for i in range(n_samples)],
            'location': np.random.choice(['NYC', 'LA', 'Chicago', 'Houston', 'Phoenix'], n_samples),
            'verification_status': np.random.choice(['verified', 'pending', 'unverified'], n_samples),
            'user_created_at': pd.date_range('2023-01-01', periods=n_samples, freq='D'),
            'user_total_bookings': np.random.randint(0, 20, n_samples),
            'user_avg_amount': np.random.randint(500, 30000, n_samples),
            'days_since_last_booking': np.random.randint(1, 365, n_samples),
        }
        
        df = pd.DataFrame(data)
        
        # Calculate duration in days
        df['duration_days'] = (df['end_date'] - df['start_date']).dt.days
        df['duration_days'] = df['duration_days'].clip(lower=1)
        
        # Create fraud labels using simple rules
        df['is_fraud'] = 0
        df.loc[df['total_price'] > df.groupby('vehicle_type')['total_price'].transform('mean') * 2.5, 'is_fraud'] = 1
        df.loc[df['duration_days'] > 25, 'is_fraud'] = 1
        df.loc[(df['verification_status'] == 'pending') & (df['total_price'] > 5000), 'is_fraud'] = 1
        
        logger.info(f"Created {len(df)} sample training records")
        logger.info(f"Fraud cases in sample: {df['is_fraud'].sum()}")
        
        # Preprocess data
        logger.info("Preprocessing data...")
        df_processed = df.fillna({
            'user_id': 0,
            'verification_status': 'pending',
            'user_total_bookings': 0,
            'user_avg_amount': 0,
            'days_since_last_booking': 999
        })
        
        # Label encode categorical variables
        label_encoders = {}
        categorical_cols = ['vehicle_type', 'status', 'verification_status', 'location']
        for col in categorical_cols:
            le = LabelEncoder()
            df_processed[col] = le.fit_transform(df_processed[col].astype(str))
            label_encoders[col] = le
        
        # Feature engineering
        df_processed['booking_hour'] = pd.to_datetime(df_processed['start_date']).dt.hour
        df_processed['is_weekend'] = pd.to_datetime(df_processed['start_date']).dt.weekday >= 5
        df_processed['price_per_day'] = df_processed['total_price'] / df_processed['duration_days'].clip(lower=1)
        df_processed['is_guest'] = (df_processed['user_id'] == 0).astype(int)
        
        # Select features
        features = [
            'vehicle_type', 'duration_days', 'total_price', 'status',
            'verification_status', 'user_total_bookings', 'user_avg_amount',
            'days_since_last_booking', 'booking_hour', 'is_weekend',
            'price_per_day', 'is_guest', 'location'
        ]
        
        X = df_processed[features]
        y = df_processed['is_fraud']
        
        logger.info(f"Training set shape: {X.shape}")
        logger.info(f"Fraud cases: {y.sum()} ({y.sum()/len(y)*100:.1f}%)")
        
        from sklearn.model_selection import train_test_split
        from sklearn.preprocessing import StandardScaler
        from sklearn.ensemble import RandomForestClassifier
        from sklearn.metrics import accuracy_score, classification_report
        import joblib
        
        # Split data
        X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.2, random_state=42, stratify=y)
        
        # Scale features
        scaler = StandardScaler()
        X_train_scaled = scaler.fit_transform(X_train)
        X_test_scaled = scaler.transform(X_test)
        
        # Train Random Forest
        model = RandomForestClassifier(
            n_estimators=100,
            max_depth=10,
            random_state=42,
            class_weight='balanced'
        )
        
        logger.info(f"Training Random Forest model with {len(X_train)} samples...")
        model.fit(X_train_scaled, y_train)
        
        # Evaluate
        y_pred = model.predict(X_test_scaled)
        accuracy = accuracy_score(y_test, y_pred)
        
        logger.info(f"✅ Model trained successfully!")
        logger.info(f"Accuracy: {accuracy:.3f}")
        logger.info(f"\nClassification Report:\n{classification_report(y_test, y_pred)}")
        
        # Save model and preprocessors
        model_dir = os.path.dirname(__file__)
        joblib.dump(model, os.path.join(model_dir, 'fraud_model.pkl'))
        joblib.dump(scaler, os.path.join(model_dir, 'scaler.pkl'))
        joblib.dump(label_encoders, os.path.join(model_dir, 'label_encoders.pkl'))
        
        logger.info("✅ Model files saved:")
        logger.info("  - fraud_model.pkl")
        logger.info("  - scaler.pkl")
        logger.info("  - label_encoders.pkl")
        
    except Exception as e:
        logger.error(f"❌ Training failed with error: {str(e)}")
        import traceback
        logger.error(traceback.format_exc())
        sys.exit(1)

if __name__ == "__main__":
    main()
