@echo off
echo Setting up Fraud Detection ML Environment...

cd /d %~dp0

REM Create virtual environment if it doesn't exist
if not exist venv (
    echo Creating virtual environment...
    python -m venv venv
)

REM Activate virtual environment
call venv\Scripts\activate.bat

REM Install dependencies
echo Installing dependencies...
pip install -r requirements.txt

REM Train the model
echo Training ML model...
python train_model.py

echo Setup complete! Use start_service.bat to run the service.
pause