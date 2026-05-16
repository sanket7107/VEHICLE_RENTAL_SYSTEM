#!/usr/bin/env python3
"""
Fraud Detection Model Training Script
Run this script to train the ML model on historical booking data
"""
import sys
import os
sys.path.append(os.path.dirname(os.path.abspath(__file__)))

from app import fraud_model
import logging

logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

def main():
    logger.info("Starting fraud detection model training...")

    try:
        success = fraud_model.train_model()
        if success:
            logger.info("✅ Model training completed successfully!")
            logger.info("Model files saved: fraud_model.pkl, scaler.pkl, label_encoders.pkl")
        else:
            logger.warning("⚠️  Training failed - insufficient data or using rule-based fallback")

    except Exception as e:
        logger.error(f"❌ Training failed with error: {str(e)}")
        sys.exit(1)

if __name__ == "__main__":
    main()