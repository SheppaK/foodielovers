import 'package:flutter_test/flutter_test.dart';
import 'package:foodie_lovers/core/validators.dart';

void main() {
  test('name, email, phone, and password match the website rules', () {
    expect(FieldValidators.name('', 'First name'), 'First name is required.');
    expect(FieldValidators.name('Alex', 'First name'), isNull);
    expect(FieldValidators.name('Alex1', 'First name'), isNotNull);

    expect(
      FieldValidators.email('not-an-email'),
      'Enter a valid email address.',
    );
    expect(FieldValidators.email('alex.rivera@foodielovers.test'), isNull);

    expect(FieldValidators.phone('123'), 'Enter a valid phone number.');
    expect(FieldValidators.phone('+260 97 000 0000'), isNull);

    expect(FieldValidators.password('short'), isNotNull);
    expect(FieldValidators.password('password'), isNotNull);
    expect(FieldValidators.password('Demo@12345'), isNull);
    expect(
      FieldValidators.confirmPassword('Demo@1234', 'Demo@12345'),
      isNotNull,
    );
    expect(FieldValidators.confirmPassword('Demo@12345', 'Demo@12345'), isNull);
  });
}
