import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../core/brand.dart';
import '../state/controllers.dart';
import 'screens/account_screen.dart';
import 'screens/cart_screen.dart';
import 'screens/home_screen.dart';
import 'screens/menu_screen.dart';
import 'screens/orders_screen.dart';
import 'widgets/common.dart';

class AppShell extends StatelessWidget {
  const AppShell({super.key});

  @override
  Widget build(BuildContext context) {
    final shell = context.watch<ShellController>();
    final cartCount = context.watch<CartController>().count;
    return Scaffold(
      backgroundColor: BrandColors.bg,
      body: DecoratedBox(
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topRight,
            end: Alignment.bottomLeft,
            colors: [Color(0xFF2A1C10), BrandColors.bg, BrandColors.bg],
            stops: [0, 0.28, 1],
          ),
        ),
        child: SafeArea(
          bottom: false,
          child: IndexedStack(
            index: shell.index,
            children: const [
              HomeScreen(),
              MenuScreen(),
              CartScreen(),
              OrdersScreen(),
              AccountScreen(),
            ],
          ),
        ),
      ),
      bottomNavigationBar: FoodieNavBar(
        index: shell.index,
        cartCount: cartCount,
        onTap: shell.go,
      ),
    );
  }
}
