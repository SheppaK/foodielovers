import 'package:flutter_test/flutter_test.dart';
import 'package:foodie_lovers/core/api_config.dart';

void main() {
  test('menu images resolve on the hosted site', () {
    const origin = 'https://poetic-green-antelope-29.hostingersite.com';
    expect(
      resolveMediaUrl('/assets/images/food/fries.jpg'),
      '$origin/assets/images/food/fries.jpg',
    );
    expect(
      resolveMediaUrl('uploads/products/a.jpg'),
      '$origin/uploads/products/a.jpg',
    );
    expect(
      resolveMediaUrl('http://localhost/foodieLovers/assets/x.jpg?v=1'),
      '$origin/assets/x.jpg?v=1',
    );
    expect(
      resolveMediaUrl('$origin/assets/images/favicon.svg'),
      '$origin/assets/images/favicon.svg',
    );
  });
}
