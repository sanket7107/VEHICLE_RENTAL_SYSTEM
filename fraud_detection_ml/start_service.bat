@echo off
echo Starting Fraud Detection ML Service...
cd /d %~dp0

REM Create virtual environment if it doesn't exist
if not exist venv (
    echo Creating Python virtual environment...
    python -m venv venv
)

REM Activate virtual environment
call venv\Scripts\activate.bat

echo Installing dependencies...
pip install -q -r requirements.txt

echo Starting service on http://localhost:5001
python app.py