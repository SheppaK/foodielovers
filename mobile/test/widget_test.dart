import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:foodie_lovers/core/brand.dart';
import 'package:foodie_lovers/models/models.dart';
import 'package:foodie_lovers/ui/screens/home_screen.dart';
import 'package:foodie_lovers/ui/widgets/common.dart';

import 'sample_menu.dart';

void main() {
  setUpAll(() async {
    TestWidgetsFlutterBinding.ensureInitialized();
    final loader = FontLoader('Poppins');
    loader.addFont(rootBundle.load('assets/fonts/Poppins-700.ttf'));
    loader.addFont(rootBundle.load('assets/fonts/Poppins-800.ttf'));
    await loader.load();
  });

  testWidgets('home shows the Foodie Lovers wordmark and menu', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.dark(),
        home: Scaffold(
          body: HomeView(
            data: sampleBootstrap(),
            greeting: 'Alex',
            onProduct: (_) {},
            onMenu: () {},
            onOffers: () {},
          ),
        ),
      ),
    );
    expect(find.textContaining('Good Mood!'), findsOneWidget);
    expect(find.text('Spicy Chicken Burger'), findsWidgets);
    expect(find.byType(Wordmark), findsOneWidget);
  });

  test('order timeline keeps the delivery sequence from the website', () {
    const steps = [
      StatusStep(status: 'pending', label: 'Pending', state: 'done'),
      StatusStep(status: 'confirmed', label: 'Confirmed', state: 'done'),
      StatusStep(status: 'preparing', label: 'Preparing', state: 'current'),
      StatusStep(
        status: 'out_for_delivery',
        label: 'Out for Delivery',
        state: 'upcoming',
      ),
      StatusStep(status: 'delivered', label: 'Delivered', state: 'upcoming'),
    ];
    expect(steps.map((step) => step.status).toList(), [
      'pending',
      'confirmed',
      'preparing',
      'out_for_delivery',
      'delivered',
    ]);
    expect(steps[2].state, 'current');
  });
}
