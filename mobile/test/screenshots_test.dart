import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:foodie_lovers/core/brand.dart';
import 'package:foodie_lovers/models/models.dart';
import 'package:foodie_lovers/ui/screens/cart_screen.dart';
import 'package:foodie_lovers/ui/screens/checkout_screen.dart';
import 'package:foodie_lovers/ui/screens/home_screen.dart';
import 'package:foodie_lovers/ui/screens/menu_screen.dart';
import 'package:foodie_lovers/ui/screens/order_detail_screen.dart';
import 'package:foodie_lovers/ui/screens/orders_screen.dart';
import 'package:foodie_lovers/ui/screens/product_screen.dart';
import 'package:foodie_lovers/ui/widgets/common.dart';

import 'sample_menu.dart';

Future<void> loadPoppins() async {
  final loader = FontLoader('Poppins');
  for (final file in [
    'assets/fonts/Poppins-400.ttf',
    'assets/fonts/Poppins-500.ttf',
    'assets/fonts/Poppins-600.ttf',
    'assets/fonts/Poppins-700.ttf',
    'assets/fonts/Poppins-800.ttf',
  ]) {
    loader.addFont(rootBundle.load(file));
  }
  await loader.load();
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUpAll(loadPoppins);

  Future<void> pumpFrame(
    WidgetTester tester,
    Widget body, {
    int navIndex = 0,
    bool nav = true,
  }) async {
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(390, 844);
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await tester.pumpWidget(
      MaterialApp(
        debugShowCheckedModeBanner: false,
        theme: AppTheme.dark(),
        home: Scaffold(
          backgroundColor: BrandColors.bg,
          body: SafeArea(child: body),
          bottomNavigationBar: nav
              ? FoodieNavBar(index: navIndex, cartCount: 3, onTap: (_) {})
              : null,
        ),
      ),
    );
    await tester.pumpAndSettle();
  }

  testWidgets('home', (tester) async {
    final data = sampleBootstrap();
    await pumpFrame(
      tester,
      HomeView(
        data: data,
        greeting: 'Alex',
        cartCount: 3,
        onProduct: (_) {},
        onMenu: () {},
        onOffers: () {},
        onSearch: (_) {},
        onCategory: (_) {},
        onAdd: (_) {},
      ),
    );
    await expectLater(
      find.byType(Scaffold),
      matchesGoldenFile('goldens/home.png'),
    );
  });

  testWidgets('menu', (tester) async {
    final data = sampleBootstrap();
    await pumpFrame(
      tester,
      MenuView(
        categories: data.categories,
        products: data.popular,
        sort: 'popular',
        offers: false,
        loading: false,
        loadingMore: false,
        hasMore: false,
        onSearch: (_) {},
        onRefresh: () async {},
        onLoadMore: () {},
        onCategory: (_) {},
        onSort: (_) {},
        onOffers: (_) {},
        onProduct: (_) {},
        onAdd: (_) {},
      ),
      navIndex: 1,
    );
    await expectLater(
      find.byType(Scaffold),
      matchesGoldenFile('goldens/menu.png'),
    );
  });

  testWidgets('product', (tester) async {
    final notes = TextEditingController();
    addTearDown(notes.dispose);
    final product = sampleProduct(
      options: const [
        ProductOption(
          id: 1,
          name: 'Size',
          type: 'select',
          isRequired: true,
          values: [
            OptionValue(
              id: 1,
              name: 'Regular',
              priceDelta: '0.00',
              priceLabel: 'K 0.00',
              isDefault: true,
            ),
            OptionValue(
              id: 2,
              name: 'Large',
              priceDelta: '1.50',
              priceLabel: 'K 1.50',
              isDefault: false,
            ),
          ],
        ),
      ],
    );
    await pumpFrame(
      tester,
      ProductView(
        product: product,
        quantity: 1,
        estimate: 'K 6.49',
        busy: false,
        notes: notes,
        selected: const {
          1: {1},
        },
        onQuantity: (_) {},
        onToggle: (_, _, _) {},
        onAdd: () {},
      ),
      nav: false,
    );
    await expectLater(
      find.byType(Scaffold),
      matchesGoldenFile('goldens/product.png'),
    );
  });

  testWidgets('cart', (tester) async {
    await pumpFrame(
      tester,
      CartView(
        cart: sampleCart(),
        onRefresh: () async {},
        onQuantity: (_, _) async {},
        onRemove: (_) async {},
        onCoupon: (_) async {},
        onType: (_) async {},
        onCheckout: () {},
      ),
      navIndex: 2,
    );
    await expectLater(
      find.byType(Scaffold),
      matchesGoldenFile('goldens/cart.png'),
    );
  });

  testWidgets('checkout', (tester) async {
    final bundle = sampleCheckout();
    final formKey = GlobalKey<FormState>();
    final first = TextEditingController(text: 'Alex');
    final last = TextEditingController(text: 'Rivera');
    final email = TextEditingController(text: 'alex.rivera@foodielovers.test');
    final phone = TextEditingController(text: '+260970000000');
    final line = TextEditingController(text: '18 Ember Lane');
    final city = TextEditingController(text: 'Lusaka');
    final area = TextEditingController(text: 'Flavour District');
    final instructions = TextEditingController();
    final notes = TextEditingController();
    addTearDown(() {
      for (final controller in [
        first,
        last,
        email,
        phone,
        line,
        city,
        area,
        instructions,
        notes,
      ]) {
        controller.dispose();
      }
    });
    await pumpFrame(
      tester,
      CheckoutView(
        bundle: bundle,
        formKey: formKey,
        type: 'delivery',
        method: 'cod',
        slot: 'ASAP',
        addressId: 1,
        saveAddress: false,
        busy: false,
        first: first,
        last: last,
        email: email,
        phone: phone,
        line: line,
        city: city,
        area: area,
        instructions: instructions,
        notes: notes,
        onType: (_) {},
        onMethod: (_) {},
        onSlot: (_) {},
        onAddress: (_) {},
        onSave: (_) {},
        onPlace: () {},
        onResend: () {},
      ),
      nav: false,
    );
    await expectLater(
      find.byType(Scaffold),
      matchesGoldenFile('goldens/checkout.png'),
    );
  });

  testWidgets('orders', (tester) async {
    await pumpFrame(
      tester,
      OrdersView(
        orders: [sampleOrder()],
        onRefresh: () async {},
        onOpen: (_) {},
      ),
      navIndex: 3,
    );
    await expectLater(
      find.byType(Scaffold),
      matchesGoldenFile('goldens/orders.png'),
    );
  });

  testWidgets('tracking', (tester) async {
    await pumpFrame(
      tester,
      OrderDetailView(order: sampleOrder(), onRefresh: () async {}),
      nav: false,
    );
    await expectLater(
      find.byType(Scaffold),
      matchesGoldenFile('goldens/tracking.png'),
    );
  });
}
