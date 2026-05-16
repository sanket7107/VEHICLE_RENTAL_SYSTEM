# Contributing to VEHICLE_RENTAL_SYSTEM

Thank you for your interest in contributing to the Car Rental System! This document provides guidelines and instructions for contributing.

## 🤝 How to Contribute

### Reporting Bugs
Before creating a bug report, please check the issue list to ensure the issue doesn't already exist.

When reporting bugs, please include:
- Clear descriptive title
- Detailed description of the bug
- Steps to reproduce the issue
- Expected vs. actual behavior
- Screenshots or error messages
- PHP/Python version and OS information

### Suggesting Features
Feature suggestions are welcome! Please:
- Use a clear descriptive title
- Provide a detailed description of the feature
- List any additional context or examples
- Explain why this feature would be useful

### Pull Requests
1. Fork the repository
2. Create a feature branch: `git checkout -b feature/amazing-feature`
3. Make your changes
4. Write or update tests
5. Commit with clear messages: `git commit -m 'Add amazing feature'`
6. Push to the branch: `git push origin feature/amazing-feature`
7. Open a Pull Request with detailed description

## 🛠️ Development Setup

### Prerequisites
- PHP 7.4+
- MySQL 5.7+
- Python 3.8+
- Git

### Local Development

1. **Clone your fork:**
```bash
git clone https://github.com/sanket7107/VEHICLE_RENTAL_SYSTEM.git
cd VEHICLE_RENTAL_SYSTEM
```

2. **Create a feature branch:**
```bash
git checkout -b feature/your-feature-name
```

3. **Setup development environment:**
```bash
# PHP setup
cp includes/config_example.php includes/config.php
# Edit config.php with your settings

# Python setup
cd fraud_detection_ml
python -m venv venv
source venv/bin/activate  # On Windows: venv\Scripts\activate
pip install -r requirements.txt
```

4. **Make your changes:**
- Follow the existing code style
- Write meaningful commits
- Add tests if applicable

5. **Test your changes:**
```bash
# Test PHP functionality
php -S localhost:8000

# Test Python ML service
python fraud_detection_ml/app.py
```

## 📋 Code Style Guidelines

### PHP
- Follow PSR-12 coding standard
- Use meaningful variable names
- Add comments for complex logic
- Use prepared statements for database queries
- Example:
```php
// Good
$stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();

// Avoid
$query = "SELECT * FROM users WHERE email = '$email'";
```

### Python
- Follow PEP 8 style guide
- Use meaningful function names
- Add docstrings to functions
- Use type hints
- Example:
```python
# Good
def get_user_bookings(user_id: int) -> list:
    """Fetch all bookings for a specific user."""
    return db.query(f"SELECT * FROM bookings WHERE user_id = {user_id}")
```

### JavaScript
- Use meaningful variable names
- Follow consistent indentation
- Comment complex logic
- Avoid global variables

## 🧪 Testing

### PHP Testing
- Test database operations with sample data
- Test file uploads with valid files
- Test form validation with edge cases
- Manual testing of user workflows

### Python Testing
```bash
cd fraud_detection_ml
python -m pytest tests/
```

### Manual Testing Checklist
- [ ] Test on different browsers
- [ ] Test responsive design
- [ ] Test payment flow
- [ ] Test admin functions
- [ ] Test error handling

## 📝 Commit Messages

Write clear, descriptive commit messages:

```
feat: Add vehicle availability filter
fix: Correct payment calculation for multi-day bookings
docs: Update database schema documentation
style: Format code according to PSR-12
refactor: Simplify user authentication logic
test: Add tests for fraud detection ML service
```

Use these prefixes:
- `feat:` A new feature
- `fix:` A bug fix
- `docs:` Documentation changes
- `style:` Code style changes (formatting, etc.)
- `refactor:` Code refactoring without feature change
- `test:` Adding or updating tests
- `chore:` Build process, dependencies, etc.

## 🔒 Security

### Important Security Practices
- Never commit sensitive data (.env files, API keys, credentials)
- Always use prepared statements for database queries
- Validate and sanitize all user inputs
- Use HTTPS in production
- Keep dependencies updated
- Report security issues privately to maintainers

### Reporting Security Issues
If you discover a security vulnerability:
1. **DO NOT** create a public issue
2. Email: security@carrentalsystem.com
3. Include detailed description of the vulnerability
4. Allow 30 days for response before public disclosure

## 📚 Documentation

When contributing code:
- Update relevant documentation
- Add inline comments for complex logic
- Update README if adding features
- Add docstrings to functions
- Update CHANGELOG.md

## 🔄 Pull Request Process

1. Update documentation with new details
2. Update CHANGELOG.md with your changes
3. Follow the PR template provided
4. Ensure your branch is up to date: `git rebase main`
5. Squash commits if necessary: `git rebase -i`
6. Wait for code review
7. Address review feedback
8. Maintainers will merge when approved

## 📊 Code Review

### What to Expect
- Code will be reviewed for quality and consistency
- Tests will be run automatically
- Maintainers may request changes
- Discussion is encouraged

### Tips for Faster Review
- Keep PRs focused on a single feature/fix
- Provide clear PR description
- Include tests with your changes
- Follow code style guidelines
- Link related issues

## 🐛 Bug Fix Priority

We prioritize bug fixes in this order:
1. Security vulnerabilities
2. Critical functionality (payment, booking)
3. User-facing bugs
4. Performance issues
5. Minor issues

## 🎯 Project Roadmap

Current priorities:
- Mobile app development
- Advanced analytics dashboard
- GPS vehicle tracking
- Subscription plans
- Multi-language support
- Insurance integration

## 📞 Questions?

- **Discussions**: https://github.com/sanket7107/VEHICLE_RENTAL_SYSTEM/discussions
- **Issues**: https://github.com/sanket7107/VEHICLE_RENTAL_SYSTEM/issues
- **Email**: developer@carrentalsystem.com

## 📄 License

By contributing, you agree that your contributions will be licensed under the MIT License.

## 🙏 Thank You

We appreciate all contributions to make the Car Rental System better!

---

**Happy Coding! 🚗**
