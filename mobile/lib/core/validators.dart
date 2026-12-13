class FieldValidators {
  static final _email = RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$');
  static final _phone = RegExp(r'^[0-9+\-\s()]{7,20}$');
  static final _name = RegExp(r"^[\p{L}\s'\-]{1,80}$", unicode: true);
  static final _password = RegExp(r'^(?=.*[A-Za-z])(?=.*\d).{8,}$');

  static String? name(String? value, String label) {
    final text = value?.trim() ?? '';
    if (text.isEmpty) return '$label is required.';
    if (text.length > 80) return '$label must be at most 80 characters.';
    if (!_name.hasMatch(text)) {
      return '$label contains characters that are not allowed.';
    }
    return null;
  }

  static String? email(String? value) {
    final text = value?.trim() ?? '';
    if (text.isEmpty) return 'Email is required.';
    if (!_email.hasMatch(text)) return 'Enter a valid email address.';
    return null;
  }

  static String? phone(String? value) {
    final text = value?.trim() ?? '';
    if (text.isEmpty) return 'Phone is required.';
    if (!_phone.hasMatch(text)) return 'Enter a valid phone number.';
    return null;
  }

  static String? password(String? value) {
    final text = value ?? '';
    if (text.isEmpty) return 'Password is required.';
    if (!_password.hasMatch(text)) {
      return 'Use at least 8 characters with a letter and a number.';
    }
    return null;
  }

  static String? confirmPassword(String? value, String original) {
    if (value == null || value.isEmpty) {
      return 'Password confirmation is required.';
    }
    if (value != original) return 'Password confirmation does not match.';
    return null;
  }

  static String? requiredText(String? value, String label) {
    if (value == null || value.trim().isEmpty) return '$label is required.';
    return null;
  }
}
